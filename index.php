
<?php
// Set response header before any output
header("Content-Type: application/json; charset=UTF-8");

echo json_encode([
    "success" => true,
    "message" => "Shree Sai Enterprise PHP Backend is running!"
]);
