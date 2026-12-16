<?php
// =====================================
// ADMIN LOGOUT (POST only, no DB needed)
// =====================================

$requireDb = false;
require_once __DIR__ . "/db.php";

if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "message" => "Only POST requests are allowed."
    ]);
    exit;
}

try {
    $sessionName = session_name();

    $_SESSION = [];

    if (!session_destroy()) {
        throw new Exception("PHP session could not be destroyed.");
    }

    // Expire the cookie with the same params db.php set it with
    // (path=/, SameSite=Lax), otherwise the browser keeps sending it.
    if (isset($_COOKIE[$sessionName])) {
        $params = session_get_cookie_params();

        setcookie(
            $sessionName,
            "",
            [
                "expires" => time() - 3600,
                "path" => $params["path"] ?: "/",
                "domain" => $params["domain"] ?? "",
                "secure" => $params["secure"] ?? false,
                "httponly" => $params["httponly"] ?? true,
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
        "message" => "Logout failed. Please try again."
    ]);
}
