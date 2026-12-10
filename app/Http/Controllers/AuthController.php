<?php
namespace App\Http\Controllers;
use App\Repositories\{CarModel,UserModel,SaleModel,AdditionModel,FavoriteModel};
use stdClass;

// Accounts: register, log in, log out. Logging in gives a token that the frontend sends back
// as "Authorization: Bearer <token>" (see Controller::requireUser()). Buyers, salesmen and admins all log in here.
class AuthController extends Controller{
    // POST /api/v1/register {"first_name", "last_name", "email", "phone", "password"}, creates a buyer account
    public function register(){
        $data = $this->body();
        $errors = [];
        foreach (['first_name' => 50, 'last_name' => 50, 'email' => 150, 'phone' => 30] as $field => $max) {
            if (!isset($data->$field) || !is_string($data->$field) || trim($data->$field) === '' || mb_strlen($data->$field) > $max) {
                $errors[$field] = ['Use a nonempty string, up to ' . $max . ' characters.'];
            }
        }
        if (!isset($errors['email']) && !filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Use a valid email address.'];
        }
        if (!isset($errors['phone']) && mb_strlen(trim($data->phone)) < 8) { // the salesperson calls the buyer
            $errors['phone'] = ['Use 8 to 30 characters.'];
        }
        if (!isset($data->password) || !is_string($data->password) || strlen($data->password) < 6) {
            $errors['password'] = ['Use at least 6 characters.'];
        }
        if ($errors) {
            $this->fail('validation_failed', 'Some fields are missing or not valid.', 422, $errors);
        }

        $userModel = new UserModel();
        if (!$userModel->register(trim($data->first_name), trim($data->last_name), $data->email, $data->password, 'user', trim($data->phone))) {
            $this->fail('email_taken', 'That email is already registered.', 409);
        }
        $this->loggedIn($userModel->findByEmail($data->email)['id'], 201);
    }

    // POST /api/v1/login {"email", "password"}
    public function login(){
        $data = $this->body();
        $user = false;
        if (is_string($data->email ?? null) && is_string($data->password ?? null)) {
            $user = (new UserModel())->login($data->email, $data->password);
        }
        if (!$user) {
            $this->fail('invalid_credentials', 'Wrong email or password.', 401);
        }
        $this->loggedIn($user['id'], 200);
    }

    // POST /api/v1/logout with the token: the token stops working
    public function logout(){
        $user = $this->requireUser();
        (new UserModel())->deleteToken($user['id']);
        $this->respond(['data' => ['message' => 'Logged out.']]);
    }

    // a new token and the account, the answer of register and login
    private function loggedIn($id, $status){
        $userModel = new UserModel();
        $token = $userModel->createToken($id);
        $user = $userModel->findByToken($token);
        $this->respond(['data' => [
            'token' => $token,
            'user' => [
                'id' => (int) $user['id'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'email' => $user['email'],
                'phone' => $user['phone'],
                'role' => $user['role'],
            ],
        ]], $status);
    }
}
