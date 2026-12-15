
<?php

ob_start();

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

// Report fatal PHP errors as JSON
register_shutdown_function(function () {

    $error = error_get_last();

    if ($error && in_array($error["type"], [
        E_ERROR,
        E_PARSE,
        E_CORE_ERROR,
        E_COMPILE_ERROR
    ])) {

        ob_clean();

        error_log(
            "LOGIN PHP FATAL ERROR: " .
            $error["message"] .
            " in " . $error["file"] .
            " on line " . $error["line"]
        );

        http_response_code(500);
        header("Content-Type: application/json; charset=UTF-8");

        echo json_encode([
            "success" => false,
            "message" => "PHP fatal error",
            "debug" => $error["message"],
            "file" => basename($error["file"]),
            "line" => $error["line"]
        ]);
    }
});

// CORS
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Method not allowed"
    ]);

    exit;
}

// Database file also starts the PHP session
require_once __DIR__ . "/db.php";

// Check database
if (!isset($conn) || !($conn instanceof mysqli)) {
    throw new Exception("MySQL connection is not available.");
}

// Read React JSON data
$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON request"
    ]);

    exit;
}

$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";

if ($email === "" || $password === "") {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Email and password are required"
    ]);

    exit;
}

// Find admin
$stmt = $conn->prepare(
    "SELECT id, name, email, password
     FROM admins
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {
    throw new Exception("Admin query failed: " . $conn->error);
}

$stmt->bind_param("s", $email);

if (!$stmt->execute()) {
    throw new Exception("Query execution failed: " . $stmt->error);
}

$stmt->bind_result(
    $id,
    $name,
    $adminEmail,
    $hashedPassword
);

if ($stmt->fetch() && password_verify($password, $hashedPassword)) {

    session_regenerate_id(true);

    $_SESSION["admin_id"] = $id;
    $_SESSION["admin_name"] = $name;

    $stmt->close();
    $conn->close();

    ob_clean();

    echo json_encode([
        "success" => true,
        "loggedIn" => true,
        "message" => "Login successful",
        "name" => $name,
        "admin" => [
            "id" => $id,
            "name" => $name,
            "email" => $adminEmail
        ]
    ]);

    exit;
}

// Invalid credentials
$stmt->close();
$conn->close();

http_response_code(401);

ob_clean();

echo json_encode([
    "success" => false,
    "loggedIn" => false,
    "message" => "Invalid email or password"
]);

exit;

?>
