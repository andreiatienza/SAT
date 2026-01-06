// Add event listener to the internship dropdown
document.getElementById("internship").addEventListener("change", toggleWorkExperience);

// Function to toggle the work experience inputs
function toggleWorkExperience() {
    const internshipValue = document.getElementById("internship").value;
    const internDropdown = document.getElementById("intern");
    const tableInputs = document.querySelectorAll("#work-experience-table input, #work-experience-table select");
    const addButton = document.getElementById("add-work-btn");
    const deleteButtons = document.querySelectorAll("#work-experience-table .delete-btn button");

    // Disable or enable fields based on the "internship" dropdown value
    const disableFields = (internshipValue === "No");

    // Toggle intern dropdown and set its value to 'N/A' or clear it
    internDropdown.disabled = disableFields;
    internDropdown.value = disableFields ? "N/A" : ""; // Set to 'N/A' if disabling, otherwise clear

    // Toggle all inputs and delete buttons in the table
    tableInputs.forEach(input => {
        input.disabled = disableFields;
        if (disableFields) input.value = ""; // Clear inputs if disabling
    });

    deleteButtons.forEach(button => {
        button.disabled = disableFields; // Disable delete buttons when disabling inputs
    });

    // Toggle the add button
    addButton.disabled = disableFields;
}


