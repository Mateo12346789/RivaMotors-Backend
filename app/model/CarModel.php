<?php

class CarModel extends Model{
    // columns a salesman fills in when adding or editing a car
    const FIELDS = ['brand', 'model', 'production_year', 'mileage', 'transmission', 'horsepower', 'is_used',
                    'car_category', 'engine_type', 'number_of_gears', 'price', 'description', 'vin',
                    'variant', 'colour', 'engine', 'drivetrain', 'previous_owners', 'consumption', 'equipment', 'cutout_url'];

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
        $car = array_replace(array_fill_keys(self::FIELDS, null), $car);
        $car['salesman_id'] = $salesmanId;
        $columns = array_merge(self::FIELDS, ['salesman_id']);
        $statement = $this->db->prepare('INSERT INTO Cars (' . implode(', ', $columns) . ') VALUES (:' . implode(', :', $columns) . ')');
        $statement->execute($car);
        $id = $this->db->lastInsertId();
        $name = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $car['brand'] . '-' . $car['model'] . '-' . $car['production_year']);
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') . '-' . $id;
        $this->db->prepare('UPDATE Cars SET slug = ? WHERE id = ?')->execute([$slug, $id]);
        return $id;
    }

    public function update($id, $car){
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
            'brand' => 'LOWER(brand) = LOWER(?)', 'body' => "CASE WHEN car_category = 'sedan' THEN 'saloon' ELSE car_category END = ?",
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
}
