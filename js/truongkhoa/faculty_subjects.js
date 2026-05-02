document.addEventListener("DOMContentLoaded", () => {
    loadPrograms();
    loadSubjects(1);

    // Event listeners
    document.getElementById('searchKeyword').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            loadSubjects(1);
        }
    });
    document.getElementById('programFilter').addEventListener('change', () => loadSubjects(1));
    document.getElementById('assignmentFilter').addEventListener('change', () => loadSubjects(1));
});

function loadPrograms() {
    fetch("../ajax/truongkhoa/get_programs.php")
        .then(res => res.json())
        .then(data => {
            const select = document.getElementById("programFilter");
            if (data.success && data.data) {
                data.data.forEach(p => {
                    select.innerHTML += `<option value="${p.program_code}">${p.program_name}</option>`;
                });
            }
        })
        .catch(err => console.error('Error loading programs:', err));
}

function loadSubjects(page) {
    const keyword = document.getElementById('searchKeyword').value;
    const programCode = document.getElementById('programFilter').value;
    const assignmentStatus = document.getElementById('assignmentFilter').value;

    const tbody = document.getElementById('subjectsTable');
    tbody.innerHTML = '<tr><td colspan="6" class="text-center">Đang tải...</td></tr>';

    fetch(`../ajax/truongkhoa/get_subjects_list.php?page=${page}&keyword=${keyword}&program_code=${programCode}&assignment_status=${assignmentStatus}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                displaySubjects(data.data);
                setupPagination(data.pagination);

            } else {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${data.message}</td></tr>`;
            }
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Lỗi kết nối server</td></tr>';
        });
}

function displaySubjects(subjects) {
    const tbody = document.getElementById('subjectsTable');
    tbody.innerHTML = '';

    if (subjects.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">Không tìm thấy học phần nào</td></tr>';
        return;
    }

    subjects.forEach(s => {
        const statusBadge = s.assignment_status === 'assigned'
            ? '<span class="badge bg-success">Đã phân công</span>'
            : '<span class="badge bg-warning text-dark">Chưa phân công</span>';

        const row = `
            <tr>
                <td>${s.subject_code}</td>
                <td>
                    <a href="javascript:void(0)" class="text-decoration-none fw-bold" onclick="viewSubjectDetail(${s.id})">
                        ${s.subject_name}
                    </a>
                </td>
                <td class="text-center">${s.credits}</td>
                <td>${s.assigned_teachers || '<span class="text-muted">Chưa có</span>'}</td>
                <td class="text-center">${statusBadge}</td>
                <!-- <td class="text-center"> Thao tác removed </td> -->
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
            <button class="page-link" onclick="loadSubjects(${pagination.current_page - 1})">Trước</button>
        </li>
    `;

    // Pages
    for (let i = 1; i <= pagination.total_pages; i++) {
        nav.innerHTML += `
            <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                <button class="page-link" onclick="loadSubjects(${i})">${i}</button>
            </li>
        `;
    }

    // Next
    nav.innerHTML += `
        <li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
            <button class="page-link" onclick="loadSubjects(${pagination.current_page + 1})">Sau</button>
        </li>
    `;
}



function viewSubjectDetail(subjectId) {
    const modal = new bootstrap.Modal(document.getElementById('subjectDetailModal'));

    // Reset modal
    document.getElementById('subjectCodeDetail').textContent = '...';
    document.getElementById('subjectNameDetail').textContent = '...';
    document.getElementById('creditsDetail').textContent = '...';
    document.getElementById('theoryHoursDetail').textContent = '...';
    document.getElementById('practiceHoursDetail').textContent = '...';
    document.getElementById('assignmentsList').innerHTML = '<i>Đang tải...</i>';
    document.getElementById('assignmentsList').innerHTML = '<i>Đang tải...</i>';
    // document.getElementById('assignTeacherSelect').innerHTML = '<option value="">-- Chọn giảng viên --</option>';

    modal.show();

    fetch(`../ajax/truongkhoa/get_subject_detail.php?id=${subjectId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const subject = data.data.subject;
                const assignments = data.data.assignments;
                const availableTeachers = data.data.available_teachers;

                // Display subject info
                document.getElementById('subjectCodeDetail').textContent = subject.subject_code;
                document.getElementById('subjectNameDetail').textContent = subject.subject_name;
                document.getElementById('creditsDetail').textContent = subject.credits;
                document.getElementById('theoryHoursDetail').textContent = subject.theory_hours || 0;
                document.getElementById('practiceHoursDetail').textContent = subject.practice_hours || 0;
                document.getElementById('descriptionDetail').textContent = subject.description || 'Không có mô tả';

                // Display assignments
                const assignmentsList = document.getElementById('assignmentsList');
                if (assignments && assignments.length > 0) {
                    let html = '<ul class="list-group">';
                    assignments.forEach(a => {
                        html += `
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${a.full_name}</strong><br>
                                    <small class="text-muted">${a.email}</small>
                                </div>
                                <span class="badge bg-primary rounded-pill">
                                    HK${a.semester} - ${a.academic_year}
                                </span>
                            </li>
                        `;
                    });
                    html += '</ul>';
                    assignmentsList.innerHTML = html;
                } else {
                    assignmentsList.innerHTML = '<p class="text-muted">Chưa có phân công nào.</p>';
                }

                // Removed teacher/semester population logic as form is removed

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

// Function assignTeacher removed
