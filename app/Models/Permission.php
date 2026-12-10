<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// something a role may do, like manage_cars (table Permissions)
class Permission extends Model {
    protected $table = 'Permissions';
    protected $guarded = [];      // every column may be filled with create()/update()
    public $timestamps = false;   // the tables have no Laravel created_at/updated_at pair
}
