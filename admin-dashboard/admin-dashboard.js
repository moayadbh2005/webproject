document.addEventListener("DOMContentLoaded", function () {
    loadDashboard();

    document.getElementById("logoutBtn").addEventListener("click", async function () {
        await fetch("admin-dashboard.php?action=logout");
        window.location.href = "../login/login.html";
    });
});

async function loadDashboard() {
    const message = document.getElementById("message");

    try {
        const response = await fetch("admin-dashboard.php?action=summary");
        const data = await response.json();

        if (!data.success) {
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            message.textContent = data.message;
            return;
        }

        document.getElementById("welcomeText").textContent =
            "Welcome, " + data.admin_name;

        document.getElementById("totalStudents").textContent = data.stats.total_students;
        document.getElementById("totalCourses").textContent = data.stats.total_courses;
        document.getElementById("totalRegistrations").textContent = data.stats.total_registrations;
        document.getElementById("fullCourses").textContent = data.stats.full_courses;

        renderReport(data.courses);
    } catch (error) {
        message.textContent = "Failed to load dashboard data.";
    }
}

function renderReport(courses) {
    const tableBody = document.getElementById("reportTable");
    tableBody.innerHTML = "";

    if (courses.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="6">No courses found.</td></tr>';
        return;
    }

    courses.forEach(function (course) {
        const statusClass = course.remaining_seats <= 0 ? "status-full" : "status-available";
        const statusText = course.remaining_seats <= 0 ? "Full" : "Available";

        const row = document.createElement("tr");

        row.innerHTML = `
            <td>${course.course_code}</td>
            <td>${course.title}</td>
            <td>${course.capacity}</td>
            <td>${course.registered_count}</td>
            <td>${course.remaining_seats}</td>
            <td class="${statusClass}">${statusText}</td>
        `;

        tableBody.appendChild(row);
    });
}
