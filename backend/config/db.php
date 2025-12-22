<?php 
$env = parse_ini_file(__DIR__ . "/../../.env");
class Database {

    private $host = $env['DB_HOST'];
    private $db_name = $env['DB_NAME']; 
    private $username = $env['DB_USER'];    
    private $password = $env['DB_PASS']; 
    private $conn;

    public function connect() {
        $this->conn = null;

        try {
            $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->db_name;
            
            $this->conn = new PDO($dsn, $this->username, $this->password);

            //If Query fails throw an exception
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);

        } catch(PDOException $e) {
            echo 'Connection Error: ' . $e->getMessage();
        }

        return $this->conn;
    }
}
?>