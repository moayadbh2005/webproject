document.addEventListener("DOMContentLoaded", function () {
    loadDashboard();

    document.getElementById("logoutBtn").addEventListener("click", async function () {
        await fetch("dashboard.php?action=logout");
        window.location.href = "../login/login.html";
    });
});

async function loadDashboard() {
    try {
        const response = await fetch("dashboard.php?action=summary");
        const data = await response.json();

        if (!data.success) {
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            document.getElementById("message").textContent = data.message;
            return;
        }

        document.getElementById("welcomeText").textContent =
            "Welcome, " + data.student_name;

        document.getElementById("registeredCourses").textContent = data.stats.registered_courses;
        document.getElementById("completedCourses").textContent = data.stats.completed_courses;
        document.getElementById("totalCourses").textContent = data.stats.total_courses;
        document.getElementById("availableCourses").textContent = data.stats.available_courses;

        renderCourses(data.courses);
    } catch (error) {
        document.getElementById("message").textContent = "Failed to load dashboard data.";
    }
}

function renderCourses(courses) {
    const tableBody = document.getElementById("coursesTable");
    tableBody.innerHTML = "";

    if (courses.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="6">You are not registered in any courses.</td></tr>';
        return;
    }

    courses.forEach(function (course) {
        const remainingClass = course.remaining_seats <= 0 ? "full" : "available";

        const row = document.createElement("tr");
        row.innerHTML = `
            <td>${escapeHtml(course.course_code)}</td>
            <td>${escapeHtml(course.title)}</td>
            <td>${course.capacity}</td>
            <td>${course.registered_count}</td>
            <td class="${remainingClass}">${course.remaining_seats}</td>
            <td>${escapeHtml(course.registration_date)}</td>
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
