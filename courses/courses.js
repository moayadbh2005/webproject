let allCourses = [];

document.addEventListener("DOMContentLoaded", function () {
    loadCourses();

    document.getElementById("searchInput").addEventListener("input", function () {
        const keyword = this.value.toLowerCase();

        const filteredCourses = allCourses.filter(function (course) {
            return (
                course.course_code.toLowerCase().includes(keyword) ||
                course.title.toLowerCase().includes(keyword)
            );
        });

        renderCourses(filteredCourses);
    });

    document.getElementById("logoutBtn").addEventListener("click", async function () {
        await fetch("courses.php?action=logout");
        window.location.href = "../login/login.html";
    });
});

async function loadCourses() {
    const message = document.getElementById("message");

    try {
        const response = await fetch("courses.php?action=list");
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
        message.textContent = "Failed to load courses.";
        message.className = "error";
    }
}

function renderCourses(courses) {
    const container = document.getElementById("coursesContainer");
    container.innerHTML = "";

    if (courses.length === 0) {
        container.innerHTML = "<p>No courses found.</p>";
        return;
    }

    courses.forEach(function (course) {
        const card = document.createElement("div");
        card.className = "course-card";

        const isFull = course.remaining_seats <= 0;
        const isRegistered = course.is_registered === 1;

        let buttonText = "Register";
        let disabled = "";

        if (isRegistered) {
            buttonText = "Already Registered";
            disabled = "disabled";
        } else if (isFull) {
            buttonText = "Course Full";
            disabled = "disabled";
        }

        card.innerHTML = `
            <p class="course-code">${course.course_code}</p>
            <h3>${course.title}</h3>
            <p class="course-description">${course.description || "No description available."}</p>

            <p class="course-info">
                Capacity: ${course.capacity}
            </p>

            <p class="course-info">
                Registered: ${course.registered_count}
            </p>

            <p class="course-info">
                Remaining Seats:
                <span class="${isFull ? "full" : "available"}">${course.remaining_seats}</span>
            </p>

            <div class="prerequisites">
                <strong>Prerequisites:</strong>
                ${course.prerequisites.length > 0 ? course.prerequisites.join(", ") : "None"}
            </div>

            <button class="register-btn" ${disabled} onclick="registerCourse(${course.id})">
                ${buttonText}
            </button>
        `;

        container.appendChild(card);
    });
}

async function registerCourse(courseId) {
    const formData = new FormData();
    formData.append("course_id", courseId);

    try {
        const response = await fetch("courses.php?action=register", {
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
        showMessage("Registration failed. Please try again.", "error");
    }
}

function showMessage(text, type) {
    const message = document.getElementById("message");
    message.textContent = text;
    message.className = type;
}
