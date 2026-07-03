<?php
require_once __DIR__ . '/env.php';

if (!class_exists('Database')) {
    class Database {
        private $host;
        private $db_name;
        private $username;
        private $password;
        public $conn;

        public function __construct() {
            $this->host = Env::get('DB_HOST', 'localhost');
            $this->db_name = Env::get('DB_NAME', 'elegance_salon');
            $this->username = Env::get('DB_USER', 'root');
            $this->password = Env::get('DB_PASS', '');
        }

        public function getConnection() {
            if ($this->conn instanceof PDO) {
                return $this->conn;
            }

            try {
                $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset=utf8mb4";
                $this->conn = new PDO($dsn, $this->username, $this->password, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            } catch(PDOException $exception) {
                error_log("Connection error: " . $exception->getMessage());
                $this->conn = null;
            }

            return $this->conn;
        }
    }
}

if (!isset($pdo) || !($pdo instanceof PDO)) {
    $pdo = (new Database())->getConnection();
}
?>
