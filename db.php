<?php
// =====================================
// SHARED BOOTSTRAP: CORS + SESSION + DB
// =====================================
// Included by every endpoint. Set $requireDb = false before requiring
// this file for endpoints that only need CORS + session (check_session,
// logout) so they still work when MySQL is briefly down.

ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

// -------------------------------------
// CORS
// -------------------------------------
// Reflect the request Origin only when it is allow-listed:
//  - loopback dev origins: http(s)://localhost[:port] and
//    http(s)://127.0.0.1[:port] (the React dev server uses both and
//    picks the next free port if 3000 is taken)
//  - exact origins from the ALLOWED_ORIGINS env var (comma separated),
//    for production, e.g. ALLOWED_ORIGINS=https://example.com
// Hardcoding a single origin (http://localhost:3000) breaks login
// whenever the site is opened via 127.0.0.1 or another port: the
// browser blocks the response and the session cookie is never set.
$allowedOrigin = null;

if (isset($_SERVER["HTTP_ORIGIN"])) {
    $origin = $_SERVER["HTTP_ORIGIN"];

    $envOrigins = array_filter(array_map(
        "trim",
        explode(",", (string) getenv("ALLOWED_ORIGINS"))
    ));

    $isLoopbackOrigin = (bool) preg_match(
        '#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#',
        $origin
    );

    if ($isLoopbackOrigin || in_array($origin, $envOrigins, true)) {
        $allowedOrigin = $origin;
    }
}

if ($allowedOrigin !== null) {
    header("Access-Control-Allow-Origin: " . $allowedOrigin);
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
    header("Vary: Origin");
}

if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "OPTIONS") {
    http_response_code(204);
    exit;
}

header("Content-Type: application/json; charset=UTF-8");

// -------------------------------------
// SESSION
// -------------------------------------
// One set of cookie params, identical for login/check/logout/data
// endpoints, started before any output. Lax + credentials:include
// works when site and API share a hostname (different ports are OK).
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    session_start();
}

// Base URL of this backend folder on the current host, used to build
// upload URLs (e.g. /medical_backend/uploads/x.jpg) instead of
// hardcoding http://localhost/...
if (!function_exists("backend_base_url")) {
    function backend_base_url() {
        $scheme = (
            (isset($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "" && $_SERVER["HTTPS"] !== "off") ||
            (($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "") === "https")
        ) ? "https" : "http";
        $host = $_SERVER["HTTP_HOST"] ?? "localhost";
        $dir = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"] ?? "/medical_backend/index.php")), "/");
        return $scheme . "://" . $host . ($dir === "" ? "" : $dir);
    }
}

// -------------------------------------
// DATABASE (skip when $requireDb === false)
// -------------------------------------
if (($requireDb ?? true) !== false) {
    $host = getenv("DB_HOST") ?: "localhost";
    $username = getenv("DB_USER") ?: "root";
    $password = getenv("DB_PASSWORD") ?: "";
    $database = getenv("DB_NAME") ?: "demo";

    mysqli_report(MYSQLI_REPORT_OFF);

    $conn = @new mysqli($host, $username, $password, $database);

    if ($conn->connect_error) {
        error_log("Database connection error: " . $conn->connect_error);

        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Database connection failed. Check db.php / that MySQL is running in XAMPP."
        ]);
        exit;
    }

    $conn->set_charset("utf8mb4");
}
