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

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    echo json_encode([
        "success" => false,
        "message" => "Unauthorized access.",
        "redirect" => "../login/login.html"
    ]);
    exit;
}

if ($action === "list") {
    $sql = "
        SELECT 
            c.id,
            c.course_code,
            c.title,
            c.description,
            c.capacity,
            COUNT(r.id) AS registered_count,
            c.capacity - COUNT(r.id) AS remaining_seats
        FROM courses c
        LEFT JOIN registrations r ON c.id = r.course_id
        GROUP BY c.id, c.course_code, c.title, c.description, c.capacity
        ORDER BY c.course_code
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();

    $courses = [];

    while ($row = $result->fetch_assoc()) {
        $courses[] = [
            "id" => (int) $row["id"],
            "course_code" => $row["course_code"],
            "title" => $row["title"],
            "description" => $row["description"],
            "capacity" => (int) $row["capacity"],
            "registered_count" => (int) $row["registered_count"],
            "remaining_seats" => (int) $row["remaining_seats"]
        ];
    }

    $stmt->close();

    echo json_encode([
        "success" => true,
        "courses" => $courses
    ]);
    exit;
}

if ($action === "add") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    $courseCode = strtoupper(trim($_POST["course_code"] ?? ""));
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $capacity = (int) ($_POST["capacity"] ?? 0);

    if ($courseCode === "" || $title === "" || $capacity <= 0) {
        echo json_encode([
            "success" => false,
            "message" => "Course code, title, and valid capacity are required."
        ]);
        exit;
    }

    $checkSql = "SELECT id FROM courses WHERE course_code = ?";
    $stmt = $conn->prepare($checkSql);
    $stmt->bind_param("s", $courseCode);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode([
            "success" => false,
            "message" => "Course code already exists."
        ]);
        exit;
    }

    $stmt->close();

    $insertSql = "
        INSERT INTO courses (course_code, title, description, capacity)
        VALUES (?, ?, ?, ?)
    ";

    $stmt = $conn->prepare($insertSql);
    $stmt->bind_param("sssi", $courseCode, $title, $description, $capacity);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Course added successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to add course."
        ]);
    }

    $stmt->close();
    exit;
}

if ($action === "update") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    $courseId = (int) ($_POST["course_id"] ?? 0);
    $courseCode = strtoupper(trim($_POST["course_code"] ?? ""));
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $capacity = (int) ($_POST["capacity"] ?? 0);

    if ($courseId <= 0 || $courseCode === "" || $title === "" || $capacity <= 0) {
        echo json_encode([
            "success" => false,
            "message" => "Invalid course data."
        ]);
        exit;
    }

    $registeredSql = "SELECT COUNT(*) AS total FROM registrations WHERE course_id = ?";
    $stmt = $conn->prepare($registeredSql);
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $registeredRow = $stmt->get_result()->fetch_assoc();
    $registeredCount = (int) $registeredRow["total"];
    $stmt->close();

    if ($capacity < $registeredCount) {
        echo json_encode([
            "success" => false,
            "message" => "Capacity cannot be less than current registered students."
        ]);
        exit;
    }

    $duplicateSql = "SELECT id FROM courses WHERE course_code = ? AND id <> ?";
    $stmt = $conn->prepare($duplicateSql);
    $stmt->bind_param("si", $courseCode, $courseId);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode([
            "success" => false,
            "message" => "Another course already uses this course code."
        ]);
        exit;
    }

    $stmt->close();

    $updateSql = "
        UPDATE courses
        SET course_code = ?, title = ?, description = ?, capacity = ?
        WHERE id = ?
    ";

    $stmt = $conn->prepare($updateSql);
    $stmt->bind_param("sssii", $courseCode, $title, $description, $capacity, $courseId);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Course updated successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to update course."
        ]);
    }

    $stmt->close();
    exit;
}

if ($action === "delete") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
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

    $registrationSql = "SELECT COUNT(*) AS total FROM registrations WHERE course_id = ?";
    $stmt = $conn->prepare($registrationSql);
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $registrationRow = $stmt->get_result()->fetch_assoc();
    $registrationCount = (int) $registrationRow["total"];
    $stmt->close();

    if ($registrationCount > 0) {
        echo json_encode([
            "success" => false,
            "message" => "Cannot delete a course that has student registrations."
        ]);
        exit;
    }

    $prerequisiteSql = "
        SELECT COUNT(*) AS total
        FROM course_prerequisites
        WHERE course_id = ? OR prerequisite_course_id = ?
    ";

    $stmt = $conn->prepare($prerequisiteSql);
    $stmt->bind_param("ii", $courseId, $courseId);
    $stmt->execute();
    $prerequisiteRow = $stmt->get_result()->fetch_assoc();
    $prerequisiteCount = (int) $prerequisiteRow["total"];
    $stmt->close();

    if ($prerequisiteCount > 0) {
        echo json_encode([
            "success" => false,
            "message" => "Remove prerequisite relationships before deleting this course."
        ]);
        exit;
    }

    $deleteSql = "DELETE FROM courses WHERE id = ? LIMIT 1";
    $stmt = $conn->prepare($deleteSql);
    $stmt->bind_param("i", $courseId);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Course deleted successfully."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Failed to delete course."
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
