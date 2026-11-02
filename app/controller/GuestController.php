<?php
class GuestController extends Controller
{
    public function dashboard()
    {
        $this->requireRole('guest');
        $this->view('guest/dashboard');
    }
}