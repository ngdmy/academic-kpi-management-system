document.addEventListener('DOMContentLoaded', function () {
    loadCycles();
    loadSemesters();

    // Event listeners
    document.getElementById('cycleFilter').addEventListener('change', () => {
        sessionStorage.setItem('faculty_report_cycle', document.getElementById('cycleFilter').value);
        loadReportData();
    });
    document.getElementById('semesterFilter').addEventListener('change', () => {
        sessionStorage.setItem('faculty_report_semester', document.getElementById('semesterFilter').value);
        loadReportData();
    });
    document.getElementById('searchKeyword').addEventListener('input', () => {
        sessionStorage.setItem('faculty_report_keyword', document.getElementById('searchKeyword').value);
    });
    document.getElementById('btnFilter').addEventListener('click', () => loadReportData(1));
    document.getElementById('exportBtn').addEventListener('click', exportToExcel);

    // Restore saved filter values
    restoreFilterValues();

    // Initial load will happen after filters are populated
});

function loadCycles() {
    $.ajax({
        url: '../ajax/truongkhoa/get_evaluation_cycles.php',
        method: 'GET',
        success: function (response) {
            if (response.success && response.data) {
                const select = document.getElementById('cycleFilter');
                select.innerHTML = '';

                // Check for saved value
                const savedCycle = sessionStorage.getItem('faculty_report_cycle');

                response.data.forEach(cycle => {
                    const option = document.createElement('option');
                    option.value = cycle.id;
                    option.textContent = cycle.cycle_name;

                    // Restore saved selection or select active cycle
                    if (savedCycle && cycle.id == savedCycle) {
                        option.selected = true;
                    } else if (!savedCycle && cycle.status === 'active') {
                        option.selected = true;
                    }
                    select.appendChild(option);
                });

                // Load data after cycles are loaded
                loadReportData();
            }
        }
    });
}

function restoreFilterValues() {
    // Restore keyword
    const savedKeyword = sessionStorage.getItem('faculty_report_keyword');
    if (savedKeyword) {
        document.getElementById('searchKeyword').value = savedKeyword;
    }
}

function loadSemesters() {
    // We can reuse get_semesters or similar if available, or just fetch from a new endpoint.
    // For now, let's assume valid data from get_subject_detail style logic or a dedicated endpoint.
    // Since we don't have a dedicated public 'get_semesters', we might need to rely on the backend report API 
    // to return available semesters or add a small helper. 
    // Let's check `ajax/truongkhoa/get_subject_detail.php` used `thoigian_hocky`.
    // Let's create a simple inline request or valid endpoint.
    // Actually, let's assume we can add `action=get_semesters` to `get_faculty_report_data.php` or use existing.
}

let currentPage = 1;

function loadReportData(page = 1) {
    currentPage = page;
    const cycleId = document.getElementById('cycleFilter').value;
    const semesterId = document.getElementById('semesterFilter').value; // Might be empty initially
    const keyword = document.getElementById('searchKeyword').value;

    const tbody = document.getElementById('reportTableBody');
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4"><div class="spinner-border text-primary"></div></td></tr>';

    $.ajax({
        url: '../ajax/truongkhoa/get_faculty_report_data.php',
        method: 'GET',
        data: {
            cycle_id: cycleId,
            semester_id: semesterId,
            keyword: keyword,
            page: page
        },
        success: function (response) {
            if (response.success) {
                renderTable(response.data);
                renderPagination(response.pagination);

                // If semesters were not loaded, maybe the API returned them?
                if (response.semesters && document.getElementById('semesterFilter').children.length === 0) {
                    const select = document.getElementById('semesterFilter');
                    const savedSemester = sessionStorage.getItem('faculty_report_semester');

                    select.innerHTML = '<option value="">-- Tất cả học kỳ --</option>';
                    response.semesters.forEach(sem => {
                        const opt = document.createElement('option');
                        opt.value = sem.id;
                        opt.textContent = sem.semester_name;

                        // Restore saved selection
                        if (savedSemester && sem.id == savedSemester) {
                            opt.selected = true;
                        }

                        select.appendChild(opt);
                    });
                }
            } else {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">${response.message}</td></tr>`;
            }
        },
        error: function () {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Lỗi kết nối server</td></tr>';
        }
    });
}

function renderTable(data) {
    const tbody = document.getElementById('reportTableBody');
    tbody.innerHTML = '';

    if (data.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Không tìm thấy dữ liệu</td></tr>';
        return;
    }

    data.forEach((item, index) => {
        const ratingBadge = getRatingBadge(item.final_score);

        const row = `
            <tr>
                <td class="text-center">${(currentPage - 1) * 10 + index + 1}</td>
                <td>
                    <div class="fw-bold"><a href="javascript:void(0)" onclick="viewTeacherDetail(${item.id})">${item.full_name}</a></div>
                    <div class="small text-muted">${item.email}</div>
                </td>
                <td class="text-center">${item.total_students || 0}</td>
                <td class="text-center">${item.total_hours || 0}</td>
                <td class="text-center">${item.total_kpi}</td>
                <td class="text-center text-success fw-bold">${item.completed_kpi}</td>
                <td class="text-center text-warning fw-bold">${item.pending_kpi}</td>
            </tr>
        `;
        tbody.innerHTML += row;
    });
}

function getRatingBadge(score) {
    if (!score) return '<span class="badge bg-secondary">Chưa đánh giá</span>';
    score = parseFloat(score);
    if (score >= 90) return '<span class="badge bg-success">Xuất sắc</span>';
    if (score >= 80) return '<span class="badge bg-primary">Tốt</span>';
    if (score >= 70) return '<span class="badge bg-info">Khá</span>';
    if (score >= 50) return '<span class="badge bg-warning">Trung bình</span>';
    return '<span class="badge bg-danger">Yếu</span>';
}

function renderPagination(pagination) {
    const ul = document.getElementById('pagination');
    ul.innerHTML = '';
    document.getElementById('tableInfo').textContent = `Hiển thị ${pagination.total_records} giảng viên`;

    if (pagination.total_pages <= 1) return;

    for (let i = 1; i <= pagination.total_pages; i++) {
        const li = document.createElement('li');
        li.className = `page-item ${i === pagination.current_page ? 'active' : ''}`;
        li.innerHTML = `<button class="page-link" onclick="loadReportData(${i})">${i}</button>`;
        ul.appendChild(li);
    }
}

function exportToExcel() {
    const cycleId = document.getElementById('cycleFilter').value;
    const semesterId = document.getElementById('semesterFilter').value;
    const keyword = document.getElementById('searchKeyword').value;

    // Validate required fields
    if (!cycleId || !semesterId) {
        alert('Vui lòng chọn Chu kỳ KPI và Học kỳ trước khi xuất Excel.');
        return;
    }

    window.location.href = `../ajax/truongkhoa/export_faculty_report.php?cycle_id=${cycleId}&semester_id=${semesterId}&keyword=${keyword}`;
}

function viewTeacherDetail(teacherId) {
    const cycleId = document.getElementById('cycleFilter').value;
    const semesterId = document.getElementById('semesterFilter').value;

    if (!cycleId || !semesterId) {
        alert('Vui lòng chọn Chu kỳ KPI và Học kỳ trước khi xem chi tiết.');
        return;
    }

    window.location.href = `faculty_report_detail.php?id=${teacherId}&cycle_id=${cycleId}&semester_id=${semesterId}`;
}
