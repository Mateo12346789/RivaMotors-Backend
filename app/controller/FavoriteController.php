<?php
class FavoriteController extends Controller{
    // GET index.php?route=favorites
    public function index(){
        $this->requirePermission('manage_favorites');
        $this->json((new FavoriteModel())->all($_SESSION['user_id']));
    }

    // POST index.php?route=favorite/add&id=5 (id of the car)
    public function add(){
        $this->requirePermission('manage_favorites');
        if (!(new CarModel())->find($this->id())) {
            $this->error('Car not found', 404);
        }
        (new FavoriteModel())->add($_SESSION['user_id'], $this->id());
        $this->json(['message' => 'Car added to favorites'], 201);
    }

    // POST index.php?route=favorite/remove&id=5 (id of the car)
    public function remove(){
        $this->requirePermission('manage_favorites');
        (new FavoriteModel())->remove($_SESSION['user_id'], $this->id());
        $this->json(['message' => 'Car removed from favorites']);
    }
}
