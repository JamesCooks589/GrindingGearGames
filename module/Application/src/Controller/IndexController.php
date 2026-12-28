<?php

declare(strict_types=1);

namespace Application\Controller;

use Application\Repository\JobRepository;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

final class IndexController extends AbstractActionController
{
    public function __construct(private readonly JobRepository $jobs)
    {
    }

    public function indexAction(): ViewModel
    {
        return new ViewModel(['jobs' => $this->jobs->findOpen()]);
    }
}
