<?php
class Model{
       protected $db; // only child classess can use this 

    public function __construct()
    {
        $this->db = $this->connect(); // call on itself with method
    }

    private function connect(){
    $config = parse_ini_file(__DIR__ . '/../config/config.ini', true);
    $db = $config['db'];
        // a failed connection throws, index.php logs it and answers with a 500 error
        $pdo = new PDO(getenv('DB_DSN') ?: $db['dsn'], getenv('DB_USER') !== false ? getenv('DB_USER') : $db['username'],
                       getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : $db['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); // rows as ['brand' => 'BMW'], not also [0 => 'BMW']
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $pdo->exec("SET time_zone = '+00:00'");
        }
        return $pdo;
    }
}
