// Add event listener to the 'stud-assis' dropdown
document.getElementById("land-area").addEventListener("change", togglegardenFields);

// Function to toggle the assistant-related dropdowns
function togglegardenFields() {
    const gardenValue = document.getElementById("land-area").value; // Get the value of the student assistant dropdown
    const landSize = document.getElementById("land-area-size"); // Dropdown for how long student assistant


    if (gardenValue === "No") {
        // If 'No' is selected, disable and set the other dropdowns to 'N/A'
        landSize.value = "N/A";
        landSize.disabled = true;

    } else {
        // If 'Yes' is selected, enable the dropdowns
        landSize.disabled = false;
        landSize.value = ""; // Reset the value to default (empty)
    }
}


// Add event listener to the 'stud-assis' dropdown
document.getElementById("legal-assistance").addEventListener("change", toggleAssistance);

// Function to toggle the assistant-related dropdowns
function toggleAssistance() {
    const assistanceValue = document.getElementById("legal-assistance").value; // Get the value of the student assistant dropdown
    const typeAssiss = document.getElementById("type-assistance"); // Dropdown for how long student assistant


    if (assistanceValue === "No") {
        // If 'No' is selected, disable and set the other dropdowns to 'N/A'
        typeAssiss.value = "N/A";
        typeAssiss.disabled = true;

    } else {
        // If 'Yes' is selected, enable the dropdowns
        typeAssiss.disabled = false;
        typeAssiss.value = ""; // Reset the value to default (empty)
    }
}


// Add event listener to the "working-stud" dropdown to toggle work experience inputs
document.getElementById("internal-org").addEventListener("change", toggleOrganization);

// Function to toggle the work experience inputs
function toggleOrganization() {
    const internalValue = document.getElementById("internal-org").value;
    const internalTable = document.querySelectorAll("#organization-table input");
    const internalAdd = document.getElementById("add-organization-btn");
    const internalDel = document.querySelectorAll("#organization-table .delete-btn button");

    // Toggle intern dropdown and work experience table based on internship value
    const internalFields = (internalValue === "No");

    internalTable.forEach(input => {
        input.disabled = internalFields;
    });

    internalDel.forEach(button => {
        button.disabled = internalFields; // Disable delete buttons when disabling inputs
    });

    internalAdd.disabled = internalFields; // Disable/Enable add button
}


// Add event listener to the "working-stud" dropdown to toggle work experience inputs
document.getElementById("external-org").addEventListener("change", toggleOutsideOrg);

// Function to toggle the work experience inputs
function toggleOutsideOrg() {
    const externalValue = document.getElementById("external-org").value;
    const externalTable = document.querySelectorAll("#outside-org-table input");
    const externalAdd = document.getElementById("add-outside-org-btn");
    const externalDel = document.querySelectorAll("#outside-org-table .delete-btn button");

    // Toggle intern dropdown and work experience table based on internship value
    const externalFields = (externalValue === "No");

    externalTable.forEach(input => {
        input.disabled = externalFields;
         // Clear inputs if disabling
});

    externalDel.forEach(button => {
        button.disabled = externalFields; // Disable delete buttons when disabling inputs
    });

    externalAdd.disabled = externalFields; // Disable/Enable add button
}

