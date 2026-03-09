<?php
/**
 * Database Configuration and Connection Handler
 */

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            // MySQL Configuration for XAMPP
            $host = 'localhost';
            $dbname = 'rhino_portal';
            $username = 'root';
            $password = ''; // Default XAMPP MySQL password is empty
            
            $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
            $this->connection = new PDO($dsn, $username, $password);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Initialize schema if needed
            $this->initializeSchema();
            $this->seedMockData();
            
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage() . "<br><br>Make sure you've created the 'rhino_portal' database in phpMyAdmin and MySQL is running in XAMPP.");
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    private function initializeSchema() {
        // Check if tables exist
        $stmt = $this->connection->query("SHOW TABLES LIKE 'clients'");
        if ($stmt->rowCount() > 0) {
            return; // Tables already exist
        }
        
        // Read and execute schema file
        $schema = file_get_contents(__DIR__ . '/../schema.sql');
        
        // Split by semicolon and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $this->connection->exec($statement);
            }
        }
    }
    
    private function seedMockData() {
        // Check if data already exists
        $stmt = $this->connection->query("SELECT COUNT(*) as count FROM clients");
        $result = $stmt->fetch();
        
        if ($result['count'] == 0) {
            // Insert Masvingo Chicks client
            $this->connection->exec("
                INSERT INTO clients (name, email, credit_balance, created_at) 
                VALUES 
                ('Masvingo Chicks', 'info@masvingochicks.co.zw', 50, DATE_SUB(NOW(), INTERVAL 30 DAY))
            ");
            
            // Insert mock transactions for Masvingo Chicks
            $this->connection->exec("
                INSERT INTO transactions (client_id, type, amount, description, status, created_at) 
                VALUES 
                -- Masvingo Chicks
                (1, 'credit', 50, 'Pack: Pro Pack', 'completed', DATE_SUB(NOW(), INTERVAL 28 DAY)),
                (1, 'debit', 0, 'Initial Setup', 'completed', DATE_SUB(NOW(), INTERVAL 27 DAY))
            ");
        }
    }
}
