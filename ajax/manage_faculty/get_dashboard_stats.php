<?php
require_once "../../includes/config.php";
require_once "../../includes/auth.php";

header("Content-Type: application/json");

try {
    if (!isset($_SESSION['department_id'])) {
        echo json_encode(["success" => false, "message" => "Không xác định khoa"]);
        exit;
    }

    $deptId = $_SESSION['department_id'];

    // 1. Giảng viên thuộc khoa
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_type='giangvien' AND department_id = ?");
    $stmt->execute([$deptId]);
    $totalTeachers = $stmt->fetchColumn();

    // 2. Học phần thuộc khoa
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM subjects WHERE department_id = ?");
    $stmt->execute([$deptId]);
    $totalSubjects = $stmt->fetchColumn();

    // 3. Chương trình đào tạo thuộc khoa
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM training_programs WHERE department_id = ?");
    $stmt->execute([$deptId]);
    $totalPrograms = $stmt->fetchColumn();

    // 4. KPI chờ duyệt của giảng viên trong khoa
    $sql = "
        SELECT COUNT(*) 
        FROM kpi_summaries ks
        JOIN users u ON ks.user_id = u.id
        WHERE u.department_id = ?
          AND ks.is_finalized = 0
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$deptId]);
    $pendingKPI = $stmt->fetchColumn();

    echo json_encode([
        "success" => true,
        "teachers" => $totalTeachers,
        "subjects" => $totalSubjects,
        "programs" => $totalPrograms,
        "pending_kpi" => $pendingKPI
    ]);

} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => "Lỗi server: " . $e->getMessage()
    ]);
}
