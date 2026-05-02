// assets/js/users.js
$(document).ready(function () {
  const basePath = "../ajax/manage_users/";

  // 🟢 1. Load danh sách người dùng
  function loadUsers(search = "") {
    $.ajax({
      url: basePath + "get_users.php",
      method: "GET",
      data: { search },
      dataType: "json",
      success: function (res) {
        if (!res.success) {
          $("#tableUsers").html(
            '<tr><td colspan="8" class="text-danger text-center">Lỗi tải dữ liệu.</td></tr>'
          );
          return;
        }
        renderUsers(res.users);
        updateCounts(res.counts);
      },
      error: function (xhr) {
        $("#tableUsers").html(
          `<tr><td colspan="8" class="text-danger text-center">Lỗi tải người dùng: ${xhr.status}</td></tr>`
        );
        console.error("AJAX error:", xhr.responseText);
      },
    });
  }

  // 🟢 2. Render danh sách
  function renderUsers(users) {
    if (!users || users.length === 0) {
      $("#tableUsers").html(
        '<tr><td colspan="8" class="text-center text-muted">Không có người dùng.</td></tr>'
      );
      return;
    }

    let html = "";
    users.forEach((u, i) => {
      const status =
        u.is_active == 1
          ? '<span class="badge bg-success">Hoạt động</span>'
          : '<span class="badge bg-danger">Khóa</span>';

      html += `
        <tr class="text-center">
          <td>${i + 1}</td>
          <td class="text-start">${escapeHtml(u.full_name)}</td>
          <td>${escapeHtml(u.email)}</td>
          <td>${roleLabel(u.user_type)}</td>
          <td>${escapeHtml(u.department_name || "")}</td>
          <td>${status}</td>
          <td>
            <button class="btn btn-sm btn-primary btn-edit" data-id="${u.id}"><i class="fas fa-edit"></i></button>
            <button class="btn btn-sm btn-danger btn-delete" data-id="${u.id}"><i class="fas fa-trash"></i></button>
          </td>
        </tr>`;
    });

    $("#tableUsers").html(html);
  }

  // 🟢 3. Cập nhật số liệu thống kê
  function updateCounts(counts) {
    $("#countAll").text(counts.total ?? 0);
    $("#countGV").text(counts.giangvien ?? 0);
    $("#countTK").text(counts.truongkhoa ?? 0);
    $("#countLocked").text(counts.locked ?? 0);
  }

  function roleLabel(role) {
    switch (role) {
      case "giangvien":
        return "Giảng viên";
      case "truongkhoa":
        return "Trưởng khoa";
      case "admin":
        return "Quản trị viên";
      default:
        return role;
    }
  }

  function escapeHtml(s) {
    return s
      ? s.replace(/[&<>"']/g, (m) => {
        return {
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#039;",
        }[m];
      })
      : "";
  }

  // 🟢 4. Tìm kiếm người dùng
  $("#searchUser").on("input", function () {
    loadUsers($(this).val());
  });

  // 🟢 5. Thêm / Cập nhật người dùng
  $("#userForm").on("submit", function (e) {
    e.preventDefault();

    const id = $("#user_id").val();
    const url = id
      ? basePath + "update_user.php"
      : basePath + "add_user.php";

    $.ajax({
      url,
      method: "POST",
      data: $(this).serialize(),
      dataType: "json",
      success: function (res) {
        alert(res.message);
        if (res.success) {
          $("#userForm")[0].reset();
          $("#user_id").val("");
          loadUsers();
        }
      },
      error: function (xhr) {
        console.error("Lỗi lưu:", xhr.responseText);
      },
    });
  });

  // 🟢 6. Hàm mở form sửa người dùng (Refactored)
  window.openEditUser = function (id) {
    $.ajax({
      url: basePath + "get_user_by_id.php",
      method: "GET",
      data: { id },
      dataType: "json",
      success: function (user) {
        if (!user) return alert("Không tìm thấy người dùng.");

        $("#user_id").val(user.id);
        $("#full_name").val(user.full_name);
        $("#email").val(user.email);
        $("#password").val(user.password);
        $("#user_type").val(user.user_type);
        $("#department_id").val(user.department_id);
        $("#is_active").val(user.is_active);

        // Switch to add tab
        const triggerEl = document.querySelector('#add-tab');
        if (triggerEl) {
          const tab = new bootstrap.Tab(triggerEl);
          tab.show();
        }
      },
      error: function (xhr) {
        console.error("Lỗi load user:", xhr.responseText);
      },
    });
  };

  // Click handler uses the function
  $(document).on("click", ".btn-edit", function () {
    const id = $(this).data("id");
    openEditUser(id);
  });

  // Check URL params for auto-edit
  const urlParams = new URLSearchParams(window.location.search);
  const editUserId = urlParams.get('edit_user_id');
  if (editUserId) {
    // Wait for everything to be ready or just call it after valid delay or immediately
    openEditUser(editUserId);
    // Optional: Clean URL
    window.history.replaceState({}, document.title, window.location.pathname);
  }

  // 🟢 7. Xóa người dùng
  $(document).on("click", ".btn-delete", function () {
    if (!confirm("Bạn có chắc muốn xóa người dùng này không?")) return;
    const id = $(this).data("id");

    $.ajax({
      url: basePath + "delete_user.php",
      method: "POST",
      data: { id },
      dataType: "json",
      success: function (res) {
        alert(res.message);
        if (res.success) loadUsers();
      },
      error: function (xhr) {
        console.error("Lỗi xóa:", xhr.responseText);
      },
    });
  });

  // 🟢 8. Gọi load dữ liệu ban đầu
  loadUsers();

  // 🟢 9. Toggle mật khẩu
  $("#togglePassword").on("click", function () {
    const pwdInput = $("#password");
    const icon = $(this).find("i");
    if (pwdInput.attr("type") === "password") {
      pwdInput.attr("type", "text");
      icon.removeClass("fa-eye").addClass("fa-eye-slash");
    } else {
      pwdInput.attr("type", "password");
      icon.removeClass("fa-eye-slash").addClass("fa-eye");
    }
  });
});
