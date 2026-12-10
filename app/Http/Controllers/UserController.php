<?php
namespace App\Http\Controllers;

use App\Repositories\UserRepository;

// User accounts, for admins (manage_users). Buyers make their own account with POST /api/v1/register.
class UserController extends Controller{
    const ROLES = ['admin', 'salesman', 'user', 'guest'];

    // GET /api/v1/users.json
    public function index(){
        $this->requirePermission('manage_users');
        $users = array_map(function ($user) {
            $user['id'] = (int) $user['id'];
            $user['created_at'] = date(DATE_ATOM, strtotime($user['created_at'] . ' UTC'));
            return $user;
        }, (new UserRepository())->all());
        $this->respond(['data' => $users, 'meta' => ['total' => count($users)]]);
    }

    // POST /api/v1/users {"first_name", "last_name", "email", "password", "role", "phone"}, e.g. a new salesman
    public function create(){
        $this->requirePermission('manage_users');
        $data = (array) $this->body();
        $this->requireFields($data, ['first_name', 'last_name', 'email', 'password', 'role']);
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->invalid('email', 'Use a valid email address.');
        }
        if (strlen($data['password']) < 6) { // same rule as AuthController::register()
            $this->invalid('password', 'Use at least 6 characters.');
        }
        if (!in_array($data['role'], self::ROLES, true)) {
            $this->invalid('role', 'Use one of: ' . implode(', ', self::ROLES) . '.');
        }
        $phone = is_string($data['phone'] ?? null) && trim($data['phone']) !== '' ? trim($data['phone']) : null;

        $userRepository = new UserRepository();
        if (!$userRepository->register($data['first_name'], $data['last_name'], $data['email'], $data['password'], $data['role'], $phone)) {
            $this->fail('email_taken', 'That email is already registered.', 409);
        }
        $this->respond(['data' => ['message' => 'User created.', 'id' => (int) $userRepository->findByEmail($data['email'])['id']]], 201);
    }

    // POST /api/v1/users/{id}/role {"role": "salesman"}
    public function changeRole($id){
        $userRepository = $this->otherUser($id);
        $role = $this->body()->role ?? '';
        if (!in_array($role, self::ROLES, true)) {
            $this->invalid('role', 'Use one of: ' . implode(', ', self::ROLES) . '.');
        }
        $userRepository->changeRole($id, $role);
        $this->respond(['data' => ['message' => 'Role changed.']]);
    }

    // POST /api/v1/users/{id}/delete, fails with 409 when the user has bought a car
    public function delete($id){
        $userRepository = $this->otherUser($id);
        $userRepository->delete($id);
        $this->respond(['data' => ['message' => 'User deleted.']]);
    }

    // the user from the URL; admins can't change their own account here, so they can't lock themselves out
    private function otherUser($id){
        $admin = $this->requirePermission('manage_users');
        $userRepository = new UserRepository();
        if (!$userRepository->find($id)) {
            $this->fail('not_found', 'User not found.', 404);
        }
        if ($id == $admin['id']) {
            $this->fail('forbidden', 'You cannot change your own account here.', 403);
        }
        return $userRepository;
    }
}
