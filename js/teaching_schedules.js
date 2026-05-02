document.addEventListener('DOMContentLoaded', function () {
    // ==========================================
    // 🎓 PHẦN DÀNH CHO GIẢNG VIÊN (LECTURER)
    // ==========================================
    const semesterSelect = document.getElementById('semester');
    const subjectSelect = document.getElementById('subject');
    const subjectInfo = document.getElementById('subjectInfo');
    const subjectCredits = document.getElementById('subjectCredits');
    const subjectHours = document.getElementById('subjectHours');
    const scheduleForm = document.getElementById('scheduleForm');
    const messageDiv = document.getElementById('message');
    const scheduleTableBody = document.getElementById('scheduleTableBody');
    const createClassBtn = document.getElementById('createClassBtn');
    const classCodeInput = document.getElementById('classCode');
    const addClassCodeBtn = document.getElementById('addClassCodeBtn');
    const programSelect = document.getElementById('program');
    const submitBtn = document.getElementById('submitBtn');
    const cancelEditBtn = document.getElementById('cancelEditBtn');
    const editIdInput = document.getElementById('editId');

    // Biến toàn cục cho Giảng viên
    let currentDeleteId = null;
    let schedules = [];
    let currentFilters = {
        subjectId: null,
        semesterId: null
    };

    // Chỉ chạy logic Giảng viên nếu có element tương ứng
    if (scheduleTableBody && !document.getElementById('schedulesTableBody')) { // schedulesTableBody là của Admin

        // Ẩn dropdown học kỳ nếu tồn tại (vì đã bỏ lọc theo học kỳ)
        if (semesterSelect) {
            const parent = semesterSelect.closest('.col-md-6');
            if (parent) parent.style.display = 'none';
        }

        // Tải danh sách môn học (tất cả)
        loadSubjects();
        // Tải danh sách lớp học phần đã tạo (tất cả)
        loadSchedules();

        // Enable subject select ngay lập tức
        if (subjectSelect) subjectSelect.disabled = false;

        // Sự kiện khi chọn môn học
        if (subjectSelect) {
            subjectSelect.addEventListener('change', function () {
                const subjectId = this.value;
                currentFilters.subjectId = subjectId;

                if (subjectId) {
                    loadSubjectInfo(subjectId);
                    if (subjectInfo) subjectInfo.style.display = 'block';
                    loadSchedules(subjectId, semesterSelect ? semesterSelect.value : null);
                } else {
                    if (subjectInfo) subjectInfo.style.display = 'none';
                    loadSchedules();
                }
            });
        }

        // Xử lý submit form tạo lịch trình
        if (scheduleForm) {
            scheduleForm.addEventListener('submit', function (e) {
                e.preventDefault();
                if (editIdInput && editIdInput.value) {
                    updateSchedule();
                } else {
                    // createSchedule(); 
                }
            });
        }

        // Hủy chỉnh sửa
        if (cancelEditBtn) {
            cancelEditBtn.addEventListener('click', function () {
                resetForm();
            });
        }

        // 🌟 Thêm chức năng "Tạo mã lớp" và lưu vào DB
        if (addClassCodeBtn) {
            addClassCodeBtn.addEventListener('click', function (e) {
                e.preventDefault();

                const code = classCodeInput.value.trim();
                const subjectId = subjectSelect.value;
                const selectedOption = subjectSelect.options[subjectSelect.selectedIndex];

                if (!subjectId) return showMessage('Vui lòng chọn môn học', 'warning');

                const programCode = selectedOption.getAttribute('data-program-code');
                const semesterId = selectedOption.getAttribute('data-semester-id');

                if (!semesterId) return showMessage('Không xác định được học kỳ của môn học', 'error');
                if (!code) return showMessage('Vui lòng nhập mã lớp', 'warning');

                const formData = new FormData();
                formData.append('classCode', code);
                formData.append('semester', semesterId);
                formData.append('subject', subjectId);
                formData.append('program_code', programCode);

                addClassCodeBtn.disabled = true;
                addClassCodeBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang tạo...';

                fetch('../ajax/schedule/create_class_code.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            classCodeInput.value = '';
                            showMessage('Tạo mã lớp thành công!', 'success');
                            loadSchedules(currentFilters.subjectId);
                        } else {
                            showMessage(data.message || 'Lỗi khi tạo mã lớp', 'error');
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        showMessage('Lỗi khi gửi yêu cầu lên server', 'error');
                    })
                    .finally(() => {
                        addClassCodeBtn.disabled = false;
                        addClassCodeBtn.innerHTML = 'Tạo Lớp';
                    });
            });
        }

        // Hàm tải danh sách môn học (tất cả)
        function loadSubjects() {
            if (!subjectSelect) return;

            fetch('../ajax/schedule/get_subjects_teaching.php')
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        subjectSelect.innerHTML = '<option value="">-- Chọn môn học --</option>';
                        data.subjects.forEach(sub => {
                            const option = document.createElement('option');
                            option.value = sub.subject_id;
                            option.textContent = `${sub.subject_code} - ${sub.subject_name} (${sub.program_code})`;
                            option.setAttribute('data-program-code', sub.program_code);
                            option.setAttribute('data-credits', sub.credits);
                            option.setAttribute('data-theory-hours', sub.theory_hours);
                            option.setAttribute('data-practice-hours', sub.practice_hours);
                            option.setAttribute('data-semester-id', sub.semester_id);
                            subjectSelect.appendChild(option);
                        });
                    } else {
                        showMessage(data.message || 'Không tìm thấy môn học.', 'error');
                        subjectSelect.innerHTML = '<option value="">(Không có dữ liệu)</option>';
                    }
                })
                .catch(err => {
                    console.error('Error loading subjects:', err);
                    showMessage('Lỗi khi tải danh sách môn học.', 'error');
                });
        }

        // Hàm tải thông tin môn học
        function loadSubjectInfo(subjectId) {
            if (!subjectSelect) return;
            const selectedOption = subjectSelect.options[subjectSelect.selectedIndex];
            const credits = selectedOption.getAttribute('data-credits');
            const theoryHours = selectedOption.getAttribute('data-theory-hours');
            const practiceHours = selectedOption.getAttribute('data-practice-hours');

            if (subjectCredits) subjectCredits.textContent = `Số tín chỉ: ${credits}`;
            if (subjectHours) subjectHours.textContent = `Số giờ: ${theoryHours} LT - ${practiceHours} TH`;
        }

        // Hàm cập nhật lịch trình
        function updateSchedule() {
            const formData = new FormData(scheduleForm);
            formData.append('id', editIdInput.value);

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang cập nhật...';
            }

            fetch('../ajax/schedule/update_schedule.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showMessage(data.message, 'success');
                        resetForm();
                        loadSchedules(currentFilters.subjectId);
                    } else {
                        showMessage(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error updating schedule:', error);
                    showMessage('Có lỗi xảy ra khi cập nhật lịch trình', 'error');
                })
                .finally(() => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = 'Cập nhật';
                    }
                });
        }

        // Hàm tải danh sách lịch trình
        function loadSchedules(subjectId = null, semesterId = null) {
            if (subjectId !== undefined && subjectId !== null) currentFilters.subjectId = subjectId;
            if (semesterId !== undefined) currentFilters.semesterId = semesterId;

            let url = '../ajax/manage_schedule/get_schedule.php';
            if (currentFilters.semesterId) {
                url += `?semester_id=${currentFilters.semesterId}`;
            }

            if (!scheduleTableBody) return;

            scheduleTableBody.innerHTML = '<tr><td colspan="5" class="text-center">🔄 Đang tải...</td></tr>';

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        scheduleTableBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted">${data.message}</td></tr>`;
                        return;
                    }

                    let schedules = data.schedules;
                    window.schedules = schedules;

                    if (currentFilters.subjectId) {
                        schedules = schedules.filter(s => s.subject_id == currentFilters.subjectId);
                    }

                    if (schedules.length === 0) {
                        scheduleTableBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted">Chưa có lớp học phần nào</td></tr>`;
                        return;
                    }

                    let html = '';
                    schedules.forEach((s, index) => {
                        html += `
                            <tr>
                                <td>${index + 1}</td>
                                <td>${s.semester_text || ''}</td>
                                <td>${s.subject_code} - ${s.subject_name}</td>
                                <td>${s.class_code || '-'}</td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <button class="btn btn-info btn-view" data-id="${s.id}" data-class-code-id="${s.class_code_id}" data-subject-id="${s.subject_id}" title="Xem chi tiết"><i class="fas fa-eye"></i></button>
                                        <button class="btn btn-warning btn-edit" data-id="${s.id}" title="Chỉnh sửa"><i class="fas fa-edit"></i></button>
                                        <button class="btn btn-danger btn-delete" data-class-id="${s.class_code_id}" title="Xóa"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    });
                    scheduleTableBody.innerHTML = html;
                    addEventListeners();
                })
                .catch(err => {
                    console.error('Error loading schedules:', err);
                    scheduleTableBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted">Lỗi khi tải dữ liệu</td></tr>`;
                });
        }

        function addEventListeners() {
            document.querySelectorAll('.btn-view').forEach(btn => {
                btn.addEventListener('click', function () {
                    const id = this.getAttribute('data-id');
                    const classCodeId = this.getAttribute('data-class-code-id');
                    const subjectId = this.getAttribute('data-subject-id');
                    window.location.href = `create_schedule_detail.php?schedule_id=${id}&class_code_id=${classCodeId}&subject_id=${subjectId}`;
                });
            });
            document.querySelectorAll('.btn-edit').forEach(btn => {
                btn.addEventListener('click', function () {
                    const id = this.getAttribute('data-id');
                    editSchedule(id);
                });
            });
            document.querySelectorAll('.btn-delete').forEach(btn => {
                btn.addEventListener('click', function () {
                    const classId = this.getAttribute('data-class-id');
                    showDeleteModal(classId);
                });
            });
        }

        function editSchedule(id) {
            const schedule = window.schedules.find(s => s.id == id);
            if (schedule) {
                if (editIdInput) editIdInput.value = schedule.id;
                if (subjectSelect) {
                    subjectSelect.value = schedule.subject_id;
                    loadSubjectInfo(schedule.subject_id);
                    if (subjectInfo) subjectInfo.style.display = 'block';
                }
                if (classCodeInput) classCodeInput.value = schedule.class_code || '';
                if (submitBtn) submitBtn.textContent = 'Cập nhật';
                if (cancelEditBtn) cancelEditBtn.style.display = 'block';
                showMessage('Đang tải thông tin chỉnh sửa...', 'info');
            }
        }

        function showDeleteModal(classId) {
            currentDeleteId = classId;
            const modalEl = document.getElementById('deleteModal');
            if (modalEl) {
                const modal = new bootstrap.Modal(modalEl);
                modal.show();
            }
        }

        const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
        if (confirmDeleteBtn) {
            confirmDeleteBtn.addEventListener('click', function () {
                if (currentDeleteId) {
                    deleteClassCode(currentDeleteId);
                    const modalEl = document.getElementById('deleteModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
            });
        }

        function deleteClassCode(classId) {
            fetch('../ajax/schedule/delete_class_code.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `id=${encodeURIComponent(classId)}`
            })
                .then(async response => {
                    const text = await response.text();
                    try {
                        const data = JSON.parse(text);
                        if (data.success) {
                            showMessage(data.message || 'Xóa mã lớp thành công', 'success');
                            loadSchedules(currentFilters.subjectId);
                        } else {
                            showMessage(data.message || 'Không thể xóa mã lớp', 'error');
                        }
                    } catch (err) {
                        console.error('Could not parse JSON:', err);
                        showMessage('Lỗi từ server khi xóa mã lớp', 'error');
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    showMessage('Có lỗi xảy ra khi xóa mã lớp', 'error');
                });
        }

        function resetForm() {
            if (scheduleForm) scheduleForm.reset();
            if (editIdInput) editIdInput.value = '';
            if (subjectInfo) subjectInfo.style.display = 'none';
            if (submitBtn) submitBtn.textContent = 'Tạo Lớp';
            if (cancelEditBtn) cancelEditBtn.style.display = 'none';
            showMessage('Đã hủy chỉnh sửa', 'info');
        }

        function showMessage(message, type) {
            if (!messageDiv) return;
            messageDiv.textContent = message;
            messageDiv.className = `message ${type}`;
        }
    }

    // ==========================================
    // 👨‍💼 PHẦN DÀNH CHO ADMIN
    // ==========================================
    const adminSchedulesBody = document.getElementById('schedulesTableBody'); // ID riêng của Admin
    const adminScheduleForm = document.getElementById('scheduleForm');
    const adminSaveBtn = document.getElementById('saveBtn');
    const adminResetBtn = document.getElementById('resetBtn');
    const adminImportForm = document.getElementById('importForm');

    // Modal Edit Elements
    const editScheduleForm = document.getElementById('editScheduleForm');
    const updateScheduleBtn = document.getElementById('updateScheduleBtn');

    if (adminSchedulesBody) { // Chỉ chạy nếu đang ở trang Admin

        // 📥 Load danh sách phân công
        async function loadAdminSchedules() {
            adminSchedulesBody.innerHTML = '<tr><td colspan="8" class="text-center">🔄 Đang tải...</td></tr>';

            // Get filter values
            const semesterId = document.getElementById('filter_semester') ? document.getElementById('filter_semester').value : '';
            const lecturerId = document.getElementById('filter_lecturer') ? document.getElementById('filter_lecturer').value : '';

            try {
                // Build URL with query params
                let url = `../ajax/manage_schedule/get_schedules.php?semester_id=${semesterId}&giangvien_id=${lecturerId}`;

                const res = await fetch(url);
                const data = await res.json();

                if (!data.success) {
                    adminSchedulesBody.innerHTML = `<tr><td colspan="8" class="text-center text-danger">❌ ${data.message || 'Lỗi khi lấy dữ liệu'}</td></tr>`;
                    return;
                }

                const rows = data.schedules || [];
                if (rows.length === 0) {
                    adminSchedulesBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">📭 Không có phân công nào phù hợp.</td></tr>';
                    return;
                }

                adminSchedulesBody.innerHTML = '';
                rows.forEach((r, idx) => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${idx + 1}</td>
                        <td><strong>${escapeHtml(r.full_name)}</strong></td>
                        <td>${escapeHtml(r.semester_text || '')}</td>
                        <td>
                            <div><strong>${escapeHtml(r.subject_code || '')}</strong></div>
                            <small class="text-muted">${escapeHtml(r.subject_name || '')}</small>
                        </td>
                        <td>
                            ${(r.class_details || '').split(';;').map(detail => {
                        const [code] = detail.split('|');
                        return `<div class="mb-1">${escapeHtml(code || '')}</div>`;
                    }).join('')}
                        </td>
                        <td class="text-center">
                            ${(r.class_details || '').split(';;').map(detail => {
                        const [code, enroll] = detail.split('|');
                        const isPractice = code && code.includes('_BT_');
                        const badgeClass = isPractice ? 'bg-info' : 'bg-primary';
                        const badgeLabel = isPractice ? 'TH' : 'LT';
                        return `<div class="mb-1"><span class="badge ${badgeClass}">${badgeLabel}: ${enroll || 0}</span></div>`;
                    }).join('')}
                        </td>
                        <td>
                            ${r.week_start ? `
                                <div>📅 Bắt đầu: ${formatDate(r.week_start)}</div>
                                <div>⏰ Kết thúc: ${formatDate(r.week_end) || ''}</div>
                            ` : '<em class="text-muted">Chưa đặt thời gian</em>'}
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary editBtn" data-id="${r.id}" title="Sửa">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger delBtn" data-id="${r.id}" data-giangvien-id="${r.giangvien_id}" data-subject-id="${r.subject_id}" title="Xóa">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    `;
                    adminSchedulesBody.appendChild(tr);
                });

                // Gắn sự kiện
                document.querySelectorAll('.editBtn').forEach(btn => btn.addEventListener('click', () => editAdminSchedule(btn.dataset.id, rows)));
                document.querySelectorAll('.delBtn').forEach(btn => btn.addEventListener('click', () => deleteAdminSchedule(btn.dataset.id, btn.dataset.giangvienId, btn.dataset.subjectId, rows)));

            } catch (err) {
                console.error(err);
                adminSchedulesBody.innerHTML = '<tr><td colspan="8" class="text-center text-danger">❌ Lỗi tải dữ liệu</td></tr>';
            }
        }


        // Also reload on change if desired (Auto-filter)
        const filterSemester = document.getElementById('filter_semester');
        const filterLecturer = document.getElementById('filter_lecturer');

        if (filterSemester) filterSemester.addEventListener('change', loadAdminSchedules);
        if (filterLecturer) filterLecturer.addEventListener('change', loadAdminSchedules);

        // Gọi load ngay
        loadAdminSchedules();

        // 💾 Lưu phân công
        if (adminScheduleForm) {
            adminScheduleForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                if (!adminScheduleForm.elements['giangvien_id'].value || !adminScheduleForm.elements['semester_id'].value) {
                    alert('❌ Vui lòng điền đầy đủ thông tin bắt buộc!');
                    return;
                }

                adminSaveBtn.disabled = true;
                adminSaveBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Đang lưu...';

                const formData = new FormData(adminScheduleForm);

                try {
                    const res = await fetch('../ajax/manage_schedule/save_schedule.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();

                    if (data.status === 'success' || data.success) {
                        alert('✅ ' + (data.message || 'Lưu thành công!'));
                        adminScheduleForm.reset();
                        document.getElementById('schedule_id').value = '';
                        loadAdminSchedules();
                    } else {
                        alert('❌ Lỗi: ' + (data.message || 'Không lưu được'));
                    }
                } catch (err) {
                    console.error(err);
                    alert('❌ Lỗi kết nối!');
                } finally {
                    adminSaveBtn.disabled = false;
                    adminSaveBtn.innerHTML = '<i class="fas fa-save me-1"></i>Lưu phân công';
                }
            });
        }

        // ✏️ Sửa phân công (Updated to use Modal)
        async function editAdminSchedule(id, rows) {
            const schedule = rows.find(r => r.id == id);
            if (!schedule) return;

            // Populate Modal Fields
            document.getElementById('edit_schedule_id').value = schedule.id;
            document.getElementById('edit_semester_id').value = schedule.semester_id;
            document.getElementById('edit_program_code').value = schedule.program_code || '';
            document.getElementById('edit_subject_id').value = schedule.subject_id || '';
            document.getElementById('edit_week_start').value = schedule.week_start || '';
            document.getElementById('edit_week_end').value = schedule.week_end || '';

            // 🔒 Load lecturers filtered by subject's department
            const lecturerDropdown = document.getElementById('edit_giangvien_id');
            if (lecturerDropdown && schedule.subject_id) {
                try {
                    const res = await fetch(`../ajax/manage_schedule/get_lecturers_by_subject.php?subject_id=${schedule.subject_id}`);
                    const data = await res.json();

                    if (data.status === 'success') {
                        // Clear existing options
                        lecturerDropdown.innerHTML = '<option value="">-- Chọn giảng viên --</option>';

                        // Populate with filtered lecturers
                        data.data.forEach(lecturer => {
                            const option = document.createElement('option');
                            option.value = lecturer.id;
                            option.textContent = lecturer.full_name;
                            lecturerDropdown.appendChild(option);
                        });

                        // Set the current lecturer
                        lecturerDropdown.value = schedule.giangvien_id;
                    } else {
                        console.error('Failed to load lecturers:', data.message);
                        alert('❌ Không thể tải danh sách giảng viên: ' + (data.message || 'Lỗi không xác định'));
                    }
                } catch (err) {
                    console.error('Error loading lecturers:', err);
                    alert('❌ Lỗi kết nối khi tải danh sách giảng viên');
                }
            } else {
                // Fallback: set the current lecturer value directly
                lecturerDropdown.value = schedule.giangvien_id;
            }

            // Show Modal
            const modalEl = document.getElementById('editScheduleModal');
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }

        // Handle Update Form Submission
        if (editScheduleForm) {
            editScheduleForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                if (!updateScheduleBtn) return;

                updateScheduleBtn.disabled = true;
                updateScheduleBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Đang cập nhật...';

                const formData = new FormData(editScheduleForm);

                try {
                    const res = await fetch('../ajax/manage_schedule/save_schedule.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();

                    // Check for status='success' (save_schedule.php) or success=true
                    if (data.status === 'success' || data.success) {
                        alert('✅ ' + (data.message || 'Cập nhật thành công!'));

                        // Hide Modal
                        const modalEl = document.getElementById('editScheduleModal');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        modal.hide();

                        loadAdminSchedules();
                    } else {
                        alert('❌ Lỗi: ' + (data.message || 'Không cập nhật được'));
                    }
                } catch (err) {
                    console.error(err);
                    alert('❌ Lỗi kết nối!');
                } finally {
                    updateScheduleBtn.disabled = false;
                    updateScheduleBtn.innerHTML = '<i class="fas fa-save me-1"></i>Cập nhật';
                }
            });
        }

        // 🗑️ Xóa phân công
        async function deleteAdminSchedule(id, giangvienId, subjectId, rows) {
            // Find schedule details for confirmation message
            const schedule = rows.find(r => r.id == id);
            const confirmMsg = schedule
                ? `❓ Bạn có chắc muốn xóa phân công này?\n\nGiảng viên: ${schedule.full_name}\nMôn học: ${schedule.subject_code} - ${schedule.subject_name}\n\n⚠️ Tất cả mã lớp liên quan sẽ bị xóa!`
                : '❓ Bạn có chắc muốn xóa phân công này và tất cả mã lớp liên quan?';

            if (!confirm(confirmMsg)) return;

            try {
                const formData = new URLSearchParams();
                formData.append('id', id);
                formData.append('giangvien_id', giangvienId);
                formData.append('subject_id', subjectId);

                const res = await fetch('../ajax/manage_schedule/delete_schedule.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: formData.toString()
                });
                const data = await res.json();

                if (data.status === 'success') {
                    alert('✅ ' + data.message);
                    loadAdminSchedules();
                } else {
                    alert('❌ Lỗi: ' + (data.message || 'Không xóa được'));
                }
            } catch (err) {
                console.error(err);
                alert('❌ Lỗi kết nối!');
            }
        }

        // 🔄 Reset form
        if (adminResetBtn) {
            adminResetBtn.addEventListener('click', function () {
                adminScheduleForm.reset();
                document.getElementById('schedule_id').value = '';
            });
        }

        // 📥 Tải file mẫu
        const btnDownloadTemplate = document.getElementById('btnDownloadTemplate');
        if (btnDownloadTemplate) {
            btnDownloadTemplate.addEventListener('click', function (e) {
                // Lấy ID giảng viên từ filter hoặc form
                // Ưu tiên lấy từ filter trước, nếu không có thì thử lấy từ select trong form thêm mới (nếu đang focus) - nhưng filter là an toàn nhất
                const filterLecturer = document.getElementById('filter_lecturer');
                const formLecturer = document.getElementById('giangvien_id');

                let lecturerId = '';
                if (filterLecturer && filterLecturer.value) {
                    lecturerId = filterLecturer.value;
                } else if (formLecturer && formLecturer.value) {
                    lecturerId = formLecturer.value;
                }

                const baseUrl = '../ajax/manage_schedule/download_template.php';
                this.href = lecturerId ? `${baseUrl}?giangvien_id=${lecturerId}` : baseUrl;
            });
        }

        // 📥 Import Excel
        if (adminImportForm) {
            adminImportForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                // Lấy thông tin từ form chính để gửi kèm
                const semesterId = document.getElementById('semester_id').value;

                if (!semesterId) {
                    alert('❌ Vui lòng chọn Học kỳ ở form chính trước khi import!');
                    // Đóng modal để người dùng chọn
                    const modalEl = document.getElementById('importModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    modal.hide();
                    return;
                }

                const formData = new FormData(this);
                // Append thêm thông tin
                formData.append('semester_id', semesterId);

                // Append week_start và week_end từ form chính
                const weekStart = document.getElementById('week_start').value;
                const weekEnd = document.getElementById('week_end').value;
                if (weekStart) formData.append('week_start', weekStart);
                if (weekEnd) formData.append('week_end', weekEnd);

                const btn = this.querySelector('button[type="submit"]');
                const originalText = btn.innerHTML;

                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Đang upload...';

                try {
                    const res = await fetch('../ajax/manage_schedule/import_schedule.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();
                    if (data.success) {
                        alert('✅ ' + data.message);
                        const modalEl = document.getElementById('importModal');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        modal.hide();
                        loadAdminSchedules();
                    } else {
                        alert('❌ Lỗi: ' + data.message);
                    }
                } catch (err) {
                    console.error(err);
                    alert('❌ Lỗi kết nối!');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            });
        }

        // 🆕 Tạo học kỳ mới
        const createSemesterForm = document.getElementById('createSemesterForm');
        if (createSemesterForm) {
            createSemesterForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                const btn = this.querySelector('button[type="submit"]');
                const originalText = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Đang lưu...';

                const formData = new FormData(this);

                try {
                    const res = await fetch('../ajax/manage_schedule/create_semester.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();

                    if (data.success) {
                        alert('✅ ' + data.message);
                        // Reload page to update all dropdowns
                        location.reload();
                    } else {
                        alert('❌ Lỗi: ' + data.message);
                    }
                } catch (err) {
                    console.error(err);
                    alert('❌ Lỗi kết nối!');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }
            });
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateString) {
            if (!dateString) return '';
            const date = new Date(dateString);
            return date.toLocaleDateString('vi-VN');
        }
    }
});