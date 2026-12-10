<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

// an account: buyer, salesman or admin (table Users). HasApiTokens gives it Sanctum login tokens.
class User extends Authenticatable {
    use HasApiTokens;

    protected $table = 'Users';
    protected $guarded = [];
    protected $hidden = ['password_hash', 'api_token']; // never in JSON (api_token: old login column, still in older databases)
    public $timestamps = false;

    // Laravel's default column is "password", ours is "password_hash"
    public function getAuthPasswordName(){
        return 'password_hash';
    }

    public function role(){
        return $this->belongsTo(Role::class, 'role_id');
    }
}
