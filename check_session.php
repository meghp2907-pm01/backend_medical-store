
<?php

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

session_start();

if (isset($_SESSION['admin_id'])) {
    echo json_encode([
        "loggedIn" => true,
        "admin" => $_SESSION['admin_id']
    ]);
} else {
    echo json_encode([
        "loggedIn" => false,
        "message" => "Not logged in"
    ]);
}
?>
