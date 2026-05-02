document.addEventListener("DOMContentLoaded", () => {
    loadTeachers(1);

    // Event listeners for filters
    document.getElementById('statusFilter').addEventListener('change', () => loadTeachers(1));
    document.getElementById('kpiFilter').addEventListener('change', () => loadTeachers(1));
    document.getElementById('searchKeyword').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            loadTeachers(1);
        }
    });
});

function loadTeachers(page) {
    const keyword = document.getElementById('searchKeyword').value;
    const status = document.getElementById('statusFilter').value;
    const kpiStatus = document.getElementById('kpiFilter').value;

    const tbody = document.getElementById('teachersTable');
    tbody.innerHTML = '<tr><td colspan="6" class="text-center">Đang tải...</td></tr>';

    fetch(`../ajax/truongkhoa/get_teachers.php?page=${page}&keyword=${keyword}&status=${status}&kpi_status=${kpiStatus}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                displayTeachers(data.data);
                setupPagination(data.pagination);
                updateStats(data.stats);
            } else {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${data.message}</td></tr>`;
            }
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Lỗi kết nối server</td></tr>';
        });
}

function displayTeachers(teachers) {
    const tbody = document.getElementById('teachersTable');
    tbody.innerHTML = '';

    if (teachers.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">Không tìm thấy giảng viên nào</td></tr>';
        return;
    }

    teachers.forEach(t => {
        const statusBadge = t.is_active == 1
            ? '<span class="badge bg-success">Đang hoạt động</span>'
            : '<span class="badge bg-secondary">Không hoạt động</span>';

        const row = `
            <tr>
                <td>${t.full_name}</td>
                <td>${t.email}</td>
                <td>${statusBadge}</td>
                <td class="text-center">${t.subject_count}</td>
                <td>
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-info" role="progressbar" 
                             style="width: ${t.kpi_progress}%" 
                             aria-valuenow="${t.kpi_progress}" aria-valuemin="0" aria-valuemax="100">
                            ${t.kpi_progress}%
                        </div>
                    </div>
                </td>
                <td class="text-center">
                    <button class="btn btn-sm btn-info text-white" onclick="viewTeacherDetail(${t.id})">
                        <i class="fas fa-eye"></i> Chi tiết
                    </button>
                </td>
            </tr>
        `;
        tbody.innerHTML += row;
    });
}

function setupPagination(pagination) {
    const nav = document.getElementById('pagination');
    nav.innerHTML = '';

    if (pagination.total_pages <= 1) return;

    // Previous
    nav.innerHTML += `
        <li class="page-item ${pagination.current_page === 1 ? 'disabled' : ''}">
            <button class="page-link" onclick="loadTeachers(${pagination.current_page - 1})">Trước</button>
        </li>
    `;

    // Pages
    for (let i = 1; i <= pagination.total_pages; i++) {
        nav.innerHTML += `
            <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                <button class="page-link" onclick="loadTeachers(${i})">${i}</button>
            </li>
        `;
    }

    // Next
    nav.innerHTML += `
        <li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
            <button class="page-link" onclick="loadTeachers(${pagination.current_page + 1})">Sau</button>
        </li>
    `;
}

function updateStats(stats) {
    if (stats) {
        document.getElementById('totalTeachers').textContent = stats.total;
        document.getElementById('activeTeachers').textContent = stats.active;
        document.getElementById('pendingKPI').textContent = stats.pending_kpi;
    }
}

function viewTeacherDetail(teacherId) {
    const modal = new bootstrap.Modal(document.getElementById('teacherDetailModal'));

    // Reset modal content
    document.getElementById('teacherNameModalTitle').textContent = '...';
    document.getElementById('teacherName').textContent = '...';
    document.getElementById('teacherEmail').textContent = '...';
    document.getElementById('teacherStatus').textContent = '...';
    document.getElementById('teachingLoadNumber').textContent = '0';
    document.getElementById('subjectHistoryList').innerHTML = '<i>Đang tải...</i>';
    document.getElementById('kpiProgressBar').style.width = '0%';
    document.getElementById('kpiProgressText').textContent = '0%';

    modal.show();

    fetch(`../ajax/truongkhoa/get_teacher_detail.php?id=${teacherId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const t = data.data;

                // Basic Info
                document.getElementById('teacherNameModalTitle').textContent = t.full_name;
                document.getElementById('teacherName').textContent = t.full_name;
                document.getElementById('teacherEmail').textContent = t.email;
                document.getElementById('teacherStatus').textContent = t.is_active == 1 ? 'Đang hoạt động' : 'Không hoạt động';

                // Teaching Load
                document.getElementById('teachingLoadNumber').textContent = t.teaching_load || 0;

                // Subjects
                const subjectList = document.getElementById('subjectHistoryList');
                if (t.subjects && t.subjects.length > 0) {
                    let html = '<ul class="list-group">';
                    t.subjects.forEach(s => {
                        html += `<li class="list-group-item d-flex justify-content-between align-items-center">
                            ${s.subject_name} (${s.subject_code})
                            <span class="badge bg-primary rounded-pill">${s.credits} TC</span>
                        </li>`;
                    });
                    html += '</ul>';
                    subjectList.innerHTML = html;
                } else {
                    subjectList.innerHTML = '<p class="text-muted">Chưa được phân công học phần nào.</p>';
                }

                // KPI
                const kpiPercent = t.kpi_progress || 0;
                document.getElementById('kpiProgressBar').style.width = `${kpiPercent}%`;
                document.getElementById('kpiProgressBar').setAttribute('aria-valuenow', kpiPercent);
                document.getElementById('kpiProgressBar').textContent = `${kpiPercent}%`;
                document.getElementById('kpiProgressText').textContent = `${kpiPercent}%`;

            } else {
                alert(data.message);
                modal.hide();
            }
        })
        .catch(err => {
            console.error(err);
            alert('Lỗi khi tải thông tin chi tiết');
            modal.hide();
        });
}
