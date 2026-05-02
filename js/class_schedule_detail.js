// Class Schedule Detail - JavaScript
document.addEventListener('DOMContentLoaded', function () {
    const urlParams = new URLSearchParams(window.location.search);
    const classCodeId = urlParams.get('id');

    if (!classCodeId) {
        alert('Không tìm thấy ID lớp học phần');
        window.location.href = 'teaching_schedule.php';
        return;
    }

    // Elements
    const sessionsPerWeek = document.getElementById('sessionsPerWeek');
    const periodsPerSession = document.getElementById('periodsPerSession');
    const weekdayCheckboxes = document.querySelectorAll('.weekday-checkbox');
    const generateBtn = document.getElementById('generateBtn');
    const scheduleForm = document.getElementById('scheduleForm');
    const selectionHint = document.getElementById('selectionHint');
    const schedulePreview = document.getElementById('schedulePreview');
    const scheduleTableBody = document.getElementById('scheduleTableBody');

    // Store subject information globally
    let subjectInfo = {
        subject_code: '',
        subject_name: ''
    };

    // Load class details
    loadClassDetails();

    // Event listeners
    sessionsPerWeek.addEventListener('change', validateForm);
    periodsPerSession.addEventListener('input', validateForm);
    weekdayCheckboxes.forEach(cb => cb.addEventListener('change', validateForm));

    scheduleForm.addEventListener('submit', function (e) {
        e.preventDefault();
        generateSchedule();
    });

    function loadClassDetails() {
        fetch(`../ajax/schedule/get_class_detail.php?id=${classCodeId}`)
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    alert(data.message || 'Lỗi khi tải thông tin lớp');
                    window.location.href = 'teaching_schedule.php';
                    return;
                }

                const classData = data.data;

                // Store subject information including start date
                subjectInfo.subject_code = classData.subject_code;
                subjectInfo.subject_name = classData.subject_name;
                subjectInfo.start_date = new Date(classData.start_date); // Store as Date object

                // Update UI
                document.getElementById('className').textContent =
                    `${classData.subject_code} - ${classData.subject_name}`;
                document.getElementById('classDetails').textContent =
                    `${classData.credits} tín chỉ | LT: ${classData.theory_hours}h | TH: ${classData.practice_hours}h`;
                document.getElementById('classCode').textContent = classData.class_code;
                document.getElementById('semester').textContent = classData.semester_name;

                const startDate = new Date(classData.start_date).toLocaleDateString('vi-VN');
                const endDate = new Date(classData.end_date).toLocaleDateString('vi-VN');
                document.getElementById('duration').textContent = `${startDate} - ${endDate}`;

                // Enrollment setup
                const enrollmentDisplay = document.getElementById('enrollmentDisplay');
                const enrollmentInput = document.getElementById('enrollmentInput');
                enrollmentDisplay.textContent = classData.enrollment || 0;
                enrollmentInput.value = classData.enrollment || 0;

                // Event listeners for Edit Enrollment (only attached once or carefully handled)
                setupEnrollmentEditing(classCodeId);

                // Check for Practice Class (BT)
                if (classData.class_code.includes('BT')) {
                    periodsPerSession.value = 6;
                    periodsPerSession.disabled = true;

                    // Remove existing alert if any
                    const existingAlert = periodsPerSession.parentNode.querySelector('.alert-info');
                    if (existingAlert) existingAlert.remove();

                    // Add info message
                    const infoDiv = document.createElement('div');
                    infoDiv.className = 'alert alert-info mt-2 small py-2';
                    infoDiv.innerHTML = '<i class="fas fa-info-circle me-2"></i>Lớp thực hành: Tự động 6 tiết/buổi, xếp cuối kỳ.';
                    periodsPerSession.parentNode.appendChild(infoDiv);
                } else {
                    periodsPerSession.disabled = false;
                    // Optional: Reset value if needed, or keep user previous input
                }
            })
            .catch(err => {
                console.error('Error:', err);
                alert('Lỗi khi tải thông tin lớp');
            });
    }

    function setupEnrollmentEditing(classId) {
        const editBtn = document.getElementById('editEnrollmentBtn');
        const saveBtn = document.getElementById('saveEnrollmentBtn');
        const cancelBtn = document.getElementById('cancelEnrollmentBtn');
        const displaySpan = document.getElementById('enrollmentDisplay');
        const editContainer = document.getElementById('enrollmentEditContainer');
        const actionContainer = document.getElementById('enrollmentActions');
        const input = document.getElementById('enrollmentInput');

        // Clean up old listeners to prevent duplicates if any (simple approach: clone node replacement or just ensuring called once)
        // Since loadClassDetails might be called multiple times? Actually usually once.

        editBtn.onclick = function () {
            displaySpan.classList.add('d-none');
            editBtn.classList.add('d-none');

            editContainer.classList.remove('d-none');
            editContainer.classList.add('d-inline-block');
            actionContainer.classList.remove('d-none');
            input.focus();
        };

        const resetView = () => {
            displaySpan.classList.remove('d-none');
            editBtn.classList.remove('d-none');

            editContainer.classList.add('d-none');
            editContainer.classList.remove('d-inline-block');
            actionContainer.classList.add('d-none');
        };

        cancelBtn.onclick = function () {
            input.value = displaySpan.textContent;
            resetView();
        };

        saveBtn.onclick = function () {
            const newVal = input.value;
            if (newVal < 0) {
                alert('Sỉ số không hợp lệ');
                return;
            }

            // AJAX Update
            const formData = new URLSearchParams();
            formData.append('class_code_id', classId);
            formData.append('enrollment', newVal);

            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch('../ajax/schedule/update_class_enrollment.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        displaySpan.textContent = newVal;
                        resetView();
                    } else {
                        alert(data.message || 'Lỗi cập nhật');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Lỗi hệ thống');
                })
                .finally(() => {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i class="fas fa-check"></i>';
                });
        };
    }

    function validateForm() {
        const sessions = parseInt(sessionsPerWeek.value) || 0;
        const periods = parseInt(periodsPerSession.value) || 0;
        const selectedDays = Array.from(weekdayCheckboxes)
            .filter(cb => cb.checked)
            .map(cb => parseInt(cb.value));

        const selectedCount = selectedDays.length;

        // Update hint
        if (sessions > 0) {
            if (selectedCount < sessions) {
                selectionHint.textContent = `Đã chọn ${selectedCount}/${sessions} thứ. Vui lòng chọn thêm ${sessions - selectedCount} thứ nữa.`;
                selectionHint.className = 'text-warning';
            } else if (selectedCount > sessions) {
                selectionHint.textContent = `Đã chọn ${selectedCount}/${sessions} thứ. Vui lòng bỏ bớt ${selectedCount - sessions} thứ.`;
                selectionHint.className = 'text-danger';
            } else {
                selectionHint.textContent = `✓ Đã chọn đủ ${sessions} thứ`;
                selectionHint.className = 'text-success';
            }
        } else {
            selectionHint.textContent = 'Vui lòng chọn số buổi/tuần trước';
            selectionHint.className = 'text-muted';
        }

        // Enable/disable button
        const isValid = sessions > 0 && periods > 0 && selectedCount === sessions;
        generateBtn.disabled = !isValid;
    }

    function generateSchedule() {
        const sessions = parseInt(sessionsPerWeek.value);
        const periods = parseInt(periodsPerSession.value);
        const selectedDays = Array.from(weekdayCheckboxes)
            .filter(cb => cb.checked)
            .map(cb => parseInt(cb.value));

        generateBtn.disabled = true;
        generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Đang tạo...';

        const formData = new URLSearchParams();
        formData.append('class_code_id', classCodeId);
        formData.append('sessions_per_week', sessions);
        formData.append('periods_per_session', periods);
        formData.append('selected_days', JSON.stringify(selectedDays));

        fetch('../ajax/schedule/generate_schedule_preview.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: formData
        })
            .then(res => {
                console.log('Response status:', res.status);
                return res.text();
            })
            .then(text => {
                console.log('Response text:', text);
                const data = JSON.parse(text);
                console.log('Parsed data:', data);
                return data;
            })
            .then(data => {
                if (!data.success) {
                    alert(data.message || 'Lỗi khi tạo lịch trình');
                    return;
                }

                // Check if schedule is empty
                if (data.schedule && data.schedule.length === 0) {
                    console.warn('Schedule is empty!');
                    if (data.debug) {
                        console.log('Debug info:', data.debug);
                        alert('Không có buổi học nào được tạo!\n\n' +
                            'Thời gian học kỳ: ' + data.debug.start_date + ' đến ' + data.debug.end_date + '\n' +
                            'Các thứ đã chọn: ' + data.debug.selected_days.join(', ') + '\n\n' +
                            'Vui lòng kiểm tra lại thời gian học kỳ và các thứ đã chọn.');
                        return;
                    }
                }

                displaySchedule(
                    data.schedule,
                    data.total_sessions,
                    data.total_periods,
                    data.theory_sessions || 0,
                    data.practice_sessions || 0,
                    data.theory_periods || 0,
                    data.practice_periods || 0
                );
            })
            .catch(err => {
                console.error('Error:', err);
                alert('Lỗi khi tạo lịch trình: ' + err.message);
            })
            .finally(() => {
                generateBtn.disabled = false;
                generateBtn.innerHTML = '<i class="fas fa-magic me-2"></i>Tạo lịch trình';
            });
    }

    function displaySchedule(schedule, totalSessions, totalPeriods, theorySessions, practiceSessions, theoryPeriods, practicePeriods) {
        // Store for export
        window.currentScheduleData = schedule;

        if (!schedule || schedule.length === 0) {
            scheduleTableBody.innerHTML = '<tr><td colspan="6" class="text-center">Không có dữ liệu</td></tr>';
            return;
        }

        let html = '';
        schedule.forEach((item, index) => {
            const noteClass = item.note ? 'holiday-note' : '';

            // Determine content type label and badge class
            let contentLabel = '';
            let contentClass = '';
            if (item.content_type === 'theory') {
                contentLabel = '📚 Lý thuyết';
                contentClass = 'content-theory';
            } else {
                contentLabel = '💻 Thực hành';
                contentClass = 'content-practice';
            }

            // Build content display with topic info or fallback to subject name
            let contentDisplay = '';

            if (item.topic_title) {
                contentDisplay = `
                    <div>
                        <div class="fw-bold">${item.topic_title}</div>
                        ${item.topic_content ? `<small class="text-muted">${item.topic_content}</small>` : ''}
                        <div class="mt-1"><span class="content-badge ${contentClass}">${contentLabel}</span></div>
                    </div>
                `;
            } else {
                // Fallback to subject name if no topic assigned
                contentDisplay = `
                    <div>
                        <div><strong>${subjectInfo.subject_code}</strong> - ${subjectInfo.subject_name}</div>
                        <small><span class="content-badge ${contentClass}">${contentLabel}</span></small>
                    </div>
                `;
            }

            // Online hours input
            // If there is an existing note (e.g. holiday), display it.
            // Otherwise, show input for online hours.
            let noteDisplay = '';
            if (item.note) {
                noteDisplay = `<span class="${noteClass}">${item.note}</span>`;
            } else {
                const val = item.online_hours || '';
                noteDisplay = `
                    <div class="input-group input-group-sm">
                        <span class="input-group-text">Online</span>
                        <input type="number" class="form-control online-hours-input" 
                               data-index="${index}" 
                               value="${val}" 
                               min="0" max="${item.periods}" step="1" 
                               placeholder="Giờ">
                    </div>
                 `;
            }

            // Editable Date Column
            const dateDisplay = `
                <div class="date-cell" data-index="${index}">
                    <span class="date-text">${item.date_formatted}</span>
                    <button class="btn btn-sm btn-link p-0 ms-1 edit-date-btn"><i class="fas fa-edit"></i></button>
                    <div class="date-edit-cont input-group input-group-sm d-none" style="width: 150px;">
                        <input type="date" class="form-control date-input p-1" value="${item.date}">
                        <button class="btn btn-success save-date-btn p-1"><i class="fas fa-check"></i></button>
                        <button class="btn btn-danger cancel-date-btn p-1"><i class="fas fa-times"></i></button>
                    </div>
                </div>
            `;

            html += `
                <tr>
                    <td>${item.week}</td>
                    <td>${dateDisplay}</td>
                    <td>${item.day_name}</td>
                    <td>${item.periods}</td>
                    <td>${contentDisplay}</td>
                    <td>${noteDisplay}</td>
                </tr>
            `;
        });

        // Add summary rows
        html += `
            <tr class="table-info fw-bold">
                <td colspan="3">Tổng lý thuyết</td>
                <td>${theoryPeriods} tiết</td>
                <td colspan="2">${theorySessions} buổi</td>
            </tr>
            <tr class="table-warning fw-bold">
                <td colspan="3">Tổng thực hành</td>
                <td>${practicePeriods} tiết</td>
                <td colspan="2">${practiceSessions} buổi</td>
            </tr>
            <tr class="table-success fw-bold">
                <td colspan="3">Tổng cộng</td>
                <td id="totalPeriodsDisplay">${totalPeriods} tiết</td>
                <td colspan="2">${totalSessions} buổi</td>
            </tr>
            <tr class="bg-light fw-bold" id="onlineHoursRow">
                <td colspan="3">Giờ trực tuyến (Yêu cầu: 20% = <span id="requiredOnlineHours">0</span> tiết)</td>
                <td colspan="3" id="currentOnlineHoursStatus" class="text-danger">
                    Đã nhập: <span id="totalOnlineInput">0</span> tiết
                </td>
            </tr>
        `;

        scheduleTableBody.innerHTML = html;
        schedulePreview.style.display = 'block';

        // Attach listeners for Date Editing
        setupDateEditingListeners();

        // Calculate required online hours
        const requiredOnline = totalPeriods * 0.2;
        document.getElementById('requiredOnlineHours').textContent = requiredOnline;

        // Add event listeners for inputs
        const inputs = scheduleTableBody.querySelectorAll('.online-hours-input');
        inputs.forEach(input => {
            input.addEventListener('input', function () {
                updateOnlineHoursStatus(requiredOnline);
                // Update data model
                const idx = this.getAttribute('data-index');
                if (window.currentScheduleData[idx]) {
                    window.currentScheduleData[idx].online_hours = this.value;
                    // Also update the note field because that's what might be exported/saved
                    // Format: "Trực tuyến: X giờ"
                    if (this.value > 0) {
                        window.currentScheduleData[idx].note = `Trực tuyến: ${this.value} giờ`;
                    } else {
                        window.currentScheduleData[idx].note = '';
                    }
                }
            });
        });

        // Initial check
        updateOnlineHoursStatus(requiredOnline);

        // Scroll to preview
        schedulePreview.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function updateOnlineHoursStatus(required) {
        const inputs = scheduleTableBody.querySelectorAll('.online-hours-input');
        let total = 0;
        inputs.forEach(input => {
            total += parseFloat(input.value) || 0;
        });

        // Round to 1 decimal place to avoid float errors
        total = Math.round(total * 10) / 10;
        required = Math.round(required * 10) / 10;

        const statusCell = document.getElementById('currentOnlineHoursStatus');

        if (total === required) {
            statusCell.className = 'text-success';
            statusCell.innerHTML = `✓ Đã nhập đủ: ${total} tiết`;
            return true;
        } else {
            statusCell.className = 'text-danger';
            statusCell.innerHTML = `Đã nhập: ${total} tiết (Thiếu/Thừa: ${Math.round((required - total) * 10) / 10})`;
            return false;
        }
    }

    function setupDateEditingListeners() {
        const rows = document.querySelectorAll('.date-cell');
        rows.forEach(cell => {
            const index = cell.getAttribute('data-index');
            const editBtn = cell.querySelector('.edit-date-btn');
            const saveBtn = cell.querySelector('.save-date-btn');
            const cancelBtn = cell.querySelector('.cancel-date-btn');
            const input = cell.querySelector('.date-input');
            const displaySpan = cell.querySelector('.date-text');
            const editContainer = cell.querySelector('.date-edit-cont');

            editBtn.addEventListener('click', () => {
                displaySpan.classList.add('d-none');
                editBtn.classList.add('d-none');
                editContainer.classList.remove('d-none');
                editContainer.classList.add('d-flex'); // Use flex for input group
            });

            const reset = () => {
                displaySpan.classList.remove('d-none');
                editBtn.classList.remove('d-none');
                editContainer.classList.add('d-none');
                editContainer.classList.remove('d-flex');
            };

            cancelBtn.addEventListener('click', () => {
                input.value = window.currentScheduleData[index].date;
                reset();
            });

            saveBtn.addEventListener('click', () => {
                const newDate = input.value;
                if (!newDate) {
                    alert('Vui lòng chọn ngày');
                    return;
                }

                // Update Data
                window.currentScheduleData[index].date = newDate;

                // Format display date (DD/MM/YYYY)
                const dateObj = new Date(newDate);
                const day = String(dateObj.getDate()).padStart(2, '0');
                const month = String(dateObj.getMonth() + 1).padStart(2, '0');
                const year = dateObj.getFullYear();
                const formatted = `${day}/${month}/${year}`;

                window.currentScheduleData[index].date_formatted = formatted;

                // Update Day Name
                const days = ['Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
                const dayName = days[dateObj.getDay()];
                window.currentScheduleData[index].day_name = dayName;

                // Update Week
                if (subjectInfo.start_date) {
                    const diffTime = dateObj - subjectInfo.start_date;
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                    let weekNum = Math.floor(diffDays / 7) + 1;
                    if (weekNum < 1) weekNum = 1;
                    window.currentScheduleData[index].week = weekNum;
                }

                // Clear note on manual edit
                window.currentScheduleData[index].note = '';

                // Mark this item as just updated for highlighting
                window.currentScheduleData[index]._justUpdated = true;

                // Sort and re-render the entire schedule
                sortAndReRenderSchedule();

                reset();
            });
        });
    }

    // Function to sort schedule by date and re-render
    function sortAndReRenderSchedule() {
        // Sort by date (ascending)
        window.currentScheduleData.sort((a, b) => {
            return new Date(a.date) - new Date(b.date);
        });

        // Get current totals from the table
        const totalPeriodsText = document.getElementById('totalPeriodsDisplay')?.textContent || '0';
        const totalPeriods = parseInt(totalPeriodsText);

        // Calculate totals from data
        let totalSessions = window.currentScheduleData.length;
        let theorySessions = 0;
        let practiceSessions = 0;
        let theoryPeriods = 0;
        let practicePeriods = 0;

        window.currentScheduleData.forEach(item => {
            if (item.content_type === 'theory') {
                theorySessions++;
                theoryPeriods += item.periods;
            } else {
                practiceSessions++;
                practicePeriods += item.periods;
            }
        });

        // Re-render with sorted data
        displaySchedule(
            window.currentScheduleData,
            totalSessions,
            totalPeriods,
            theorySessions,
            practiceSessions,
            theoryPeriods,
            practicePeriods
        );

        // Add notification badges to updated items
        setTimeout(() => {
            window.currentScheduleData.forEach((item, idx) => {
                if (item._justUpdated) {
                    const dateCell = document.querySelector(`.date-cell[data-index="${idx}"]`);
                    if (dateCell) {
                        const dateText = dateCell.querySelector('.date-text');
                        if (dateText && !dateText.querySelector('.update-badge')) {
                            const badge = document.createElement('span');
                            badge.className = 'badge bg-info ms-2 update-badge';
                            badge.innerHTML = 'Mới cập nhật ✓';
                            badge.style.animation = 'fadeIn 0.3s ease-in';
                            dateText.appendChild(badge);

                            // Remove badge after 3 seconds
                            setTimeout(() => {
                                badge.style.animation = 'fadeOut 0.3s ease-out';
                                setTimeout(() => badge.remove(), 300);
                            }, 3000);
                        }
                    }
                    // Clear the flag
                    delete item._justUpdated;
                }
            });
        }, 100);
    }

    // Export Excel
    document.getElementById('exportExcelBtn').addEventListener('click', function () {
        if (!window.currentScheduleData || window.currentScheduleData.length === 0) {
            alert('Vui lòng tạo lịch trình trước khi xuất Excel.');
            return;
        }

        // Validate Online Hours
        // Recalculate totals to be sure
        const totalPeriods = parseInt(document.getElementById('totalPeriodsDisplay').textContent);
        const required = totalPeriods * 0.2;

        if (!updateOnlineHoursStatus(required)) {
            if (!confirm(`Tổng số giờ trực tuyến chưa đúng quy định!\n\nYêu cầu: ${required} tiết (20% tổng số tiết).\nBạn có chắc chắn muốn xuất file không?`)) {
                return;
            }
        }

        // Sort schedule data by date before exporting
        const sortedData = [...window.currentScheduleData].sort((a, b) => {
            return new Date(a.date) - new Date(b.date);
        });

        const form = document.createElement('form');
        form.method = 'POST';

        const classCodeStr = document.getElementById('classCode').textContent;

        if (classCodeStr.includes('BT')) {
            form.action = '../ajax/schedule/export_practice_schedule.php';
        } else {
            form.action = '../ajax/schedule/export_theory_schedule.php';
        }

        form.target = '_blank';

        const inputId = document.createElement('input');
        inputId.type = 'hidden';
        inputId.name = 'class_code_id';
        inputId.value = classCodeId;
        form.appendChild(inputId);

        const inputData = document.createElement('input');
        inputData.type = 'hidden';
        inputData.name = 'schedule_data';
        inputData.value = JSON.stringify(sortedData);
        form.appendChild(inputData);

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    });
});
