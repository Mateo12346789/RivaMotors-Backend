<?php
class AdminController extends Controller{
    public function dashboard()
    {
        $this->requireRole('admin');
        $this->view('admin/dashboard');
    }
}