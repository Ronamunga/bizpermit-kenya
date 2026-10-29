const businessBtn = document.getElementById("businessBtn");
const adminBtn = document.getElementById("adminBtn");

const loginTitle = document.getElementById("loginTitle");
const loginDescription = document.getElementById("loginDescription");
const loginButton = document.getElementById("loginButton");
const loginIcon = document.getElementById("loginIcon");
const registerText = document.getElementById("registerText");
const roleInput = document.getElementById("roleInput");


/* Business Login */

businessBtn.addEventListener("click", function () {

    businessBtn.classList.add("active");
    adminBtn.classList.remove("active");

    loginTitle.textContent = "Business Login";

    loginDescription.textContent =
        "Login to manage your business licensing records.";

    loginButton.textContent = "Login as Business";

    loginIcon.textContent = "👤";

    roleInput.value = "business";

    registerText.innerHTML =
        'Don\'t have a business account? <a href="register.php">Create an account</a>';
});


/* Admin Login */

adminBtn.addEventListener("click", function () {

    adminBtn.classList.add("active");
    businessBtn.classList.remove("active");

    loginTitle.textContent = "Admin Login";

    loginDescription.textContent =
        "Login to manage BizPermit Kenya and view system reports.";

    loginButton.textContent = "Login as Admin";

    loginIcon.textContent = "🔐";

    roleInput.value = "admin";

    registerText.innerHTML =
        "Administrator access is restricted.";
});


/* If the page reloads after a failed admin login, keep the Admin tab open */

if (roleInput.value === "admin") {
    adminBtn.click();
}
