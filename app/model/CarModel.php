<?php

class CarModel extends Model{
    // columns a salesman fills in when adding or editing a car
    const FIELDS = ['brand', 'model', 'production_year', 'mileage', 'transmission', 'horsepower', 'is_used',
                    'car_category', 'engine_type', 'number_of_gears', 'price', 'description', 'vin'];

    // filter name from the URL => SQL condition, e.g. ?route=cars&brand=BMW&max_price=30000
    const FILTERS = [
        'brand'        => 'brand = ?',
        'model'        => 'model = ?',
        'transmission' => 'transmission = ?',
        'car_category' => 'car_category = ?',
        'engine_type'  => 'engine_type = ?',
        'is_used'      => 'is_used = ?',
        'status'       => 'status = ?',
        'salesman_id'  => 'salesman_id = ?',
        'min_price'    => 'price >= ?',
        'max_price'    => 'price <= ?',
        'min_year'     => 'production_year >= ?',
        'max_year'     => 'production_year <= ?',
        'max_mileage'  => 'mileage <= ?',
    ];

    public function all($filters){
        // primary_image = the primary image, or the first one if none is marked primary
        $sql = "SELECT Cars.*,
                    (SELECT image_url FROM CarImages WHERE car_id = Cars.id ORDER BY is_primary DESC, id LIMIT 1) AS primary_image
                FROM Cars
                WHERE 1 = 1";
        $params = [];
        foreach (self::FILTERS as $name => $condition) {
            if (isset($filters[$name]) && $filters[$name] !== '') {
                $sql .= " AND $condition";
                $params[] = $filters[$name];
            }
        }
        $statement = $this->db->prepare($sql . " ORDER BY created_at DESC");
        $statement->execute($params);
        return $statement->fetchAll();
    }

    public function find($id){
        $statement = $this->db->prepare("SELECT * FROM Cars WHERE id = ?");
        $statement->execute([$id]);
        return $statement->fetch();
    }

    public function create($car, $salesmanId){
        $car['salesman_id'] = $salesmanId;
        $statement = $this->db->prepare(
            "INSERT INTO Cars (brand, model, production_year, mileage, transmission, horsepower, is_used,
                               car_category, engine_type, number_of_gears, price, description, vin, salesman_id)
             VALUES (:brand, :model, :production_year, :mileage, :transmission, :horsepower, :is_used,
                     :car_category, :engine_type, :number_of_gears, :price, :description, :vin, :salesman_id)"
        );
        $statement->execute($car);
        return $this->db->lastInsertId();
    }

    public function update($id, $car){
        $car['id'] = $id;
        $statement = $this->db->prepare(
            "UPDATE Cars SET brand = :brand, model = :model, production_year = :production_year, mileage = :mileage,
                             transmission = :transmission, horsepower = :horsepower, is_used = :is_used,
                             car_category = :car_category, engine_type = :engine_type, number_of_gears = :number_of_gears,
                             price = :price, description = :description, vin = :vin
             WHERE id = :id"
        );
        $statement->execute($car);
    }

    public function delete($id){
        $statement = $this->db->prepare("DELETE FROM Cars WHERE id = ?");
        $statement->execute([$id]);
    }

    public function images($carId){
        $statement = $this->db->prepare("SELECT id, image_url, is_primary FROM CarImages WHERE car_id = ? ORDER BY is_primary DESC, id");
        $statement->execute([$carId]);
        return $statement->fetchAll();
    }

    public function findImage($id){
        $statement = $this->db->prepare("SELECT * FROM CarImages WHERE id = ?");
        $statement->execute([$id]);
        return $statement->fetch();
    }

    public function addImage($carId, $imageUrl, $isPrimary){
        if ($isPrimary) { // only one primary image per car
            $this->db->prepare("UPDATE CarImages SET is_primary = 0 WHERE car_id = ?")->execute([$carId]);
        }
        $statement = $this->db->prepare("INSERT INTO CarImages (car_id, image_url, is_primary) VALUES (?, ?, ?)");
        $statement->execute([$carId, $imageUrl, $isPrimary ? 1 : 0]);
        return $this->db->lastInsertId();
    }

    public function deleteImage($id){
        $statement = $this->db->prepare("DELETE FROM CarImages WHERE id = ?");
        $statement->execute([$id]);
    }

    public function additions($carId){ // only active additions can be picked by buyers
        $statement = $this->db->prepare(
            "SELECT Additions.*
             FROM CarAdditions
             JOIN Additions ON Additions.id = CarAdditions.addition_id
             WHERE CarAdditions.car_id = ? AND Additions.is_active = 1
             ORDER BY Additions.name"
        );
        $statement->execute([$carId]);
        return $statement->fetchAll();
    }

    public function setAdditions($carId, $additionIds){
        // if anything fails before commit(), MySQL throws the whole transaction away
        $this->db->beginTransaction();
        $this->db->prepare("DELETE FROM CarAdditions WHERE car_id = ?")->execute([$carId]);
        // ids that don't exist in Additions are skipped by the SELECT
        $statement = $this->db->prepare("INSERT IGNORE INTO CarAdditions (car_id, addition_id) SELECT ?, id FROM Additions WHERE id = ?");
        foreach ($additionIds as $additionId) {
            $statement->execute([$carId, $additionId]);
        }
        $this->db->commit();
    }
}
