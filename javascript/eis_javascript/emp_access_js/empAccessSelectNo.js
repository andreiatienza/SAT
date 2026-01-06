document.getElementById("emp-land-area").addEventListener("change", function () {
    var landSize = document.getElementById("emp-land-area-size");

    if (this.value === "No") {
        landSize.value = "N/A"; // Set value to N/A
        landSize.disabled = true; // Disable the dropdown

    } else {
        landSize.value = ""; // Clear the value if Yes is selected
        landSize.disabled = false; // Enable the dropdown

    }
});


document.getElementById("emp-legal-assistance").addEventListener("change", function () {
    var typeAssist = document.getElementById("emp-type-assistance");

    if (this.value === "No") {
        typeAssist.value = "N/A"; // Set value to N/A
        typeAssist.disabled = true; // Disable the dropdown

    } else {
        typeAssist.value = ""; // Clear the value if Yes is selected
        typeAssist.disabled = false; // Enable the dropdown

    }
});



// Add event listener to the "working-stud" dropdown to toggle work experience inputs
document.getElementById("emp-internal-org").addEventListener("change", toggleOrganization);

// Function to toggle the work experience inputs
function toggleOrganization() {
    const internalValue = document.getElementById("emp-internal-org").value;
    const internalTable = document.querySelectorAll("#emp-organization-table input");
    const internalAdd = document.getElementById("emp-add-org-btn");
    const internalDel = document.querySelectorAll("#emp-organization-table .delete-btn button");

    // Toggle intern dropdown and work experience table based on internship value
    const internalFields = (internalValue === "No");

    internalTable.forEach(input => {
        input.readonly = internalFields;
        if (internalFields) input.value = ""; // Clear inputs if disabling
    });

    internalDel.forEach(button => {
        button.disabled = internalFields; // Disable delete buttons when disabling inputs
    });

    internalAdd.disabled = internalFields; // Disable/Enable add button
}

// Add event listener to the "working-stud" dropdown to toggle work experience inputs
document.getElementById("emp-external-org").addEventListener("change", toggleOutsideOrg);

// Function to toggle the work experience inputs
function toggleOutsideOrg() {
    const externalValue = document.getElementById("emp-external-org").value;
    const externalTable = document.querySelectorAll("#emp-outside-organization-table input");
    const externalAdd = document.getElementById("emp-add-out-org-btn");
    const externalDel = document.querySelectorAll("#emp-outside-organization-table .delete-btn button");

    // Toggle intern dropdown and work experience table based on internship value
    const externalFields = (externalValue === "No");

    externalTable.forEach(input => {
        input.disabled = externalFields;
        if (externalFields) input.value = ""; // Clear inputs if disabling
    });

    externalDel.forEach(button => {
        button.disabled = externalFields; // Disable delete buttons when disabling inputs
    });

    externalAdd.disabled = externalFields; // Disable/Enable add button
}

