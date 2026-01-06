document.getElementById("disability").addEventListener("change", function () {
    var medCert = document.getElementById("med-cert");
    var pwdId = document.getElementById("pwd-id");
    var idNum = document.getElementById("pwd-id-no");

    if (this.value === "No") {
        medCert.value = "N/A"; // Set value to N/A
        medCert.disabled = true; // Disable the dropdown
        pwdId.value = "No"; // Set value to N/A
        pwdId.disabled = true; // Disable the dropdown
        idNum.value = "N/A"; // Set value to N/A for text input
        idNum.disabled = true; // Disable the text input
    } else {
        medCert.value = ""; // Clear the value if Yes is selected
        medCert.disabled = false; // Enable the dropdown
        pwdId.value = ""; // Clear the value if Yes is selected
        pwdId.disabled = false; // Enable the dropdown
        idNum.value = ""; // Clear the value if Yes is selected
        idNum.disabled = false; // Enable the text input
    }
});


// Add event listener to the "working-stud" dropdown to toggle work experience inputs
document.getElementById("medical-treatment").addEventListener("change", toggleWorkExperience);

// Function to toggle the work experience inputs
function toggleWorkExperience() {
    const internshipValue = document.getElementById("medical-treatment").value;
    const tableInputs = document.querySelectorAll("#medical-condition-table input");
    const tableSelects = document.querySelectorAll("#medical-condition-table select"); // Select all <select> elements
    const addButton = document.getElementById("add-medical-condition-btn");

    // Toggle intern dropdown and work experience table based on internship value
    const disableFields = (internshipValue === "No");

    // Disable/Enable input fields
    tableInputs.forEach(input => {
        input.disabled = disableFields;
        if (disableFields) input.value = ""; // Clear inputs if disabling
    });

    // Disable/Enable select fields
    tableSelects.forEach(select => {
        select.disabled = disableFields;
        if (disableFields) select.value = ""; // Clear selects if disabling
    });

    addButton.disabled = disableFields; // Disable/Enable add button

    // Disable/Enable all delete buttons
    toggleDeleteButtons(disableFields);
}

// Function to toggle the delete buttons
function toggleDeleteButtons(disable) {
    const deleteButtons = document.querySelectorAll("#medical-condition-table #del-med-condition");
    deleteButtons.forEach(button => {
        button.disabled = disable;
    });
}



// Add event listener to the travel dropdown
document.getElementById("current-medical-condition").addEventListener("change", toggleOtherInput);

// Function to toggle the transport input
function toggleOtherInput() {
    const medCondition = document.getElementById("current-medical-condition").value; // Get the selected value of the dropdown
    const otherCondition = document.getElementById("med-condition-details"); // Get the transport input field

    if (medCondition === "No") {
        otherCondition.disabled = true; // Disable input field
        otherCondition.value = "N/A"; // Set value to "N/A"

    } else {
        otherCondition.disabled = false; // Enable input field
        otherCondition.value = ""; // Allow user input
    }
}


// Add event listener to the travel dropdown
document.getElementById("family-medical-history").addEventListener("change", noMedHistory);

// Function to toggle the transport input
function noMedHistory() {
    const famValue = document.getElementById("family-medical-history").value; // Get the selected value of the dropdown
    const specifyinput = document.getElementById("family-medical-history-details"); // Get the transport input field

    if (famValue === "No") {
        specifyinput.disabled = true; // Disable input field
        specifyinput.value = "N/A"; // Set value to "N/A"

    } else {
        specifyinput.disabled = false; // Enable input field
        specifyinput.value = ""; // Allow user input
    }
}


// Add event listener to the "working-stud" dropdown to toggle work experience inputs
document.getElementById("current-medications").addEventListener("change", toggleMedList);

// Function to toggle the work experience inputs
function toggleMedList() {
    const medicationValue = document.getElementById("current-medications").value;
    const medListInput = document.querySelectorAll("#meds-list-table input");
    const addMedList = document.getElementById("add-meds-list-btn");

    // Toggle intern dropdown and work experience table based on internship value
    const disableFields = (medicationValue === "No");

    medListInput.forEach(input => {
        input.disabled = disableFields;
        if (disableFields) input.value = ""; // Clear inputs if disabling
    });

    addMedList.disabled = disableFields; // Disable/Enable add button

    // Disable/Enable all delete buttons
    medListDel(disableFields);
}

// Function to toggle the delete buttons
function medListDel(disable) {
    const deleteButtons = document.querySelectorAll("#meds-list-table  #del-medlist");
    deleteButtons.forEach(button => {
        button.disabled = disable;
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const empFamAbuseSelect = document.getElementById('fam-abuse');
    const empFamOtherInput = document.getElementById('fam-other');
    const empFamReportSelect = document.getElementById('fam-report');

    // Function to handle changes in empFamAbuseSelect
    empFamAbuseSelect.addEventListener('change', function () {
        const abuseValue = empFamAbuseSelect.value;

        if (abuseValue === 'Yes') {
            // Enable inputs
            empFamOtherInput.disabled = false;
            empFamReportSelect.disabled = false;

            // Clear N/A values
            empFamOtherInput.value = '';
            empFamReportSelect.value = '';
        } else {
            // Disable inputs and set them to "N/A"
            empFamOtherInput.disabled = true;
            empFamOtherInput.value = 'N/A';

            empFamReportSelect.disabled = true;
            empFamReportSelect.value = 'No';
        }
    });
});


document.addEventListener('DOMContentLoaded', function () {
    const empPartnerAbuseSelect = document.getElementById('partner-abuse');
    const empPartnerOtherInput = document.getElementById('partner-other');
    const empPartnerReportSelect = document.getElementById('partner-report');

    // Function to handle changes in empPartnerAbuseSelect
    empPartnerAbuseSelect.addEventListener('change', function () {
        const abuseValue = empPartnerAbuseSelect.value;

        if (abuseValue === 'Yes') {
            // Enable inputs
            empPartnerOtherInput.disabled = false;
            empPartnerReportSelect.disabled = false;

            // Clear N/A values
            empPartnerOtherInput.value = '';
            empPartnerReportSelect.value = '';
        } else {
            // Disable inputs and set them to "N/A"
            empPartnerOtherInput.disabled = true;
            empPartnerOtherInput.value = 'N/A';

            empPartnerReportSelect.disabled = true;
            empPartnerReportSelect.value = 'No';
        }
    });
});


document.addEventListener('DOMContentLoaded', function () {
    const empOtherAbuseSelect = document.getElementById('other-people');
    const empOtherOtherInput = document.getElementById('people-other');
    const empOtherReportSelect = document.getElementById('people-report');
    const empOtherConfideSelect = document.getElementById('trusted-person');

    // Function to handle changes in empOtherAbuseSelect
    empOtherAbuseSelect.addEventListener('change', function () {
        const abuseValue = empOtherAbuseSelect.value;

        if (abuseValue === 'Yes') {
            // Enable inputs
            empOtherOtherInput.disabled = false;
            empOtherReportSelect.disabled = false;
            empOtherConfideSelect.disabled = false;

            // Clear N/A values
            empOtherOtherInput.value = '';
            empOtherReportSelect.value = '';
            empOtherConfideSelect.value = '';
        } else {
            // Disable inputs and set them to "N/A"
            empOtherOtherInput.disabled = true;
            empOtherOtherInput.value = 'N/A';

            empOtherReportSelect.disabled = true;
            empOtherReportSelect.value = 'No';

            empOtherConfideSelect.disabled = true;
            empOtherConfideSelect.value = 'No';
        }
    });
});


document.getElementById("HIV-AIDS").addEventListener("change", function () {
    var hivTest = document.getElementById("HIV-test");
    var hivResult = document.getElementById("result");
    var hivLoc = document.getElementById("test-loc");
    var hivOtherLoc = document.getElementById("other-loc");


    if (this.value === "Yes") {
        hivTest.value = ""; // Clear the value if Yes is selected
        hivTest.disabled = false; // Enable the dropdown
        hivResult.value = ""; // Clear the value if Yes is selected
        hivResult.disabled = false; // Enable the dropdown
        hivLoc.value = ""; // Clear the value if Yes is selected
        hivLoc.disabled = false; // Enable the text input
        hivOtherLoc.value = ""; // Clear the value if Yes is selected
        hivOtherLoc.disabled = false; // Enable the text input

    } else {
        hivTest.value = "N/A"; // Set value to N/A
        hivTest.disabled = true; // Disable the dropdown
        hivResult.value = "No"; // Set value to N/A
        hivResult.disabled = true; // Disable the dropdown
        hivLoc.value = "N/A"; // Set value to N/A for text input
        hivLoc.disabled = true; // Disable the text input
        hivOtherLoc.value = "N/A"; // Set value to N/A for text input
        hivOtherLoc.disabled = true; // Disable the text input
    }
});


document.getElementById("pregnant").addEventListener("change", function () {
    var pregMonth = document.getElementById("preg-month");

    if (this.value === "No"){
        pregMonth.value = "N/A"; // Set value to N/A
        pregMonth.disabled = true; // Disable the dropdown
    }else{
        pregMonth.value = ""; // Set value to N/A
        pregMonth.disabled = false; // Disable the dropdown
    }
});


document.getElementById("given-birth").addEventListener("change", function () {
    var birthTimes = document.getElementById("birth-times");

    if (this.value === "No"){
        birthTimes.value = "N/A"; // Set value to N/A
        birthTimes.disabled = true; // Disable the dropdown
    }else{
        birthTimes.value = ""; // Set value to N/A
        birthTimes.disabled = false; // Disable the dropdown
    }
});
