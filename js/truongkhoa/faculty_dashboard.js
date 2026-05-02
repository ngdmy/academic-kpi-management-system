document.addEventListener("DOMContentLoaded", () => {
    fetch("../ajax/truongkhoa/get_counts.php")
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById("countTeachers").textContent = data.teachers || 0;
                document.getElementById("countSubjects").textContent = data.subjects || 0;
                document.getElementById("countPrograms").textContent = data.programs || 0;
                document.getElementById("countPendingKPI").textContent = data.pending_kpi || 0;
            } else {
                console.error("Lỗi API:", data.message);
            }
        })
        .catch(err => console.error("Lỗi:", err));

    // Chart logic (placeholder for now, matching the HTML canvas id="kpiChart")
    const ctx = document.getElementById('kpiChart');
    if (ctx) {
        // Initialize chart if needed, or leave it for future implementation
        // For now, we just ensure the file is loaded correctly
    }
});
