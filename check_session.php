
<?php

header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}

session_start();

if (isset($_SESSION["admin_id"])) {

    echo json_encode([
        "loggedIn" => true,
        "name" => $_SESSION["admin_name"]
    ]);

} else {

    http_response_code(401);

    echo json_encode([
        "loggedIn" => false,
        "message" => "Admin not logged in"
    ]);
}

?>
