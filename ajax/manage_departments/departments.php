<?php
require_once __DIR__ . '/../../includes/config.php'; 
require_once __DIR__ . '/../../includes/auth.php';
checkPermission(['admin']);

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {

        // ==================== KHOA ====================
        case 'get_departments':
            $sql = "SELECT 
                        d.id, 
                        d.department_code AS code, 
                        d.department_name AS name,  
                        u.full_name AS head_name,
                        u.id AS head_id,
                        d.description,
                        d.is_active,
                        d.created_at,
                        d.updated_at
                    FROM departments d
                    LEFT JOIN department_heads dh ON d.id = dh.department_id AND dh.is_active = 1
                    LEFT JOIN users u ON dh.user_id = u.id
                    ORDER BY d.department_name";
            
            $stmt = $pdo->query($sql);
            $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true, 
                'data' => $departments,
                'count' => count($departments)
            ]);
            break;

        // ==================== LƯU / CẬP NHẬT KHOA ====================
        case 'save_department':
            $id = $_POST['id'] ?? null;
            $name = trim($_POST['department_name']);
            $code = trim($_POST['department_code']);
            $head = $_POST['head_id'] ?? null; 
            
            // Validate dữ liệu
            if (empty($name) || empty($code)) {
                echo json_encode(['success' => false, 'message' => 'Tên khoa và mã khoa không được để trống']);
                break;
            }
            
            $pdo->beginTransaction();

            try {
                // 1. Cập nhật/Thêm Khoa vào bảng departments
                if ($id) {
                    $stmt = $pdo->prepare("UPDATE departments SET department_name=?, department_code=?, updated_at=NOW() WHERE id=?");
                    $stmt->execute([$name, $code, $id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO departments (department_name, department_code, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
                    $stmt->execute([$name, $code]);
                    $id = $pdo->lastInsertId();
                }

                // 2. Xử lý Trưởng khoa (Chỉ thực hiện nếu có ID Khoa và head được chọn)
                if ($id && $head && $head !== '') {
                    // A. Đặt Trưởng khoa cũ thành không hoạt động
                    $stmt = $pdo->prepare("UPDATE department_heads SET is_active = 0, end_date = NOW() WHERE department_id = ? AND is_active = 1");
                    $stmt->execute([$id]);

                    // B. Kiểm tra xem Trưởng khoa mới đã từng giữ chức vụ chưa
                    $stmt = $pdo->prepare("SELECT id FROM department_heads WHERE department_id = ? AND user_id = ?");
                    $stmt->execute([$id, $head]);
                    $existingHead = $stmt->fetch();

                    if ($existingHead) {
                        // Nếu đã từng giữ, cập nhật lại thành active
                        $stmt = $pdo->prepare("UPDATE department_heads SET is_active = 1, start_date = NOW(), end_date = NULL WHERE id = ?");
                        $stmt->execute([$existingHead['id']]);
                    } else {
                        // Nếu chưa từng giữ, thêm bản ghi mới
                        $stmt = $pdo->prepare("INSERT INTO department_heads (department_id, user_id, start_date, is_active) VALUES (?, ?, NOW(), 1)");
                        $stmt->execute([$id, $head]);
                    }
                }
                
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Lưu khoa thành công']);

            } catch (Throwable $e) {
                $pdo->rollBack();
                http_response_code(500); 
                echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
            }
            break;

        case 'delete_department':
            $id = $_POST['id'] ?? 0;
            
            if (empty($id)) {
                echo json_encode(['success' => false, 'message' => 'ID khoa không hợp lệ']);
                break;
            }
            
            try {
                $pdo->beginTransaction();
                
                // Xóa trưởng khoa trước
                $stmt = $pdo->prepare("DELETE FROM department_heads WHERE department_id = ?");
                $stmt->execute([$id]);
                
                // Sau đó xóa khoa
                $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
                $stmt->execute([$id]);
                
                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Đã xóa khoa thành công']);
            } catch (Throwable $e) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'message' => 'Lỗi khi xóa khoa: ' . $e->getMessage()]);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Hành động không hợp lệ']);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
}
?>