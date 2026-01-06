const newPasswordInput = document.getElementById("new_password");
const passwordErrorElement = document.getElementById("password-error");

newPasswordInput.addEventListener("input", validatePassword);

function validatePassword() {
  const password = newPasswordInput.value;
  let errorMessage = "";

  if (password.length < 8) {
    errorMessage = "password must be at least 8 characters";
  } else if (!/[a-z]/i.test(password)) {
    errorMessage = "password must contain at least 1 letter";
  } else if (!/[0-9]/.test(password)) {
    errorMessage = "password must contain at least one number";
  }

  if (errorMessage) {
    passwordErrorElement.textContent = errorMessage;
    newPasswordInput.classList.add("invalid");
  } else {
    passwordErrorElement.textContent = "";
    newPasswordInput.classList.remove("invalid");
  }
}
