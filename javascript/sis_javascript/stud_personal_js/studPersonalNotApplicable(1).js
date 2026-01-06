const noSpouseCheckbox = document.getElementById('no-spouse');
const spouseFields = [
    document.getElementById('spouse-name'),
    document.getElementById('spouse-birth'),
    document.getElementById('spouse-no'),
    document.getElementById('spouse-educ'),
    document.getElementById('spouse-work'),
    document.getElementById('spouse-emp')
];

const dateInput = document.getElementById('spouse-birth');
const dateNaInput = document.getElementById('spouse-birth-na'); // N/A Text input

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
document.getElementById("no-child").addEventListener("change", toggleChildInfo);
// Function to toggle the child information inputs
function toggleChildInfo() {
    const isChecked = document.getElementById("no-child").checked; // Check if the checkbox is checked
    const childInput = document.querySelectorAll("#add-child-table input"); // Get all input fields in the table
    const childButton = document.getElementById("add-child-btn"); // Get the add child button
    const deleteButtons = document.querySelectorAll("#add-child-table .delete-btn button"); // Get all delete buttons in the table

    // Enable or disable the input fields based on the checkbox status
    childInput.forEach(input => {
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
        childInput.forEach(input => {
            input.value = ""; // Clear input fields when disabling
        });
    }
}


document.addEventListener("DOMContentLoaded", function () {
    // Father's Fields
    const fatherCheckbox = document.querySelector('.no-father');
    const fathersFields = {
        name: document.querySelector('#fathers-name'),
        age: document.querySelector('#fathers-age'),
        living: document.querySelector('#fathers-living'),
        mobileNumber: document.querySelector('#fathers-mobile-number'),
        education: document.querySelector('#fathers-educational-attainment'),
        natureOfWork: document.querySelector('#fathers-nature-of-work'),
        companyName: document.querySelector('#fathers-name-of-company-business'),
        officeNumber: document.querySelector('#fathers-office-number'),
        employmentLocation: document.querySelector('#fathers-location-of-employment-business'),
        country: document.querySelector('#fathers-country')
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
    const motherCheckbox = document.querySelector('.no_mother');
    const mothersFields = {
        name: document.querySelector('#mothers-name'),
        age: document.querySelector('#mothers-age'),
        living: document.querySelector('#mother-living'),
        mobileNumber: document.querySelector('#mothers-mobile-number'),
        education: document.querySelector('#mothers-educational-attainment'),
        natureOfWork: document.querySelector('#mothers-nature-of-work'),
        companyName: document.querySelector('#mothers-name-of-company-business'),
        officeNumber: document.querySelector('#mothers-office-number'),
        employmentLocation: document.querySelector('#mothers-location-of-employment-business'),
        country: document.querySelector('#mothers-country'),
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


// JavaScript to handle the checkbox behavior for Guardian Information
document.querySelector('#not-guardian').addEventListener('change', function () {
    let guardianFields = document.querySelectorAll('#guardian-name, #guardian-home-address, #guardian-home-phone-number, #guardian-mobile-number, #guardian-relationship');

    if (this.checked) {
        guardianFields.forEach(field => {
            field.value = 'N/A'; // Set the field value to N/A
            field.setAttribute('disabled', 'disabled'); // Disable the field
        });
    } else {
        guardianFields.forEach(field => {
            field.value = ''; // Clear the field value
            field.removeAttribute('disabled'); // Enable the field
        });
    }
});


// Add event listener to the checkbox
document.getElementById("only-child").addEventListener("change", toggleSiblingInfo);

// Function to toggle the child information inputs
function toggleSiblingInfo() {
    const isChecked = document.getElementById("only-child").checked; // Check if the checkbox is checked
    const siblingInputs = document.querySelectorAll("#siblings-table input"); // Get all input fields in the table
    const siblingButton = document.getElementById("add-sibling-btn"); // Get the add child button
    const deleteButtons = document.querySelectorAll("#siblings-table .delete-btn button"); // Get all delete buttons in the table

    // Enable or disable the input fields based on the checkbox status
    siblingInputs.forEach(input => {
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
        siblingInputs.forEach(input => {
            input.value = ""; // Clear input fields when disabling
        });
    }
}

