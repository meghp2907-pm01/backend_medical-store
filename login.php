
<?php

// =====================================
// CORS SETTINGS
// =====================================

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

// =====================================
// HANDLE PREFLIGHT REQUEST
// =====================================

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

// =====================================
// START SESSION
// =====================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================================
// DATABASE CONNECTION
// =====================================

require_once "db.php";

if (!isset($conn) || !$conn) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database connection failed"
    ]);
    exit;
}

// =====================================
// GET LOGIN DATA
// =====================================

$data = json_decode(file_get_contents("php://input"), true);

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

// =====================================
// FIND ADMIN ACCOUNT
// =====================================

$stmt = $conn->prepare(
    "SELECT id, name, email, password
     FROM admins
     WHERE email = ?
     LIMIT 1"
);

if (!$stmt) {
    error_log("Login query error: " . $conn->error);

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database query failed"
    ]);
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();

$stmt->bind_result(
    $id,
    $name,
    $adminEmail,
    $hashedPassword
);

// =====================================
// VERIFY ADMIN LOGIN
// =====================================

if ($stmt->fetch() && password_verify($password, $hashedPassword)) {

    // Regenerate session ID for security
    session_regenerate_id(true);

    // Save admin details in session
    $_SESSION["admin_id"] = $id;
    $_SESSION["admin_name"] = $name;

    $stmt->close();
    $conn->close();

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

} else {

    $stmt->close();
    $conn->close();

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "loggedIn" => false,
        "message" => "Invalid email or password"
    ]);

    exit;
}

?>
