<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// an extra a buyer can add to a car (table Additions)
class Addition extends Model {
    protected $table = 'Additions';
    protected $guarded = [];      // every column may be filled with create()/update()
    public $timestamps = false;   // the tables have no Laravel created_at/updated_at pair
}
