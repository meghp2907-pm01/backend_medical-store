
<?php

// ============================================
// SHREE SAI ENTERPRISE - PRODUCTS API
// ============================================

// CORS
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight request
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

// Start PHP session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================
// RESPONSE FUNCTION
// ============================================

function sendResponse($success, $message, $extra = [], $status = 200) {
    http_response_code($status);

    echo json_encode(array_merge([
        "success" => $success,
        "message" => $message
    ], $extra));

    exit;
}

// ============================================
// ADMIN SESSION CHECK
// ============================================

if (!isset($_SESSION["admin_id"])) {
    sendResponse(
        false,
        "Admin login required. Please login again.",
        [],
        401
    );
}

// ============================================
// DATABASE CONNECTION
// ============================================

require_once "db.php";

$uploadDirectory = __DIR__ . "/uploads/";

if (!is_dir($uploadDirectory)) {
    if (!mkdir($uploadDirectory, 0755, true)) {
        sendResponse(false, "Unable to create upload folder.", [], 500);
    }
}

// ============================================
// GET: FETCH ALL PRODUCTS
// ============================================

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $result = $conn->query(
        "SELECT * FROM products ORDER BY id DESC"
    );

    if (!$result) {
        sendResponse(false, "Unable to load products.", [], 500);
    }

    $products = [];

    while ($row = $result->fetch_assoc()) {

        $row["image_url"] = !empty($row["image"])
            ? "http://localhost/medical_backend/uploads/" .
              rawurlencode($row["image"])
            : null;

        $products[] = $row;
    }

    sendResponse(
        true,
        "Products loaded successfully.",
        ["products" => $products]
    );
}

// ============================================
// POST: DELETE PRODUCT
// ============================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $contentType = $_SERVER["CONTENT_TYPE"] ?? "";

    // ========================================
    // DELETE PRODUCT USING JSON
    // ========================================

    if (stripos($contentType, "application/json") !== false) {

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($data) || ($data["action"] ?? "") !== "delete") {
            sendResponse(false, "Invalid action.", [], 400);
        }

        $id = filter_var(
            $data["id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$id || $id < 1) {
            sendResponse(false, "Invalid product ID.", [], 400);
        }

        // Find image before deleting
        $stmt = $conn->prepare(
            "SELECT image FROM products WHERE id = ?"
        );

        if (!$stmt) {
            sendResponse(false, "Database query failed.", [], 500);
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($oldImage);

        $found = $stmt->fetch();
        $stmt->close();

        if (!$found) {
            sendResponse(false, "Product not found.", [], 404);
        }

        // Delete database record
        $stmt = $conn->prepare(
            "DELETE FROM products WHERE id = ?"
        );

        if (!$stmt) {
            sendResponse(false, "Unable to prepare delete.", [], 500);
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            sendResponse(false, "Unable to delete product.", [], 500);
        }

        $stmt->close();

        // Delete old image
        if (
            !empty($oldImage) &&
            is_file($uploadDirectory . $oldImage)
        ) {
            unlink($uploadDirectory . $oldImage);
        }

        sendResponse(true, "Product deleted successfully.");
    }

    // ========================================
    // ADD OR UPDATE PRODUCT USING FORM DATA
    // ========================================

    $id = intval($_POST["id"] ?? 0);

    $name = trim($_POST["name"] ?? "");
    $company = trim($_POST["company"] ?? "");
    $composition = trim($_POST["composition"] ?? "");
    $packaging = trim($_POST["packaging"] ?? "");
    $mrpInput = trim($_POST["mrp"] ?? "");
    $storage = trim($_POST["storage"] ?? "");

    // Required fields
    if ($name === "" || $company === "") {
        sendResponse(
            false,
            "Product name and company are required.",
            [],
            400
        );
    }

    // Validate MRP
    $mrp = null;

    if ($mrpInput !== "") {

        if (!is_numeric($mrpInput) || (float)$mrpInput < 0) {
            sendResponse(false, "Please enter a valid MRP.", [], 400);
        }

        $mrp = (float)$mrpInput;
    }

    // ========================================
    // GET OLD IMAGE DURING UPDATE
    // ========================================

    $oldImage = null;

    if ($id > 0) {

        $stmt = $conn->prepare(
            "SELECT image FROM products WHERE id = ?"
        );

        if (!$stmt) {
            sendResponse(false, "Database query failed.", [], 500);
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($oldImage);

        $found = $stmt->fetch();
        $stmt->close();

        if (!$found) {
            sendResponse(false, "Product not found.", [], 404);
        }
    }

    $imageName = $oldImage;

    // ========================================
    // IMAGE UPLOAD
    // ========================================

    if (
        isset($_FILES["image"]) &&
        $_FILES["image"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES["image"]["error"] !== UPLOAD_ERR_OK) {
            sendResponse(false, "Image upload failed.", [], 400);
        }

        // Maximum image size: 3 MB
        if ($_FILES["image"]["size"] > 3 * 1024 * 1024) {
            sendResponse(
                false,
                "Image must be 3 MB or smaller.",
                [],
                400
            );
        }

        // Check actual image type
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);

        $mimeType = $fileInfo->file(
            $_FILES["image"]["tmp_name"]
        );

        $allowedTypes = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!isset($allowedTypes[$mimeType])) {
            sendResponse(
                false,
                "Only JPG, PNG and WEBP images are allowed.",
                [],
                400
            );
        }

        // Generate a safe unique filename
        $newImageName = bin2hex(random_bytes(16)) .
            "." . $allowedTypes[$mimeType];

        // Save uploaded image
        if (!move_uploaded_file(
            $_FILES["image"]["tmp_name"],
            $uploadDirectory . $newImageName
        )) {
            sendResponse(
                false,
                "Unable to save uploaded image.",
                [],
                500
            );
        }

        $imageName = $newImageName;
    }

    // ========================================
    // UPDATE EXISTING PRODUCT
    // ========================================

    if ($id > 0) {

        $stmt = $conn->prepare(
            "UPDATE products
             SET name = ?,
                 company = ?,
                 composition = ?,
                 packaging = ?,
                 mrp = ?,
                 storage = ?,
                 image = ?
             WHERE id = ?"
        );

        if (!$stmt) {
            sendResponse(
                false,
                "Unable to prepare update query.",
                [],
                500
            );
        }

        // Four strings, one decimal, two strings, one integer
        $stmt->bind_param(
            "ssssdssi",
            $name,
            $company,
            $composition,
            $packaging,
            $mrp,
            $storage,
            $imageName,
            $id
        );

        if (!$stmt->execute()) {
            sendResponse(
                false,
                "Unable to update product.",
                [],
                500
            );
        }

        $stmt->close();

        // Remove old image after successful update
        if (
            !empty($oldImage) &&
            $imageName !== $oldImage &&
            is_file($uploadDirectory . $oldImage)
        ) {
            unlink($uploadDirectory . $oldImage);
        }

        sendResponse(true, "Product updated successfully.");
    }

    // ========================================
    // INSERT NEW PRODUCT
    // ========================================

    $stmt = $conn->prepare(
        "INSERT INTO products
        (
            name,
            company,
            composition,
            packaging,
            mrp,
            storage,
            image
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        sendResponse(
            false,
            "Unable to prepare insert query.",
            [],
            500
        );
    }

    // Four strings, one decimal, two strings
    $stmt->bind_param(
        "ssssdss",
        $name,
        $company,
        $composition,
        $packaging,
        $mrp,
        $storage,
        $imageName
    );

    // Correct type string: no spaces
    // "ssss dss" above must be replaced with "ssssdss".

    if (!$stmt->execute()) {
        sendResponse(
            false,
            "Unable to add product.",
            [],
            500
        );
    }

    $stmt->close();

    sendResponse(true, "Product added successfully.");
}

// ============================================
// INVALID REQUEST
// ============================================

sendResponse(false, "Method not allowed.", [], 405);

?>
