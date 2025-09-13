<?php
/**
 * Database Connection Class
 * Direct MySQL connection without .env file
 */

class Database {
    private $host = 'localhost';
    private $dbname = 'newsportal';
    private $username = 'root';
    private $password = '';  // XAMPP default is empty password
    private $pdo;
    
    public function connect() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4";
            
            $this->pdo = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ]);
            
            return $this->pdo;
            
        } catch(PDOException $e) {
            // Log error for debugging
            error_log("Database Connection Error: " . $e->getMessage());
            die("Connection failed. Please check database configuration.");
        }
    }
    
    /**
     * Get database configuration for display
     */
    public function getConfig() {
        return [
            'host' => $this->host,
            'database' => $this->dbname,
            'username' => $this->username
        ];
    }
}
?>
