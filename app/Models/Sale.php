<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// a reservation or purchase of a car (table Sales)
class Sale extends Model {
    protected $table = 'Sales';
    protected $guarded = [];      // every column may be filled with create()/update()
    public $timestamps = false;   // the tables have no Laravel created_at/updated_at pair
}
