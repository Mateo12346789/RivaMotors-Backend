<?php
// Communication and error log for the backoffice. One row per important event:
// logins, failed logins, every change (car, sale, addition, user), denied access and errors.
class AuditLogModel extends Model{
    const LEVELS = ['info', 'warning', 'error'];

    public function __construct(){
        parent::__construct();
        // same definition as migrations/005_audit_log.sql, so the log works even if nobody ran that file
        $this->db->exec("CREATE TABLE IF NOT EXISTS AuditLog (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            level      VARCHAR(10)  NOT NULL,
            user_id    INT          NULL,
            user_email VARCHAR(150) NULL,
            action     VARCHAR(60)  NOT NULL,
            details    TEXT         NULL,
            ip         VARCHAR(45)  NULL,
            method     VARCHAR(10)  NULL,
            path       VARCHAR(255) NULL,
            INDEX idx_auditlog_created (created_at),
            INDEX idx_auditlog_action (action),
            INDEX idx_auditlog_level (level)
        )");
    }

    public function add($level, $action, $details, $userId, $userEmail, $ip, $method, $path){
        $statement = $this->db->prepare(
            "INSERT INTO AuditLog (level, user_id, user_email, action, details, ip, method, path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $statement->execute([$level, $userId, $userEmail, substr($action, 0, 60), $details,
                             substr((string) $ip, 0, 45), substr((string) $method, 0, 10), substr((string) $path, 0, 255)]);
        return $this->db->lastInsertId();
    }

    // newest first; $level and $search are optional filters
    public function latest($level = null, $search = null, $limit = 200){
        $sql = "SELECT * FROM AuditLog WHERE 1 = 1";
        $params = [];
        if ($level) {
            $sql .= " AND level = ?";
            $params[] = $level;
        }
        if ($search) {
            $sql .= " AND (action LIKE ? OR details LIKE ? OR user_email LIKE ?)";
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }
        $statement = $this->db->prepare($sql . " ORDER BY id DESC LIMIT " . (int) $limit);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    // used to block password guessing: failed logins for one email from one IP in the last few minutes
    public function recentFailedLogins($ip, $email, $minutes){
        $statement = $this->db->prepare(
            "SELECT COUNT(*) FROM AuditLog
             WHERE action = 'login.failed' AND ip = ? AND user_email = ? AND created_at > (UTC_TIMESTAMP() - INTERVAL ? MINUTE)"
        );
        $statement->execute([$ip, $email, (int) $minutes]);
        return (int) $statement->fetchColumn();
    }

    public function countByLevel(){
        $rows = $this->db->query(
            "SELECT level, COUNT(*) AS total FROM AuditLog WHERE created_at > (UTC_TIMESTAMP() - INTERVAL 1 DAY) GROUP BY level"
        )->fetchAll();
        $counts = array_fill_keys(self::LEVELS, 0);
        foreach ($rows as $row) {
            $counts[$row['level']] = (int) $row['total'];
        }
        return $counts;
    }
}
