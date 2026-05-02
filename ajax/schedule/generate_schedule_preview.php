<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../includes/config.php';
require_once '../../includes/auth.php';

redirectIfNotLoggedIn();
checkPermission(['giangvien']);

header('Content-Type: application/json');

try {
    $class_code_id = $_POST['class_code_id'] ?? null;
    $sessions_per_week = intval($_POST['sessions_per_week'] ?? 0);
    $periods_per_session = intval($_POST['periods_per_session'] ?? 0);
    $selected_days = json_decode($_POST['selected_days'] ?? '[]', true);

    // Validation
    if (!$class_code_id || $sessions_per_week <= 0 || $periods_per_session <= 0 || empty($selected_days)) {
        throw new Exception('Thiếu thông tin bắt buộc');
    }

    if (count($selected_days) != $sessions_per_week) {
        throw new Exception('Số thứ được chọn phải bằng số buổi/tuần');
    }

    // Get semester dates, subject hours, and class code
    $sql = "
        SELECT t.start_date, t.end_date, s.theory_hours, s.practice_hours, s.id as subject_id, cc.class_code
        FROM class_code cc
        JOIN thoigian_hocky t ON cc.semester_id = t.id_nhhk
        JOIN subjects s ON cc.subject_id = s.id
        WHERE cc.id = ? AND cc.giangvien_id = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$class_code_id, $_SESSION['user_id']]);
    $semester = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$semester) {
        throw new Exception('Không tìm thấy thông tin học kỳ');
    }

    $start_date = new DateTime($semester['start_date']);
    $end_date = new DateTime($semester['end_date']);
    $subject_id = $semester['subject_id'];
    $class_code_str = $semester['class_code'];
    
    // Determine class type based on "BT" in class code
    $is_practice_class = (strpos($class_code_str, 'BT') !== false);
    
    // Override periods per session for practice classes
    if ($is_practice_class) {
        $periods_per_session = 6;
    }
    
    // Fetch teaching plans (priority)
    $stmt_plans = $pdo->prepare("
        SELECT tp.hours, tp.content, tp.type, st.topic_title 
        FROM teaching_plans tp 
        LEFT JOIN subject_topics st ON tp.topic_id = st.id 
        WHERE tp.subject_id = ? 
        ORDER BY tp.week_number ASC, tp.id ASC
    ");
    $stmt_plans->execute([$subject_id]);
    $all_plans = $stmt_plans->fetchAll(PDO::FETCH_ASSOC);

    $theory_plans = [];
    $practice_plans = [];
    $has_plans = !empty($all_plans);

    if ($has_plans) {
        foreach ($all_plans as $plan) {
            if ($plan['type'] === 'LT') {
                $theory_plans[] = $plan;
            } else {
                $practice_plans[] = $plan;
            }
        }
    } else {
        // Fallback to subject_topics
        try {
            $stmt_topics = $pdo->prepare("SELECT topic_title, content, type, hours FROM subject_topics WHERE subject_id = ? ORDER BY id ASC");
            $stmt_topics->execute([$subject_id]);
        } catch (Exception $e) {
            $stmt_topics = $pdo->prepare("SELECT topic_title, content, type, 0 as hours FROM subject_topics WHERE subject_id = ? ORDER BY id ASC");
            $stmt_topics->execute([$subject_id]);
        }
        $all_topics = $stmt_topics->fetchAll(PDO::FETCH_ASSOC);

        foreach ($all_topics as $topic) {
            if ($topic['type'] == 0) {
                $theory_plans[] = $topic;
            } else {
                $practice_plans[] = $topic;
            }
        }
    }

    // Filter plans based on class type
    $active_plans = $is_practice_class ? $practice_plans : $theory_plans;
    
    // Calculate total hours needed
    $total_plan_hours = 0;
    foreach ($active_plans as $p) {
        $total_plan_hours += floatval($p['hours'] ?? 0);
    }
    
    // If no hours defined in plans, fallback to subject total hours
    if ($total_plan_hours == 0) {
        $total_plan_hours = $is_practice_class ? intval($semester['practice_hours']) : intval($semester['theory_hours']);
    }
    
    // Calculate required sessions
    // If periods_per_session is 0 (shouldn't happen due to validation/override), default to 1
    $calc_periods = $periods_per_session > 0 ? $periods_per_session : 1;
    $required_sessions = ceil($total_plan_hours / $calc_periods);
    
    // If no plans/hours, default to 1 session just to show something? 
    // Or maybe 0? Let's ensure at least 1 if there are plans but no hours.
    if ($required_sessions == 0 && !empty($active_plans)) $required_sessions = count($active_plans);
    if ($required_sessions == 0) $required_sessions = 15; // Default fallback if nothing known

    // Helper function for bucket filling distribution
    function getSessionContent(&$plans, &$current_idx, &$current_hours_used, $session_capacity) {
        $content_list = [];
        $remaining_capacity = $session_capacity;
        
        while ($remaining_capacity > 0 && $current_idx < count($plans)) {
            $plan = $plans[$current_idx];
            $plan_hours = floatval($plan['hours'] ?? 0);
            
            if ($plan_hours <= 0) {
                $plan_hours = $session_capacity; // Default to full session if no hours
            }

            $hours_remaining_in_plan = $plan_hours - $current_hours_used;
            $hours_to_take = min($remaining_capacity, $hours_remaining_in_plan);
            
            $content_entry = [
                'title' => $plan['topic_title'],
                'content' => $plan['content']
            ];
            
            $exists = false;
            foreach ($content_list as $c) {
                if ($c['title'] === $content_entry['title'] && $c['content'] === $content_entry['content']) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $content_list[] = $content_entry;
            }
            
            $remaining_capacity -= $hours_to_take;
            $current_hours_used += $hours_to_take;
            
            if ($current_hours_used >= $plan_hours - 0.01) {
                $current_idx++;
                $current_hours_used = 0;
            }
        }
        
        $title_str = '';
        $content_str = '';
        foreach ($content_list as $c) {
            $title_str .= ($title_str ? '<br>' : '') . $c['title'];
            $content_str .= ($content_str ? '<br>' : '') . $c['content'];
        }
        
        return ['title' => $title_str, 'content' => $content_str];
    }
    
    // State for distribution
    $current_plan_idx = 0;
    $current_plan_hours_used = 0;
    
    // Vietnamese holidays
    $holidays = [
        '2025-01-01' => 'Tết Dương lịch',
        '2025-04-30' => '30/4',
        '2025-05-01' => 'Quốc tế Lao động',
        '2025-09-02' => 'Quốc khánh',
    ];

    // Generate SKELETON of all possible sessions
    $skeleton_sessions = [];
    $temp_date = clone $start_date;
    $week_number = 1;

    sort($selected_days);

    while ($temp_date <= $end_date) {
        $day_of_week = $temp_date->format('N') + 1;
        if ($day_of_week == 8) $day_of_week = 8;

        if (in_array($day_of_week, $selected_days)) {
             $date_str = $temp_date->format('Y-m-d');
             $note = isset($holidays[$date_str]) ? '🎉 ' . $holidays[$date_str] : '';
             
             $skeleton_sessions[] = [
                 'week' => $week_number,
                 'date' => $date_str,
                 'date_formatted' => $temp_date->format('d/m/Y'),
                 'day_of_week' => $day_of_week,
                 'day_name' => getDayName($day_of_week),
                 'periods' => $periods_per_session,
                 'note' => $note,
                 'timestamp' => $temp_date->getTimestamp() // for sorting if needed
             ];
        }
        $temp_date->modify('+1 day');
        if ($temp_date->format('N') == 1 && $temp_date > $start_date) $week_number++;
    }
    
    // Select sessions based on strategy
    $selected_sessions = [];
    
    if ($is_practice_class) {
        // Strategy: Late start (fill from end)
        // Take the LAST $required_sessions from skeleton
        // But we must respect holidays? Usually holidays are just notes.
        // If we want to skip holidays for teaching, we should filter them out first?
        // Current logic keeps holidays as sessions with notes.
        
        $total_available = count($skeleton_sessions);
        if ($total_available >= $required_sessions) {
            $selected_sessions = array_slice($skeleton_sessions, -$required_sessions);
        } else {
            $selected_sessions = $skeleton_sessions; // Take all if not enough
        }
    } else {
        // Strategy: Normal (fill from start)
        // Take the FIRST $required_sessions? Or fill until end date?
        // Usually theory classes run for the whole semester or until hours are done.
        // Let's fill until hours are done.
        
        $selected_sessions = array_slice($skeleton_sessions, 0, $required_sessions);
        // If required_sessions is just an estimate, maybe we should take more?
        // But "divide evenly" implies we fit content into available sessions.
        // If we have fixed content, we fit sessions to content.
        // Let's stick to fitting sessions to content (required_sessions).
    }
    
    // Generate final schedule with content
    $schedule = [];
    $content_type = $is_practice_class ? 'practice' : 'theory';
    
    // Use time-based distribution if we have plan hours
    $use_time_based = ($total_plan_hours > 0);
    
    // Fallback count-based index
    $current_count_idx = 0;
    $total_sessions_count = count($selected_sessions);

    foreach ($selected_sessions as $session) {
        $topic_title = '';
        $topic_content = '';
        
        if ($use_time_based) {
            $result = getSessionContent($active_plans, $current_plan_idx, $current_plan_hours_used, $periods_per_session);
            $topic_title = $result['title'];
            $topic_content = $result['content'];
        } else {
            // Count-based fallback
            if ($total_sessions_count > 0 && !empty($active_plans)) {
                $start_idx = floor($current_count_idx * count($active_plans) / $total_sessions_count);
                $end_idx = floor(($current_count_idx + 1) * count($active_plans) / $total_sessions_count);
                
                if ($start_idx == $end_idx && $start_idx < count($active_plans)) $end_idx = $start_idx + 1;
                
                for ($i = $start_idx; $i < $end_idx; $i++) {
                    if (isset($active_plans[$i])) {
                        $topic_title .= ($topic_title ? '<br>' : '') . $active_plans[$i]['topic_title'];
                        $topic_content .= ($topic_content ? '<br>' : '') . $active_plans[$i]['content'];
                    }
                }
                 if (!$topic_title && !empty($active_plans)) {
                     $topic_title = $active_plans[min($start_idx, count($active_plans)-1)]['topic_title'];
                     $topic_content = $active_plans[min($start_idx, count($active_plans)-1)]['content'];
                }
            }
            $current_count_idx++;
        }
        
        $session['content_type'] = $content_type;
        $session['topic_title'] = $topic_title;
        $session['topic_content'] = $topic_content;
        
        $schedule[] = $session;
    }

    // Count theory and practice sessions
    $theory_session_count = 0;
    $practice_session_count = 0;
    foreach ($schedule as $item) {
        if ($item['content_type'] === 'theory') {
            $theory_session_count++;
        } else {
            $practice_session_count++;
        }
    }
    
    $response = [
        'success' => true,
        'schedule' => $schedule,
        'total_sessions' => count($schedule),
        'total_periods' => count($schedule) * $periods_per_session,
        'theory_sessions' => $theory_session_count,
        'practice_sessions' => $practice_session_count,
        'theory_periods' => $theory_session_count * $periods_per_session,
        'practice_periods' => $practice_session_count * $periods_per_session
    ];
    
    // Add debug info if schedule is empty
    if (empty($schedule)) {
        $response['debug'] = [
            'start_date' => $start_date->format('Y-m-d'),
            'end_date' => $end_date->format('Y-m-d'),
            'selected_days' => $selected_days,
            'theory_hours' => $theory_hours,
            'practice_hours' => $practice_hours
        ];
    }
    
    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function getDayName($day) {
    $days = [
        2 => 'Thứ 2',
        3 => 'Thứ 3',
        4 => 'Thứ 4',
        5 => 'Thứ 5',
        6 => 'Thứ 6',
        7 => 'Thứ 7',
        8 => 'Chủ nhật'
    ];
    return $days[$day] ?? '';
}
