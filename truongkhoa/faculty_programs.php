<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
checkPermission(['truongkhoa']);

include 'includes/header.php';
include 'includes/sidebar.php';
?>
<!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/truongkhoa.css">
<div class="main-content">

    <h3 class="mb-4">Chương trình đào tạo</h3>

    <div class="card shadow-sm">
        <div class="card-body">

            <table class="table table-striped">
                <thead class="table-info">
                    <tr>
                        <th>#</th>
                        <th>Mã CTĐT</th>
                        <th>Tên chương trình</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="programList">
                    <tr><td colspan="4" class="text-center text-muted">Đang tải...</td></tr>
                </tbody>
            </table>

        </div>
    </div>

</div>

<script>
document.addEventListener("DOMContentLoaded", () => loadPrograms());

function loadPrograms() {
    fetch("../ajax/manage_faculty/get_programs.php")
        .then(res => res.json())
        .then(data => {
            let html = "";
            if (data.success) {
                data.data.forEach((p, i) => {
                    html += `
                        <tr>
                            <td>${i+1}</td>
                            <td>${p.program_code}</td>
                            <td>${p.program_name}</td>
                            <td>
                                <a href="faculty_program_detail.php?code=${p.program_code}"
                                   class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Xem
                                </a>
                            </td>
                        </tr>
                    `;
                });
            }
            document.getElementById("programList").innerHTML = html;
        });
}
</script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>