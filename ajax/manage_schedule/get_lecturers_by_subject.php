<?php
require_once "../../includes/config.php";
require_once "../../includes/auth.php";
header('Content-Type: application/json');

if (!isset($_GET['subject_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Missing subject_id']);
    exit;
}

$subject_id = $_GET['subject_id'];

try {
    // 1. Find the department(s) associated with the subject
    // A subject is linked to a program, and a program is linked to a department.
    // We want to find the department that manages this subject.
    // Note: A subject might belong to multiple programs. We should probably consider the department that "owns" the subject.
    // However, the requirement is "lecturer belongs to the department of the subject".
    // Let's find all departments associated with the subject via training_programs.
    
    $stmt = $pdo->prepare("
        SELECT DISTINCT tp.department_id
        FROM subject_program sp
        JOIN training_programs tp ON sp.program_code = tp.program_code
        WHERE sp.subject_id = ?
    ");
    $stmt->execute([$subject_id]);
    $departments = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($departments)) {
        // Fallback: If no program link found, maybe return all lecturers or empty?
        // Let's return empty and a message or handle it gracefully.
        // For now, let's try to find if the subject is directly linked to a department (unlikely based on schema).
        echo json_encode(['status' => 'success', 'data' => []]);
        exit;
    }

    // 2. Fetch lecturers belonging to these departments
    // Use IN clause for multiple departments
    $placeholders = implode(',', array_fill(0, count($departments), '?'));
    
    $sql = "
        SELECT id, full_name 
        FROM users 
        WHERE user_type = 'giangvien' 
        AND department_id IN ($placeholders)
        AND is_active = 1
        ORDER BY full_name ASC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($departments);
    $lecturers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['status' => 'success', 'data' => $lecturers]);

} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $e->getMessage()]);
}
