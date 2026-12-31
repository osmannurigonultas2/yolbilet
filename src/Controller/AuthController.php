<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Service\AuthService;
use DomainException;

final class AuthController
{
    public function __construct(private View $view, private AuthService $auth)
    {
    }

    public function register(Router $router): void
    {
        $router->add('GET', '/login', fn () => $this->view->render('auth/login', ['title' => 'Giriş yap', 'old' => [], 'error' => null]));
        $router->add('POST', '/login', fn () => $this->login());
        $router->add('POST', '/logout', fn () => $this->logout());
        $router->add('GET', '/register', fn () => $this->view->render('auth/register', ['title' => 'Hesap oluştur', 'old' => [], 'error' => null]));
        $router->add('POST', '/register', fn () => $this->registerUser());
    }

    private function login(): void
    {
        $email = (string)($_POST['email'] ?? '');
        try {
            Session::setUser($this->auth->authenticate($email, (string)($_POST['password'] ?? '')));
            header('Location: ' . app_url('/'), true, 303);
        } catch (DomainException $e) {
            http_response_code(422);
            $this->view->render('auth/login', [
                'title' => 'Giriş yap',
                'error' => $e->getMessage(),
                'old' => ['email' => $email],
            ]);
        }
    }

    private function registerUser(): void
    {
        $fullName = (string)($_POST['full_name'] ?? '');
        $email = (string)($_POST['email'] ?? '');
        try {
            $this->auth->register($fullName, $email, (string)($_POST['password'] ?? ''));
            Session::flash('notice', 'Hesabınız oluşturuldu. Şimdi giriş yapabilirsiniz.');
            header('Location: ' . app_url('/login'), true, 303);
        } catch (DomainException $e) {
            http_response_code(422);
            $this->view->render('auth/register', [
                'title' => 'Hesap oluştur',
                'error' => $e->getMessage(),
                'old' => ['full_name' => $fullName, 'email' => $email],
            ]);
        }
    }

    private function logout(): void
    {
        Session::destroy();
        header('Location: ' . app_url('/'), true, 303);
    }
}
