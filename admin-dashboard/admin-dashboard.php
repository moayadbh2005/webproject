<?php
session_start();
header("Content-Type: application/json");

require_once "../database/connection.php";

$action = $_GET["action"] ?? "summary";

if ($action === "logout") {
    session_unset();
    session_destroy();

    echo json_encode([
        "success" => true,
        "message" => "Logged out successfully."
    ]);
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

if ($action !== "summary") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid action."
    ]);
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
$totalCourses = getSingleValue($conn, "SELECT COUNT(*) FROM courses");
$totalRegistrations = getSingleValue($conn, "SELECT COUNT(*) FROM registrations");

$fullCoursesSql = "
    SELECT COUNT(*) AS full_count
    FROM courses c
    WHERE c.capacity <= (
        SELECT COUNT(*)
        FROM registrations r
        WHERE r.course_id = c.id
    )
";

$fullCourses = getSingleValue($conn, $fullCoursesSql);

$coursesSql = "
    SELECT 
        c.id,
        c.course_code,
        c.title,
        c.capacity,
        COUNT(r.id) AS registered_count,
        c.capacity - COUNT(r.id) AS remaining_seats
    FROM courses c
    LEFT JOIN registrations r ON c.id = r.course_id
    GROUP BY c.id, c.course_code, c.title, c.capacity
    ORDER BY c.course_code
";

$stmt = $conn->prepare($coursesSql);
$stmt->execute();
$result = $stmt->get_result();

$courses = [];

while ($row = $result->fetch_assoc()) {
    $courses[] = [
        "id" => (int) $row["id"],
        "course_code" => $row["course_code"],
        "title" => $row["title"],
        "capacity" => (int) $row["capacity"],
        "registered_count" => (int) $row["registered_count"],
        "remaining_seats" => (int) $row["remaining_seats"]
    ];
}

$stmt->close();
$conn->close();

echo json_encode([
    "success" => true,
    "admin_name" => $_SESSION["user_name"],
    "stats" => [
        "total_students" => $totalStudents,
        "total_courses" => $totalCourses,
        "total_registrations" => $totalRegistrations,
        "full_courses" => $fullCourses
    ],
    "courses" => $courses
]);
?>
