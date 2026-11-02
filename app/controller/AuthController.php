<?php

class AuthController extends Controller{
    public function login(){
        if (isset($_SESSION['role'])) {
            $this->redirect($_SESSION['role']);
        }

        $error='';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userModel = new UserModel();
            $user = $userModel->login($_POST['email'], $_POST['password']);

            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['role'] = $user['role'];
                $this->redirect($user['role']);
            }

            $error = 'Wrong email or password.';
        }

        $this->view('auth/login', ['error' => $error]);
    }

    public function register(){

    // if in session alr exist role, redirect it
        if (isset($_SESSION['role'])) {
            $this->redirect($_SESSION['role']);
        }

        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (strlen($_POST['password']) < 6) { // pass atleast 6 chars
                $error = 'Password must be at least 6 characters.';
            } else {
                $userModel = new UserModel();
                $success = $userModel->register(
                    $_POST['first_name'],
                    $_POST['last_name'],
                    $_POST['email'],
                    $_POST['password']
                );

                if ($success) {
                    $this->redirect('login');
                }
                $error = 'That email is already registered.';
            }
        }

        $this->view('auth/register', ['error' => $error]);
}

    public function logout(){
        session_destroy();
        $this->redirect('login');
    }
}