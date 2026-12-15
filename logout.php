
<?php

// =====================================
// CORS CONFIGURATION
// =====================================

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight request
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);

    exit;
}

// Start the existing PHP session
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Clear session data
$_SESSION = [];

// Remove the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
$destroyed = session_destroy();

if ($destroyed) {
    echo json_encode([
        "success" => true,
        "message" => "Logout successful."
    ]);
} else {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to destroy the session."
    ]);
}
