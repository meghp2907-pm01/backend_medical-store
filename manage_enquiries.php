
<?php

// ========================================
// SHREE SAI ENTERPRISE - MANAGE ENQUIRIES
// ========================================

// CORS + session + DB from db.php (also handles OPTIONS preflight).
require_once __DIR__ . "/db.php";

function sendResponse($success, $message, $extra = [], $status = 200) {
    http_response_code($status);

    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));

    exit;
}

// Admin login check
if (!isset($_SESSION["admin_id"])) {
    sendResponse(false, "Admin login required.", [], 401);
}

// ========================================
// GET: FETCH ALL ENQUIRIES
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT id, name, email, phone, message
            FROM contact
            ORDER BY id DESC";

    $result = $conn->query($sql);

    if (!$result) {
        error_log("Unable to fetch enquiries: " . $conn->error);
        sendResponse(false, "Unable to fetch enquiries.", [], 500);
    }

    $enquiries = [];

    while ($row = $result->fetch_assoc()) {
        $enquiries[] = $row;
    }

    sendResponse(
        true,
        "Enquiries loaded successfully.",
        ["enquiries" => $enquiries]
    );
}

// ========================================
// POST: DELETE ENQUIRY
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data) || ($data["action"] ?? "") !== "delete") {
        sendResponse(false, "Invalid action.", [], 400);
    }

    $id = filter_var(
        $data["id"] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {
        sendResponse(false, "Invalid enquiry ID.", [], 400);
    }

    $stmt = $conn->prepare("DELETE FROM contact WHERE id = ?");

    if (!$stmt) {
        sendResponse(false, "Unable to prepare delete query.", [], 500);
    }

    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        $stmt->close();
        sendResponse(false, "Unable to delete enquiry.", [], 500);
    }

    $deleted = $stmt->affected_rows;
    $stmt->close();

    if ($deleted === 0) {
        sendResponse(false, "Enquiry not found.", [], 404);
    }

    sendResponse(true, "Enquiry deleted successfully.");
}

sendResponse(false, "Method not allowed.", [], 405);

?>
