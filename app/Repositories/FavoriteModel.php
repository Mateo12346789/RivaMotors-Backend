<?php
namespace App\Repositories;
use App\Models\Car;
use Illuminate\Support\Facades\DB;
class FavoriteModel {
    public function all($id){return (new CarModel)->query()->join('Favorites','Favorites.car_id','=','Cars.id')->addSelect('Favorites.created_at as favorited_at')->where('Favorites.user_id',$id)->orderByDesc('Favorites.created_at')->get()->toArray();}
    public function add($user,$car){DB::table('Favorites')->insertOrIgnore(['user_id'=>$user,'car_id'=>$car]);}
    public function remove($user,$car){DB::table('Favorites')->where('user_id',$user)->where('car_id',$car)->delete();}
}
