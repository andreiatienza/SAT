// Function to add a new row in the table
function addMedCert() {
    const tableBody = document.getElementById('emp-medical-treatment-table').getElementsByTagName('tbody')[0];

    // Remove the "No available information" row if it exists
    const noInfoRow = tableBody.querySelector('.no-condition');
    if (noInfoRow) {
        noInfoRow.remove();
    }

    // Add a new row to the table
    const row = tableBody.insertRow();
    row.innerHTML = `
        <td><input type="number" min="0" name="emp_condition_num[]" readonly /></td>
        <td><input type="text" name="emp_condition_name[]" /></td>
        <td><input type="number" min="0" name="emp_age[]" /></td>
        <td><input type="number" min="0" name="emp_year[]" /></td>
        <td><input type="text" name="emp_hospital_clinic[]" /></td>
        <td>
            <select id="emp-status" name="emp_status[]">
                <option value="" hidden></option>
                <option value="Confined">Confined</option>
                <option value="Outpatient">Outpatient</option>
            </select>
        </td>
            <td><div class="delete-btn"><button type="button"
            id="del-med-condition" onclick="deleteMedicalCondition(this);">&times;</div>
        </td>
    `;

    autoNumCondition()
}

function deleteMedicalCondition(button) {
    const tableBody = document.getElementById('emp-medical-treatment-table').getElementsByTagName('tbody')[0];
    const row = button.closest('tr');
    row.remove(); // Remove the row containing the clicked button

    autoNumCondition()

    // Check if the table is now empty, and if so, add the "No available information" row
    if (tableBody.rows.length === 0) {
        const noInfoRow = tableBody.insertRow();
        noInfoRow.classList.add('no-condition'); // Add a class to identify this row
        noInfoRow.innerHTML = `<td colspan="6">**No available information**</td>`;
    }
}

// Function to update load numbers based on the current rows in the table
function autoNumCondition() {
    const rows = document.querySelectorAll('#emp-medical-treatment-table tbody tr');
    rows.forEach((row, index) => {
        const OrgCell = row.querySelector('input[name="emp_condition_num[]"]');
        if (OrgCell) {
            OrgCell.value = index + 1; // Ensure numbering starts from 1
        }
    });
}


// Function to add a new row in the table
function addMedList() {
    const table = document.getElementById('emp-med-list-table').getElementsByTagName('tbody')[0];

        // Remove the "No available information" row if it exists
        const noMedication = table.querySelector('.no-medication');
        if (noMedication) {
            noMedication.remove();
        }

    const row = table.insertRow();
    
    row.innerHTML = `
        <td><input type="number" min="0" name="emp_medication_num[]" readonly /></td>
        <td><input type="text" name="emp_medication[]" /></td>
        <td><input type="text" name="emp_dosage[]" /></td>
        <td><input type="text" name="emp_frequency[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-medlist"
        onclick="deleteMedList(this);">&times;</div>
        </td>
    `;

    autoNumMedication ()

    const delMedList = newRow.querySelector('#del-medlist');
    delMedList.addEventListener('click', function () {
        deleteMedList(this);
    });
    // Ensure new delete button respects the checkbox state
    if (isChecked) {
        delMedList.disabled = true;
    }
}

// Function to delete a children row
function deleteMedList(button) {
    const table = document.getElementById('emp-med-list-table').getElementsByTagName('tbody')[0];
    const row = button.closest('tr');
    row.remove(); // Remove the row containing the clicked button

    autoNumMedication ()

        // Check if the table is now empty, and if so, add the "No available information" row
        if (table.rows.length === 0) {
            const noMedication = table.insertRow();
            noMedication.classList.add('no-medication'); // Add a class to identify this row
            noMedication.innerHTML = `<td colspan="6">**No available information**</td>`;
        }
    }

    // Function to update load numbers based on the current rows in the table
function autoNumMedication () {
    const rows = document.querySelectorAll('#emp-med-list-table tbody tr');
    rows.forEach((row, index) => {
        const OrgCell = row.querySelector('input[name="emp_medication_num[]"]');
        if (OrgCell) {
            OrgCell.value = index + 1; // Ensure numbering starts from 1
        }
    });
}


