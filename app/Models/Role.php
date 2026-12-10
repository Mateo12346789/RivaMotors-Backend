<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// admin, salesman, user or guest (table Roles)
class Role extends Model {
    protected $table = 'Roles';
    protected $guarded = [];      // every column may be filled with create()/update()
    public $timestamps = false;   // the tables have no Laravel created_at/updated_at pair
}
