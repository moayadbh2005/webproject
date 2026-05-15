let allCourses = [];

document.addEventListener("DOMContentLoaded", function () {
    loadCourses();

    document.getElementById("courseForm").addEventListener("submit", saveCourse);
    document.getElementById("cancelBtn").addEventListener("click", resetForm);

    document.getElementById("searchInput").addEventListener("input", function () {
        const keyword = this.value.toLowerCase();

        const filtered = allCourses.filter(function (course) {
            return (
                course.course_code.toLowerCase().includes(keyword) ||
                course.title.toLowerCase().includes(keyword)
            );
        });

        renderCourses(filtered);
    });

    document.getElementById("logoutBtn").addEventListener("click", async function () {
        await fetch("manage-courses.php?action=logout");
        window.location.href = "../login/login.html";
    });
});

async function loadCourses() {
    try {
        const response = await fetch("manage-courses.php?action=list");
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
        renderCourses(allCourses);
    } catch (error) {
        showMessage("Failed to load courses.", "error");
    }
}

function renderCourses(courses) {
    const tableBody = document.getElementById("coursesTable");
    tableBody.innerHTML = "";

    if (courses.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="7">No courses found.</td></tr>';
        return;
    }

    courses.forEach(function (course) {
        const remainingClass = course.remaining_seats <= 0 ? "full" : "available";

        const row = document.createElement("tr");

        row.innerHTML = `
            <td>${escapeHtml(course.course_code)}</td>
            <td>${escapeHtml(course.title)}</td>
            <td>${escapeHtml(course.description || "No description available.")}</td>
            <td>${course.capacity}</td>
            <td>${course.registered_count}</td>
            <td class="${remainingClass}">${course.remaining_seats}</td>
            <td>
                <button class="edit-btn" onclick="editCourse(${course.id})">Edit</button>
                <button class="delete-btn" onclick="deleteCourse(${course.id})">Delete</button>
            </td>
        `;

        tableBody.appendChild(row);
    });
}

async function saveCourse(event) {
    event.preventDefault();

    const courseId = document.getElementById("courseId").value;
    const action = courseId ? "update" : "add";

    const formData = new FormData(document.getElementById("courseForm"));

    try {
        const response = await fetch("manage-courses.php?action=" + action, {
            method: "POST",
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showMessage(data.message, "success");
            resetForm();
            loadCourses();
        } else {
            showMessage(data.message, "error");
        }
    } catch (error) {
        showMessage("Failed to save course.", "error");
    }
}

function editCourse(courseId) {
    const course = allCourses.find(function (item) {
        return item.id === courseId;
    });

    if (!course) {
        showMessage("Course not found.", "error");
        return;
    }

    document.getElementById("courseId").value = course.id;
    document.getElementById("courseCode").value = course.course_code;
    document.getElementById("title").value = course.title;
    document.getElementById("description").value = course.description || "";
    document.getElementById("capacity").value = course.capacity;

    document.getElementById("formTitle").textContent = "Edit Course";
    document.getElementById("saveBtn").textContent = "Update Course";
    document.getElementById("cancelBtn").style.display = "inline-block";

    window.scrollTo({ top: 0, behavior: "smooth" });
}

async function deleteCourse(courseId) {
    const confirmed = confirm("Are you sure you want to delete this course?");

    if (!confirmed) {
        return;
    }

    const formData = new FormData();
    formData.append("course_id", courseId);

    try {
        const response = await fetch("manage-courses.php?action=delete", {
            method: "POST",
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showMessage(data.message, "success");
            loadCourses();
        } else {
            showMessage(data.message, "error");
        }
    } catch (error) {
        showMessage("Failed to delete course.", "error");
    }
}

function resetForm() {
    document.getElementById("courseForm").reset();
    document.getElementById("courseId").value = "";

    document.getElementById("formTitle").textContent = "Add New Course";
    document.getElementById("saveBtn").textContent = "Add Course";
    document.getElementById("cancelBtn").style.display = "none";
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
