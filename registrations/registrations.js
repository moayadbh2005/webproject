let allRegistrations = [];

document.addEventListener("DOMContentLoaded", function () {
    loadRegistrations();

    document.getElementById("searchInput").addEventListener("input", function () {
        const keyword = this.value.toLowerCase();

        const filtered = allRegistrations.filter(function (item) {
            return (
                item.student_number.toLowerCase().includes(keyword) ||
                item.student_name.toLowerCase().includes(keyword) ||
                item.email.toLowerCase().includes(keyword) ||
                item.course_code.toLowerCase().includes(keyword) ||
                item.course_title.toLowerCase().includes(keyword)
            );
        });

        renderRegistrations(filtered);
    });

    document.getElementById("logoutBtn").addEventListener("click", async function () {
        await fetch("registrations.php?action=logout");
        window.location.href = "../login/login.html";
    });
});

async function loadRegistrations() {
    try {
        const response = await fetch("registrations.php?action=list");
        const data = await response.json();

        if (!data.success) {
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            document.getElementById("message").textContent = data.message;
            return;
        }

        allRegistrations = data.registrations;

        document.getElementById("totalStudents").textContent = data.stats.total_students;
        document.getElementById("totalRegistrations").textContent = data.stats.total_registrations;
        document.getElementById("coursesWithStudents").textContent = data.stats.courses_with_students;

        renderRegistrations(allRegistrations);
    } catch (error) {
        document.getElementById("message").textContent = "Failed to load registrations.";
    }
}

function renderRegistrations(registrations) {
    const tableBody = document.getElementById("registrationsTable");
    tableBody.innerHTML = "";

    if (registrations.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="6">No registrations found.</td></tr>';
        return;
    }

    registrations.forEach(function (item) {
        const row = document.createElement("tr");

        row.innerHTML = `
            <td>${escapeHtml(item.student_number)}</td>
            <td>${escapeHtml(item.student_name)}</td>
            <td>${escapeHtml(item.email)}</td>
            <td>${escapeHtml(item.course_code)}</td>
            <td>${escapeHtml(item.course_title)}</td>
            <td>${escapeHtml(item.registration_date)}</td>
        `;

        tableBody.appendChild(row);
    });
}

function escapeHtml(value) {
    return String(value)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}
