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
        // a failed connection throws, index.php logs it and answers with a 500 error
        $pdo = new PDO($db['dsn'], $db['username'], $db['password']); // make new connction with dsn username and pass
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); // rows as ['brand' => 'BMW'], not also [0 => 'BMW']
        return $pdo;
    }
}