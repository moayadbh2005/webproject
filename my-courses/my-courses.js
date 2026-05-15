document.addEventListener("DOMContentLoaded", function () {
    loadMyCourses();

    document.getElementById("logoutBtn").addEventListener("click", async function () {
        await fetch("my-courses.php?action=logout");
        window.location.href = "../login/login.html";
    });
});

async function loadMyCourses() {
    try {
        const response = await fetch("my-courses.php?action=list");
        const data = await response.json();

        if (!data.success) {
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            showMessage(data.message, "error");
            return;
        }

        document.getElementById("registeredCount").textContent = data.courses.length;
        renderMyCourses(data.courses);
    } catch (error) {
        showMessage("Failed to load your courses.", "error");
    }
}

function renderMyCourses(courses) {
    const tableBody = document.getElementById("myCoursesTable");
    tableBody.innerHTML = "";

    if (courses.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7">You are not registered in any courses.</td></tr>';
        return;
    }

    courses.forEach(function (course) {
        const remainingClass = course.remaining_seats <= 0 ? "full" : "available";

        const row = document.createElement("tr");

        row.innerHTML = `
            <td>${escapeHtml(course.course_code)}</td>
            <td>
                <strong>${escapeHtml(course.title)}</strong><br>
                <small>${escapeHtml(course.description || "No description available.")}</small>
            </td>
            <td>${course.capacity}</td>
            <td>${course.registered_count}</td>
            <td class="${remainingClass}">${course.remaining_seats}</td>
            <td>${escapeHtml(course.registration_date)}</td>
            <td>
                <button class="drop-btn" onclick="dropCourse(${course.id})">Drop</button>
            </td>
        `;

        tableBody.appendChild(row);
    });
}

async function dropCourse(courseId) {
    const confirmed = confirm("Are you sure you want to drop this course?");

    if (!confirmed) {
        return;
    }

    const formData = new FormData();
    formData.append("course_id", courseId);

    try {
        const response = await fetch("my-courses.php?action=drop", {
            method: "POST",
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showMessage(data.message, "success");
            loadMyCourses();
        } else {
            showMessage(data.message, "error");
        }
    } catch (error) {
        showMessage("Failed to drop course.", "error");
    }
}

function showMessage(text, type) {
    const message = document.getElementById("message");
    message.textContent = text;
    message.className = type;
}

function escapeHtml(value) {
    return String(value)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}
