<?php
namespace App\Repositories;

use Illuminate\Support\Facades\DB;

// A buyer's saved cars (the Favorites table)
class FavoriteRepository {
    // the saved cars, newest first, in the same shape as CarRepository::find()
    public function all($userId){
        return (new CarRepository())->query()
            ->join('Favorites', 'Favorites.car_id', '=', 'Cars.id')
            ->addSelect('Favorites.created_at as favorited_at')
            ->where('Favorites.user_id', $userId)
            ->orderByDesc('Favorites.created_at')
            ->get()->toArray();
    }

    // saving the same car twice does nothing
    public function add($userId, $carId){
        DB::table('Favorites')->insertOrIgnore(['user_id' => $userId, 'car_id' => $carId]);
    }

    public function remove($userId, $carId){
        DB::table('Favorites')->where('user_id', $userId)->where('car_id', $carId)->delete();
    }
}
