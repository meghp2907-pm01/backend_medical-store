
<?php

<<<<<<< HEAD
require_once "db.php";
=======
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
>>>>>>> 28746b486840f8bfdb3d47dad71be3e4f1502e1a

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "POST method required"
    ]);
    exit;
}

<<<<<<< HEAD
=======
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

>>>>>>> 28746b486840f8bfdb3d47dad71be3e4f1502e1a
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
    echo json_encode([
        "success" => false,
        "message" => "Please enter email and password"
    ]);
    exit;
}

<<<<<<< HEAD
$stmt = $conn->prepare(
    "SELECT id, email, password FROM admins WHERE email = ?"
=======
// =====================================
// FIND ADMIN ACCOUNT
// =====================================

$stmt = $conn->prepare(
    "SELECT id, name, email, password
     FROM admins
     WHERE email = ?
     LIMIT 1"
>>>>>>> 28746b486840f8bfdb3d47dad71be3e4f1502e1a
);

if (!$stmt) {
    error_log("Login query error: " . $conn->error);

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Login query failed"
    ]);
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();

<<<<<<< HEAD
$result = $stmt->get_result();
$admin = $result->fetch_assoc();
=======
$stmt->bind_result(
    $id,
    $name,
    $adminEmail,
    $hashedPassword
);

// =====================================
// VERIFY ADMIN LOGIN
// =====================================
>>>>>>> 28746b486840f8bfdb3d47dad71be3e4f1502e1a

if ($admin && password_verify($password, $admin["password"])) {

    // Regenerate session ID for security
    session_regenerate_id(true);

<<<<<<< HEAD
    $_SESSION["admin_id"] = $admin["id"];
    $_SESSION["admin_email"] = $admin["email"];
=======
    // Save admin details in session
    $_SESSION["admin_id"] = $id;
    $_SESSION["admin_name"] = $name;
>>>>>>> 28746b486840f8bfdb3d47dad71be3e4f1502e1a

    $stmt->close();
    $conn->close();

    echo json_encode([
        "success" => true,
<<<<<<< HEAD
        "message" => "Admin login successful"
=======
        "loggedIn" => true,
        "message" => "Login successful",
        "name" => $name,
        "admin" => [
            "id" => $id,
            "name" => $name,
            "email" => $adminEmail
        ]
>>>>>>> 28746b486840f8bfdb3d47dad71be3e4f1502e1a
    ]);

    exit;

} else {

<<<<<<< HEAD
=======
    $stmt->close();
    $conn->close();

    http_response_code(401);

>>>>>>> 28746b486840f8bfdb3d47dad71be3e4f1502e1a
    echo json_encode([
        "success" => false,
        "loggedIn" => false,
        "message" => "Invalid email or password"
    ]);

<<<<<<< HEAD
=======
    exit;
>>>>>>> 28746b486840f8bfdb3d47dad71be3e4f1502e1a
}

?>
