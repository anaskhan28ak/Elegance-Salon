<?php
require_once __DIR__ . '/../config/database.php';

class Service {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function getAll() {
        return $this->conn->query("SELECT * FROM services WHERE is_active = 1")->fetchAll();
    }
    
    public function create($data) {
        $stmt = $this->conn->prepare("
            INSERT INTO services
            (name, description, price, duration, category, gender_category, staff_role, products_used, benefits, image)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([
            $data['name'],
            $data['description'],
            $data['price'],
            $data['duration'],
            $data['category'],
            $data['gender_category'],
            $data['staff_role'] ?? '',
            $data['products_used'] ?? '',
            $data['benefits'] ?? '',
            $data['image'] ?? ''
        ]);
    }
    
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM services WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>
