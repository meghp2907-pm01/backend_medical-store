
<?php

// =====================================
// CORS CONFIGURATION
// =====================================

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

// =====================================
// PREFLIGHT REQUEST
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

// =====================================
// POST REQUEST ONLY
// =====================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);

    exit;
}

// =====================================
// START SESSION
// =====================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

try {

    // Save session name before destroying it
    $sessionName = session_name();

    // Clear session variables
    $_SESSION = [];

    // Destroy the session
    if (!session_destroy()) {
        throw new Exception("PHP session could not be destroyed.");
    }

    // Delete session cookie
    if (isset($_COOKIE[$sessionName])) {

        $params = session_get_cookie_params();

        setcookie(
            $sessionName,
            "",
            [
                "expires" => time() - 3600,
                "path" => $params["path"],
                "domain" => $params["domain"],
                "secure" => $params["secure"],
                "httponly" => $params["httponly"],
                "samesite" => $params["samesite"] ?? "Lax"
            ]
        );
    }

    echo json_encode([
        "success" => true,
        "message" => "Logout successful."
    ]);

} catch (Throwable $e) {

    error_log("Logout Error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Logout error: " . $e->getMessage()
    ]);
}
