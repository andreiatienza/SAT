// Cache DOM elements for Student form
const paidFreeStudentSelect = document.getElementById("paidFreeStudent");
const totalIncomeFromPaidStudent = document.getElementById(
  "totalIncomeFromPaidStudent"
);

// Cache DOM elements for Staff and Faculty form
const paidFreeStaffFacultySelect = document.getElementById(
  "paidFreeStaffFaculty"
);
const totalIncomeFromPaidStaffFaculty = document.getElementById(
  "totalIncomeFromPaidStaffFaculty"
);

// Add event listeners if the student form exists
if (paidFreeStudentSelect && totalIncomeFromPaidStudent) {
  paidFreeStudentSelect.addEventListener("change", () => {
    handleFundSource(paidFreeStudentSelect, totalIncomeFromPaidStudent);
  });

  // Initialize the student input based on its default selected value
  handleFundSource(paidFreeStudentSelect, totalIncomeFromPaidStudent);
}

// Add event listeners if the staff and faculty form exists
if (paidFreeStaffFacultySelect && totalIncomeFromPaidStaffFaculty) {
  paidFreeStaffFacultySelect.addEventListener("change", () => {
    handleFundSource(
      paidFreeStaffFacultySelect,
      totalIncomeFromPaidStaffFaculty
    );
  });

  // Initialize the staff and faculty input based on its default selected value
  handleFundSource(paidFreeStaffFacultySelect, totalIncomeFromPaidStaffFaculty);
}

// Unified function to handle fund source changes
function handleFundSource(selectElement, inputElement) {
  const fundSource = selectElement.value;

  // Set properties based on the selected fund source
  switch (fundSource) {
    case "Paid":
      setInputState(inputElement, "", false);
      break;
    case "Free":
      setInputState(inputElement, "N/A", true);
      break;
    default:
      setInputState(inputElement, "", true);
      break;
  }
}

// Function to set the input state
function setInputState(inputElement, value, readOnly) {
  inputElement.value = value;
  inputElement.readOnly = readOnly;
  inputElement.style.opacity = readOnly ? "0.5" : "1";
}
