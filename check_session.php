<?php
// =====================================
// SESSION CHECK (used by the route guard)
// =====================================
// Returns the admin NAME as well as loggedIn: the Dashboard greets
// the admin by name, and this endpoint previously returned only the
// numeric id, so the UI could never show the real name.
// No database needed: $requireDb = false keeps this working (and
// cheap) even if MySQL is down.

$requireDb = false;
require_once __DIR__ . "/db.php";

if (isset($_SESSION["admin_id"])) {
    echo json_encode([
        "success" => true,
        "loggedIn" => true,
        "name" => $_SESSION["admin_name"] ?? "Admin",
        "admin" => [
            "id" => $_SESSION["admin_id"],
            "name" => $_SESSION["admin_name"] ?? "Admin",
            "email" => $_SESSION["admin_email"] ?? null
        ]
    ]);
} else {
    echo json_encode([
        "success" => true,
        "loggedIn" => false,
        "name" => null,
        "admin" => null,
        "message" => "Not logged in"
    ]);
}
