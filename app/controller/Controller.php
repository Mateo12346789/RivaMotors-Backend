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

    // every successful API answer looks like {"data": ...}
    public function json($data, $status = 200){
        $this->send(['data' => $data], $status);
    }

    // every failed API answer looks like {"error": "..."}
    public function error($message, $status){
        $this->send(['error' => $message], $status);
    }

    private function send($body, $status){
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($body);
        exit;
    }

    // request body, sent as JSON or as normal form data
    protected function input(){
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === 0) {
            $data = json_decode(file_get_contents('php://input'));
            if (!is_object($data)) {
                $this->error('Send a valid JSON object', 422);
            }
            return (array) $data;
        }
        return $_POST;
    }

    // id of the record the route works on, e.g. index.php?route=car&id=5
    protected function id(){
        return (int) ($_GET['id'] ?? 0);
    }

    protected function can($permission){
        return isset($_SESSION['role']) && (new UserModel())->hasPermission($_SESSION['role'], $permission);
    }

    protected function requirePermission($permission){
        if (!isset($_SESSION['role'])) {
            $this->error('You must be logged in', 401);
        }
        if (!$this->can($permission)) {
            $this->error('You are not allowed to do this', 403);
        }
    }

    protected function requireFields($data, $fields){
        foreach ($fields as $field) {
            if (!isset($data[$field]) || !is_scalar($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
                $this->error("Field '$field' is required", 422);
            }
        }
    }
}
