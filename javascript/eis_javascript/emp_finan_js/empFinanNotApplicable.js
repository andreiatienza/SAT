function toggleTeachLoad() {
    const notApplicableCheckbox = document.getElementById('emp-teaching-not-applicable');
    const teachLoadInputs = document.querySelectorAll('#teach-load-table input');
    const teachLoadAddButton = document.getElementById('add-teach-btn');
    const teachLoadDeleteButtons = document.querySelectorAll('#emp-del-teach-load');
    

    if (notApplicableCheckbox.checked) {
        // Disable all inputs and buttons
        teachLoadInputs.forEach(input => input.disabled = true);
        teachLoadAddButton.disabled = true;
        teachLoadDeleteButtons.forEach(button => button.disabled = true);
        
    } else {
        // Enable all inputs and buttons
        teachLoadInputs.forEach(input => input.disabled = false);
        teachLoadAddButton.disabled = false;
        teachLoadDeleteButtons.forEach(button => button.disabled = false);
        
    }
}

// Wait for the DOM to fully load before adding event listeners
document.addEventListener('DOMContentLoaded', function() {
    const notApplicableCheckbox = document.getElementById('emp-teaching-not-applicable');
    const facultyRank = document.getElementById('emp-faculty-rank');

    // Add event listener for the checkbox change event
    notApplicableCheckbox.addEventListener('change', function() {
        if (notApplicableCheckbox.checked) {
            // Set Faculty Rank to "N/A" and disable it
            facultyRank.value = "N/A";
            facultyRank.disabled = true;
        } else {
            // Clear Faculty Rank and enable it
            facultyRank.value = "";
            facultyRank.disabled = false;
        }
    });
});



function toggleNonTeaching() {
    // Get the checkbox
    const checkbox = document.getElementById("emp-non-teaching-not-applicable");

    // Get the elements to disable/enable
    const positionInputs = document.querySelectorAll(".non-emp-position input");
    const designationInputs = document.querySelectorAll(".non-emp-designation input");
    const addNonTeachBtn = document.getElementById("add-non-teach-btn");
    const addDesignationBtn = document.getElementById("add-designation-btn");
    const deleteButtons = document.querySelectorAll(".delete-btn button");

    // Check if the checkbox is checked
    if (checkbox.checked) {
        // Disable all input fields, "Add" buttons, and "Delete" buttons
        positionInputs.forEach(input => input.disabled = true);
        designationInputs.forEach(input => input.disabled = true);
        addNonTeachBtn.disabled = true;
        addDesignationBtn.disabled = true;
        deleteButtons.forEach(button => button.disabled = true);
    } else {
        // Enable all input fields, "Add" buttons, and "Delete" buttons
        positionInputs.forEach(input => input.disabled = false);
        designationInputs.forEach(input => input.disabled = false);
        addNonTeachBtn.disabled = false;
        addDesignationBtn.disabled = false;
        deleteButtons.forEach(button => button.disabled = false);
    }
}







