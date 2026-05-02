document.addEventListener("DOMContentLoaded", () => {
    // SỬA: Đường dẫn API đúng
    const API_ROOT = '../ajax/manage_departments/departments.php';

    // ==================== LOAD DANH SÁCH KHOA ====================
    function loadDepartments() {
        const tableBody = $('#tableKhoa tbody'); 
        tableBody.empty();

        $.ajax({
            url: API_ROOT + '?action=get_departments',
            type: 'GET',
            dataType: 'json',
            success: function(response) {
                console.log("Response:", response); // Debug
                
                if (response.success && response.data && response.data.length > 0) {
                    let html = '';
                    response.data.forEach((dept, index) => {
                        // SỬA: Escape các giá trị để tránh lỗi JavaScript
                        const headName = dept.head_name ? dept.head_name.replace(/'/g, "\\'") : '—';
                        const headId = dept.head_id || '';
                        
                        html += `
                            <tr data-id="${dept.id}">
                                <td>${index + 1}</td>
                                <td>${escapeHtml(dept.code)}</td>
                                <td>${escapeHtml(dept.name)}</td>
                                <td>${escapeHtml(headName)}</td>
                                <td>
                                    <button class="btn btn-sm btn-warning btn-edit" 
                                        onclick="editDepartment('${dept.id}', '${escapeHtml(dept.name).replace(/'/g, "\\'")}', '${escapeHtml(dept.code).replace(/'/g, "\\'")}', '${headId}')">Sửa</button>
                                    <button class="btn btn-sm btn-danger btn-delete" 
                                        onclick="deleteDepartment('${dept.id}')">Xóa</button>
                                </td>
                            </tr>
                        `;
                    });
                    tableBody.html(html);
                } else {
                    tableBody.html('<tr><td colspan="5" class="text-center">Không tìm thấy dữ liệu Khoa.</td></tr>');
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error("Lỗi load Khoa:", textStatus, errorThrown);
                console.log("Response Text:", jqXHR.responseText);
                tableBody.html('<tr><td colspan="5" class="text-center text-danger">Đã xảy ra lỗi khi tải dữ liệu!</td></tr>');
            }
        });
    }

    // Hàm escape HTML để tránh XSS
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.toString().replace(/[&<>"']/g, function(m) { return map[m]; });
    }

    // ==================== LƯU / CẬP NHẬT KHOA ====================
    document.getElementById("formKhoa").addEventListener("submit", e => {
        e.preventDefault();
        const formData = new FormData(e.target);
        formData.append("action", "save_department");
        
        fetch(API_ROOT, { 
            method: "POST", 
            body: formData 
        })
        .then(r => r.json())
        .then(data => {
            alert(data.message);
            if (data.success) {
                document.getElementById("formKhoa").reset();
                document.getElementById("khoa_id").value = '';
                loadDepartments();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Có lỗi xảy ra khi lưu dữ liệu');
        });
    });

    // ==================== XÓA KHOA ====================
    window.deleteDepartment = id => {
        if (confirm("Bạn có chắc chắn muốn xóa khoa này?")) {
            fetch(API_ROOT, { 
                method: "POST", 
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({ 
                    action: "delete_department", 
                    id: id 
                }) 
            })
            .then(r => r.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    loadDepartments();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi xóa dữ liệu');
            });
        }
    };

    // Gọi hàm khi trang load xong
    loadDepartments(); 
});

// Hàm editDepartment toàn cục
window.editDepartment = (id, name, code, head) => {
    document.getElementById("khoa_id").value = id;
    document.getElementById("khoa_name").value = name;
    document.getElementById("khoa_code").value = code;
    document.getElementById("khoa_head").value = head;
    window.scrollTo(0, 0);
};