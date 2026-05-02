$(document).ready(function () {

    // --- Load thống kê tổng ---
    function loadStats() {
        $.ajax({
            url: '../ajax/manage_programs/get_training_stats.php',
            method: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    $('#countCTDT').text(res.total_programs);
                    $('#countHP').text(res.total_subjects);
                }
            },
            error: function (xhr) {
                console.error('Lỗi load thống kê:', xhr.responseText);
            }
        });
    }

    // --- Load danh sách chương trình đào tạo (nhóm theo khoa) ---
    function loadTrainingPrograms() {
        $.ajax({
            url: '../ajax/manage_programs/get_training_programs.php',
            method: 'GET',
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    displayProgramsByDepartment(res.data);
                } else {
                    console.error('Lỗi load CTĐT:', res.message);
                }
            },
            error: function (xhr) {
                console.error('Lỗi load CTĐT:', xhr.responseText);
            }
        });
    }

    // --- Hiển thị chương trình theo nhóm khoa ---
    function displayProgramsByDepartment(programs) {
        let container = $('#departmentListContainer');
        container.empty();

        if (programs.length === 0) {
            container.html('<div class="text-center py-4 text-muted">Chưa có chương trình đào tạo nào</div>');
            return;
        }

        // Nhóm chương trình theo khoa
        const programsByDepartment = {};

        programs.forEach(program => {
            const deptId = program.department_id || program.department_id;
            const deptName = program.department_name || program.department_name;

            if (!programsByDepartment[deptId]) {
                programsByDepartment[deptId] = {
                    department_name: deptName,
                    programs: []
                };
            }
            programsByDepartment[deptId].programs.push(program);
        });

        // Hiển thị theo từng khoa
        Object.keys(programsByDepartment).forEach(deptId => {
            const deptData = programsByDepartment[deptId];

            // Tạo section cho mỗi khoa
            const departmentSection = `
                <div class="department-section">
                    <div class="department-header">
                        <i class="fas fa-building me-2"></i>${deptData.department_name}
                    </div>
                    <div class="department-content">
            `;

            let tableHTML = '';
            if (deptData.programs.length > 0) {
                tableHTML = `
                    <table class="table table-hover align-middle department-table">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="15%">Mã CTĐT</th>
                                <th width="50%">Tên CTĐT</th>
                                <th width="30%">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                `;

                deptData.programs.forEach((program, index) => {
                    tableHTML += `
                        <tr>
                            <td>${index + 1}</td>
                            <td><strong>${program.program_code}</strong></td>
                            <td>${program.program_name}</td>
                            <td>
                                <button class="btn btn-sm btn-warning editCTDT" data-id="${program.program_code}">
                                    <i class="fas fa-edit me-1"></i>Sửa
                                </button>
                                <button class="btn btn-sm btn-danger deleteCTDT" data-id="${program.program_code}">
                                    <i class="fas fa-trash me-1"></i>Xóa
                                </button>
                            </td>
                        </tr>
                    `;
                });

                tableHTML += '</tbody></table>';
            } else {
                tableHTML = '<div class="no-programs">Chưa có chương trình đào tạo nào</div>';
            }

            container.append(departmentSection + tableHTML + '</div></div>');
        });
    }

    // --- Xử lý thêm / sửa CTĐT ---
    $('#formCTDT').on('submit', function (e) {
        e.preventDefault();
        $.ajax({
            url: '../ajax/manage_programs/add_training_program.php',
            method: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function (res) {
                alert(res.message);
                $('#formCTDT')[0].reset();
                $('#ctdt_id').val(''); // Reset ID khi thêm mới
                $('#program_code').prop('readonly', false); // Mở khóa mã CTĐT
                loadTrainingPrograms();
                loadStats();
            },
            error: function (xhr) {
                console.error('Lỗi thêm/sửa CTĐT:', xhr.responseText);
                alert('Có lỗi xảy ra khi lưu chương trình đào tạo');
            }
        });
    });

    // Reset form handler specifically to unlock input if user clears manually
    $('#formCTDT').on('reset', function () {
        $('#program_code').prop('readonly', false);
        $('#ctdt_id').val('');
    });

    // --- Xử lý sửa CTĐT ---
    $(document).on('click', '.editCTDT', function () {
        const id = $(this).data('id');
        $.ajax({
            url: '../ajax/manage_programs/get_training_program.php',
            method: 'GET',
            data: { id: id },
            dataType: 'json',
            success: function (res) {
                if (res.success) {
                    // Điền dữ liệu vào form
                    $('#ctdt_id').val(res.data.program_code); // Use program_code as ID
                    $('#department_id').val(res.data.department_id);
                    $('#program_code').val(res.data.program_code).prop('readonly', true); // Lock program_code
                    $('#program_name').val(res.data.program_name);

                    // Cuộn đến form
                    $('html, body').animate({
                        scrollTop: $('#formCTDT').offset().top - 100
                    }, 500);
                } else {
                    alert(res.message);
                }
            },
            error: function (xhr) {
                console.error('Lỗi load CTĐT:', xhr.responseText);
                alert('Không thể tải thông tin chương trình đào tạo');
            }
        });
    });

    // --- Xử lý xóa CTĐT ---
    $(document).on('click', '.deleteCTDT', function () {
        if (!confirm('Bạn có chắc muốn xóa chương trình này không?')) return;
        const id = $(this).data('id');
        $.ajax({
            url: '../ajax/manage_programs/delete_training_program.php',
            method: 'POST',
            data: { id },
            dataType: 'json',
            success: function (res) {
                alert(res.message);
                loadTrainingPrograms();
                loadStats();
            },
            error: function (xhr) {
                console.error('Lỗi xóa CTĐT:', xhr.responseText);
                alert('Có lỗi xảy ra khi xóa chương trình đào tạo');
            }
        });
    });

    // Gọi khi load trang
    loadStats();
    loadTrainingPrograms();

});