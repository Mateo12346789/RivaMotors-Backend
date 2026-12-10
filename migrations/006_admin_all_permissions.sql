USE car_dealership;

-- the admin may do anything: give the admin role every permission
INSERT IGNORE INTO RolePermissions (role_id, permission_id)
SELECT Roles.id, Permissions.id
FROM Roles, Permissions
WHERE Roles.name = 'admin';
