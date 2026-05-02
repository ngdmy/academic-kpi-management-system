document.addEventListener("DOMContentLoaded", () => {
    fetch("../ajax/manage_faculty/get_dashboard_stats.php")
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                console.error("Lỗi API:", data.message);
                return;
            }

            document.getElementById("countTeachers").textContent = data.teachers;
            document.getElementById("countSubjects").textContent = data.subjects;
            document.getElementById("countPrograms").textContent = data.programs;
            document.getElementById("countPendingKPI").textContent = data.pending_kpi;
        })
        .catch(err => console.error("Lỗi:", err));
});
