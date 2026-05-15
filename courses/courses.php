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
            COUNT(DISTINCT r.id) AS registered_count,
            c.capacity - COUNT(DISTINCT r.id) AS remaining_seats,
            CASE WHEN sr.id IS NULL THEN 0 ELSE 1 END AS is_registered
        FROM courses c
        LEFT JOIN registrations r ON c.id = r.course_id
        LEFT JOIN registrations sr ON c.id = sr.course_id AND sr.student_id = ?
        GROUP BY c.id, c.course_code, c.title, c.description, c.capacity, sr.id
        ORDER BY c.course_code
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $studentId);
    $stmt->execute();
    $result = $stmt->get_result();

    $courses = [];

    while ($row = $result->fetch_assoc()) {
        $courseId = (int) $row["id"];

        $prereqSql = "
            SELECT p.course_code, p.title
            FROM course_prerequisites cp
            INNER JOIN courses p ON cp.prerequisite_course_id = p.id
            WHERE cp.course_id = ?
            ORDER BY p.course_code
        ";

        $prereqStmt = $conn->prepare($prereqSql);
        $prereqStmt->bind_param("i", $courseId);
        $prereqStmt->execute();
        $prereqResult = $prereqStmt->get_result();

        $prerequisites = [];

        while ($prereq = $prereqResult->fetch_assoc()) {
            $prerequisites[] = $prereq["course_code"] . " - " . $prereq["title"];
        }

        $prereqStmt->close();

        $courses[] = [
            "id" => $courseId,
            "course_code" => $row["course_code"],
            "title" => $row["title"],
            "description" => $row["description"],
            "capacity" => (int) $row["capacity"],
            "registered_count" => (int) $row["registered_count"],
            "remaining_seats" => (int) $row["remaining_seats"],
            "is_registered" => (int) $row["is_registered"],
            "prerequisites" => $prerequisites
        ];
    }

    $stmt->close();

    echo json_encode([
        "success" => true,
        "courses" => $courses
    ]);
    exit;
}

if ($action === "register") {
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

    $duplicateSql = "
        SELECT id 
        FROM registrations 
        WHERE student_id = ? AND course_id = ?
    ";

    $stmt = $conn->prepare($duplicateSql);
    $stmt->bind_param("ii", $studentId, $courseId);
    $stmt->execute();
    $duplicateResult = $stmt->get_result();

    if ($duplicateResult->num_rows > 0) {
        echo json_encode([
            "success" => false,
            "message" => "You are already registered in this course."
        ]);
        exit;
    }

    $stmt->close();

    $capacitySql = "
        SELECT 
            c.capacity,
            COUNT(r.id) AS registered_count
        FROM courses c
        LEFT JOIN registrations r ON c.id = r.course_id
        WHERE c.id = ?
        GROUP BY c.id, c.capacity
    ";

    $stmt = $conn->prepare($capacitySql);
    $stmt->bind_param("i", $courseId);
    $stmt->execute();
    $capacityResult = $stmt->get_result();

    if ($capacityResult->num_rows !== 1) {
        echo json_encode([
            "success" => false,
            "message" => "Course not found."
        ]);
        exit;
    }

    $capacityData = $capacityResult->fetch_assoc();

    if ((int) $capacityData["registered_count"] >= (int) $capacityData["capacity"]) {
        echo json_encode([
            "success" => false,
            "message" => "This course is full."
        ]);
        exit;
    }

    $stmt->close();

    $missingSql = "
        SELECT p.course_code, p.title
        FROM course_prerequisites cp
        INNER JOIN courses p ON cp.prerequisite_course_id = p.id
        LEFT JOIN completed_courses cc 
            ON cc.course_id = cp.prerequisite_course_id
            AND cc.student_id = ?
            AND cc.completion_status = 'completed'
        WHERE cp.course_id = ?
        AND cc.id IS NULL
    ";

    $stmt = $conn->prepare($missingSql);
    $stmt->bind_param("ii", $studentId, $courseId);
    $stmt->execute();
    $missingResult = $stmt->get_result();

    $missingPrerequisites = [];

    while ($row = $missingResult->fetch_assoc()) {
        $missingPrerequisites[] = $row["course_code"] . " - " . $row["title"];
    }

    if (count($missingPrerequisites) > 0) {
        echo json_encode([
            "success" => false,
            "message" => "Missing prerequisite(s): " . implode(", ", $missingPrerequisites)
        ]);
        exit;
    }

    $stmt->close();

    $insertSql = "
        INSERT INTO registrations (student_id, course_id, registration_date)
        VALUES (?, ?, NOW())
    ";

    $stmt = $conn->prepare($insertSql);
    $stmt->bind_param("ii", $studentId, $courseId);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Course registered successfully."
        ]);
    } else {
        echo json_encode([
            "success"
