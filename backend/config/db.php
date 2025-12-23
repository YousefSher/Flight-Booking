<?php 
$envPath = __DIR__ . "/../../.env"; 
$env = parse_ini_file($envPath);
class Database {

    private $host;
    private $db_name;
    private $username;
    private $password;
    private $conn;

    public function __construct() {
        global $env;
        $this->host = $env['DB_HOST'];
        $this->db_name = $env['DB_NAME']; 
        $this->username = $env['DB_USER'];    
        $this->password = $env['DB_PASS']; 
    }

    public function connect() {
        $this->conn = null;

        try {
            $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->db_name;
            
            $this->conn = new PDO($dsn, $this->username, $this->password);

            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            echo 'Connection Error: ' . $e->getMessage();
        }
        
        return $this->conn;
    }
}
?>