USE car_dealership;

-- API login: sha256 hash of the token the user got from POST /api/v1/login or /register
ALTER TABLE Users ADD COLUMN api_token CHAR(64) NULL UNIQUE;

-- equipment list of a car, one row per item (was a JSON column on Cars)
CREATE TABLE IF NOT EXISTS CarEquipment (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT          NOT NULL,
    name   VARCHAR(100) NOT NULL,
    FOREIGN KEY (car_id) REFERENCES Cars(id) ON DELETE CASCADE
);

INSERT INTO CarEquipment (car_id, name)
SELECT Cars.id, items.name
FROM Cars, JSON_TABLE(Cars.equipment, '$[*]' COLUMNS (position FOR ORDINALITY, name VARCHAR(100) PATH '$')) AS items
WHERE Cars.equipment IS NOT NULL
ORDER BY Cars.id, items.position;

ALTER TABLE Cars DROP COLUMN equipment;

-- sale statuses as in the API documentation: a sale is paid by card when it is requested
UPDATE Sales SET status = 'requested' WHERE status = 'pending';
UPDATE Sales SET payment_status = 'pending' WHERE payment_status = 'unpaid';
ALTER TABLE Sales
    ALTER status SET DEFAULT 'requested',
    ALTER payment_status SET DEFAULT 'pending';
