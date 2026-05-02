        <?php
        require_once '../../includes/config.php';
        require_once '../../includes/auth.php';

        header('Content-Type: application/json');

        try {
            checkPermission(['admin', 'truongkhoa']);
            
            $departmentId = $_GET['department_id'] ?? '';
            
            if (!$departmentId) {
                echo json_encode(['success' => false, 'message' => 'Thiếu department_id']);
                exit;
            }
            
            $sql = "SELECT program_code, program_name 
                    FROM training_programs 
                    WHERE department_id = ? 
                    ORDER BY program_name";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$departmentId]);
            $programs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'data' => $programs
            ]);
            
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi: ' . $e->getMessage()
            ]);
        }
        ?>