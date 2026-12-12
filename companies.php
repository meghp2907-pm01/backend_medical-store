
<?php
// ============================================
// SHREE SAI ENTERPRISE - COMPANIES API
// ============================================

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sendResponse($success, $message, $extra = [], $status = 200) {
    http_response_code($status);
    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));
    exit;
}

// Require admin login for all operations
if (!isset($_SESSION["admin_id"])) {
    sendResponse(false, "Admin login required.", [], 401);
}

require_once "db.php";

$uploadDirectory = __DIR__ . "/uploads/";

if (!is_dir($uploadDirectory) &&
    !mkdir($uploadDirectory, 0755, true)) {
    sendResponse(false, "Unable to create uploads folder.", [], 500);
}

// ============================================
// GET: FETCH COMPANIES
// ============================================

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $result = $conn->query(
        "SELECT * FROM companies ORDER BY id DESC"
    );

    if (!$result) {
        sendResponse(false, "Unable to load companies.", [], 500);
    }

    $companies = [];

    while ($row = $result->fetch_assoc()) {
        $row["logo_url"] = !empty($row["logo"])
            ? "http://localhost/medical_backend/uploads/" .
              rawurlencode($row["logo"])
            : null;

        $companies[] = $row;
    }

    sendResponse(true, "Companies loaded.", [
        "companies" => $companies
    ]);
}

// ============================================
// POST: DELETE COMPANY
// ============================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $contentType = $_SERVER["CONTENT_TYPE"] ?? "";

    if (stripos($contentType, "application/json") !== false) {
        $data = json_decode(file_get_contents("php://input"), true);

        if (!is_array($data) || ($data["action"] ?? "") !== "delete") {
            sendResponse(false, "Invalid action.", [], 400);
        }

        $id = filter_var($data["id"] ?? null, FILTER_VALIDATE_INT);

        if (!$id || $id < 1) {
            sendResponse(false, "Invalid company ID.", [], 400);
        }

        $stmt = $conn->prepare(
            "SELECT logo FROM companies WHERE id = ?"
        );

        if (!$stmt) {
            sendResponse(false, "Database query failed.", [], 500);
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($oldLogo);
        $found = $stmt->fetch();
        $stmt->close();

        if (!$found) {
            sendResponse(false, "Company not found.", [], 404);
        }

        $stmt = $conn->prepare(
            "DELETE FROM companies WHERE id = ?"
        );

        if (!$stmt) {
            sendResponse(false, "Unable to prepare delete.", [], 500);
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            sendResponse(false, "Unable to delete company.", [], 500);
        }

        $stmt->close();

        if (!empty($oldLogo) && is_file($uploadDirectory . $oldLogo)) {
            unlink($uploadDirectory . $oldLogo);
        }

        sendResponse(true, "Company deleted successfully.");
    }

    // ========================================
    // ADD OR UPDATE COMPANY
    // ========================================

    $id = intval($_POST["id"] ?? 0);
    $name = trim($_POST["name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($name === "") {
        sendResponse(false, "Company name is required.", [], 400);
    }

    $oldLogo = null;

    if ($id > 0) {
        $stmt = $conn->prepare(
            "SELECT logo FROM companies WHERE id = ?"
        );

        if (!$stmt) {
            sendResponse(false, "Database query failed.", [], 500);
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($oldLogo);
        $found = $stmt->fetch();
        $stmt->close();

        if (!$found) {
            sendResponse(false, "Company not found.", [], 404);
        }
    }

    $logoName = $oldLogo;

    // Logo upload (JPG, PNG, WEBP; maximum 3 MB)
    if (
        isset($_FILES["logo"]) &&
        $_FILES["logo"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES["logo"]["error"] !== UPLOAD_ERR_OK) {
            sendResponse(false, "Logo upload failed.", [], 400);
        }

        if ($_FILES["logo"]["size"] > 3 * 1024 * 1024) {
            sendResponse(false, "Logo must be 3 MB or smaller.", [], 400);
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($_FILES["logo"]["tmp_name"]);

        $allowedTypes = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!isset($allowedTypes[$mimeType])) {
            sendResponse(
                false,
                "Only JPG, PNG and WEBP logos are allowed.",
                [],
                400
            );
        }

        $newLogo = bin2hex(random_bytes(16)) .
            "." . $allowedTypes[$mimeType];

        if (!move_uploaded_file(
            $_FILES["logo"]["tmp_name"],
            $uploadDirectory . $newLogo
        )) {
            sendResponse(false, "Unable to save logo.", [], 500);
        }

        $logoName = $newLogo;
    }

    // UPDATE
    if ($id > 0) {
        $stmt = $conn->prepare(
            "UPDATE companies
             SET name = ?, description = ?, logo = ?
             WHERE id = ?"
        );

        if (!$stmt) {
            sendResponse(false, "Unable to prepare update.", [], 500);
        }

        $stmt->bind_param("sssi", $name, $description, $logoName, $id);

        if (!$stmt->execute()) {
            sendResponse(false, "Unable to update company.", [], 500);
        }

        $stmt->close();

        if (
            !empty($oldLogo) &&
            $logoName !== $oldLogo &&
            is_file($uploadDirectory . $oldLogo)
        ) {
            unlink($uploadDirectory . $oldLogo);
        }

        sendResponse(true, "Company updated successfully.");
    }

    // INSERT
    $stmt = $conn->prepare(
        "INSERT INTO companies (name, description, logo)
         VALUES (?, ?, ?)"
    );

    if (!$stmt) {
        sendResponse(false, "Unable to prepare insert.", [], 500);
    }

    $stmt->bind_param("sss", $name, $description, $logoName);

    if (!$stmt->execute()) {
        sendResponse(false, "Unable to add company.", [], 500);
    }

    $stmt->close();

    sendResponse(true, "Company added successfully.");
}

sendResponse(false, "Method not allowed.", [], 405);
?>
