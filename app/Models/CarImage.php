<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// a photo of a car (table CarImages)
class CarImage extends Model {
    protected $table = 'CarImages';
    protected $guarded = [];      // every column may be filled with create()/update()
    public $timestamps = false;   // the tables have no Laravel created_at/updated_at pair
}
