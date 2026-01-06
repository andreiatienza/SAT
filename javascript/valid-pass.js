function validatePasswords() {
    var password = document.getElementById("password").value;
    var confirmPassword = document.getElementById("confirm_password").value;
    var errorMessage = document.getElementById("error-message");

    if (password !== confirmPassword) {
        errorMessage.style.display = "block"; // Show error message
        return false; // Prevent form submission
    } else {
        errorMessage.style.display = "none"; // Hide error message if passwords match
        return true; // Allow form submission
    }
}