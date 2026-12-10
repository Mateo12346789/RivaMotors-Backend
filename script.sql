CREATE DATABASE IF NOT EXISTS car_dealership CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE car_dealership;

CREATE TABLE IF NOT EXISTS Roles (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS Users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    role_id       INT NOT NULL,
    first_name    VARCHAR(50)  NOT NULL,
    last_name     VARCHAR(50)  NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone         VARCHAR(30),
    api_token     CHAR(64) UNIQUE, -- sha256 hash of the API login token
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES Roles(id)
);

INSERT IGNORE INTO Roles (name) VALUES ('admin'), ('salesman'), ('user'), ('guest');
INSERT INTO Users (role_id, first_name, last_name, email, password_hash) VALUES
((SELECT id FROM Roles WHERE name = 'admin'),    'Admin',    'Admin',    'admin@admin.com',       '$2y$10$kIoF3O3nCcgFafY58M5oEeFSzVWgvDiPjtJlqfIVR7b.8iMpptazO'),
((SELECT id FROM Roles WHERE name = 'salesman'), 'Salesman', 'Salesman', 'salesman@salesman.com', '$2y$10$kIoF3O3nCcgFafY58M5oEeFSzVWgvDiPjtJlqfIVR7b.8iMpptazO');
INSERT INTO Users (role_id, first_name, last_name, email, password_hash)
SELECT Roles.id, 'Guest', 'Guest', 'guest@guest.com', '$2y$10$kIoF3O3nCcgFafY58M5oEeFSzVWgvDiPjtJlqfIVR7b.8iMpptazO'
FROM Roles
WHERE Roles.name = 'guest'
AND NOT EXISTS (SELECT 1 FROM Users WHERE email = 'guest@guest.com');

CREATE TABLE IF NOT EXISTS Permissions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS RolePermissions (
    role_id       INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES Roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES Permissions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Cars (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    slug            VARCHAR(180) UNIQUE,
    brand           VARCHAR(50)    NOT NULL,
    model           VARCHAR(50)    NOT NULL,
    production_year INT            NOT NULL,
    mileage         INT            NOT NULL,
    transmission    VARCHAR(30)    NOT NULL,
    horsepower      INT,
    is_used         BOOLEAN        NOT NULL,
    car_category    VARCHAR(50)    NOT NULL,
    engine_type     VARCHAR(50)    NOT NULL,
    number_of_gears INT,
    price           DECIMAL(12,2)  NOT NULL,
    description     TEXT           NOT NULL,
    vin             VARCHAR(17) UNIQUE,
    variant         VARCHAR(100),
    colour          VARCHAR(100),
    engine          VARCHAR(100),
    drivetrain      VARCHAR(100),
    previous_owners INT,
    consumption     VARCHAR(100),
    cutout_url      VARCHAR(500),
    status          VARCHAR(30)    NOT NULL DEFAULT 'available', -- available, reserved, sold
    salesman_id     INT,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (salesman_id) REFERENCES Users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS CarImages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    car_id     INT          NOT NULL,
    image_url  VARCHAR(500) NOT NULL,
    is_primary BOOLEAN      NOT NULL DEFAULT FALSE,
    FOREIGN KEY (car_id) REFERENCES Cars(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS CarEquipment (
    id     INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT          NOT NULL,
    name   VARCHAR(100) NOT NULL,
    FOREIGN KEY (car_id) REFERENCES Cars(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Additions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL,
    is_active   BOOLEAN       NOT NULL DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS CarAdditions (
    car_id      INT NOT NULL,
    addition_id INT NOT NULL,
    PRIMARY KEY (car_id, addition_id),
    FOREIGN KEY (car_id) REFERENCES Cars(id) ON DELETE CASCADE,
    FOREIGN KEY (addition_id) REFERENCES Additions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Favorites (
    user_id    INT NOT NULL,
    car_id     INT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, car_id),
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE,
    FOREIGN KEY (car_id) REFERENCES Cars(id) ON DELETE CASCADE
);

-- cars and buyers with sales can't be deleted, so sales history stays complete
CREATE TABLE IF NOT EXISTS Sales (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    car_id            INT           NOT NULL,
    buyer_id          INT           NOT NULL,
    salesman_id       INT,
    status            VARCHAR(30)   NOT NULL DEFAULT 'requested', -- requested, completed, cancelled
    payment_status    VARCHAR(30)   NOT NULL DEFAULT 'pending',   -- pending, paid, failed
    requested_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at      TIMESTAMP NULL DEFAULT NULL,
    base_car_price    DECIMAL(12,2) NOT NULL,
    total_price       DECIMAL(12,2) NOT NULL,
    payment_reference VARCHAR(100),
    FOREIGN KEY (car_id) REFERENCES Cars(id),
    FOREIGN KEY (buyer_id) REFERENCES Users(id),
    FOREIGN KEY (salesman_id) REFERENCES Users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS SaleAdditions (
    sale_id           INT           NOT NULL,
    addition_id       INT           NOT NULL,
    price_at_purchase DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (sale_id, addition_id),
    FOREIGN KEY (sale_id) REFERENCES Sales(id) ON DELETE CASCADE,
    FOREIGN KEY (addition_id) REFERENCES Additions(id)
);

INSERT IGNORE INTO Permissions (name, description) VALUES
('view_cars',        'Browse cars and their details'),
('manage_favorites', 'Save cars to favorites'),
('buy_cars',         'Buy a car'),
('manage_cars',      'Add and edit own cars and handle their sales'),
('manage_all_cars',  'Manage every car and sale, not only own'),
('manage_additions', 'Manage the additions catalog'),
('manage_users',     'Manage user accounts and roles');

INSERT IGNORE INTO RolePermissions (role_id, permission_id)
SELECT Roles.id, Permissions.id
FROM Roles
JOIN Permissions ON
       (Roles.name = 'guest'    AND Permissions.name IN ('view_cars'))
    OR (Roles.name = 'user'     AND Permissions.name IN ('view_cars', 'manage_favorites', 'buy_cars'))
    OR (Roles.name = 'salesman' AND Permissions.name IN ('view_cars', 'manage_cars'))
    OR (Roles.name = 'admin'); -- the admin may do anything: every permission
