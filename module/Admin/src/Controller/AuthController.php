<?php

declare(strict_types=1);

namespace Admin\Controller;

use Admin\Auth\AdminAuth;
use Admin\Auth\LoginResult;
use Admin\Form\CsrfForm;
use Admin\Form\LoginForm;
use Laminas\Http\Response;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

final class AuthController extends AbstractActionController
{
    public function __construct(private readonly AdminAuth $auth)
    {
    }

    public function loginAction(): Response|ViewModel
    {
        if ($this->auth->currentAdmin() !== null) {
            return $this->redirect()->toRoute('admin');
        }

        $form  = new LoginForm();
        $error = null;

        if ($this->getRequest()->isPost()) {
            $form->setData($this->params()->fromPost());

            if ($form->isValid()) {
                $data   = $form->getData();
                $result = $this->auth->logIn(
                    $data['email'],
                    $data['password'],
                    (string) $this->getRequest()->getServer('REMOTE_ADDR'),
                );

                if ($result === LoginResult::Success) {
                    return $this->redirect()->toRoute('admin');
                }

                $blocked = $result === LoginResult::TooManyAttempts;
                $error   = $blocked
                    ? 'Too many attempts. Wait 15 minutes, then try again.'
                    : 'That email and password don’t match an admin account.';
                $this->getResponse()->setStatusCode($blocked ? 429 : 422);
            } else {
                $this->getResponse()->setStatusCode(422);
            }
        }

        return new ViewModel(['form' => $form, 'error' => $error]);
    }

    public function logoutAction(): Response
    {
        $form = new CsrfForm();

        if ($this->getRequest()->isPost() && $form->setData($this->params()->fromPost())->isValid()) {
            $this->auth->logOut();
        }

        return $this->redirect()->toRoute('admin');
    }
}
