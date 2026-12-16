<?php
// =====================================
// ADMIN LOGIN
// =====================================
// CORS + session cookie come from db.php (required first, before any
// output). The session cookie set here is what every other admin
// endpoint (and check_session.php) validates.

ob_start();

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

// Last-resort handler: turn a PHP fatal into JSON instead of an HTML
// error page (the frontend would show a raw parse error). Details go
// to the server log only -- never leak file/line to the client.
register_shutdown_function(function () {
    $error = error_get_last();

    if ($error && in_array($error["type"], [
        E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR
    ], true)) {
        if (ob_get_level() > 0) {
            ob_clean();
        }

        error_log(
            "LOGIN PHP FATAL ERROR: " . $error["message"] .
            " in " . $error["file"] . " on line " . $error["line"]
        );

        http_response_code(500);
        header("Content-Type: application/json; charset=UTF-8");

        echo json_encode([
            "success" => false,
            "message" => "Server error. Check the PHP error log."
        ]);
    }
});

require_once __DIR__ . "/db.php";

function loginFail($status, $message) {
    http_response_code($status);
    if (ob_get_level() > 0) {
        ob_clean();
    }
    echo json_encode([
        "success" => false,
        "loggedIn" => false,
        "message" => $message
    ]);
    exit;
}

try {
    if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
        loginFail(405, "Method not allowed");
    }

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new Exception("MySQL connection is not available.");
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        loginFail(400, "Invalid JSON request");
    }

    $email = trim($data["email"] ?? "");
    $password = $data["password"] ?? "";

    if ($email === "" || $password === "") {
        loginFail(400, "Email and password are required");
    }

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

    $stmt->bind_result($id, $name, $adminEmail, $hashedPassword);
    $found = $stmt->fetch();

    if ($found && password_verify($password, $hashedPassword)) {
        // New session id on privilege change; the frontend stores
        // nothing -- this cookie alone authenticates later requests.
        session_regenerate_id(true);

        $_SESSION["admin_id"] = $id;
        $_SESSION["admin_name"] = $name;
        $_SESSION["admin_email"] = $adminEmail;

        $stmt->close();
        $conn->close();

        if (ob_get_level() > 0) {
            ob_clean();
        }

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

    $stmt->close();
    $conn->close();

    loginFail(401, "Invalid email or password");

} catch (Throwable $e) {
    error_log("Login Error: " . $e->getMessage());
    loginFail(500, "Login failed on the server. Check the PHP error log.");
}
