USE car_dealership;
INSERT IGNORE INTO Roles (name) VALUES ('guest');

INSERT INTO Users (role_id, first_name, last_name, email, password_hash)
SELECT Roles.id, 'Guest', 'Guest', 'guest@guest.com', '$2y$10$kIoF3O3nCcgFafY58M5oEeFSzVWgvDiPjtJlqfIVR7b.8iMpptazO'
FROM Roles
WHERE Roles.name = 'guest'
AND NOT EXISTS (SELECT 1 FROM Users WHERE email = 'guest@guest.com');