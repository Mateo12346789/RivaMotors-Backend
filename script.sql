CREATE DATABASE IF NOT EXISTS car_dealership;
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