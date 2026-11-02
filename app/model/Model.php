<?php
class Model{
       protected $db; // only child classess can use this 

    public function __construct()
    {
        $this->db = $this->connect(); // call on itself with method
    }

    private function connect(){
    $config = parse_ini_file('app/config/config.ini', true);        
    $db = $config['db'];
        try {
            $pdo = new PDO($db['dsn'], $db['username'], $db['password']); // make new connction with dsn username and pass
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $pdo;
        } catch (PDOException $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }
}