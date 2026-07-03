<?php
require_once __DIR__ . '/../config/database.php';

class Appointment {
    private $conn;
    
    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }
    
    public function getUserAppointments($userId) {
        $stmt = $this->conn->prepare("SELECT a.*, s.name as service_name, s.price FROM appointments a JOIN services s ON a.service_id = s.id WHERE a.customer_id = ? ORDER BY a.appointment_date DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    public function getAll() {
        $stmt = $this->conn->query("SELECT a.*, s.name as service_name, u.full_name as customer_name FROM appointments a JOIN services s ON a.service_id = s.id JOIN users u ON a.customer_id = u.id ORDER BY a.appointment_date DESC");
        return $stmt->fetchAll();
    }
}
?>