<?php

declare(strict_types=1);

namespace Admin\Controller;

use Admin\Form\CsrfForm;
use Admin\Form\JobForm;
use Admin\Service\JobEditor;
use Application\Entity\Job;
use Application\Repository\JobRepository;
use Laminas\Http\Response;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

/** @method \Laminas\Mvc\Plugin\FlashMessenger\FlashMessenger flashMessenger() */
final class JobController extends AbstractActionController
{
    public function __construct(
        private readonly JobRepository $jobs,
        private readonly JobEditor $editor,
    ) {
    }

    public function indexAction(): ViewModel
    {
        return new ViewModel([
            'open'   => $this->jobs->findOpen(),
            'closed' => $this->jobs->findClosed(),
            'csrf'   => new CsrfForm(),
        ]);
    }

    public function addAction(): Response|ViewModel
    {
        $form = new JobForm();

        if ($this->isValidSubmission($form)) {
            return $this->saved($this->editor->create($form));
        }

        return $this->formPage($form);
    }

    public function editAction(): Response|ViewModel
    {
        $job = $this->requestedJob();
        if ($job === null) {
            return $this->notFoundAction();
        }

        $form = new JobForm();
        $form->fillFrom($job);

        if ($this->isValidSubmission($form)) {
            $this->editor->update($job, $form);
            return $this->saved($job);
        }

        return $this->formPage($form, $job);
    }

    public function moveAction(): Response|ViewModel
    {
        $job = $this->requestedJob();
        if ($job === null || ! $this->getRequest()->isPost()) {
            return $this->notFoundAction();
        }

        if ($this->isConfirmed()) {
            $this->editor->move($job, $this->params()->fromPost('direction') === 'up' ? -1 : 1);
        }

        return $this->redirect()->toRoute('admin');
    }

    public function deleteAction(): Response|ViewModel
    {
        $job = $this->requestedJob();
        if ($job === null || ! $this->getRequest()->isPost()) {
            return $this->notFoundAction();
        }

        if ($job->isOpen()) {
            $this->flashMessenger()->addErrorMessage('Close the role before you delete it.');
        } elseif ($this->isConfirmed()) {
            $this->editor->delete($job);
            $this->flashMessenger()->addSuccessMessage("Deleted {$job->getTitle()}.");
        }

        return $this->redirect()->toRoute('admin');
    }

    private function requestedJob(): ?Job
    {
        return $this->jobs->find((int) $this->params()->fromRoute('id'));
    }

    private function isValidSubmission(JobForm $form): bool
    {
        if (! $this->getRequest()->isPost()) {
            return false;
        }

        if ($form->setData($this->params()->fromPost())->isValid()) {
            return true;
        }

        $this->getResponse()->setStatusCode(422);
        return false;
    }

    /** For the one-button forms, which have nowhere to show an error of their own. */
    private function isConfirmed(): bool
    {
        if ((new CsrfForm())->setData($this->params()->fromPost())->isValid()) {
            return true;
        }

        $this->flashMessenger()->addErrorMessage('That page had expired, so nothing changed. Try again.');
        return false;
    }

    private function saved(Job $job): Response
    {
        $this->flashMessenger()->addSuccessMessage(
            $job->isOpen() ? "Saved {$job->getTitle()}. It’s on the site." : "Saved {$job->getTitle()}. It’s hidden.",
        );

        return $this->redirect()->toRoute('admin');
    }

    private function formPage(JobForm $form, ?Job $job = null): ViewModel
    {
        $view = new ViewModel(['form' => $form, 'job' => $job, 'teams' => $this->jobs->findTeams()]);

        return $view->setTemplate('admin/job/form');
    }
}
