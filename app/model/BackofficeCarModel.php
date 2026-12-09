<?php
// A few extra car queries the backoffice needs. It extends CarModel, so CarModel itself stays unchanged.
class BackofficeCarModel extends CarModel{
    // ids of ALL additions linked to a car, also inactive ones (CarModel::additions() only returns active ones)
    public function linkedAdditionIds($carId){
        $statement = $this->db->prepare("SELECT addition_id FROM CarAdditions WHERE car_id = ?");
        $statement->execute([$carId]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function setPrimaryImage($carId, $imageId){
        $this->db->beginTransaction();
        $this->db->prepare("UPDATE CarImages SET is_primary = 0 WHERE car_id = ?")->execute([$carId]);
        $this->db->prepare("UPDATE CarImages SET is_primary = 1 WHERE car_id = ? AND id = ?")->execute([$carId, $imageId]);
        $this->db->commit();
    }

    // after deleting the primary image, the oldest remaining image becomes primary
    public function ensurePrimaryImage($carId){
        $statement = $this->db->prepare("SELECT COUNT(*) FROM CarImages WHERE car_id = ? AND is_primary = 1");
        $statement->execute([$carId]);
        if ((int) $statement->fetchColumn() === 0) {
            $this->db->prepare("UPDATE CarImages SET is_primary = 1 WHERE car_id = ? ORDER BY id LIMIT 1")->execute([$carId]);
        }
    }
}
