-- Communication / error log used by the backoffice (backoffice/logs.php).
-- The backoffice also creates this table by itself the first time it runs,
-- so running this file is optional. It is here so the schema is documented.
USE car_dealership;

CREATE TABLE IF NOT EXISTS AuditLog (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    level      VARCHAR(10)  NOT NULL,              -- info, warning, error
    user_id    INT          NULL,                  -- no foreign key on purpose: logs stay after a user is deleted
    user_email VARCHAR(150) NULL,
    action     VARCHAR(60)  NOT NULL,              -- e.g. login, car.update, sale.complete, access.denied
    details    TEXT         NULL,
    ip         VARCHAR(45)  NULL,
    method     VARCHAR(10)  NULL,
    path       VARCHAR(255) NULL,
    INDEX idx_auditlog_created (created_at),
    INDEX idx_auditlog_action (action),
    INDEX idx_auditlog_level (level)
);
