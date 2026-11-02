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

    public function register($firstName, $lastName, $email, $password){
    // email must not exist in db 
    if ($this->findByEmail($email)) {
        return false;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT); // hash

    $statement = $this->db->prepare( // prepare statement
        "INSERT INTO Users (role_id, first_name, last_name, email, password_hash)
         VALUES ((SELECT id FROM Roles WHERE name = 'user'), ?, ?, ?, ?)"
    );
    return $statement->execute([$firstName, $lastName, $email, $hash]);
}
}