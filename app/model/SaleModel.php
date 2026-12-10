<?php

class SaleModel extends Model{
    const SELECT = "SELECT Sales.*, Cars.brand, Cars.model,
                        Users.first_name AS buyer_first_name, Users.last_name AS buyer_last_name, Users.email AS buyer_email, Users.phone AS buyer_phone
                    FROM Sales
                    JOIN Cars ON Cars.id = Sales.car_id
                    JOIN Users ON Users.id = Sales.buyer_id";

    // $column is 'buyer_id' or 'salesman_id' (set by the controller, never by the user), or null for all sales
    public function all($column = null, $userId = null){
        $sql = self::SELECT . ($column ? " WHERE Sales.$column = ?" : "") . " ORDER BY Sales.requested_at DESC";
        $statement = $this->db->prepare($sql);
        $statement->execute($column ? [$userId] : []);
        return $statement->fetchAll();
    }

    public function find($id){
        $statement = $this->db->prepare(self::SELECT . " WHERE Sales.id = ?");
        $statement->execute([$id]);
        return $statement->fetch();
    }

    public function additions($saleId){
        $statement = $this->db->prepare(
            "SELECT Additions.id, Additions.name, SaleAdditions.price_at_purchase
             FROM SaleAdditions
             JOIN Additions ON Additions.id = SaleAdditions.addition_id
             WHERE SaleAdditions.sale_id = ?"
        );
        $statement->execute([$saleId]);
        return $statement->fetchAll();
    }

    // the buyer already paid by card (simulated), so the sale starts as requested and paid
    // returns the new sale id, or false if someone else reserved the car first
    public function create($car, $buyerId, $additions, $paymentReference){
        // prices are copied into the sale so later price changes don't change old sales
        $total = round($car['price'] + array_sum(array_column($additions, 'price')), 2);

        // if anything fails before commit(), MySQL throws the whole transaction away
        $this->db->beginTransaction();

        // reserve the car, the WHERE makes sure two buyers can't both get it
        $statement = $this->db->prepare("UPDATE Cars SET status = 'reserved' WHERE id = ? AND status = 'available'");
        $statement->execute([$car['id']]);
        if ($statement->rowCount() === 0) {
            $this->db->rollBack();
            return false;
        }

        $statement = $this->db->prepare(
            "INSERT INTO Sales (car_id, buyer_id, salesman_id, status, payment_status, payment_reference, base_car_price, total_price)
             VALUES (?, ?, ?, 'requested', 'paid', ?, ?, ?)"
        );
        $statement->execute([$car['id'], $buyerId, $car['salesman_id'], $paymentReference, $car['price'], $total]);
        $saleId = $this->db->lastInsertId();

        $statement = $this->db->prepare("INSERT INTO SaleAdditions (sale_id, addition_id, price_at_purchase) VALUES (?, ?, ?)");
        foreach ($additions as $addition) {
            $statement->execute([$saleId, $addition['id'], $addition['price']]);
        }

        $this->db->commit();
        return $saleId;
    }

    public function complete($sale){
        $this->db->beginTransaction();
        $this->db->prepare("UPDATE Sales SET status = 'completed', completed_at = NOW() WHERE id = ?")->execute([$sale['id']]);
        $this->db->prepare("UPDATE Cars SET status = 'sold' WHERE id = ?")->execute([$sale['car_id']]);
        $this->db->commit();
    }

    public function cancel($sale){
        $this->db->beginTransaction();
        $this->db->prepare("UPDATE Sales SET status = 'cancelled' WHERE id = ?")->execute([$sale['id']]);
        $this->db->prepare("UPDATE Cars SET status = 'available' WHERE id = ?")->execute([$sale['car_id']]);
        $this->db->commit();
    }
}
