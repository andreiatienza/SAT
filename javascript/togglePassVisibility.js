function togglePasswordVisibility() {
  var passwordField = document.getElementById("password");
  var toggleIcon = document.querySelector(".toggle-password");
  if (passwordField.type === "password") {
    passwordField.type = "text";
    toggleIcon.textContent = "visibility";
  } else {
    passwordField.type = "password";
    toggleIcon.textContent = "visibility_off";
  }
}
