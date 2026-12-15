
<?php

// Prevent PHP warnings from appearing inside JSON responses
ini_set("display_errors", "0");
error_reporting(E_ALL);

// CORS
$allowedOrigin = "http://localhost:3000";

if (
    isset($_SERVER["HTTP_ORIGIN"]) &&
    $_SERVER["HTTP_ORIGIN"] === $allowedOrigin
) {
    header("Access-Control-Allow-Origin: " . $allowedOrigin);
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    header("Vary: Origin");
}

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

header("Content-Type: application/json; charset=UTF-8");

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}

// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = ""; // Replace with your actual database name

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

if ($conn->connect_error) {
    error_log("Database connection error: " . $conn->connect_error);

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database connection failed. Check db.php."
    ]);

    exit;
}

$conn->set_charset("utf8mb4");

?>
