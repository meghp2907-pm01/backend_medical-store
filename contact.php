
<?php

// =====================================
// CORS CONFIGURATION
// =====================================

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight request
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

// Only POST requests allowed
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);

    exit;
}

// =====================================
// DATABASE CONFIGURATION
// =====================================

$host = "localhost";
$dbname = "demo"; // Change if your actual database has another name
$username = "root";
$password = "";

try {

    // =====================================
    // DATABASE CONNECTION
    // =====================================

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    // =====================================
    // READ JSON DATA
    // =====================================

    $rawData = file_get_contents("php://input");
    $data = json_decode($rawData, true);

    if (!is_array($data)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Invalid request data."
        ]);

        exit;
    }

    // =====================================
    // GET FORM VALUES
    // =====================================

    $name = trim($data["name"] ?? "");
    $email = trim($data["email"] ?? "");
    $phone = trim($data["phone"] ?? "");
    $message = trim($data["message"] ?? "");

    // =====================================
    // VALIDATION
    // =====================================

    if (
        $name === "" ||
        $email === "" ||
        $phone === "" ||
        $message === ""
    ) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please fill in all required fields."
        ]);

        exit;
    }

    if (
        strlen($name) > 100 ||
        strlen($email) > 150 ||
        strlen($phone) > 20 ||
        strlen($message) > 5000
    ) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "One or more fields exceed the allowed length."
        ]);

        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please enter a valid email address."
        ]);

        exit;
    }

    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please enter a valid phone number."
        ]);

        exit;
    }

    // =====================================
    // INSERT ENQUIRY INTO DATABASE
    // =====================================

    $sql = "INSERT INTO contact
            (name, email, phone, message)
            VALUES
            (:name, :email, :phone, :message)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":name" => $name,
        ":email" => $email,
        ":phone" => $phone,
        ":message" => $message
    ]);

    // =====================================
    // SUCCESS RESPONSE
    // =====================================

    http_response_code(200);

    echo json_encode([
        "success" => true,
        "message" => "Enquiry saved successfully.",
        "id" => $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {

    // Keep detailed error in server log, not public response
    error_log("Contact Database Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database connection or insert failed. Check the PHP error log."
    ]);

} catch (Throwable $e) {

    error_log("Contact API Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Something went wrong while processing your enquiry."
    ]);
}
