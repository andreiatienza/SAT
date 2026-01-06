// for not applicable senior high

document.getElementById('emp-not-senior').addEventListener('change', function() {
    let isChecked = this.checked;
    
    // Get all spouse-related inputs
    let seniorFields = ['emp-senior-school', 'emp-senior-year-grad', 'emp-senior-award'];
    
    seniorFields.forEach(function(field) {
        let inputElement = document.getElementById(field);
        if (isChecked) {
            inputElement.value = 'N/A';
            inputElement.setAttribute('disabled', 'disabled'); // Disable the field when N/A
        } else {
            inputElement.value = ''; // Reset the value if checkbox is unchecked
            inputElement.removeAttribute('disabled'); // Enable the field
        }
    });
});

//for not applicable vocational

document.getElementById('emp-not-vocational').addEventListener('change', function() {
    let isChecked = this.checked;
    
    // Get all spouse-related inputs
    let vocationalFields = ['emp-vocational-school', 'emp-vocational-year-grad', 'emp-vocational-award'];
    
    vocationalFields.forEach(function(field) {
        let inputElement = document.getElementById(field);
        if (isChecked) {
            inputElement.value = 'N/A';
            inputElement.setAttribute('disabled', 'disabled'); // Disable the field when N/A
        } else {
            inputElement.value = ''; // Reset the value if checkbox is unchecked
            inputElement.removeAttribute('disabled'); // Enable the field
        }
    });
});


document.getElementById("emp-not-college").addEventListener("change", toggleChildInfo); // Add event listener to the checkbox

function toggleChildInfo() {  // Function to toggle the college information inputs
    
    const isChecked = document.getElementById("emp-not-college").checked; // Check if the checkbox is checked
    const collegeTableInputs = document.querySelectorAll("#college-table input"); // Get all input fields in the table
    const deleteButtons = document.querySelectorAll("#college-table button"); // Get all delete buttons in the table
    const addButton = document.querySelector('#add-college-btn'); // Assuming you have an "Add College" button with this ID
    
    collegeTableInputs.forEach(input => { // Disable or enable all input fields based on checkbox status
        input.disabled = isChecked; // Disable if checkbox is checked, enable otherwise
    });
    
    deleteButtons.forEach(button => { // Disable or enable all delete buttons inside the table based on checkbox status
        button.disabled = isChecked;
    });
    
    addButton.disabled = isChecked; // Disable the "Add College" button if the checkbox is checked

    if (isChecked) { // Optionally, clear the input values if disabling the inputs
        collegeTableInputs.forEach(input => {
            input.value = ""; // Clear input fields when disabling
        });
    }
}


document.getElementById("emp-not-graduate").addEventListener("change", toggleGraduate);

function toggleGraduate() { // Function to toggle the child information inputs
    const isChecked = document.getElementById("emp-not-graduate").checked; // Check if the checkbox is checked
    const tableInputs = document.querySelectorAll("#grad-table input"); // Get all input fields in the table
    const gradDelButton = document.querySelectorAll("#grad-table button"); // Get all delete buttons in the table
    const addButton = document.querySelector('#add-graduate-btn'); // Get the add graduate studies button

    // Enable or disable the input fields based on the checkbox status
    tableInputs.forEach(input => {
        input.disabled = isChecked; // Disable if checkbox is checked, enable otherwise
    });

    gradDelButton.forEach(button => { // Disable or enable all delete buttons inside the table based on checkbox status
        button.disabled = isChecked;
    });

    addButton.disabled = isChecked; // Disable the add button if the checkbox is checked

    if (isChecked) { // Optionally, clear input values when disabling
        tableInputs.forEach(input => {
            input.value = ""; // Clear input fields when disabling
        });
    }
}


document.getElementById("emp-not-post-grad").addEventListener("change", toggelPostGraduate);

function toggelPostGraduate() { // Function to toggle the child information inputs
    const isChecked = document.getElementById("emp-not-post-grad").checked; // Check if the checkbox is checked
    const tableInputs = document.querySelectorAll("#post-grad-table input"); // Get all input fields in the table
    const postDelButton = document.querySelectorAll("#post-grad-table button");
    const addPostButton = document.querySelector("#add-post-grad-btn"); // Get the post graduate button

    tableInputs.forEach(input => {  // Enable or disable the input fields based on the checkbox status
        input.disabled = isChecked;  // Disable if checkbox is checked, enable otherwise
    });

    postDelButton.forEach(button => { // Disable or enable all delete buttons inside the table based on checkbox status
            button.disabled = isChecked;
        });
        
    addPostButton.disabled = isChecked; // Disable the add button if the checkbox is checked
    
    if (isChecked) { // Optionally, clear input values when disabling
        tableInputs.forEach(input => {
            input.value = ""; // Clear input fields when disabling
        });
    }
}


