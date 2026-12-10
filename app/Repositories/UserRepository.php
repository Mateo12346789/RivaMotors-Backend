<?php
namespace App\Repositories;

use App\Models\{User, Role, Permission};
use Illuminate\Support\Facades\DB;

// Accounts, roles and login tokens (Users, Roles, RolePermissions and Sanctum's personal_access_tokens)
class UserRepository {
    // what the API shows of a user: never the password hash
    public function publicUser(User $user){
        return $user->only(['id', 'first_name', 'last_name', 'email', 'phone']) + ['role' => $user->role->name];
    }

    // the user, or false when the email or password is wrong
    public function login($email, $password){
        $user = User::where('email', $email)->first();
        return $user && password_verify($password, $user->password_hash) ? $this->publicUser($user) : false;
    }

    public function findByEmail($email){
        $user = User::where('email', $email)->first();
        return $user ? $this->publicUser($user) : false;
    }

    // false when the email is already registered
    public function register($firstName, $lastName, $email, $password, $role = 'user', $phone = null){
        if (User::where('email', $email)->exists()) {
            return false;
        }
        User::create([
            'role_id' => Role::where('name', $role)->firstOrFail()->id,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'phone' => $phone,
        ]);
        return true;
    }

    // does this role have this permission? (RolePermissions table)
    public function hasPermission($role, $permission){
        return Permission::join('RolePermissions', 'Permissions.id', '=', 'RolePermissions.permission_id')
            ->join('Roles', 'Roles.id', '=', 'RolePermissions.role_id')
            ->where('Roles.name', $role)
            ->where('Permissions.name', $permission)
            ->exists();
    }

    public function all(){
        return User::with('role')->orderBy('id')->get()
            ->map(fn($user) => $this->publicUser($user) + ['created_at' => $user->getRawOriginal('created_at')])
            ->all();
    }

    public function find($id){
        return User::find($id)?->only(['id', 'first_name', 'last_name', 'email', 'phone']) ?: false;
    }

    public function changeRole($id, $role){
        User::whereKey($id)->update(['role_id' => Role::where('name', $role)->firstOrFail()->id]);
    }

    public function delete($id){
        DB::transaction(function () use ($id) {
            $user = User::findOrFail($id);
            $user->tokens()->delete();
            $user->delete();
        });
    }

    // a new login token (Laravel Sanctum), valid for 7 days
    public function createToken($id){
        return User::findOrFail($id)->createToken('api', ['*'], now()->addDays(7))->plainTextToken;
    }

    // logout: the token this request was sent with stops working
    public function deleteToken(){
        request()->user('sanctum')?->currentAccessToken()?->delete();
    }
}
