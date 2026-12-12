
<?php
$host = "localhost";
$username = "root";
$password = "";
$dbname = "demo";

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    http_response_code(500);
    exit("Database connection failed.");
}

$conn->set_charset("utf8mb4");
?>
