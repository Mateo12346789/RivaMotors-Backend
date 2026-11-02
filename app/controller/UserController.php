<?php
class UserController extends Controller
{
    public function dashboard()
    {
        $this->requireRole('user');
        $this->view('user/dashboard');
    }
}