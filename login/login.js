document.getElementById("loginForm").addEventListener("submit", async function (event) {
    event.preventDefault();

    const form = event.target;
    const errorMessage = document.getElementById("error-message");
    const loginButton = document.getElementById("loginButton");

    errorMessage.textContent = "";
    loginButton.disabled = true;
    loginButton.textContent = "Logging in...";

    const formData = new FormData(form);

    try {
    const response = await fetch("login.php", {
        method: "POST",
        body: formData
    });

    const text = await response.text();
    console.log(text);

    const result = JSON.parse(text);

    if (result.success) {
        if (result.role === "student") {
            window.location.href = "../student-dashboard/dashboard.html";
        } else if (result.role === "admin") {
            window.location.href = "../admin-dashboard/admin-dashboard.html";
        }
    } else {
        errorMessage.textContent = result.message;
    }
} catch (error) {
    console.error(error);
    errorMessage.textContent = "Login error. Check console or PHP/database connection.";
}
