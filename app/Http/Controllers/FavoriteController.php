<?php
namespace App\Http\Controllers;
use App\Repositories\{CarModel,UserModel,SaleModel,AdditionModel,FavoriteModel};
use stdClass;

// A buyer's saved cars (manage_favorites). Cars are named by their slug, like everywhere in the API.
class FavoriteController extends Controller{
    // GET /api/v1/favorites.json
    public function index(){
        $user = $this->requirePermission('manage_favorites');
        $cars = (new FavoriteModel())->all($user['id']);
        $this->respond(['data' => array_map([$this, 'summary'], $cars), 'meta' => ['total' => count($cars)]]);
    }

    // POST /api/v1/favorites/{slug}, saving the same car twice does nothing
    public function add($slug){
        $user = $this->requirePermission('manage_favorites');
        $car = $this->findCar($slug);
        (new FavoriteModel())->add($user['id'], $car['id']);
        $this->respond(['data' => ['message' => 'Car added to favorites.']], 201);
    }

    // POST /api/v1/favorites/{slug}/delete
    public function remove($slug){
        $user = $this->requirePermission('manage_favorites');
        $car = $this->findCar($slug);
        (new FavoriteModel())->remove($user['id'], $car['id']);
        $this->respond(['data' => ['message' => 'Car removed from favorites.']]);
    }
}
