<?php

class AdditionModel extends Model{
    public function all($onlyActive){
        $sql = "SELECT * FROM Additions" . ($onlyActive ? " WHERE is_active = 1" : "") . " ORDER BY name";
        return $this->db->query($sql)->fetchAll();
    }

    public function find($id){
        $statement = $this->db->prepare("SELECT * FROM Additions WHERE id = ?");
        $statement->execute([$id]);
        return $statement->fetch();
    }

    public function create($addition){
        $statement = $this->db->prepare(
            "INSERT INTO Additions (name, description, price, is_active) VALUES (:name, :description, :price, :is_active)"
        );
        $statement->execute($addition);
        return $this->db->lastInsertId();
    }

    public function update($id, $addition){
        $addition['id'] = $id;
        $statement = $this->db->prepare(
            "UPDATE Additions SET name = :name, description = :description, price = :price, is_active = :is_active WHERE id = :id"
        );
        $statement->execute($addition);
    }
}
