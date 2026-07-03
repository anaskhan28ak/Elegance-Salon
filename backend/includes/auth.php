<?php
session_start();

class Auth {
    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header('Location: ../frontend/pages/login.php');
            exit();
        }
    }
    
    public static function hasRole($role) {
        if (!self::isLoggedIn()) return false;
        return $_SESSION['user_role'] === $role || $_SESSION['user_role'] === 'admin';
    }
}
?>