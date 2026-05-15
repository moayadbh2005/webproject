<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "student_course_registration";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed."
    ]));
}

$conn->set_charset("utf8mb4");
?>
