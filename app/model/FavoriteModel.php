<?php

class FavoriteModel extends Model{
    public function all($userId){
        $statement = $this->db->prepare(
            "SELECT Cars.*, Favorites.created_at AS favorited_at,
                (SELECT image_url FROM CarImages WHERE car_id = Cars.id ORDER BY is_primary DESC, id LIMIT 1) AS primary_image
             FROM Favorites
             JOIN Cars ON Cars.id = Favorites.car_id
             WHERE Favorites.user_id = ?
             ORDER BY Favorites.created_at DESC"
        );
        $statement->execute([$userId]);
        return $statement->fetchAll();
    }

    public function add($userId, $carId){ // IGNORE: adding the same car twice does nothing
        $statement = $this->db->prepare("INSERT IGNORE INTO Favorites (user_id, car_id) VALUES (?, ?)");
        $statement->execute([$userId, $carId]);
    }

    public function remove($userId, $carId){
        $statement = $this->db->prepare("DELETE FROM Favorites WHERE user_id = ? AND car_id = ?");
        $statement->execute([$userId, $carId]);
    }
}
