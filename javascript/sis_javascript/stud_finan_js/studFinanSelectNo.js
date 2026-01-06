// Add event listener to the 'stud-assis' dropdown
document.getElementById("scholarship").addEventListener("change", toggleScholarFields);

// Function to toggle the assistant-related dropdowns
function toggleScholarFields() {
    const studScholarshipValue = document.getElementById("scholarship").value; // Get the value of the student assistant dropdown
    const scholar = document.getElementById("scholar"); // Dropdown for how long student assistant


    if (studScholarshipValue === "No") {
        // If 'No' is selected, disable and set the other dropdowns to 'N/A'
        scholar.value = "N/A";
        scholar.disabled = true;

    } else {
        // If 'Yes' is selected, enable the dropdowns
        scholar.disabled = false;
        scholar.value = ""; // Reset the value to default (empty)
    }
}


// Add event listener to the "working-stud" dropdown to toggle work experience inputs
document.getElementById("working-stud").addEventListener("change", toggleWorkExperience);

// Function to toggle the work experience inputs
function toggleWorkExperience() {
    const internshipValue = document.getElementById("working-stud").value;
    const tableInputs = document.querySelectorAll("#work-list-table input");
    const addButton = document.getElementById("add-row-work");
    const deleteButtons = document.querySelectorAll("#work-list-table .delete-btn button");

    // Toggle intern dropdown and work experience table based on internship value
    const disableFields = (internshipValue === "No");

    tableInputs.forEach(input => {
        input.disabled = disableFields;
        if (disableFields) input.value = ""; // Clear inputs if disabling
    });

    deleteButtons.forEach(button => {
        button.disabled = disableFields; // Disable delete buttons when disabling inputs
    });

    addButton.disabled = disableFields; // Disable/Enable add button
}


// Add event listener to the 'stud-assis' dropdown
document.getElementById("stud-assis").addEventListener("change", toggleAssistantFields);

// Function to toggle the assistant-related dropdowns
function toggleAssistantFields() {
    const studAssistantValue = document.getElementById("stud-assis").value; // Get the value of the student assistant dropdown
    const assisWork = document.getElementById("assis-work"); // Dropdown for how long student assistant
    const hrsWork = document.getElementById("hrs-work"); // Dropdown for hours worked per week

    if (studAssistantValue === "No") {
        // If 'No' is selected, disable and set the other dropdowns to 'N/A'
        assisWork.value = "N/A";
        assisWork.disabled = true;

        hrsWork.value = "N/A";
        hrsWork.disabled = true;
    } else {
        // If 'Yes' is selected, enable the dropdowns
        assisWork.disabled = false;
        assisWork.value = ""; // Reset the value to default (empty)
        
        hrsWork.disabled = false;
        hrsWork.value = ""; // Reset the value to default (empty)
    }
}
