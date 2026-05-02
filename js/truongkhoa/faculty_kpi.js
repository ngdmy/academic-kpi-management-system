document.addEventListener("DOMContentLoaded", () => {
    loadCycles();

    // Event listeners
    document.getElementById('evaluationCycleSelect').addEventListener('change', () => loadKPIList(1));
    document.getElementById('statusFilter').addEventListener('change', () => loadKPIList(1));
    document.getElementById('searchKeyword').addEventListener('keypress', function (e) {
        if (e.key === 'Enter') {
            loadKPIList(1);
        }
    });

    // Refresh list when modal is closed
    const kpiModal = document.getElementById('kpiDetailModal');
    if (kpiModal) {
        kpiModal.addEventListener('hidden.bs.modal', function () {
            loadKPIList(1); // Or keep current page? For now page 1 is safe/simple
        });
    }

    // Check for auto-open param
    const urlParams = new URLSearchParams(window.location.search);
    const openUserId = urlParams.get('open_kpi_user_id');
    if (openUserId) {
        // Wait specifically for list to load might be needed, but viewKPIDetail fetches its own data.
        // However, we need the cycle ID. loadCycles initiates loadKPIList. 
        // We should wait a bit or hook into loadCycles.
        // Let's modify loadCycles to accept a callback or check param thereafter.
        // Or simpler: just wait 500ms or check repeatedly? No, unreliable.
        // Better: Hook into the displayKPIList or just call it after cycle load.
        // Actually, viewKPIDetail gets cycleId from DOM value. loadCycles sets that value.
        // So we just need to ensure loadCycles finishes setting the option.
    }
});

function loadCycles() {
    fetch("../ajax/truongkhoa/get_evaluation_cycles.php")
        .then(res => res.json())
        .then(data => {
            const select = document.getElementById("evaluationCycleSelect");
            if (data.success && data.data) {
                data.data.forEach(c => {
                    select.innerHTML += `<option value="${c.id}">${c.cycle_name}</option>`;
                });
                // Load list after cycles are loaded
                loadKPIList(1);

                // Auto open if param exists
                const urlParams = new URLSearchParams(window.location.search);
                const openUserId = urlParams.get('open_kpi_user_id');
                if (openUserId) {
                    // Small delay to ensure DOM is ready and list loading started (though list loading is async, viewKPIDetail is independent mostly but needs cycle value which is set now)
                    // The select value is set to the first option by default browser behavior if not specified.
                    // We might need to ensure the correct cycle is selected if the notification was for a specific cycle?
                    // For now assuming notification is current cycle or user accepts default.
                    setTimeout(() => viewKPIDetail(openUserId), 500);
                }
            }
        })
        .catch(err => console.error('Error loading cycles:', err));
}

function loadKPIList(page) {
    const cycleId = document.getElementById('evaluationCycleSelect').value;
    const status = document.getElementById('statusFilter').value;
    const keyword = document.getElementById('searchKeyword').value;

    if (!cycleId) return;

    const tbody = document.getElementById('kpiList');
    tbody.innerHTML = '<tr><td colspan="5" class="text-center">Đang tải...</td></tr>';

    fetch(`../ajax/truongkhoa/get_kpi_list.php?page=${page}&cycle_id=${cycleId}&status=${status}&keyword=${keyword}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                displayKPIList(data.data);
                setupPagination(data.pagination);

            } else {
                tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">${data.message}</td></tr>`;
            }
        })
        .catch(err => {
            console.error(err);
            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Lỗi kết nối server</td></tr>';
        });
}

function displayKPIList(lecturers) {
    const tbody = document.getElementById('kpiList');
    tbody.innerHTML = '';

    if (lecturers.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center">Không tìm thấy dữ liệu</td></tr>';
        return;
    }

    lecturers.forEach((l, index) => {
        let statusBadge = '';
        let actions = '';

        if (l.status === 'approved') {
            statusBadge = '<span class="badge bg-success">Đã duyệt</span>';
            actions = `
                <button class="btn btn-sm btn-info text-white" onclick="viewKPIDetail(${l.user_id})">
                    <i class="fas fa-eye"></i> Chi tiết
                </button>
            `;
        } else if (l.status === 'pending') {
            statusBadge = '<span class="badge bg-warning text-dark">Chờ duyệt</span>';
            actions = `
                <button class="btn btn-sm btn-primary" onclick="viewKPIDetail(${l.user_id})">
                    <i class="fas fa-check-circle"></i> Duyệt
                </button>
            `;
        } else {
            statusBadge = '<span class="badge bg-secondary">Chưa nộp</span>';
            actions = `
                <button class="btn btn-sm btn-secondary" disabled>
                    <i class="fas fa-eye"></i> Chi tiết
                </button>
            `;
        }

        const row = `
            <tr>
                <td class="text-center">${index + 1}</td>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="ms-2">
                            <div class="fw-bold">${l.full_name}</div>
                            <small class="text-muted">${l.email}</small>
                        </div>
                    </div>
                </td>
                <td class="text-center">${l.submission_date || '-'}</td>
                <td class="text-center">${statusBadge}</td>
                <td class="text-center">${actions}</td>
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
            <button class="page-link" onclick="loadKPIList(${pagination.current_page - 1})">Trước</button>
        </li>
    `;

    // Pages
    for (let i = 1; i <= pagination.total_pages; i++) {
        nav.innerHTML += `
            <li class="page-item ${i === pagination.current_page ? 'active' : ''}">
                <button class="page-link" onclick="loadKPIList(${i})">${i}</button>
            </li>
        `;
    }

    // Next
    nav.innerHTML += `
        <li class="page-item ${pagination.current_page === pagination.total_pages ? 'disabled' : ''}">
            <button class="page-link" onclick="loadKPIList(${pagination.current_page + 1})">Sau</button>
        </li>
    `;
}



function viewKPIDetail(userId) {
    const modalEl = document.getElementById('kpiDetailModal');
    let modal = bootstrap.Modal.getInstance(modalEl);
    if (!modal) {
        modal = new bootstrap.Modal(modalEl);
    }
    modal.show();

    fetchKPIDetail(userId);
}

function fetchKPIDetail(userId) {
    const cycleId = document.getElementById('evaluationCycleSelect').value;

    document.getElementById('kpiDetailContent').innerHTML = '<div class="text-center p-4"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Đang tải...</div>';
    document.getElementById('approveBtn').style.display = 'none';
    document.getElementById('rejectBtn').style.display = 'none';

    fetch(`../ajax/truongkhoa/get_kpi_detail.php?user_id=${userId}&cycle_id=${cycleId}`)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                renderKPIDetail(data.data);
            } else {
                document.getElementById('kpiDetailContent').innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(err => {
            console.error(err);
            document.getElementById('kpiDetailContent').innerHTML = '<div class="alert alert-danger">Lỗi khi tải chi tiết KPI</div>';
        });
}

function renderKPIDetail(data) {
    const user = data.user;
    const summary = data.summary;
    const details = data.details;

    let html = `
        <div class="row mb-4">
            <div class="col-md-6">
                <h5>${user.full_name}</h5>
                <p class="text-muted mb-0">${user.email}</p>
            </div>
            <div class="col-md-6 text-end">
                <h4>Tổng điểm: <span class="text-primary">${summary ? summary.total_final_score : 0}</span></h4>
                <p>Xếp loại: <strong>${summary && summary.overall_rating ? summary.overall_rating : 'Chưa xếp loại'}</strong></p>
            </div>
        </div>
        <hr>
    `;

    details.forEach(group => {
        html += `<h5 class="mt-4 mb-3 text-primary">${group.group_name}</h5>`;
        html += `
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tiêu chí</th>
                            <th class="text-center" width="80">Mục tiêu</th>
                            <th class="text-center" width="80">Thực hiện</th>
                            <th class="text-center" width="80">Điểm</th>
                            <th>Minh chứng</th>
                            <th class="text-center" width="100">Trạng thái</th>
                            <th class="text-center" width="120">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
        `;

        group.items.forEach(item => {
            const evidence = item.evidence_file_url
                ? `<a href="${item.evidence_file_url}" target="_blank" class="btn btn-xs btn-outline-primary"><i class="fas fa-paperclip"></i> Xem</a>`
                : '<span class="text-muted">Không có file</span>';

            let statusBadge = '<span class="badge bg-secondary">Chưa nộp</span>';
            let itemActions = '';

            if (item.status === 'pending') {
                statusBadge = '<span class="badge bg-warning text-dark">Mới nộp</span>';
                itemActions = `
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-success" onclick="processKPI(${user.id}, 'approve', '', ${item.id})" title="Duyệt">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="btn btn-danger" onclick="rejectItem(${user.id}, ${item.id})" title="Từ chối">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
            } else if (item.status === 'approved') {
                statusBadge = '<span class="badge bg-success">Đã duyệt</span>';
            } else if (item.status === 'rejected') {
                statusBadge = '<span class="badge bg-danger">Đã từ chối</span>';
            }

            html += `
                <tr>
                    <td>
                        <strong>${item.indicator_code}</strong> - ${item.indicator_name}
                        <br><small class="text-muted">${item.evidence_description || ''}</small>
                    </td>
                    <td class="text-center">${item.target_value}</td>
                    <td class="text-center">${item.actual_value}</td>
                    <td class="text-center fw-bold">${item.final_score}</td>
                    <td class="text-center">${evidence}</td>
                    <td class="text-center">${statusBadge}</td>
                    <td class="text-center">${itemActions}</td>
                </tr>
            `;
        });

        html += `</tbody></table></div>`;
    });

    document.getElementById('kpiDetailContent').innerHTML = html;

    // Show approve/reject buttons if pending or if any item details are pending (fallback)
    const hasPendingItems = details.some(d => d.items.some(i => i.status === 'pending'));

    // Global buttons (Bulk Action)
    const approveBtn = document.getElementById('approveBtn');
    const rejectBtn = document.getElementById('rejectBtn');

    if (hasPendingItems) {
        approveBtn.style.display = 'inline-block';
        approveBtn.textContent = 'Duyệt tất cả';
        approveBtn.className = 'btn btn-success';

        rejectBtn.style.display = 'inline-block';
        rejectBtn.textContent = 'Từ chối tất cả';

        approveBtn.onclick = () => processKPI(user.id, 'approve');
        rejectBtn.onclick = () => {
            const reason = prompt("Nhập lý do từ chối (Toàn bộ các mục chờ duyệt):");
            if (reason) processKPI(user.id, 'reject', reason);
        };
    } else {
        approveBtn.style.display = 'none';
        rejectBtn.style.display = 'none';
    }
}

function rejectItem(userId, recordId) {
    const reason = prompt("Nhập lý do từ chối:");
    if (reason) {
        processKPI(userId, 'reject', reason, recordId);
    }
}

function processKPI(userId, action, reason = '', recordId = 0) {
    const cycleId = document.getElementById('evaluationCycleSelect').value;
    let confirmMsg = '';

    if (recordId) {
        confirmMsg = action === 'approve' ? 'Duyệt mục này?' : 'Từ chối mục này?';
    } else {
        confirmMsg = action === 'approve' ? 'Bạn có chắc chắn muốn duyệt TOÀN BỘ các mục chờ duyệt?' : 'Bạn có chắc chắn muốn từ chối TOÀN BỘ?';
    }

    if (!confirm(confirmMsg)) {
        return;
    }

    fetch('../ajax/truongkhoa/approve_kpi.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            user_id: userId,
            cycle_id: cycleId,
            action: action,
            reason: reason,
            record_id: recordId
        })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Determine if we should close modal or just reload detail
                // If single item, reload detail to show updated status
                if (recordId) {
                    fetchKPIDetail(userId); // Use fetch not view to avoid modal flicker
                } else {
                    alert(data.message);
                    bootstrap.Modal.getInstance(document.getElementById('kpiDetailModal')).hide();
                    loadKPIList(1);
                }
            } else {
                alert('Lỗi: ' + data.message);
            }
        })
        .catch(err => {
            console.error(err);
            alert('Lỗi khi xử lý KPI');
        });
}
