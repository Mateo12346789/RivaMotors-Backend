<?php
class Controller{
    protected function view($name, $data = []){
        extract($data);
        require 'app/view/' . $name . '.php';    
    }

    protected function redirect($route){
        header('Location: index.php?route=' . $route);
        exit;
    }

    protected function requireRole($role){
        if (!isset($_SESSION['role'])) {
            $this->redirect('login');
        }
        if ($_SESSION['role'] !== $role) {
            $this->redirect($_SESSION['role']);
        }
    }
}