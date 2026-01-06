const noSpouseCheckbox = document.getElementById('emp-no-spouse');
const spouseFields = [
    document.getElementById('emp-spouse-name'),
    document.getElementById('emp-spouse-birth'),
    document.getElementById('emp-spouse-no'),
    document.getElementById('emp-spouse-educ'),
    document.getElementById('emp-spouse-work'),
    document.getElementById('emp-spouse-emp')
];

const dateInput = document.getElementById('emp-spouse-birth');
const dateNaInput = document.getElementById('emp-spouse-birth-na'); // N/A Text input

noSpouseCheckbox.addEventListener('change', function() {
    if (this.checked) {
        // Set all fields to 'N/A' and disable them
        spouseFields.forEach(function(field) {
            field.value = 'N/A';
            field.setAttribute('disabled', 'disabled');
        });

        // Hide date input and show 'N/A' text input
        dateInput.style.display = 'none';
        dateNaInput.style.display = 'block';

    } else {
        // Clear all fields and enable them
        spouseFields.forEach(function(field) {
            field.value = '';
            field.removeAttribute('disabled');
        });

        // Show date input and hide 'N/A' text input
        dateInput.style.display = 'block';
        dateNaInput.style.display = 'none';
    }
});



// Add event listener to the checkbox
document.getElementById("emp_only_child").addEventListener("change", toggleSiblingInfo);

// Function to toggle the child information inputs
function toggleSiblingInfo() {
    const isChecked = document.getElementById("emp_only_child").checked; // Check if the checkbox is checked
    const tableInputs = document.querySelectorAll("#siblingsInfoTable input"); // Get all input fields in the table
    const siblingButton = document.getElementById("add-sibling-btn"); // Get the add child button
    const deleteButtons = document.querySelectorAll("#siblingsInfoTable .delete-btn button"); // Get all delete buttons in the table

    // Enable or disable the input fields based on the checkbox status
    tableInputs.forEach(input => {
        input.disabled = isChecked; // Disable if checkbox is checked, enable otherwise
    });

        // Disable the add button if the checkbox is checked
        siblingButton.disabled = isChecked;

        // Disable all delete buttons if the checkbox is checked
        deleteButtons.forEach(button => {
            button.disabled = isChecked;
        });

    // Optionally, clear input values when disabling
    if (isChecked) {
        tableInputs.forEach(input => {
            input.value = ""; // Clear input fields when disabling
        });
    }
}


// Add event listener to the checkbox
document.getElementById("emp-no-child").addEventListener("change", toggleChildInfo);

// Function to toggle the child information inputs
function toggleChildInfo() {
    const isChecked = document.getElementById("emp-no-child").checked; // Check if the checkbox is checked
    const tableInputs = document.querySelectorAll("#emp-child-table input"); // Get all input fields in the table
    const childButton = document.getElementById("add-child-btn"); // Get the add child button
    const deleteButtons = document.querySelectorAll("#emp-child-table .delete-btn button"); // Get all delete buttons in the table

    // Enable or disable the input fields based on the checkbox status
    tableInputs.forEach(input => {
        input.disabled = isChecked; // Disable if checkbox is checked, enable otherwise
    });

        // Disable the add button if the checkbox is checked
        childButton.disabled = isChecked;

        // Disable all delete buttons if the checkbox is checked
        deleteButtons.forEach(button => {
            button.disabled = isChecked;
        });

    // Optionally, clear input values when disabling
    if (isChecked) {
        tableInputs.forEach(input => {
            input.value = ""; // Clear input fields when disabling
        });
    }
}



document.addEventListener("DOMContentLoaded", function () {
    // Father's Fields
    const fatherCheckbox = document.querySelector('.emp-no-father');
    const fathersFields = {
        name: document.querySelector('#emp-fathers-name'),
        age: document.querySelector('#emp-fathers-age'),
        living: document.querySelector('#emp-fathers-living'),
        mobileNumber: document.querySelector('#emp-fathers-mobile-number'),
        education: document.querySelector('#emp-fathers-educational-attainment'),
        natureOfWork: document.querySelector('#emp-fathers-nature-of-work'),
        companyName: document.querySelector('#emp-fathers-name-of-company-business'),
        officeNumber: document.querySelector('#emp-fathers-office-number'),
        employmentLocation: document.querySelector('#emp-fathers-location-of-employment-business'),
        country: document.querySelector('#emp-fathers-country')
    };

    fatherCheckbox.addEventListener('change', function () {
        if (fatherCheckbox.checked) {
            for (let field in fathersFields) {
                if (fathersFields[field].tagName === "SELECT") {
                    fathersFields[field].value = "N/A";
                } else {
                    fathersFields[field].value = "N/A";
                }
                fathersFields[field].disabled = true;
            }
        } else {
            for (let field in fathersFields) {
                fathersFields[field].value = "";
                fathersFields[field].disabled = false;
            }
        }
    });

    // Mother's Fields
    const motherCheckbox = document.querySelector('.emp-no_mother');
    const mothersFields = {
        name: document.querySelector('#emp-mothers-name'),
        age: document.querySelector('#emp-mothers-age'),
        living: document.querySelector('#emp-mother-living'),
        mobileNumber: document.querySelector('#emp-mothers-mobile-number'),
        education: document.querySelector('#emp_mothers-educational-attainment'),
        natureOfWork: document.querySelector('#emp_mothers-nature-of-work'),
        companyName: document.querySelector('#emp_mothers-name-of-company-business'),
        officeNumber: document.querySelector('#emp_mothers-office-number'),
        employmentLocation: document.querySelector('#emp_mothers-location-of-employment-business'),
        country: document.querySelector('#emp_mothers-country'),
    };

    motherCheckbox.addEventListener('change', function () {
        if (motherCheckbox.checked) {
            for (let field in mothersFields) {
                if (mothersFields[field].tagName === "SELECT") {
                    mothersFields[field].value = "N/A";
                } else {
                    mothersFields[field].value = "N/A";
                }
                mothersFields[field].disabled = true;
            }
        } else {
            for (let field in mothersFields) {
                mothersFields[field].value = "";
                mothersFields[field].disabled = false;
            }
        }
    });
});
