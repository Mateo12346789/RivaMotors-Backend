<?php
namespace App\Models;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
    use HasApiTokens;
    protected $table = 'Users';
    protected $guarded = [];
    protected $hidden = ['password_hash','api_token'];
    public $timestamps = false;
    public function getAuthPasswordName(){ return 'password_hash'; }
    public function role(){ return $this->belongsTo(Role::class,'role_id'); }
}