<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// one item of a car's equipment list (table CarEquipment)
class CarEquipment extends Model {
    protected $table = 'CarEquipment';
    protected $guarded = [];      // every column may be filled with create()/update()
    public $timestamps = false;   // the tables have no Laravel created_at/updated_at pair
}
