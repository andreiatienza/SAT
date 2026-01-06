document.getElementById("emp-disability").addEventListener("change", function () {
    var medCert = document.getElementById("emp-med-cert");
    var pwdId = document.getElementById("emp-pwd-id");
    var idNum = document.getElementById("emp-pwd-id-no");

    if (this.value === "No") {
        medCert.value = "No"; // Set value to N/A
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


document.getElementById("emp-medical-treatment").addEventListener("change", function () {
    var medTreatmentBtn = document.getElementById("emp-add-medcert-btn"); // Correct button ID
    var medsInputs = document.querySelectorAll("#emp-medical-treatment-table input"); // All inputs in table
    var medsSelects = document.querySelectorAll("#emp-medical-treatment-table select"); // All selects in table
    var deleteButtons = document.querySelectorAll("#emp-medical-treatment-table button"); // Corrected selector

    if (this.value === "No") {
        medTreatmentBtn.disabled = true; // Disable the Add button
        deleteButtons.forEach(button => {
            button.disabled = true; // Disable delete buttons
        });
        medsInputs.forEach(input => {
            input.disabled = true; // Disable input fields
        });
        medsSelects.forEach(select => {
            select.disabled = true; // Disable dropdowns
        });
    } else {
        medTreatmentBtn.disabled = false; // Enable the Add button
        deleteButtons.forEach(button => {
            button.disabled = false; // Enable delete buttons
        });
        medsInputs.forEach(input => {
            input.value = ""; // Clear input field
            input.disabled = false; // Enable input fields
        });
        medsSelects.forEach(select => {
            select.value = ""; // Clear dropdown field
            select.disabled = false; // Enable dropdowns
        });
    }
});


document.getElementById("emp-current-medical-condition").addEventListener("change", function () {
    var otherMedCon = document.getElementById("emp-med-condition-details");

    if (this.value === "No") {

        otherMedCon.value = "N/A"; // Set value to N/A for text input
        otherMedCon.disabled = true; // Disable the text input
    } else {
        otherMedCon.value = ""; // Clear the value if Yes is selected
        otherMedCon.disabled = false; // Enable the text input
    }
});


document.getElementById("emp-family-medical-history").addEventListener("change", function () {
    var famHist = document.getElementById("emp-family-medical-history-details");

    if (this.value === "No") {

        famHist.value = "N/A"; // Set value to N/A for text input
        famHist.disabled = true; // Disable the text input
    } else {
        famHist.value = ""; // Clear the value if Yes is selected
        famHist.disabled = false; // Enable the text input
    }
});


// Add the event listener to the dropdown
document.getElementById("emp-current-medications").addEventListener("change", toggleMedList);
// Function to handle disabling/enabling medication list inputs based on dropdown selection
function toggleMedList() {
    // Get the dropdown element
    const medicationDropdown = document.getElementById("emp-current-medications");

    // Get the elements to disable/enable
    const medInputs = document.querySelectorAll(".list-meds input");
    const addMedListBtn = document.getElementById("emp-add-medlist-btn");
    const deleteButtons = document.querySelectorAll("#emp-med-list-table .delete-btn button");

    // Check if the selected value is "No"
    if (medicationDropdown.value === "No") {
        // Disable all input fields, "Add" button, and "Delete" buttons
        medInputs.forEach(input => input.disabled = true);
        addMedListBtn.disabled = true;
        deleteButtons.forEach(button => button.disabled = true);
    } else {
        // Enable all input fields, "Add" button, and "Delete" buttons
        medInputs.forEach(input => input.disabled = false);
        addMedListBtn.disabled = false;
        deleteButtons.forEach(button => button.disabled = false);
    }
}


document.getElementById("emp-HIV-AIDS").addEventListener("change", function () {
    var hivTest = document.getElementById("emp-HIV-test");
    var hivResult = document.getElementById("emp-result");
    var hivLoc = document.getElementById("emp-test-loc");
    var hivOtherLoc = document.getElementById("emp-other-loc");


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


document.getElementById("emp-pregnant").addEventListener("change", function () {
    var pregMonth = document.getElementById("emp-preg-month");

    if (this.value === "No"){
        pregMonth.value = "N/A"; // Set value to N/A
        pregMonth.disabled = true; // Disable the dropdown
    }else{
        pregMonth.value = ""; // Set value to N/A
        pregMonth.disabled = false; // Disable the dropdown
    }
});


document.getElementById("emp-given-birth").addEventListener("change", function () {
    var birthTimes = document.getElementById("emp-birth-times");

    if (this.value === "No"){
        birthTimes.value = "N/A"; // Set value to N/A
        birthTimes.disabled = true; // Disable the dropdown
    }else{
        birthTimes.value = ""; // Set value to N/A
        birthTimes.disabled = false; // Disable the dropdown
    }
});


    document.addEventListener('DOMContentLoaded', function () {
        const empFamAbuseSelect = document.getElementById('emp-fam-abuse');
        const empFamOtherInput = document.getElementById('emp-fam-other');
        const empFamReportSelect = document.getElementById('emp-fam-report');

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
        const empPartnerAbuseSelect = document.getElementById('emp-partner-abuse');
        const empPartnerOtherInput = document.getElementById('emp-partner-other');
        const empPartnerReportSelect = document.getElementById('emp-partner-report');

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
        const empOtherAbuseSelect = document.getElementById('emp-other-people');
        const empOtherOtherInput = document.getElementById('emp-people-other');
        const empOtherReportSelect = document.getElementById('emp-people-report');
        const empOtherConfideSelect = document.getElementById('emp-trusted-person');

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
