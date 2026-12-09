<?php
// Numbers for the backoffice dashboard. $salesmanId = null means "the whole dealership" (admin),
// otherwise only that salesman's cars and sales are counted.
class StatsModel extends Model{
    public function carsByStatus($salesmanId = null){
        $statement = $this->db->prepare(
            "SELECT status, COUNT(*) AS total FROM Cars" . ($salesmanId ? " WHERE salesman_id = ?" : "") . " GROUP BY status"
        );
        $statement->execute($salesmanId ? [$salesmanId] : []);
        $counts = ['available' => 0, 'reserved' => 0, 'sold' => 0];
        foreach ($statement->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }

    public function salesSummary($salesmanId = null){
        $statement = $this->db->prepare(
            "SELECT status, COUNT(*) AS total, COALESCE(SUM(total_price), 0) AS revenue
             FROM Sales" . ($salesmanId ? " WHERE salesman_id = ?" : "") . " GROUP BY status"
        );
        $statement->execute($salesmanId ? [$salesmanId] : []);
        $summary = [];
        foreach (['pending', 'completed', 'cancelled'] as $status) {
            $summary[$status] = ['total' => 0, 'revenue' => 0.0];
        }
        foreach ($statement->fetchAll() as $row) {
            $summary[$row['status']] = ['total' => (int) $row['total'], 'revenue' => (float) $row['revenue']];
        }
        return $summary;
    }

    // completed sales per salesman, for the admin dashboard
    public function topSalesmen($limit = 5){
        return $this->db->query(
            "SELECT Users.first_name, Users.last_name, COUNT(Sales.id) AS sales, COALESCE(SUM(Sales.total_price), 0) AS revenue
             FROM Sales
             JOIN Users ON Users.id = Sales.salesman_id
             WHERE Sales.status = 'completed'
             GROUP BY Users.id, Users.first_name, Users.last_name
             ORDER BY revenue DESC
             LIMIT " . (int) $limit
        )->fetchAll();
    }
}
