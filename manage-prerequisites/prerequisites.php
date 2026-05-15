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

if ($action === "list") {
    $coursesSql = "SELECT id, course_code, title FROM courses ORDER BY course_code";
    $stmt = $conn->prepare($coursesSql);
    $stmt->execute();
    $coursesResult = $stmt->get_result();

    $courses = [];

    while ($row = $coursesResult->fetch_assoc()) {
        $courses[] = [
            "id" => (int) $row["id"],
            "course_code" => $row["course_code"],
            "title" => $row["title"]
        ];
    }

    $stmt->close();

    $prereqSql = "
        SELECT 
            cp.id,
            c.course_code AS course_code,
            c.title AS course_title,
            p.course_code AS prerequisite_code,
            p.title AS prerequisite_title
        FROM course_prerequisites cp
        INNER JOIN courses c ON cp.course_id = c.id
        INNER JOIN courses p ON cp.prerequisite_course_id = p.id
        ORDER BY c.course_code, p.course_code
    ";

    $stmt = $conn->prepare($prereqSql);
    $stmt->execute();
    $prereqResult = $stmt->get_result();

    $prerequisites = [];

    while ($row = $prereqResult->fetch_assoc()) {
        $prerequisites[] = [
            "id" => (int) $row["id"],
            "course_code" => $row["course_code"],
            "course_title" => $row["course_title"],
            "prerequisite_code" => $row["prerequisite_code"],
            "prerequisite_title" => $row["prerequisite_title"]
        ];
    }

    $stmt->close();

    echo json_encode([
        "success" => true,
        "courses" => $courses,
        "prerequisites" => $prerequisites
    ]);
    exit;
}

if ($action === "add") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    $courseId = (int) ($_POST["course_id"] ?? 0);
    $prerequisiteCourseId = (int) ($_POST["prerequisite_course_id"] ?? 0);

    if ($courseId <= 0 || $prerequisiteCourseId <= 0) {
        echo json_encode(["success" => false, "message" => "Please select both courses."]);
        exit;
    }

    if ($courseId === $prerequisiteCourseId) {
        echo json_encode(["success" => false, "message" => "A course cannot be a prerequisite for itself."]);
        exit;
    }

    $duplicateSql = "
        SELECT id
        FROM course_prerequisites
        WHERE course_id = ? AND prerequisite_course_id = ?
    ";

    $stmt = $conn->prepare($duplicateSql);
    $stmt->bind_param("ii", $courseId, $prerequisiteCourseId);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "This prerequisite already exists."]);
        exit;
    }

    $stmt->close();

    $reverseSql = "
        SELECT id
        FROM course_prerequisites
        WHERE course_id = ? AND prerequisite_course_id = ?
    ";

    $stmt = $conn->prepare($reverseSql);
    $stmt->bind_param("ii", $prerequisiteCourseId, $courseId);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "This relationship creates a direct prerequisite cycle."]);
        exit;
    }

    $stmt->close();

    $insertSql = "
        INSERT INTO course_prerequisites (course_id, prerequisite_course_id)
        VALUES (?, ?)
    ";

    $stmt = $conn->prepare($insertSql);
    $stmt->bind_param("ii", $courseId, $prerequisiteCourseId);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Prerequisite added successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to add prerequisite."]);
    }

    $stmt->close();
    exit;
}

if ($action === "delete") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        echo json_encode(["success" => false, "message" => "Invalid request method."]);
        exit;
    }

    $id = (int) ($_POST["id"] ?? 0);

    if ($id <= 0) {
        echo json_encode(["success" => false, "message" => "Invalid prerequisite selected."]);
        exit;
    }

    $deleteSql = "DELETE FROM course_prerequisites WHERE id = ? LIMIT 1";
    $stmt = $conn->prepare($deleteSql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Prerequisite deleted successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to delete prerequisite."]);
    }

    $stmt->close();
    exit;
}

echo json_encode(["success" => false, "message" => "Invalid action."]);
$conn->close();
?>
