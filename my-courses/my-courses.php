<?php
session_start();
header("Content-Type: application/json");

require_once "../database/connection.php";

$action = $_GET["action"] ?? "list";

if ($action === "logout") {
    session_unset();
    session_destroy();

    echo json_encode([
        "success" => true,
        "message" => "Logged out successfully."
    ]);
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

$studentId = $_SESSION["user_id"];

if ($action === "list") {
    $sql = "
        SELECT 
            c.id,
            c.course_code,
            c.title,
            c.description,
            c.capacity,
            DATE_FORMAT(sr.registration_date, '%Y-%m-%d') AS registration_date,
            (
                SELECT COUNT(*) 
                FROM registrations r2 
                WHERE r2.course_id = c.id
            ) AS registered_count
        FROM registrations sr
        INNER JOIN courses c ON sr.course_id = c.id
        WHERE sr.student_id = ?
        ORDER BY sr.registration_date DESC, c.course_code
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $studentId);
    $stmt->execute();

    $result = $stmt->get_result();
    $courses = [];

    while ($row = $result->fetch_assoc()) {
        $registeredCount = (int) $row["registered_count"];
        $capacity = (int) $row["capacity"];

        $courses[] = [
            "id" => (int) $row["id"],
            "course_code" => $row["course_code"],
            "title" => $row["title"],
            "description" => $row["description"],
            "capacity" => $capacity,
            "registered_count" => $registeredCount,
            "remaining_seats" => $capacity - $registeredCount,
            "registration_date" => $row["registration_date"]
        ];
    }

    $stmt->close();

    echo json_encode([
        "success" => true,
        "courses" => $courses
    ]);
    exit;
}

if ($action === "drop") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode([
            "success" => false,
            "message" => "Invalid request method."
        ]);
        exit;
    }

    $courseId = (int) ($_POST["course_id"] ?? 0);

    if ($courseId <= 0) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid course selected."
        ]);
        exit;
    }

    $checkSql = "
        SELECT id
        FROM registrations
        WHERE student_id = ? AND course_id = ?
    ";

    $stmt = $conn->prepare($checkSql);
    $stmt->bind_param("ii", $studentId, $courseId);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        echo json_encode([
            "success" => false,
            "message" => "You are not registered in this course."
        ]);
        exit;
    }

    $stmt->close();

    $deleteSql = "
        DELETE FROM registrations
        WHERE student_id = ? AND course_id = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($deleteSql);
    $stmt->bind_param("ii", $studentId, $courseId);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Course dropped successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to drop course."
        ]);
    }

    $stmt->close();
    exit;
}

echo json_encode([
    "success" => false,
    "message" => "Invalid action."
]);

$conn->close();
?>
