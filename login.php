
<?php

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

require_once "db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

// Find admin account
$stmt = $conn->prepare(
    "SELECT id, name, email, password FROM admins WHERE email = ? LIMIT 1"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database query failed"
    ]);
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();

$stmt->bind_result($id, $name, $adminEmail, $hashedPassword);

if ($stmt->fetch() && password_verify($password, $hashedPassword)) {

    session_regenerate_id(true);

    $_SESSION["admin_id"] = $id;
    $_SESSION["admin_name"] = $name;

    echo json_encode([
        "success" => true,
        "message" => "Login successful",
        "admin" => [
            "name" => $name,
            "email" => $adminEmail
        ]
    ]);

} else {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Invalid email or password"
    ]);
}

$stmt->close();
$conn->close();

?>
