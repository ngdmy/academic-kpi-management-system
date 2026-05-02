// Lecturer Schedule - Simplified Version
document.addEventListener('DOMContentLoaded', function () {
    const semesterFilter = document.getElementById('semesterFilter');
    const scheduleTableBody = document.getElementById('scheduleTableBody');

    if (!semesterFilter || !scheduleTableBody) return;

    // Load danh sách học kỳ
    loadSemesters();

    // Load danh sách lớp học phần
    loadLecturerSchedules();

    // Event listener cho filter học kỳ
    semesterFilter.addEventListener('change', function () {
        loadLecturerSchedules(this.value || null);
    });

    function loadSemesters() {
        fetch('../ajax/schedule/get_semesters.php')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.semesters) {
                    semesterFilter.innerHTML = '<option value="">-- Tất cả học kỳ --</option>';
                    data.semesters.forEach(sem => {
                        const option = document.createElement('option');
                        option.value = sem.id_nhhk;
                        option.textContent = sem.nam_hocky;
                        semesterFilter.appendChild(option);
                    });
                }
            })
            .catch(err => console.error('Error loading semesters:', err));
    }

    function loadLecturerSchedules(semesterId = null) {
        scheduleTableBody.innerHTML = '<tr><td colspan="5" class="text-center">🔄 Đang tải...</td></tr>';

        let url = '../ajax/schedule/get_lecturer_schedules.php';
        if (semesterId) {
            url += `?semester_id=${semesterId}`;
        }

        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    scheduleTableBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted">${data.message || 'Không có dữ liệu'}</td></tr>`;
                    return;
                }

                const schedules = data.schedules || [];

                if (schedules.length === 0) {
                    scheduleTableBody.innerHTML = `<tr><td colspan="5" class="text-center text-muted">Chưa có lớp học phần nào</td></tr>`;
                    return;
                }

                let html = '';
                schedules.forEach((s, index) => {
                    html += `
                        <tr>
                            <td>${index + 1}</td>
                            <td>${escapeHtml(s.semester_text || '')}</td>
                            <td>
                                <div><strong>${escapeHtml(s.subject_code || '')}</strong></div>
                                <small class="text-muted">${escapeHtml(s.subject_name || '')}</small>
                            </td>
                            <td><span class="badge bg-primary">${escapeHtml(s.class_code || '')}</span></td>
                            <td>
                                ${(() => {
                            const isPractice = s.class_code && s.class_code.includes('_BT_');
                            const badgeClass = isPractice ? 'bg-info' : 'bg-primary';
                            const badgeLabel = isPractice ? 'TH' : 'LT';
                            return `<span class="badge ${badgeClass}">${badgeLabel}: ${s.enrollment || 0}</span>`;
                        })()}
                            </td>
                            <td>
                                <button class="btn btn-sm btn-info" onclick="viewScheduleDetail(${s.id})" title="Xem chi tiết">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                });

                scheduleTableBody.innerHTML = html;
            })
            .catch(error => {
                console.error('Error loading schedules:', error);
                scheduleTableBody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">❌ Lỗi tải dữ liệu</td></tr>';
            });
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});

// Global function for view button - redirect to detail page
window.viewScheduleDetail = function (classCodeId) {
    window.location.href = `class_schedule_detail.php?id=${classCodeId}`;
};
