<?php
session_start();
header("Content-Type: application/json");

require_once "../database/connection.php";

$action = $_GET["action"] ?? "list";

if ($action === "logout") {
    session_unset();
    session_destroy();
    echo json_encode(["success" => true]);
    exit;
}

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access.",
        "redirect" => "../login/login.html"
    ]);
    exit;
}

if ($action !== "list") {
    echo json_encode(["success" => false, "message" => "Invalid action."]);
    exit;
}

function getSingleValue($conn, $sql) {
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return (int) array_values($row)[0];
}

$totalStudents = getSingleValue($conn, "SELECT COUNT(*) FROM students");
$totalRegistrations = getSingleValue($conn, "SELECT COUNT(*) FROM registrations");
$coursesWithStudents = getSingleValue($conn, "SELECT COUNT(DISTINCT course_id) FROM registrations");

$sql = "
    SELECT
        s.student_number,
        s.name AS student_name,
        s.email,
        c.course_code,
        c.title AS course_title,
        DATE_FORMAT(r.registration_date, '%Y-%m-%d') AS registration_date
    FROM registrations r
    INNER JOIN students s ON r.student_id = s.id
    INNER JOIN courses c ON r.course_id = c.id
    ORDER BY r.registration_date DESC, s.name, c.course_code
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();

$registrations = [];

while ($row = $result->fetch_assoc()) {
    $registrations[] = [
        "student_number" => $row["student_number"],
        "student_name" => $row["student_name"],
        "email" => $row["email"],
        "course_code" => $row["course_code"],
        "course_title" => $row["course_title"],
        "registration_date" => $row["registration_date"]
    ];
}

$stmt->close();
$conn->close();

echo json_encode([
    "success" => true,
    "stats" => [
        "total_students" => $totalStudents,
        "total_registrations" => $totalRegistrations,
        "courses_with_students" => $coursesWithStudents
    ],
    "registrations" => $registrations
]);
?>
