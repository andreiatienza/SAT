const yesRadio = document.getElementById("sustainabilityCoursesYes");
const noRadio = document.getElementById("sustainabilityCoursesNo");
const formInputs = document.querySelectorAll(
  '#sustainabilityCoursesForm input[type="number"], #sustainabilityCoursesForm input[type="text"], #sustainabilityCoursesForm textarea, #sustainabilityCoursesForm select'
);

// Function to enable or disable inputs and buttons
function toggleInputs(disable) {
  formInputs.forEach((input) => {
    input.disabled = disable;
    input.style.opacity = disable ? "0.5" : "1";
  });

  // Also disable inputs in the course entries
  const courseEntries = document.querySelectorAll(".course-entry");
  courseEntries.forEach((entry) => {
    const entryInputs = entry.querySelectorAll("input, textarea, select");
    entryInputs.forEach((input) => {
      input.disabled = disable;
      input.style.opacity = disable ? "0.5" : "1";
    });
  });

  // Disable or enable the Add button
  const addButton = document.querySelector(".add-btn");
  addButton.disabled = disable;
  addButton.style.opacity = disable ? "0.5" : "1";

  // Disable or enable the Remove buttons
  const removeButtons = document.querySelectorAll(".remove-btn");
  removeButtons.forEach((button) => {
    button.disabled = disable;
    button.style.opacity = disable ? "0.5" : "1";
  });
}

// Enable inputs when "Yes" is selected
yesRadio.addEventListener("click", () => {
  toggleInputs(false);
});

// Disable inputs, fade them, and clear values when "No" is selected
noRadio.addEventListener("click", () => {
  toggleInputs(true);
  // Clear values in the course entries
  const courseEntries = document.querySelectorAll(".course-entry");
  courseEntries.forEach((entry) => {
    const entryInputs = entry.querySelectorAll("input, textarea, select");
    entryInputs.forEach((input) => {
      input.value = ""; // Clear input values
    });
  });
});
