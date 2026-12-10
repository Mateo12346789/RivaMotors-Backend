<?php

class CarModel extends Model{
    // columns a salesman fills in when adding or editing a car
    const FIELDS = ['brand', 'model', 'production_year', 'mileage', 'transmission', 'horsepower', 'is_used',
                    'car_category', 'engine_type', 'number_of_gears', 'price', 'description', 'vin',
                    'variant', 'colour', 'engine', 'drivetrain', 'previous_owners', 'consumption', 'cutout_url'];

    // the only values these columns may have, from the API documentation
    const BODIES = ['suv', 'estate', 'hatchback', 'saloon'];
    const FUELS = ['petrol', 'diesel', 'hybrid', 'electric'];
    const GEARBOXES = ['automatic', 'manual'];

    public function find($id){
        $statement = $this->db->prepare('SELECT Cars.*,
            (SELECT image_url FROM CarImages WHERE car_id = Cars.id ORDER BY is_primary DESC, id LIMIT 1) AS primary_image
            FROM Cars WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch();
    }

    // $car['equipment'] (optional) is a list of names saved in CarEquipment
    public function create($car, $salesmanId){
        $equipment = $car['equipment'] ?? null;
        unset($car['equipment']);
        $car = array_replace(array_fill_keys(self::FIELDS, null), $car);
        $car['salesman_id'] = $salesmanId;
        $columns = array_merge(self::FIELDS, ['salesman_id']);
        $statement = $this->db->prepare('INSERT INTO Cars (' . implode(', ', $columns) . ') VALUES (:' . implode(', :', $columns) . ')');
        $statement->execute($car);
        $id = $this->db->lastInsertId();
        $name = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $car['brand'] . '-' . $car['model'] . '-' . $car['production_year']);
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') . '-' . $id;
        $this->db->prepare('UPDATE Cars SET slug = ? WHERE id = ?')->execute([$slug, $id]);
        if ($equipment !== null) {
            $this->setEquipment($id, $equipment);
        }
        return $id;
    }

    public function update($id, $car){
        if (isset($car['equipment'])) {
            $this->setEquipment($id, $car['equipment']);
        }
        unset($car['equipment']);
        $car['id'] = $id;
        $columns = array_map(function ($field) { return "$field = :$field"; }, self::FIELDS);
        $statement = $this->db->prepare('UPDATE Cars SET ' . implode(', ', $columns) . ' WHERE id = :id');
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
             ORDER BY Additions.id"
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

    public function equipment($carId){
        $statement = $this->db->prepare("SELECT name FROM CarEquipment WHERE car_id = ? ORDER BY id");
        $statement->execute([$carId]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    public function setEquipment($carId, $names){
        $this->db->beginTransaction();
        $this->db->prepare("DELETE FROM CarEquipment WHERE car_id = ?")->execute([$carId]);
        $statement = $this->db->prepare("INSERT INTO CarEquipment (car_id, name) VALUES (?, ?)");
        foreach ($names as $name) {
            $statement->execute([$carId, $name]);
        }
        $this->db->commit();
    }

    public function findBySlug($slug){
        $statement = $this->db->prepare('SELECT Cars.*,
            (SELECT image_url FROM CarImages WHERE car_id = Cars.id ORDER BY is_primary DESC, id LIMIT 1) AS primary_image
            FROM Cars WHERE slug = ?');
        $statement->execute([$slug]);
        return $statement->fetch();
    }

    public function publicStock($filters, $sort, $status){
        $sql = 'SELECT Cars.*,
                (SELECT image_url FROM CarImages WHERE car_id = Cars.id ORDER BY is_primary DESC, id LIMIT 1) AS primary_image
                FROM Cars WHERE 1 = 1';
        $params = [];
        if ($status === 'for_sale') {
            $sql .= " AND status IN ('available', 'reserved')";
        } elseif ($status !== 'all') {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }
        $conditions = [
            'brand' => 'LOWER(brand) = LOWER(?)', 'body' => 'car_category = ?',
            'gearbox' => 'transmission = ?', 'condition' => 'is_used = ?',
            'min_price' => 'ROUND(price) >= ?', 'max_price' => 'ROUND(price) <= ?', 'max_mileage' => 'mileage <= ?',
            'year_from' => 'production_year >= ?',
        ];
        foreach ($conditions as $key => $condition) {
            if (isset($filters[$key])) {
                $sql .= ' AND ' . $condition;
                $params[] = $key === 'condition' ? ($filters[$key] === 'used' ? 1 : 0) : $filters[$key];
            }
        }
        if (isset($filters['fuel'])) {
            $fuels = explode(',', $filters['fuel']);
            $sql .= ' AND engine_type IN (' . implode(',', array_fill(0, count($fuels), '?')) . ')';
            $params = array_merge($params, $fuels);
        }
        $orders = ['newest' => 'created_at DESC', 'price_asc' => 'price ASC', 'price_desc' => 'price DESC',
                   'mileage_asc' => 'mileage ASC', 'year_desc' => 'production_year DESC'];
        $statement = $this->db->prepare($sql . ' ORDER BY ' . $orders[$sort] . ', id DESC');
        foreach ($params as $index => $value) {
            $statement->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->execute();
        return $statement->fetchAll();
    }

    // how many cars for sale have each value, like ['diesel' => 4, 'petrol' => 4]
    // $column comes from our own code (CarController::filters()), never from the URL
    public function countForSale($column){
        return $this->db->query(
            "SELECT $column, COUNT(*) FROM Cars WHERE status IN ('available', 'reserved') GROUP BY $column"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // number of cars for sale and their lowest and highest price and year
    public function forSaleStats(){
        return $this->db->query(
            "SELECT COUNT(*) AS cars, MIN(price) AS min_price, MAX(price) AS max_price,
                    MIN(production_year) AS min_year, MAX(production_year) AS max_year
             FROM Cars
             WHERE status IN ('available', 'reserved')"
        )->fetch();
    }
}
