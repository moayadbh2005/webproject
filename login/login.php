<?php
session_start();
header("Content-Type: application/json");

require_once "../database/connection.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request method."
    ]);
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$role = $_POST["role"] ?? "";

if (empty($email) || empty($password) || empty($role)) {
    echo json_encode([
        "success" => false,
        "message" => "Please fill in all fields."
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid email format."
    ]);
    exit;
}

if ($role !== "student" && $role !== "admin") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid role selected."
    ]);
    exit;
}

$table = ($role === "student") ? "students" : "admins";

$sql = "SELECT id, name, email, password FROM $table WHERE email = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode([
        "success" => false,
        "message" => "Database error."
    ]);
    exit;
}

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    echo json_encode([
        "success" => false,
        "message" => "Email or password is incorrect."
    ]);
    exit;
}

$user = $result->fetch_assoc();
$storedPassword = $user["password"];

$hashedPasswordCorrect = password_verify($password, $storedPassword);
$plainPasswordCorrect = hash_equals($storedPassword, $password);

if (!$hashedPasswordCorrect && !$plainPasswordCorrect) {
    echo json_encode([
        "success" => false,
        "message" => "Email or password is incorrect."
    ]);
    exit;
}

if ($plainPasswordCorrect) {
    $newHash = password_hash($password, PASSWORD_DEFAULT);

    $updateSql = "UPDATE $table SET password = ? WHERE id = ?";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("si", $newHash, $user["id"]);
    $updateStmt->execute();
    $updateStmt->close();
}

$_SESSION["user_id"] = $user["id"];
$_SESSION["user_name"] = $user["name"];
$_SESSION["user_email"] = $user["email"];
$_SESSION["role"] = $role;

echo json_encode([
    "success" => true,
    "message" => "Login successful.",
    "role" => $role
]);

$stmt->close();
$conn->close();
?>
