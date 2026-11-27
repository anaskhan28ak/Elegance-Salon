<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON input or standard POST parameters
    $data = json_decode(file_get_contents('php://input'), true);
    $theme = $data['theme'] ?? $_POST['theme'] ?? '';

    if ($theme === 'male' || $theme === 'female') {
        $_SESSION['selected_theme'] = $theme;
        // Save in cookie for 30 days
        setcookie('selected_theme', $theme, time() + (86400 * 30), "/");
        echo json_encode([
            'success' => true,
            'theme' => $theme,
            'message' => 'Theme updated successfully.'
        ]);
    } else {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'error' => 'Invalid theme category. Must be "male" or "female".'
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Use POST.'
    ]);
}
?>
