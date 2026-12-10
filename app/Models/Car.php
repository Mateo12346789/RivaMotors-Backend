<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// a car in the stock (table Cars)
class Car extends Model {
    protected $table = 'Cars';
    protected $guarded = [];      // every column may be filled with create()/update()
    public $timestamps = false;   // the tables have no Laravel created_at/updated_at pair
}
