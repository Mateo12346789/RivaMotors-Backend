USE car_dealership;

ALTER TABLE Cars
    ADD COLUMN slug VARCHAR(180) NULL UNIQUE,
    ADD COLUMN variant VARCHAR(100) NULL,
    ADD COLUMN colour VARCHAR(100) NULL,
    ADD COLUMN engine VARCHAR(100) NULL,
    ADD COLUMN drivetrain VARCHAR(100) NULL,
    ADD COLUMN previous_owners INT NULL,
    ADD COLUMN consumption VARCHAR(100) NULL,
    ADD COLUMN equipment JSON NULL,
    ADD COLUMN cutout_url VARCHAR(500) NULL;

-- Stable URLs for existing stock; new cars receive a descriptive slug including their ID.
UPDATE Cars SET slug = CONCAT('car-', id) WHERE slug IS NULL;
