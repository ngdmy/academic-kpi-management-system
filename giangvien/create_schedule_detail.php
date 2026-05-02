<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);

$schedule_id = $_GET['schedule_id'] ?? '';
$class_code_id = $_GET['class_code_id'] ?? '';
$subject_id = $_GET['subject_id'] ?? '';

// Lấy thông tin chi tiết từ database
$stmt = $pdo->prepare("
    SELECT 
        s.subject_code, s.subject_name, s.credits, s.theory_hours, s.practice_hours,
        cn.class_code,
        sem.nam_hocky as semester_text,
        tp.program_name,
        sch.week_start, sch.week_end
    FROM subjects s
    LEFT JOIN class_code cn ON cn.id = ?
    LEFT JOIN schedules sch ON sch.id = ?
    LEFT JOIN thoigian_hocky sem ON sem.id_nhhk = sch.semester_id
    LEFT JOIN training_programs tp ON tp.program_code = sch.program_code
    WHERE s.id = ?
");
$stmt->execute([$class_code_id, $schedule_id, $subject_id]);
$subject_info = $stmt->fetch(PDO::FETCH_ASSOC);

// Lấy danh sách chủ đề từ bảng full_texts
$stmt = $pdo->prepare("SELECT * FROM subject_topics WHERE subject_id = ? ORDER BY id");
$stmt->execute([$subject_id]);
$topics = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo Lịch Trình Chi Tiết - Hệ thống KPI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .card {
            border: none;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            margin-bottom: 1.5rem;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom: none;
        }
        .subject-info {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 1rem;
            border-radius: 0.375rem;
        }
        .weekday-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 0.75rem;
            margin: 1rem 0;
        }
        .weekday-item {
            border: 2px solid #e9ecef;
            border-radius: 0.5rem;
            padding: 0.75rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .weekday-item:hover {
            border-color: #667eea;
            background-color: #f8f9ff;
        }
        .weekday-item.selected {
            border-color: #667eea;
            background-color: #667eea;
            color: white;
        }
        .weekday-item input {
            display: none;
        }
        .session-badge {
            background: #28a745;
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            margin-left: 0.5rem;
        }
        .schedule-timeline {
            border-left: 3px solid #667eea;
            padding-left: 1.5rem;
            margin-left: 0.5rem;
        }
        .timeline-item {
            position: relative;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: white;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -1.65rem;
            top: 1.5rem;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #667eea;
            border: 3px solid white;
        }
        .progress-bar-custom {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        .main-content-container {
            margin-left: 280px;
            margin-top: 80px;
            transition: all 0.3s ease;
            padding: 20px;
            width: calc(100% - 280px);
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <?php include '../includes/sidebar.php'; ?>
    <div class="main-content-container">
        <!-- Thông tin môn học -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="fas fa-book me-2"></i>Thông tin môn học</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5><?php echo htmlspecialchars($subject_info['subject_code'] . ' - ' . $subject_info['subject_name']); ?></h5>
                                <p class="mb-1"><strong>Lớp:</strong> <?php echo htmlspecialchars($subject_info['class_code']); ?></p>
                                <p class="mb-1"><strong>Chương trình:</strong> <?php echo htmlspecialchars($subject_info['program_name']); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-1"><strong>Số tín chỉ:</strong> <?php echo htmlspecialchars($subject_info['credits']); ?></p>
                                <p class="mb-1"><strong>Giờ lý thuyết:</strong> <?php echo htmlspecialchars($subject_info['theory_hours']); ?> giờ</p>
                                <p class="mb-1"><strong>Giờ thực hành:</strong> <?php echo htmlspecialchars($subject_info['practice_hours']); ?> giờ</p>
                                <p class="mb-1"><strong>Học kỳ:</strong> <?php echo htmlspecialchars($subject_info['semester_text']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Form thiết lập lịch học -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Thiết lập lịch học</h4>
                    </div>
                    <div class="card-body">
                        <form id="scheduleDetailForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="sessionsPerWeek" class="form-label">Số buổi trong tuần</label>
                                    <input type="number" class="form-control" id="sessionsPerWeek" min="1" max="7" value="" required>
                                    <div class="form-text">Số buổi học mỗi tuần (1-7 buổi)</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="periodsPerSession" class="form-label">Số tiết mỗi buổi</label>
                                    <input type="number" class="form-control" id="periodsPerSession" min="1" max="10" value="" required>
                                    <div class="form-text">Số tiết học mỗi buổi (1-10 tiết)</div>
                                </div>
                            </div>

                            <!-- Chọn thứ trong tuần -->
                            <div class="mb-3">
                                <label class="form-label">Chọn thứ học trong tuần</label>
                                <div class="weekday-grid" id="weekdaySelection">
                                    <!-- Các ô chọn thứ sẽ được tạo động -->
                                </div>
                                <div class="form-text">Chọn các ngày trong tuần bằng cách click vào ô tương ứng</div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-magic me-2"></i>Tạo Lịch Trình Tự Động
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Thống kê -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Thống kê</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="text-primary fw-bold fs-4" id="totalSessions">0</div>
                                <small class="text-muted">Tổng buổi học</small>
                            </div>
                            <div class="col-4">
                                <div class="text-success fw-bold fs-4" id="totalPeriods">0</div>
                                <small class="text-muted">Tổng số tiết</small>
                            </div>
                            <div class="col-4">
                                <div class="text-info fw-bold fs-4" id="totalWeeks">0</div>
                                <small class="text-muted">Số tuần</small>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="progress-bar-custom">
                                <div class="progress-fill" id="progressFill" style="width: 0%"></div>
                            </div>
                            <div class="text-center mt-2">
                                <small class="text-muted" id="progressText">Chưa có dữ liệu</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kết quả lịch trình -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4 class="mb-0"><i class="fas fa-list-alt me-2"></i>Lịch trình chi tiết</h4>
                    </div>
                    <div class="card-body">
                        <div id="scheduleResult" style="display: none;">
                            <div class="schedule-timeline" id="scheduleContent">
                                <!-- Nội dung lịch trình sẽ được hiển thị ở đây -->
                            </div>
                            <div class="mt-3 text-end">
                                <button class="btn btn-success" id="saveScheduleBtn">
                                    <i class="fas fa-save me-2"></i>Lưu Lịch Trình
                                </button>
                                <button class="btn btn-outline-secondary" id="printScheduleBtn">
                                    <i class="fas fa-print me-2"></i>In Lịch Trình
                                </button>
                            </div>
                        </div>
                        <div id="emptyState" class="text-center py-5">
                            <i class="fas fa-calendar-plus fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Chưa có lịch trình</h5>
                            <p class="text-muted">Hãy thiết lập thông tin và nhấn "Tạo Lịch Trình Tự Động"</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const weekdays = [
            { id: 2, name: 'Thứ 2' },
            { id: 3, name: 'Thứ 3' },
            { id: 4, name: 'Thứ 4' },
            { id: 5, name: 'Thứ 5' },
            { id: 6, name: 'Thứ 6' },
            { id: 7, name: 'Thứ 7' },
            { id: 8, name: 'Chủ nhật' }
        ];

        let selectedWeekdays = [];

        // Khởi tạo grid chọn thứ
        function initializeWeekdayGrid() {
            const container = document.getElementById('weekdaySelection');
            container.innerHTML = '';
            
            weekdays.forEach(day => {
                const dayElement = document.createElement('div');
                dayElement.className = 'weekday-item';
                dayElement.innerHTML = `
                    ${day.name}
                    <input type="checkbox" value="${day.id}" id="day-${day.id}">
                `;
                dayElement.addEventListener('click', function() {
                    const checkbox = this.querySelector('input');
                    checkbox.checked = !checkbox.checked;
                    
                    if (checkbox.checked) {
                        this.classList.add('selected');
                        selectedWeekdays.push(day.id);
                    } else {
                        this.classList.remove('selected');
                        selectedWeekdays = selectedWeekdays.filter(d => d !== day.id);
                    }
                    
                    updateStatistics();
                    validateForm();
                });
                container.appendChild(dayElement);
            });
        }

        // Cập nhật thống kê
        function updateStatistics() {
            const sessionsPerWeek = parseInt(document.getElementById('sessionsPerWeek').value) || 0;
            const periodsPerSession = parseInt(document.getElementById('periodsPerSession').value) || 0;
            const selectedDays = selectedWeekdays.length;

            const totalSessions = sessionsPerWeek * calculateWeeks();
            const totalPeriods = totalSessions * periodsPerSession;

            document.getElementById('totalSessions').textContent = totalSessions;
            document.getElementById('totalPeriods').textContent = totalPeriods;
            document.getElementById('totalWeeks').textContent = calculateWeeks();

            // Cập nhật progress bar
            const totalHours = <?php echo $subject_info['theory_hours'] + $subject_info['practice_hours']; ?>;
            const completedHours = Math.min(totalPeriods, totalHours);
            const progress = (completedHours / totalHours) * 100;
            
            document.getElementById('progressFill').style.width = `${progress}%`;
            document.getElementById('progressText').textContent = 
                `${completedHours}/${totalHours} giờ (${Math.round(progress)}%)`;
        }

        // Tính số tuần dựa trên ngày bắt đầu và kết thúc
        function calculateWeeks() {
            const startDate = new Date('<?php echo $subject_info['week_start']; ?>');
            const endDate = new Date('<?php echo $subject_info['week_end']; ?>');
            const diffTime = Math.abs(endDate - startDate);
            const diffWeeks = Math.ceil(diffTime / (1000 * 60 * 60 * 24 * 7));
            return diffWeeks || 15; // Mặc định 15 tuần nếu không có dữ liệu
        }

        // Validate form
        function validateForm() {
            const sessionsPerWeek = parseInt(document.getElementById('sessionsPerWeek').value);
            const submitBtn = document.querySelector('#scheduleDetailForm button[type="submit"]');
            
            if (selectedWeekdays.length === sessionsPerWeek) {
                submitBtn.disabled = false;
            } else {
                submitBtn.disabled = true;
            }
        }

        // Tạo lịch trình
        function createSchedulePlan() {
            const sessionsPerWeek = parseInt(document.getElementById('sessionsPerWeek').value);
            const periodsPerSession = parseInt(document.getElementById('periodsPerSession').value);
            const totalWeeks = calculateWeeks();

            // Ẩn empty state và hiển thị kết quả
            document.getElementById('emptyState').style.display = 'none';
            document.getElementById('scheduleResult').style.display = 'block';

            // Tạo nội dung lịch trình
            const scheduleContent = document.getElementById('scheduleContent');
            scheduleContent.innerHTML = '';

            // Logic phân chia nội dung học phần vào các buổi học
            // Dựa trên số buổi, số tiết và nội dung từ bảng full_texts
            const topics = <?php echo json_encode($topics); ?>;
            
            let currentTopicIndex = 0;
            let weekNumber = 1;

            while (currentTopicIndex < topics.length && weekNumber <= totalWeeks) {
                const weekItem = document.createElement('div');
                weekItem.className = 'timeline-item';
                weekItem.innerHTML = `
                    <h6 class="text-primary">Tuần ${weekNumber}</h6>
                    <div class="week-sessions">
                        ${generateWeekSessions(weekNumber, topics, currentTopicIndex, periodsPerSession)}
                    </div>
                `;
                scheduleContent.appendChild(weekItem);
                weekNumber++;
                // Cập nhật currentTopicIndex dựa trên số buổi đã xử lý
                currentTopicIndex += sessionsPerWeek;
            }

            updateStatistics();
        }

        // Tạo nội dung các buổi học trong tuần
        function generateWeekSessions(weekNumber, topics, startIndex, periodsPerSession) {
            let html = '';
            const sessionsCount = Math.min(selectedWeekdays.length, topics.length - startIndex);

            for (let i = 0; i < sessionsCount; i++) {
                const topicIndex = startIndex + i;
                if (topicIndex >= topics.length) break;

                const topic = topics[topicIndex];
                const weekday = weekdays.find(d => d.id === selectedWeekdays[i]);
                
                html += `
                    <div class="session-item mb-2 p-2 border rounded">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>${weekday.name}</strong>
                            <span class="badge bg-primary">${periodsPerSession} tiết</span>
                        </div>
                        <div class="topic-content mt-1">
                            <strong>${topic.topic_title}</strong>
                            <p class="mb-0 text-muted small">${topic.content.substring(0, 100)}...</p>
                            <span class="badge ${topic.type == 0 ? 'bg-info' : 'bg-warning'} mt-1">
                                ${topic.type == 0 ? 'Lý thuyết' : 'Thực hành'}
                            </span>
                        </div>
                    </div>
                `;
            }
            return html;
        }

        // Lưu lịch trình
        document.getElementById('saveScheduleBtn').addEventListener('click', function() {
            // Gọi API để lưu lịch trình vào database
            const scheduleData = {
                schedule_id: '<?php echo $schedule_id; ?>',
                class_code_id: '<?php echo $class_code_id; ?>',
                subject_id: '<?php echo $subject_id; ?>',
                sessions_per_week: document.getElementById('sessionsPerWeek').value,
                periods_per_session: document.getElementById('periodsPerSession').value,
                selected_weekdays: selectedWeekdays,
                total_weeks: calculateWeeks()
            };

            fetch('../ajax/save_schedule_detail.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(scheduleData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Lưu lịch trình thành công!');
                } else {
                    alert('Lỗi khi lưu lịch trình: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Lỗi khi lưu lịch trình');
            });
        });

        // In lịch trình
        document.getElementById('printScheduleBtn').addEventListener('click', function() {
            window.print();
        });

        // Event listeners
        document.getElementById('sessionsPerWeek').addEventListener('change', function() {
            selectedWeekdays = [];
            initializeWeekdayGrid();
            updateStatistics();
            validateForm();
        });

        document.getElementById('periodsPerSession').addEventListener('change', updateStatistics);

        document.getElementById('scheduleDetailForm').addEventListener('submit', function(e) {
            e.preventDefault();
            createSchedulePlan();
        });

        // Khởi tạo
        document.addEventListener('DOMContentLoaded', function() {
            initializeWeekdayGrid();
            updateStatistics();
            validateForm();
        });
    </script>
    <script>
        // JavaScript cho toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.body.classList.toggle('collapsed');
        });

        // JavaScript cho mobile menu
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('mobile-open');
        });

        // Đóng sidebar khi click ra ngoài trên mobile
        document.addEventListener('click', function(event) {
            const sidebar = document.querySelector('.sidebar');
            const mobileToggle = document.getElementById('mobileMenuToggle');
            
            if (window.innerWidth <= 768 && 
                !sidebar.contains(event.target) && 
                !mobileToggle.contains(event.target)) {
                sidebar.classList.remove('mobile-open');
            }
        });
    </script>
</body>
</html>