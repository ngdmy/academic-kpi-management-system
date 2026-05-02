document.addEventListener("DOMContentLoaded", () => {
    // Load thống kê
    // Load thống kê (Đã bị vô hiệu hóa)
    // fetch("../ajax/manage_subjects/get_counts.php")...

    // Load danh sách học phần theo nhóm khoa và chương trình
    loadSubjectsByDepartment();

    // Khởi tạo Event Listeners cho Tab Đề mục
    setupTopicTabListeners();

    // Khởi tạo Event Listeners cho Import Excel

    // Thêm event listener cho ô tìm kiếm
    const searchInput = document.getElementById('searchSubject');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            filterSubjects(this.value);
        });
    }

    // Xử lý form thêm/sửa học phần
    document.getElementById('formSubject').addEventListener('submit', function (e) {
        e.preventDefault();

        const formData = new FormData();
        formData.append('subject_id', document.getElementById('subject_id').value);
        formData.append('department_id', document.getElementById('department_id').value);
        formData.append('program_code', document.getElementById('program_code').value);
        formData.append('subject_code', document.getElementById('subject_code').value);
        formData.append('subject_name', document.getElementById('subject_name').value);
        formData.append('credits', document.getElementById('credits').value);
        formData.append('theory_hours', document.getElementById('theory_hours').value);
        formData.append('practice_hours', document.getElementById('practice_hours').value);

        fetch('../ajax/manage_subjects/save_subject.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    // Reset form
                    this.reset();
                    document.getElementById('subject_id').value = '';
                    // Load lại danh sách
                    loadSubjectsByDepartment();
                    // Load lại thống kê
                    location.reload();
                } else {
                    alert('Lỗi: ' + data.message);
                }
            })
            .catch(err => {
                console.error('Lỗi:', err);
                alert('Lỗi khi lưu học phần');
            });
    });
});

// ====== Quản lý Học phần (Subjects) =======

// Load danh sách học phần theo nhóm khoa và chương trình
function loadSubjectsByDepartment() {
    fetch("../ajax/manage_subjects/get_subjects_by_department.php")
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displaySubjectsByDepartment(data.data);
                // Cập nhật số lượng học phần (Đã bị ẩn)
                // document.getElementById("countSubjects").textContent = data.total_subjects;
            } else {
                console.error('Lỗi load học phần:', data.message);
                document.getElementById('departmentListContainer').innerHTML =
                    '<div class="text-center py-4 text-danger">Lỗi tải dữ liệu: ' + data.message + '</div>';
            }
        })
        .catch(err => {
            console.error('Lỗi load học phần:', err);
            document.getElementById('departmentListContainer').innerHTML =
                '<div class="text-center py-4 text-danger">Lỗi kết nối server</div>';
        });
}

// Hiển thị học phần theo nhóm khoa và chương trình
function displaySubjectsByDepartment(data) {
    let container = document.getElementById('departmentListContainer');
    container.innerHTML = '';

    if (!data || data.length === 0) {
        container.innerHTML = '<div class="text-center py-4 text-muted">Chưa có học phần nào</div>';
        return;
    }

    const groupedData = {};

    data.forEach(item => {
        const deptId = item.department_id || 'unknown';
        const deptName = item.department_name || 'Chưa phân khoa';
        const programCode = item.program_code || 'unknown';
        const programName = item.program_name || 'Chưa phân chương trình';

        if (!groupedData[deptId]) {
            groupedData[deptId] = {
                department_name: deptName,
                programs: {}
            };
        }

        if (!groupedData[deptId].programs[programCode]) {
            groupedData[deptId].programs[programCode] = {
                program_name: programName,
                program_code: programCode,
                subjects: []
            };
        }

        const subjectExists = groupedData[deptId].programs[programCode].subjects.some(
            sub => sub.id === item.id
        );

        if (!subjectExists) {
            groupedData[deptId].programs[programCode].subjects.push(item);
        }
    });

    // Hiển thị theo cấu trúc: Khoa -> Chương trình -> Học phần
    Object.keys(groupedData).forEach(deptId => {
        const deptData = groupedData[deptId];

        const departmentSection = `
            <div class="department-section">
                <div class="department-header">
                    <i class="fas fa-building me-2"></i>${deptData.department_name}
                    <button class="collapse-btn" onclick="toggleDepartment('${deptId}')">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
                <div class="department-content d-none" id="dept-content-${deptId}">
        `;

        let programsHTML = '';
        Object.keys(deptData.programs).forEach(programCode => {
            const programData = deptData.programs[programCode];

            programsHTML += `
                <div class="program-section">
                    <div class="program-header">
                        <i class="fas fa-graduation-cap me-2"></i>${programData.program_name}
                        ${programData.program_code ? `<small>(${programData.program_code})</small>` : ''}
                        <button class="collapse-btn" onclick="toggleProgram('${deptId}', '${programCode}')">
                            <i class="fas fa-chevron-down"></i>
                        </button>
                    </div>
                    <div class="program-content d-none" id="program-content-${deptId}-${programCode}">
            `;

            if (programData.subjects.length > 0) {
                programsHTML += `
                    <table class="table table-hover align-middle program-table">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="15%">Mã HP</th>
                                <th width="40%">Tên học phần</th>
                                <th width="8%">Tín chỉ</th>
                                <th width="8%">LT</th>
                                <th width="8%">TH</th>
                                <th width="16%">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                `;

                programData.subjects.forEach((subject, index) => {
                    programsHTML += `
                        <tr>
                            <td>${index + 1}</td>
                            <td><strong>${subject.subject_code}</strong></td>
                            <td>${subject.subject_name}</td>
                            <td>${subject.credits}</td>
                            <td>${subject.theory_hours || 0}</td>
                            <td>${subject.practice_hours || 0}</td>
                            <td>
                                <button class="btn btn-sm btn-warning editSubject" data-id="${subject.id}">
                                    <i class="fas fa-edit me-1"></i>Sửa
                                </button>
                                <button class="btn btn-sm btn-danger deleteSubject" data-id="${subject.id}">
                                    <i class="fas fa-trash me-1"></i>Xóa
                                </button>
                            </td>
                        </tr>
                    `;
                });

                programsHTML += '</tbody></table>';
            } else {
                programsHTML += '<div class="no-subjects">Chưa có học phần nào trong chương trình này</div>';
            }

            programsHTML += '</div></div>';
        });

        container.innerHTML += departmentSection + programsHTML + '</div></div>';
    });

    // Thêm event listeners cho các nút sửa/xóa
    addSubjectEventListeners();
}

// Hàm toggle để ẩn/hiện nội dung
function toggleDepartment(deptId) {
    const content = document.getElementById(`dept-content-${deptId}`);
    const btn = document.querySelector(`#dept-content-${deptId}`).parentElement
        .querySelector('.department-header .collapse-btn i');

    const isHidden = content.classList.toggle("d-none");

    btn.className = isHidden ? "fas fa-chevron-down" : "fas fa-chevron-up";
}

function toggleProgram(deptId, programCode) {
    const content = document.getElementById(`program-content-${deptId}-${programCode}`);
    const btn = document.querySelector(`#program-content-${deptId}-${programCode}`).parentElement
        .querySelector('.program-header .collapse-btn i');

    const isHidden = content.classList.toggle("d-none");

    btn.className = isHidden ? "fas fa-chevron-down" : "fas fa-chevron-up";
}

// Hàm lọc học phần theo mã hoặc tên
function filterSubjects(searchText) {
    const searchLower = searchText.toLowerCase().trim();

    // Nếu không có text tìm kiếm, hiện tất cả
    if (!searchLower) {
        // Hiện tất cả các dòng
        document.querySelectorAll('.program-table tbody tr').forEach(row => {
            row.style.display = '';
        });
        // Hiện tất cả department và program sections
        document.querySelectorAll('.department-section').forEach(section => {
            section.style.display = '';
        });
        document.querySelectorAll('.program-section').forEach(section => {
            section.style.display = '';
        });
        // Xóa highlight
        document.querySelectorAll('.highlight-search').forEach(el => {
            el.classList.remove('highlight-search');
        });
        return;
    }

    let hasVisibleResults = false;

    // Duyệt qua từng department
    document.querySelectorAll('.department-section').forEach(deptSection => {
        let deptHasVisible = false;

        // Duyệt qua từng program trong department
        deptSection.querySelectorAll('.program-section').forEach(programSection => {
            let programHasVisible = false;

            // Duyệt qua từng row trong program table
            const rows = programSection.querySelectorAll('.program-table tbody tr');
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                if (cells.length < 3) return; // Skip if not enough cells

                const subjectCode = cells[1].textContent.toLowerCase();
                const subjectName = cells[2].textContent.toLowerCase();

                // Kiểm tra xem có match không
                if (subjectCode.includes(searchLower) || subjectName.includes(searchLower)) {
                    row.style.display = '';
                    programHasVisible = true;
                    deptHasVisible = true;
                    hasVisibleResults = true;

                    // Highlight matching text
                    cells[1].classList.add('highlight-search');
                    cells[2].classList.add('highlight-search');
                } else {
                    row.style.display = 'none';
                    cells[1].classList.remove('highlight-search');
                    cells[2].classList.remove('highlight-search');
                }
            });

            // Hiện/ẩn program section
            if (programHasVisible) {
                programSection.style.display = '';
                // Tự động mở program content nếu đang đóng
                const programContent = programSection.querySelector('.program-content');
                if (programContent && programContent.classList.contains('d-none')) {
                    programContent.classList.remove('d-none');
                    const btn = programSection.querySelector('.program-header .collapse-btn i');
                    if (btn) btn.className = "fas fa-chevron-up";
                }
            } else {
                programSection.style.display = 'none';
            }
        });

        // Hiện/ẩn department section
        if (deptHasVisible) {
            deptSection.style.display = '';
            // Tự động mở department content nếu đang đóng
            const deptContent = deptSection.querySelector('.department-content');
            if (deptContent && deptContent.classList.contains('d-none')) {
                deptContent.classList.remove('d-none');
                const btn = deptSection.querySelector('.department-header .collapse-btn i');
                if (btn) btn.className = "fas fa-chevron-up";
            }
        } else {
            deptSection.style.display = 'none';
        }
    });

    // Hiển thị thông báo nếu không tìm thấy kết quả
    const container = document.getElementById('departmentListContainer');
    const noResultsMsg = container.querySelector('.no-search-results');

    if (!hasVisibleResults) {
        if (!noResultsMsg) {
            const msg = document.createElement('div');
            msg.className = 'alert alert-info text-center no-search-results';
            msg.innerHTML = `<i class="fas fa-search me-2"></i>Không tìm thấy học phần nào với từ khóa "<strong>${searchText}</strong>"`;
            container.insertBefore(msg, container.firstChild);
        }
    } else {
        if (noResultsMsg) {
            noResultsMsg.remove();
        }
    }
}


document.addEventListener("DOMContentLoaded", function () {
    loadDepartments();

    document.getElementById('department_id').addEventListener('change', function () {
        loadPrograms(this.value);
    });
    setupTopicTabListeners();
});

// Load danh sách khoa
function loadDepartments() {
    fetch('../ajax/manage_subjects/get_departments.php')
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;
            let select = document.getElementById('department_id');
            select.innerHTML = `<option value="">-- Chọn khoa --</option>`;
            data.data.forEach(d => {
                select.innerHTML += `<option value="${d.id}">${d.department_name}</option>`;
            });
        })
        .catch(err => console.error(err));
}

// Load chương trình theo khoa
function loadPrograms(dept_id) {
    return fetch(`../ajax/manage_subjects/get_programs_by_department.php?department_id=${dept_id}`)
        .then(res => res.json())
        .then(data => {
            let select = document.getElementById('program_code');
            select.innerHTML = `<option value="">-- Chọn CTĐT --</option>`;
            if (!data.success) return;
            data.data.forEach(p => {
                select.innerHTML += `<option value="${p.program_code}">${p.program_name}</option>`;
            });
        })
        .catch(err => console.error(err));
}

// Thêm event listeners cho các nút sửa/xóa học phần
function addSubjectEventListeners() {
    // Xử lý nút sửa
    document.querySelectorAll('.editSubject').forEach(button => {
        button.addEventListener('click', function () {
            const subjectId = this.getAttribute('data-id');
            editSubject(subjectId);
        });
    });

    // Xử lý nút xóa
    document.querySelectorAll('.deleteSubject').forEach(button => {
        button.addEventListener('click', function () {
            const subjectId = this.getAttribute('data-id');
            deleteSubject(subjectId);
        });
    });
}

// Hàm sửa học phần
function editSubject(subjectId) {
    fetch(`../ajax/manage_subjects/get_subject.php?id=${subjectId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Điền dữ liệu vào form
                document.getElementById('subject_id').value = data.data.id;
                document.getElementById('subject_code').value = data.data.subject_code;
                document.getElementById('subject_name').value = data.data.subject_name;
                document.getElementById('credits').value = data.data.credits;
                document.getElementById('theory_hours').value = data.data.theory_hours || '';
                document.getElementById('practice_hours').value = data.data.practice_hours || '';

                // Set department and wait for programs to load
                if (data.data.department_id) {
                    document.getElementById('department_id').value = data.data.department_id;
                    loadPrograms(data.data.department_id).then(() => {
                        if (data.data.program_code) {
                            document.getElementById('program_code').value = data.data.program_code;
                        }
                    });
                }

                // Cuộn đến form
                document.getElementById('formSubject').scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            } else {
                alert('Lỗi khi tải thông tin học phần: ' + data.message);
            }
        })
        .catch(err => {
            console.error('Lỗi:', err);
            alert('Lỗi khi tải thông tin học phần');
        });
}

// Hàm xóa học phần (xóa mềm - set is_active = 0)
function deleteSubject(subjectId) {
    if (!confirm('Bạn có chắc muốn xóa học phần này không?')) return;

    const formData = new FormData();
    formData.append('id', subjectId);

    fetch('../ajax/manage_subjects/delete_subject.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                // Load lại danh sách
                loadSubjectsByDepartment();
                // Load lại thống kê
                location.reload();
            } else {
                alert('Lỗi: ' + data.message);
            }
        })
        .catch(err => {
            console.error('Lỗi:', err);
            alert('Lỗi khi xóa học phần');
        });
}

// ==== Quản lý Nội dung & Đề mục (Topics) ====

function setupTopicTabListeners() {
    // Xử lý khi tab đề mục được click  
    document.querySelector('[data-bs-target="#tab-topics"]').addEventListener('click', function () {
        // Reset các dropdown
        document.getElementById('topic_program').innerHTML = '<option value="">-- Chưa chọn khoa --</option>';
        document.getElementById('topic_subject').innerHTML = '<option value="">-- Chưa chọn CTĐT --</option>';
        document.getElementById('tableTopicsTheory').innerHTML = '';
        document.getElementById('tableTopicsPractice').innerHTML = '';
    });

    // Xử lý chọn khoa -> load chương trình đào tạo
    document.getElementById('topic_department').addEventListener('change', function () {
        const departmentId = this.value;
        const programSelect = document.getElementById('topic_program');
        const subjectSelect = document.getElementById('topic_subject');

        if (departmentId) {
            programSelect.innerHTML = '<option value="">-- Đang tải... --</option>';
            subjectSelect.innerHTML = '<option value="">-- Chưa chọn CTĐT --</option>';

            fetch(`../ajax/manage_subjects/get_programs_by_department.php?department_id=${departmentId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data.length > 0) {
                        programSelect.innerHTML = '<option value="">-- Chọn CTĐT --</option>';
                        data.data.forEach(program => {
                            programSelect.innerHTML += `<option value="${program.program_code}">${program.program_name}</option>`;
                        });
                    } else {
                        programSelect.innerHTML = '<option value="">-- Không có CTĐT --</option>';
                    }
                })
                .catch(err => {
                    console.error('Lỗi:', err);
                    programSelect.innerHTML = '<option value="">-- Lỗi tải dữ liệu --</option>';
                });
        } else {
            programSelect.innerHTML = '<option value="">-- Chưa chọn khoa --</option>';
            subjectSelect.innerHTML = '<option value="">-- Chưa chọn CTĐT --</option>';
        }
    });

    // Xử lý chọn chương trình đào tạo -> load học phần
    document.getElementById('topic_program').addEventListener('change', function () {
        const programCode = this.value;
        const subjectSelect = document.getElementById('topic_subject');
        document.getElementById('tableTopicsTheory').innerHTML = '';
        document.getElementById('tableTopicsPractice').innerHTML = '';

        if (programCode) {
            subjectSelect.innerHTML = '<option value="">-- Đang tải... --</option>';

            fetch(`../ajax/manage_subjects/get_subjects_by_program.php?program_code=${programCode}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data.length > 0) {
                        subjectSelect.innerHTML = '<option value="">-- Chọn học phần --</option>';
                        data.data.forEach(subject => {
                            subjectSelect.innerHTML += `<option value="${subject.id}">${subject.subject_code} - ${subject.subject_name}</option>`;
                        });
                    } else {
                        subjectSelect.innerHTML = '<option value="">-- Không có học phần --</option>';
                    }
                })
                .catch(err => {
                    console.error('Lỗi:', err);
                    subjectSelect.innerHTML = '<option value="">-- Lỗi tải dữ liệu --</option>';
                });
        } else {
            subjectSelect.innerHTML = '<option value="">-- Chưa chọn CTĐT --</option>';
        }
    });

    // Xử lý chọn HỌC PHẦN -> load ĐỀ MỤC
    document.getElementById('topic_subject').addEventListener('change', function () {
        const subjectId = this.value;
        document.getElementById('tableTopicsTheory').innerHTML = '';
        document.getElementById('tableTopicsPractice').innerHTML = '';

        if (subjectId) {
            loadTopicsBySubject(subjectId);
        }
    });

    // Xử lý nút "Thêm đề mục"
    document.getElementById('addTopic').addEventListener('click', function () {
        const subjectId = document.getElementById('topic_subject').value;
        if (!subjectId) {
            alert('Vui lòng chọn Học phần trước khi thêm đề mục.');
            return;
        }
        openTopicModal(null, subjectId);
    });
}

// Hàm TẢI và hiển thị danh sách đề mục
function loadTopicsBySubject(subjectId) {
    const tableTheoryBody = document.getElementById('tableTopicsTheory');
    const tablePracticeBody = document.getElementById('tableTopicsPractice');

    tableTheoryBody.innerHTML = '<tr><td colspan="4" class="text-center">Đang tải...</td></tr>';
    tablePracticeBody.innerHTML = '<tr><td colspan="4" class="text-center">Đang tải...</td></tr>';

    fetch(`../ajax/manage_subjects/get_topics_by_subject.php?subject_id=${subjectId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayTopics(data.data);
                // Sau khi tải xong, thêm event listeners cho các nút sửa/xóa đề mục
                addTopicEventListeners();
            } else {
                console.error('Lỗi tải đề mục:', data.message);
                const errorHtml = `<tr><td colspan="4" class="text-center text-danger">Lỗi tải dữ liệu: ${data.message}</td></tr>`;
                tableTheoryBody.innerHTML = errorHtml;
                tablePracticeBody.innerHTML = errorHtml;
            }
        })
        .catch(err => {
            console.error('Lỗi AJAX load đề mục:', err);
            const errorHtml = '<tr><td colspan="4" class="text-center text-danger">Lỗi kết nối server khi tải đề mục.</td></tr>';
            tableTheoryBody.innerHTML = errorHtml;
            tablePracticeBody.innerHTML = errorHtml;
        });
}

// Thêm event listeners cho các nút sửa/xóa đề mục
function addTopicEventListeners() {
    document.querySelectorAll('.editTopic').forEach(button => {
        button.addEventListener('click', function () {
            const topicId = this.getAttribute('data-id');
            editTopic(topicId);
        });
    });

    document.querySelectorAll('.deleteTopic').forEach(button => {
        button.addEventListener('click', function () {
            const topicId = this.getAttribute('data-id');
            deleteTopic(topicId);
        });
    });
}

// Hàm HIỂN THỊ đề mục vào bảng
function displayTopics(topics) {
    const tableTheoryBody = document.getElementById('tableTopicsTheory');
    const tablePracticeBody = document.getElementById('tableTopicsPractice');

    tableTheoryBody.innerHTML = '';
    tablePracticeBody.innerHTML = '';

    if (!topics || topics.length === 0) {
        tableTheoryBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Chưa có đề mục lý thuyết nào.</td></tr>';
        tablePracticeBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Chưa có đề mục thực hành nào.</td></tr>';
        return;
    }

    let theoryCount = 0;
    let practiceCount = 0;

    topics.forEach((topic) => {
        const type = parseInt(topic.type);
        const content = topic.content || '';

        const rowHtml = `
            <tr>
                <td>${type === 0 ? ++theoryCount : ++practiceCount}</td>
                <td><strong>${topic.topic_title || ''}</strong></td>
                <td>${content}</td>
                <td>
                    <button class="btn btn-sm btn-warning editTopic" data-id="${topic.id}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-danger deleteTopic" data-id="${topic.id}">
                        <i class="fas fa-trash"></i>
                    </button>
                </td>
            </tr>
        `;

        if (type === 0) {
            tableTheoryBody.innerHTML += rowHtml;
        } else if (type === 1) {
            tablePracticeBody.innerHTML += rowHtml;
        }
    });

    if (theoryCount === 0) {
        tableTheoryBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Chưa có đề mục lý thuyết nào.</td></tr>';
    }
    if (practiceCount === 0) {
        tablePracticeBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Chưa có đề mục thực hành nào.</td></tr>';
    }

    addTopicEventListeners();
}

// Hàm mở modal thêm/sửa đề mục
function openTopicModal(topicId = null, subjectId = null) {
    const modalEl = document.getElementById('topicModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const form = document.getElementById('formTopic');

    // Reset form
    form.reset();
    document.getElementById('topic_id').value = '';
    document.getElementById('topic_subject_id').value = '';

    if (topicId) {
        // Chế độ sửa
        document.getElementById('topicModalTitle').textContent = 'Sửa đề mục';
        loadTopicData(topicId);
    } else {
        // Chế độ thêm
        document.getElementById('topicModalTitle').textContent = 'Thêm đề mục mới';
        document.getElementById('topic_subject_id').value = subjectId;
    }

    modal.show();
}

// Hàm tải dữ liệu đề mục để sửa
function loadTopicData(topicId) {
    fetch(`../ajax/manage_subjects/get_topic.php?id=${topicId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const topic = data.data;
                document.getElementById('topic_id').value = topic.id;
                document.getElementById('topic_subject_id').value = topic.subject_id;
                document.getElementById('topic_title').value = topic.topic_title || '';
                document.getElementById('topic_type').value = topic.type || '0';
                document.getElementById('topic_content').value = topic.content || '';
            } else {
                alert('Lỗi khi tải thông tin đề mục: ' + data.message);
            }
        })
        .catch(err => {
            console.error('Lỗi:', err);
            alert('Lỗi khi tải thông tin đề mục');
        });
}

// Xử lý nút "Lưu đề mục" trong modal
document.getElementById('saveTopic').addEventListener('click', function () {
    saveTopic();
});

// Hàm lưu đề mục
function saveTopic() {
    const formData = new FormData();
    formData.append('topic_id', document.getElementById('topic_id').value);
    formData.append('subject_id', document.getElementById('topic_subject_id').value);
    formData.append('topic_title', document.getElementById('topic_title').value);
    formData.append('type', document.getElementById('topic_type').value);
    formData.append('content', document.getElementById('topic_content').value);

    fetch('../ajax/manage_subjects/save_topic.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                // Đóng modal
                bootstrap.Modal.getInstance(document.getElementById('topicModal')).hide();
                // Load lại danh sách đề mục
                const subjectId = document.getElementById('topic_subject').value;
                loadTopicsBySubject(subjectId);
            } else {
                alert('Lỗi: ' + data.message);
            }
        })
        .catch(err => {
            console.error('Lỗi:', err);
            alert('Lỗi khi lưu đề mục');
        });
}

// Cập nhật hàm editTopic
function editTopic(topicId) {
    openTopicModal(topicId);
}

// Hàm xóa đề mục
function deleteTopic(topicId) {
    if (!confirm('Bạn có chắc muốn xóa đề mục này không?')) return;

    const formData = new FormData();
    formData.append('id', topicId);

    fetch('../ajax/manage_subjects/delete_topic.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                // Load lại danh sách đề mục
                const subjectId = document.getElementById('topic_subject').value;
                loadTopicsBySubject(subjectId);
            } else {
                alert('Lỗi: ' + data.message);
            }
        })
        .catch(err => {
            console.error('Lỗi:', err);
            alert('Lỗi khi xóa đề mục');
        });
}

//Thêm event listener cho nút #importExcelTopic
document.getElementById('importExcelTopic').addEventListener('click', function () {
    // Get subject ID from the dropdown, not the hidden field
    const subjectId = document.getElementById('topic_subject').value;
    const fileInput = document.getElementById('excel_file_modal');

    if (!subjectId) {
        alert('Vui lòng chọn học phần trước khi import.');
        return;
    }

    if (!fileInput.files.length) {
        alert('Vui lòng chọn file Excel.');
        return;
    }

    const file = fileInput.files[0];
    const formData = new FormData();
    formData.append('subject_id', subjectId);
    formData.append('excel_file', file);

    fetch('../ajax/manage_subjects/import_topics_from_excel.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(`Đã import ${data.imported_count} đề mục thành công!`);
                // Load lại danh sách đề mục
                loadTopicsBySubject(subjectId);
                // Reset file input
                fileInput.value = '';
            } else {
                alert('Lỗi import: ' + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('Lỗi kết nối server khi import Excel.');
        });
});
