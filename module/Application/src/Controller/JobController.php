<?php

declare(strict_types=1);

namespace Application\Controller;

use Application\Repository\JobRepository;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

final class JobController extends AbstractActionController
{
    public function __construct(private readonly JobRepository $jobs)
    {
    }

    public function viewAction(): ViewModel
    {
        $job = $this->jobs->findOneBySlug($this->params()->fromRoute('slug'));

        // Closed roles are hidden from the homepage, so they have no public page either.
        if ($job === null || ! $job->isOpen()) {
            return $this->notFoundAction();
        }

        return new ViewModel(['job' => $job]);
    }
}
