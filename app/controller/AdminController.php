<?php
class AdminController extends Controller{
    const ROLES = ['admin', 'salesman', 'user', 'guest'];

    public function dashboard()
    {
        $this->requireRole('admin');
        $this->view('admin/dashboard');
    }

    // GET index.php?route=users
    public function users(){
        $this->requirePermission('manage_users');
        $this->json((new UserModel())->all());
    }

    // POST index.php?route=user/create, e.g. to add a new salesman
    public function createUser(){
        $this->requirePermission('manage_users');
        $data = $this->input();
        $this->requireFields($data, ['first_name', 'last_name', 'email', 'password', 'role']);
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->error('Email is not valid', 422);
        }
        if (strlen($data['password']) < 6) { // same rule as AuthController::register
            $this->error('Password must be at least 6 characters', 422);
        }
        if (!in_array($data['role'], self::ROLES, true)) {
            $this->error('Role must be one of: ' . implode(', ', self::ROLES), 422);
        }

        $userModel = new UserModel();
        if (!$userModel->register($data['first_name'], $data['last_name'], $data['email'], $data['password'], $data['role'])) {
            $this->error('That email is already registered', 409);
        }
        $this->json(['message' => 'User created'], 201);
    }

    // POST index.php?route=user/role&id=4 with {"role": "salesman"}
    public function changeRole(){
        $this->requirePermission('manage_users');
        $role = $this->input()['role'] ?? '';
        if (!in_array($role, self::ROLES, true)) {
            $this->error('Role must be one of: ' . implode(', ', self::ROLES), 422);
        }
        $userModel = $this->otherUser();
        $userModel->changeRole($this->id(), $role);
        $this->json(['message' => 'Role changed']);
    }

    // POST index.php?route=user/delete&id=4
    public function deleteUser(){
        $this->requirePermission('manage_users');
        $userModel = $this->otherUser();
        $userModel->delete($this->id()); // fails with 409 if the user has bought a car
        $this->json(['message' => 'User deleted']);
    }

    // checks the user from ?id= exists and isn't the logged in admin (so admins can't lock themselves out)
    private function otherUser(){
        $userModel = new UserModel();
        if (!$userModel->find($this->id())) {
            $this->error('User not found', 404);
        }
        if ($this->id() == $_SESSION['user_id']) {
            $this->error('You cannot change your own account here', 403);
        }
        return $userModel;
    }
}
