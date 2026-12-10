<?php
namespace App\Repositories;
use App\Models\{User,Role,Permission};
use Laravel\Sanctum\PersonalAccessToken;
class UserModel {
    public function publicUser(User $u){return array_merge($u->only(['id','first_name','last_name','email','phone']),['role'=>$u->role->name]);}
    public function login($email,$password){$u=User::where('email',$email)->first(); return $u && password_verify($password,$u->password_hash) ? $this->publicUser($u) : false;}
    public function findByEmail($email){$u=User::where('email',$email)->first();return $u ? $this->publicUser($u):false;}
    public function register($firstName,$lastName,$email,$password,$role='user',$phone=null){
        if(User::where('email',$email)->exists())return false;
        User::create(['role_id'=>Role::where('name',$role)->firstOrFail()->id,'first_name'=>$firstName,'last_name'=>$lastName,'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'phone'=>$phone]);return true;
    }
    public function hasPermission($role,$permission){return Permission::join('RolePermissions','Permissions.id','=','RolePermissions.permission_id')->join('Roles','Roles.id','=','RolePermissions.role_id')->where('Roles.name',$role)->where('Permissions.name',$permission)->exists();}
    public function all(){return User::with('role')->orderBy('id')->get()->map(fn($u)=>$this->publicUser($u)+['created_at'=>$u->getRawOriginal('created_at')])->all();}
    public function find($id){return User::find($id)?->only(['id','first_name','last_name','email','phone']) ?: false;}
    public function changeRole($id,$role){User::whereKey($id)->update(['role_id'=>Role::where('name',$role)->firstOrFail()->id]);}
    public function delete($id){\Illuminate\Support\Facades\DB::transaction(function()use($id){$u=User::findOrFail($id);$u->tokens()->delete();$u->delete();});}
    public function createToken($id){return User::findOrFail($id)->createToken('api',['*'],now()->addDays(7))->plainTextToken;}
    public function findByToken($token){$t=PersonalAccessToken::findToken($token);return $t && (!$t->expires_at || $t->expires_at->isFuture()) ? $this->publicUser($t->tokenable):false;}
    public function deleteToken($id){request()->user('sanctum')?->currentAccessToken()?->delete();}
}
