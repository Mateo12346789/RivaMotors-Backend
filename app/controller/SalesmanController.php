<?php
class SalesmanController extends Controller{
    public function dashboard(){
        $this->requireRole('salesman');
        $this->view('salesman/dashboard');
    }
}
