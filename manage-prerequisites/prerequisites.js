let allCourses = [];

document.addEventListener("DOMContentLoaded", function () {
    loadData();

    document.getElementById("prerequisiteForm").addEventListener("submit", addPrerequisite);

    document.getElementById("logoutBtn").addEventListener("click", async function () {
        await fetch("prerequisites.php?action=logout");
        window.location.href = "../login/login.html";
    });
});

async function loadData() {
    try {
        const response = await fetch("prerequisites.php?action=list");
        const data = await response.json();

        if (!data.success) {
            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            showMessage(data.message, "error");
            return;
        }

        allCourses = data.courses;
        fillCourseSelects(data.courses);
        renderPrerequisites(data.prerequisites);
    } catch (error) {
        showMessage("Failed to load prerequisite data.", "error");
    }
}

function fillCourseSelects(courses) {
    const courseSelect = document.getElementById("courseId");
    const prerequisiteSelect = document.getElementById("prerequisiteCourseId");

    courseSelect.innerHTML = '<option value="">Select course</option>';
    prerequisiteSelect.innerHTML = '<option value="">Select prerequisite</option>';

    courses.forEach(function (course) {
        const label = course.course_code + " - " + course.title;

        courseSelect.innerHTML += `<option value="${course.id}">${escapeHtml(label)}</option>`;
        prerequisiteSelect.innerHTML += `<option value="${course.id}">${escapeHtml(label)}</option>`;
    });
}

function renderPrerequisites(prerequisites) {
    const tableBody = document.getElementById("prerequisitesTable");
    tableBody.innerHTML = "";

    if (prerequisites.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="3">No prerequisite relationships found.</td></tr>';
        return;
    }

    prerequisites.forEach(function (item) {
        const row = document.createElement("tr");

        row.innerHTML = `
            <td>${escapeHtml(item.course_code)} - ${escapeHtml(item.course_title)}</td>
            <td>${escapeHtml(item.prerequisite_code)} - ${escapeHtml(item.prerequisite_title)}</td>
            <td>
                <button class="delete-btn" onclick="deletePrerequisite(${item.id})">Delete</button>
            </td>
        `;

        tableBody.appendChild(row);
    });
}

async function addPrerequisite(event) {
    event.preventDefault();

    const courseId = document.getElementById("courseId").value;
    const prerequisiteCourseId = document.getElementById("prerequisiteCourseId").value;

    if (courseId === prerequisiteCourseId) {
        showMessage("A course cannot be a prerequisite for itself.", "error");
        return;
    }

    const formData = new FormData(event.target);

    try {
        const response = await fetch("prerequisites.php?action=add", {
            method: "POST",
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showMessage(data.message, "success");
            event.target.reset();
            loadData();
        } else {
            showMessage(data.message, "error");
        }
    } catch (error) {
        showMessage("Failed to add prerequisite.", "error");
    }
}

async function deletePrerequisite(id) {
    if (!confirm("Delete this prerequisite relationship?")) {
        return;
    }

    const formData = new FormData();
    formData.append("id", id);

    try {
        const response = await fetch("prerequisites.php?action=delete", {
            method: "POST",
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showMessage(data.message, "success");
            loadData();
        } else {
            showMessage(data.message, "error");
        }
    } catch (error) {
        showMessage("Failed to delete prerequisite.", "error");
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
