<?php
session_start();

require_once __DIR__ . '/../config/database.php';

$pdo = (new Database())->getConnection();

if (!$pdo) {
    $_SESSION['error'] = 'Database connection failed. Please try again later.';
    header('Location: ' . auth_page_url('login.php'));
    exit();
}

function auth_page_url(string $page): string
{
    $appRoot = dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])));
    return rtrim($appRoot, '/') . '/frontend/pages/' . ltrim($page, '/');
}

function auth_admin_url(): string
{
    $appRoot = dirname(dirname(dirname($_SERVER['SCRIPT_NAME'])));
    return rtrim($appRoot, '/') . '/frontend/admin/index.php';
}

try {
    $action = $_GET['action'] ?? '';

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $_SESSION['error'] = 'Email and password are required.';
            header('Location: ' . auth_page_url('login.php'));
            exit();
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $needsRehash = false;
        $passwordValid = false;

        if ($user) {
            if (password_verify($password, $user['password'])) {
                $passwordValid = true;
                if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                    $needsRehash = true;
                }
            } elseif (strlen($user['password']) < 60 && hash_equals($user['password'], $password)) {
                // Plain-text password saved manually in phpMyAdmin
                $passwordValid = true;
                $needsRehash = true;
            }
        }

        if (!$user || !$passwordValid) {
            $_SESSION['error'] = 'Invalid email or password.';
            header('Location: ' . auth_page_url('login.php'));
            exit();
        }

        if ($needsRehash) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$newHash, $user['id']]);
        }

        if (isset($user['is_active']) && (int) $user['is_active'] !== 1) {
            $_SESSION['error'] = 'Your account is disabled. Contact support.';
            header('Location: ' . auth_page_url('login.php'));
            exit();
        }

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['user_role'] = $user['role'] ?? 'user';

        if ($_SESSION['user_role'] === 'admin') {
            header('Location: ' . auth_admin_url());
        } else {
            header('Location: ' . auth_page_url('index.php'));
        }
        exit();
    }

    if ($action === 'signup') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $rawPassword = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $gender = $_POST['gender'] ?? 'female';

        if ($name === '' || $email === '') {
            $_SESSION['error'] = 'Name and email are required.';
            header('Location: ' . auth_page_url('signup.php'));
            exit();
        }

        if ($rawPassword === '' || strlen($rawPassword) < 6) {
            $_SESSION['error'] = 'Password must be at least 6 characters.';
            header('Location: ' . auth_page_url('signup.php'));
            exit();
        }

        if ($confirmPassword !== '' && $rawPassword !== $confirmPassword) {
            $_SESSION['error'] = 'Passwords do not match.';
            header('Location: ' . auth_page_url('signup.php'));
            exit();
        }

        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);

        if ($check->fetch()) {
            $_SESSION['error'] = 'Email already exists.';
            header('Location: ' . auth_page_url('signup.php'));
            exit();
        }

        $password = password_hash($rawPassword, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            'INSERT INTO users (full_name, email, password, phone, gender) VALUES (?, ?, ?, ?, ?)'
        );

        if ($stmt->execute([$name, $email, $password, $phone, $gender])) {
            $_SESSION['success'] = 'Account created successfully. Please login.';
            header('Location: ' . auth_page_url('login.php'));
            exit();
        }

        $_SESSION['error'] = 'Signup failed. Please try again.';
        header('Location: ' . auth_page_url('signup.php'));
        exit();
    }

    http_response_code(400);
    echo 'Invalid action.';
} catch (Exception $e) {
    error_log('Auth error: ' . $e->getMessage());
    $_SESSION['error'] = 'Something went wrong. Please try again.';
    header('Location: ' . auth_page_url('login.php'));
    exit();
}
