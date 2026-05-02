<?php
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
checkPermission(['admin', 'truongkhoa']);

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true);

try {
    if ($action === 'delete_subject') {
        $id = $_GET['id'] ?? '';
    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Thiếu id học phần']);
        exit;
    }

    // Xóa học phần
    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true, 'message' => 'Đã xóa học phần thành công']);
    exit;
}
    switch ($action) {
        case 'get_subjects':
            getSubjects();
            break;
        case 'get_all_subjects':
            getAllSubjects();
            break;
        case 'get_subject':
            getSubject();
            break;
        case 'save_subject':
            saveSubject();
            break;

        // ✅ Thêm hàm xử lý xóa học phần ở đây
        case 'delete_subject':
            deleteSubject();
            break;

        case 'get_topics':
            getTopics();
            break;
        case 'add_topic':
            addTopic();
            break;
        case 'update_topic':
            updateTopic();
            break;
        case 'delete_topic':
            deleteTopic();
            break;
        case 'upload_schedule':
            uploadSchedule();
            break;
        case 'get_uploaded_files':
            getUploadedFiles();
            break;
        case 'delete_file':
            deleteFile();
            break;
        case 'statistics':
            getStatistics();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Action không hợp lệ']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function getSubjects() {
    global $pdo;
    
    $stmt = $pdo->query("
        SELECT s.*, sp.program_code, tp.program_name 
        FROM subjects s 
        LEFT JOIN subject_program sp ON s.id = sp.subject_id 
        LEFT JOIN training_programs tp ON sp.program_code = tp.program_code 
        WHERE s.is_active = 1 
        ORDER BY s.subject_code
    ");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($subjects);
}

function getAllSubjects() {
    global $pdo;
    
    $stmt = $pdo->query("SELECT id, subject_code, subject_name FROM subjects WHERE is_active = 1 ORDER BY subject_code");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($subjects);
}

function getSubject() {
    global $pdo;
    
    $id = $_GET['id'];
    $stmt = $pdo->prepare("
        SELECT s.*, sp.program_code 
        FROM subjects s 
        LEFT JOIN subject_program sp ON s.id = sp.subject_id 
        WHERE s.id = ?
    ");
    $stmt->execute([$id]);
    $subject = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode($subject);
}

function saveSubject() {
    global $pdo;

    // Đọc dữ liệu từ form
    $subject_id = $_POST['subject_id'] ?? null;
    $program_code = $_POST['program_code'] ?? '';
    $subject_code = trim($_POST['subject_code'] ?? '');
    $subject_name = trim($_POST['subject_name'] ?? '');
    $credits = (int)($_POST['credits'] ?? 0);
    $theory_hours = (int)($_POST['theory_hours'] ?? 0);
    $practice_hours = (int)($_POST['practice_hours'] ?? 0);
    $semester = (int)($_POST['semester'] ?? 1);
    $is_compulsory = (int)($_POST['is_compulsory'] ?? 1);

    // Kiểm tra dữ liệu đầu vào
    if (empty($program_code) || empty($subject_code) || empty($subject_name)) {
        echo json_encode(['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin học phần và chọn chương trình đào tạo']);
        return;
    }

    // Kiểm tra trùng mã học phần
    $checkStmt = $pdo->prepare("SELECT id FROM subjects WHERE subject_code = ? AND id != ?");
    $checkStmt->execute([$subject_code, $subject_id ?: 0]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => '❌ Mã học phần đã tồn tại trong hệ thống']);
        return;
    }

    try {
        $pdo->beginTransaction();

        if ($subject_id) {
            // 🔹 Cập nhật học phần
            $stmt = $pdo->prepare("
                UPDATE subjects 
                SET subject_code = ?, subject_name = ?, credits = ?, 
                    theory_hours = ?, practice_hours = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$subject_code, $subject_name, $credits, $theory_hours, $practice_hours, $subject_id]);

            // 🔹 Cập nhật liên kết chương trình đào tạo
            $stmt = $pdo->prepare("
                UPDATE subject_program 
                SET program_code = ?, semester = ?, is_compulsory = ?
                WHERE subject_id = ?
            ");
            $stmt->execute([$program_code, $semester, $is_compulsory, $subject_id]);
        } else {
            // 🔹 Thêm mới học phần
            $stmt = $pdo->prepare("
                INSERT INTO subjects (subject_code, subject_name, credits, theory_hours, practice_hours, is_active, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())
            ");
            $stmt->execute([$subject_code, $subject_name, $credits, $theory_hours, $practice_hours]);
            $subject_id = $pdo->lastInsertId();

            // 🔹 Thêm liên kết chương trình đào tạo
            $stmt = $pdo->prepare("
                INSERT INTO subject_program (subject_id, program_code, semester, is_compulsory)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$subject_id, $program_code, $semester, $is_compulsory]);
        }

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => '✅ Lưu học phần thành công']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => '❌ Lỗi khi lưu học phần: ' . $e->getMessage()]);
    }
}

function deleteSubject() {
    global $pdo;
    
    $id = $_GET['id'];
    
    $pdo->beginTransaction();
    try {
        // Xóa liên kết chương trình
        $stmt = $pdo->prepare("DELETE FROM subject_program WHERE subject_id = ?");
        $stmt->execute([$id]);
        
        // Xóa đề mục
        $stmt = $pdo->prepare("DELETE FROM subject_topics WHERE subject_id = ?");
        $stmt->execute([$id]);
        
        // Xóa học phần (soft delete)
        $stmt = $pdo->prepare("UPDATE subjects SET is_active = 0 WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Xóa học phần thành công']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa học phần']);
    }
}

function getTopics() {
    global $pdo;
    
    $subject_id = $_GET['subject_id'];
    $stmt = $pdo->prepare("SELECT * FROM subject_topics WHERE subject_id = ? ORDER BY id");
    $stmt->execute([$subject_id]);
    $topics = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($topics);
}

function addTopic() {
    global $pdo;
    
    $subject_id = $_POST['subject_id'];
    $topic_title = $_POST['topic_title'];
    $content = $_POST['content'];
    $type = $_POST['type'];
    
    $stmt = $pdo->prepare("
        INSERT INTO subject_topics (subject_id, topic_title, content, type, created_at, updated_at) 
        VALUES (?, ?, ?, ?, NOW(), NOW())
    ");
    $stmt->execute([$subject_id, $topic_title, $content, $type]);
    
    echo json_encode(['success' => true, 'message' => 'Thêm đề mục thành công']);
}

function updateTopic() {
    global $pdo;
    
    $topic_id = $_POST['topic_id'];
    $field = $_POST['field'];
    $value = $_POST['value'];
    
    $allowed_fields = ['topic_title', 'content', 'type'];
    if (!in_array($field, $allowed_fields)) {
        echo json_encode(['success' => false, 'message' => 'Field không hợp lệ']);
        return;
    }
    
    $stmt = $pdo->prepare("UPDATE subject_topics SET $field = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$value, $topic_id]);
    
    echo json_encode(['success' => true, 'message' => 'Cập nhật thành công']);
}

function deleteTopic() {
    global $pdo;
    
    $id = $_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM subject_topics WHERE id = ?");
    $stmt->execute([$id]);
    
    echo json_encode(['success' => true, 'message' => 'Xóa đề mục thành công']);
}

function getStatistics() {
    global $pdo;
    
    $total_subjects = $pdo->query("SELECT COUNT(*) FROM subjects WHERE is_active = 1")->fetchColumn();
    $total_topics = $pdo->query("SELECT COUNT(*) FROM subject_topics")->fetchColumn();
    $total_files = $pdo->query("SELECT COUNT(*) FROM subject_schedules")->fetchColumn();
    
    echo json_encode([
        'total_subjects' => $total_subjects,
        'total_topics' => $total_topics,
        'total_files' => $total_files
    ]);
}

// Lưu ý: Các function upload_schedule, get_uploaded_files, delete_file cần được triển khai thêm
// dựa trên bảng subject_schedules (cần tạo bảng này nếu chưa có)
?>