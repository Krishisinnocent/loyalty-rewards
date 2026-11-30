<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuthService;
use App\Support\DomainException;
use App\Support\Request;
use App\Support\Session;
use App\Support\View;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        View::render('auth/login', ['title' => 'Sign in', 'old' => Session::pull('old') ?? []]);
    }

    public function login(): void
    {
        try {
            $user = (new AuthService($this->db))->attempt(
                Request::post('email'),
                Request::post('password'),
                Request::ip()
            );
        } catch (DomainException $error) {
            Session::put('old', ['email' => Request::post('email')]);
            Session::flash('error', $error->getMessage());
            $this->redirect('/login');
        }
        Session::login((int) $user['id']);
        if ($user['role'] === 'owner') {
            Session::pull('intended');
            $this->redirect('/owner');
        }
        $this->redirect(Session::pull('intended') === '/claim' ? '/claim' : '/dashboard');
    }

    public function showRegister(): void
    {
        View::render('auth/register', ['title' => 'Create account', 'old' => Session::pull('old') ?? []]);
    }

    public function register(): void
    {
        try {
            $id = (new AuthService($this->db))->register(
                Request::post('name'),
                Request::post('email'),
                Request::post('phone'),
                Request::post('password'),
                Request::ip()
            );
        } catch (DomainException $error) {
            Session::put('old', [
                'name' => Request::post('name'),
                'email' => Request::post('email'),
                'phone' => Request::post('phone'),
            ]);
            Session::flash('error', $error->getMessage());
            $this->redirect('/register');
        }
        Session::login($id);
        Session::flash('success', 'Your account is ready. Enter your first box code.');
        Session::pull('intended');
        $this->redirect('/claim');
    }

    public function logout(): void
    {
        Session::reset();
        Session::flash('info', 'You have signed out.');
        $this->redirect('/login');
    }
}
