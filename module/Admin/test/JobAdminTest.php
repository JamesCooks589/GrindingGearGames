<?php

declare(strict_types=1);

namespace AdminTest;

use Admin\Service\JobEditor;
use Application\Entity\Job;
use PHPUnit\Framework\Attributes\DataProvider;

final class JobAdminTest extends AdminTestCase
{
    private const VALID = [
        'title'        => 'C++ Programmer',
        'team'         => 'Engine',
        'summary'      => 'Works on the engine.',
        'requirements' => "C++\r\n\r\n  Maths  \r\n",
        'bonuses'      => '',
        'status'       => 'open',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->logIn();
    }

    public function testListsOpenAndClosedRoles(): void
    {
        $this->save(self::job('web', 'Web Programmer'), self::closedJob());

        $this->dispatch('/admin');

        $this->assertResponseStatusCode(200);
        $this->assertQueryCount('.jobs__item', 2);
        $this->assertQueryContentContains('section:last-of-type .jobs__title', 'Old role');
    }

    public function testAddsARole(): void
    {
        $this->save(self::job('first', 'First', 7));

        $this->post('/admin/roles/new', self::VALID);

        $this->assertRedirectTo('/admin');
        $job = $this->findJob('cpp-programmer');
        self::assertSame('C++ Programmer', $job->getTitle());
        self::assertSame(['C++', 'Maths'], $job->getRequirements());
        self::assertSame([], $job->getBonuses());
        self::assertTrue($job->isOpen());
        self::assertSame(['first', 'cpp-programmer'], $this->openSlugs());
    }

    public function testRolesWithTheSameTitleGetDifferentAddresses(): void
    {
        $this->save(self::job('cpp-programmer', 'C++ Programmer'));

        $this->post('/admin/roles/new', self::VALID);

        self::assertNotNull($this->findJob('cpp-programmer-2'));
    }

    public function testExplainsWhatIsMissingAndKeepsTheRest(): void
    {
        $this->post('/admin/roles/new', ['title' => '  ', 'requirements' => "\n \n"] + self::VALID);

        $this->assertResponseStatusCode(422);
        $this->assertQueryContentContains('#title-error', 'Enter a title.');
        $this->assertQuery('#title[aria-invalid="true"][aria-describedby="title-error"]');
        $this->assertQueryContentContains('#requirements-error', 'Enter at least one thing they’ll need.');
        $this->assertQuery('#team[value="Engine"]');
        $this->assertQuery('input[name="status"][value="open"][checked]');
        self::assertSame([], $this->openSlugs());
    }

    public function testRejectsTextThatIsTooLong(): void
    {
        $this->post('/admin/roles/new', ['title' => str_repeat('a', 161)] + self::VALID);

        $this->assertResponseStatusCode(422);
        $this->assertQueryContentContains('#title-error', 'Keep this to 160 characters or fewer.');
    }

    public function testRejectsAnUnknownStatus(): void
    {
        $this->post('/admin/roles/new', ['status' => 'secret'] + self::VALID);

        $this->assertResponseStatusCode(422);
    }

    public function testRejectsAForgedForm(): void
    {
        $this->post('/admin/roles/new', ['csrf' => 'forged'] + self::VALID);

        $this->assertResponseStatusCode(422);
        self::assertSame([], $this->openSlugs());
    }

    public function testEditFormShowsTheRole(): void
    {
        $this->save(new Job('web', 'Web & More', 'Web', 'Hi.', ['PHP', 'SASS']));

        $this->dispatch('/admin/roles/1');

        $this->assertResponseStatusCode(200);
        $this->assertQuery('#title[value="Web & More"]');
        $this->assertQueryContentRegex('#requirements', "/^PHP\nSASS$/");
        $this->assertNotQuery('.danger');
    }

    public function testEditingKeepsTheAddressAndCanCloseARole(): void
    {
        $this->save(self::job('web', 'Web Programmer'));

        $this->post('/admin/roles/1', ['title' => 'Senior Web Programmer', 'status' => 'closed'] + self::VALID);

        $this->assertRedirectTo('/admin');
        $job = $this->findJob('web');
        self::assertSame('Senior Web Programmer', $job->getTitle());
        self::assertFalse($job->isOpen());
    }

    public function testMissingRoleIsNotFound(): void
    {
        $this->dispatch('/admin/roles/99');

        $this->assertResponseStatusCode(404);
    }

    /** @param list<string> $expected */
    #[DataProvider('moves')]
    public function testMovesRoles(int $id, string $direction, array $expected): void
    {
        // Equal positions, to show that moving still works when the order was a tie.
        $this->save(self::job('a', 'A'), self::job('b', 'B'), self::job('c', 'C'));

        $this->post("/admin/roles/$id/move", ['direction' => $direction]);

        $this->assertRedirectTo('/admin');
        self::assertSame($expected, $this->openSlugs());
    }

    /** @return iterable<string, array{int, string, list<string>}> */
    public static function moves(): iterable
    {
        yield 'up' => [3, 'up', ['a', 'c', 'b']];
        yield 'down' => [1, 'down', ['b', 'a', 'c']];
        yield 'past the top' => [1, 'up', ['a', 'b', 'c']];
        yield 'past the bottom' => [3, 'down', ['a', 'b', 'c']];
    }

    public function testDeletesAClosedRole(): void
    {
        $this->save(self::closedJob());

        $this->post('/admin/roles/1/delete');

        $this->assertRedirectTo('/admin');
        self::assertNull($this->findJob('old'));
    }

    public function testKeepsAnOpenRole(): void
    {
        $this->save(self::job('web', 'Web Programmer'));

        $this->post('/admin/roles/1/delete');

        self::assertNotNull($this->findJob('web'));
    }

    public function testDoesNotDeleteFromAForgedForm(): void
    {
        $this->save(self::closedJob());

        $this->post('/admin/roles/1/delete', ['csrf' => 'forged']);

        self::assertNotNull($this->findJob('old'));
    }

    public function testDoesNotDeleteFromALink(): void
    {
        $this->save(self::closedJob());

        $this->dispatch('/admin/roles/1/delete');

        $this->assertResponseStatusCode(404);
        self::assertNotNull($this->findJob('old'));
    }

    #[DataProvider('titles')]
    public function testMakesReadableAddresses(string $title, string $slug): void
    {
        self::assertSame($slug, JobEditor::slugify($title));
    }

    /** @return iterable<array{string, string}> */
    public static function titles(): iterable
    {
        yield ['VFX Artist - Games', 'vfx-artist-games'];
        yield ['C++ Gameplay / UI Programmer', 'cpp-gameplay-ui-programmer'];
        yield ['!!!', 'role'];
    }

    private static function closedJob(): Job
    {
        $job = self::job('old', 'Old role');
        $job->close();

        return $job;
    }

    /** @return list<string> */
    private function openSlugs(): array
    {
        $this->entityManager->clear();

        return array_map(
            static fn (Job $job): string => $job->getSlug(),
            $this->entityManager->getRepository(Job::class)->findOpen(),
        );
    }
}
