<?php

class UserModel extends Model{
    public function login($email,$password){
        $user = $this->findByEmail($email);
        if ($user && password_verify($password,$user['password_hash'])) {
            return $user; // if user exists in db and $password and password_hash are the same, return user
        }
        return false;
    }


    public function findByEmail($email){ // helper for finding the row of a user with the email
        $statement = $this->db->prepare( 
            "SELECT Users.id, Users.first_name, Users.password_hash, Roles.name AS role
             FROM Users
             JOIN Roles ON Roles.id = Users.role_id
             WHERE Users.email = ?"
        );
        $statement->execute([$email]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function register($firstName, $lastName, $email, $password, $role = 'user'){
    // email must not exist in db
    if ($this->findByEmail($email)) {
        return false;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT); // hash

    $statement = $this->db->prepare( // prepare statement
        "INSERT INTO Users (role_id, first_name, last_name, email, password_hash)
         VALUES ((SELECT id FROM Roles WHERE name = ?), ?, ?, ?, ?)"
    );
    return $statement->execute([$role, $firstName, $lastName, $email, $hash]);
}

    public function hasPermission($role, $permission){
        $statement = $this->db->prepare(
            "SELECT 1
             FROM RolePermissions
             JOIN Roles ON Roles.id = RolePermissions.role_id
             JOIN Permissions ON Permissions.id = RolePermissions.permission_id
             WHERE Roles.name = ? AND Permissions.name = ?"
        );
        $statement->execute([$role, $permission]);
        return (bool) $statement->fetch();
    }

    public function all(){ // never select password_hash here, this goes straight to the API
        return $this->db->query(
            "SELECT Users.id, Users.first_name, Users.last_name, Users.email, Users.phone, Users.created_at, Roles.name AS role
             FROM Users
             JOIN Roles ON Roles.id = Users.role_id
             ORDER BY Users.id"
        )->fetchAll();
    }

    public function find($id){
        $statement = $this->db->prepare("SELECT id, first_name, last_name, email FROM Users WHERE id = ?");
        $statement->execute([$id]);
        return $statement->fetch();
    }

    public function changeRole($id, $role){
        $statement = $this->db->prepare("UPDATE Users SET role_id = (SELECT id FROM Roles WHERE name = ?) WHERE id = ?");
        $statement->execute([$role, $id]);
    }

    public function delete($id){
        $statement = $this->db->prepare("DELETE FROM Users WHERE id = ?");
        $statement->execute([$id]);
    }
}