<?php
session_start();
header("Content-Type: application/json");

require_once "../database/connection.php";

$action = $_GET["action"] ?? "summary";

if ($action === "logout") {
    session_unset();
    session_destroy();
    echo json_encode(["success" => true]);
    exit;
}

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "student") {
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

$studentId = $_SESSION["user_id"];

function getSingleValue($conn, $sql, $types = "", $params = []) {
    $stmt = $conn->prepare($sql);

    if ($types !== "") {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return (int) array_values($row)[0];
}

$registeredCourses = getSingleValue(
    $conn,
    "SELECT COUNT(*) FROM registrations WHERE student_id = ?",
    "i",
    [$studentId]
);

$completedCourses = getSingleValue(
    $conn,
    "SELECT COUNT(*) FROM completed_courses WHERE student_id = ? AND completion_status = 'completed'",
    "i",
    [$studentId]
);

$totalCourses = getSingleValue($conn, "SELECT COUNT(*) FROM courses");

$availableCourses = getSingleValue(
    $conn,
    "
    SELECT COUNT(*)
    FROM courses c
    WHERE c.id NOT IN (
        SELECT course_id FROM registrations WHERE student_id = ?
    )
    AND c.capacity > (
        SELECT COUNT(*) FROM registrations r WHERE r.course_id = c.id
    )
    ",
    "i",
    [$studentId]
);

$sql = "
    SELECT
        c.id,
        c.course_code,
        c.title,
        c.capacity,
        DATE_FORMAT(r.registration_date, '%Y-%m-%d') AS registration_date,
        (
            SELECT COUNT(*)
            FROM registrations r2
            WHERE r2.course_id = c.id
        ) AS registered_count
    FROM registrations r
    INNER JOIN courses c ON r.course_id = c.id
    WHERE r.student_id = ?
    ORDER BY r.registration_date DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $studentId);
$stmt->execute();
$result = $stmt->get_result();

$courses = [];

while ($row = $result->fetch_assoc()) {
    $capacity = (int) $row["capacity"];
    $registeredCount = (int) $row["registered_count"];

    $courses[] = [
        "id" => (int) $row["id"],
        "course_code" => $row["course_code"],
        "title" => $row["title"],
        "capacity" => $capacity,
        "registered_count" => $registeredCount,
        "remaining_seats" => $capacity - $registeredCount,
        "registration_date" => $row["registration_date"]
    ];
}

$stmt->close();
$conn->close();

echo json_encode([
    "success" => true,
    "student_name" => $_SESSION["user_name"],
    "stats" => [
        "registered_courses" => $registeredCourses,
        "completed_courses" => $completedCourses,
        "total_courses" => $totalCourses,
        "available_courses" => $availableCourses
    ],
    "courses" => $courses
]);
?>
