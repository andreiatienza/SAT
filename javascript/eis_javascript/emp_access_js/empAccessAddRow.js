// Function to add a new row in the table
function addInsideOrg() {
  const tableInternal = document
    .getElementById("emp-organization-table")
    .getElementsByTagName("tbody")[0];

  // Remove the "No available information" row if it exists
  const noInternal = tableInternal.querySelector(".no-internal");
  if (noInternal) {
    noInternal.remove();
  }

  const row = tableInternal.insertRow();

  row.innerHTML = `
        <td><input type="number" min="0" name="emp_org_number[]" readonly /></td>
        <td><input type="text" name="emp_org_name[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-org-btn"
        onclick="deleteOrgList(this)">&times;</div>
        </td>
    `;

  updateOrg();

  const deleteButton = newRow.querySelector("#del-org-btn");
  deleteButton.addEventListener("click", function () {
    deleteOrgList(this);
  });

  // Disable the delete button if "No" is selected in the dropdown
  const disableFields = orgValue === "No";
  deleteButton.disabled = disableFields;
}

// Function to delete a work experience row
function deleteOrgList(button) {
  const tableInternal = document
    .getElementById("emp-organization-table")
    .getElementsByTagName("tbody")[0];
  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  updateOrg();
  // Check if the tableInternal is now empty, and if so, add the "No available information" row
  if (tableInternal.rows.length === 0) {
    const noInternal = tableInternal.insertRow();
    noInternal.classList.add("no-internal"); // Add a class to identify this row
    noInternal.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

// Function to update load numbers based on the current rows in the table
function updateOrg() {
  const rows = document.querySelectorAll("#emp-organization-table tbody tr");
  rows.forEach((row, index) => {
    const OrgCell = row.querySelector('input[name="emp_org_number[]"]');
    if (OrgCell) {
      OrgCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}

//------------------------------------------------


function addOutOrg() {
    const tableExternal = document.getElementById("emp-out-org-table").getElementsByTagName("tbody")[0];
    const noExternal = tableExternal.querySelector(".no-out-org");
    if (noExternal) {
        noExternal.remove();
    }

    const row = tableExternal.insertRow();

    row.innerHTML = `
        <td><input type="number" min="0" name="emp_out_org_num[]" readonly/></td>
        <td><input type="text" name="emp_out_org_name[]" /></td>
        <td><input type="number" min="0" name="emp_out_org_year[]"/></td>
        <td><div class="delete-btn"><button type="button" id="del-out-org-btn"
        onclick="deleteOutOrg(this)">&times;</button></div></td>
        `;

    autoNumOut()

    const deleteOutButton = newRow.querySelector("#del-out-org-btn");
    deleteOutButton.addEventListener("click", function (){
        deleteOutOrg(this);
    });

    const disableFields = orgValue === "No";
    deleteOutButton.disabled = disableFields;
}

function deleteOutOrg(button) {
    const tableExternal = document.getElementById("emp-out-org-table").getElementsByTagName("tbody")[0];
    const row = button.closest("tr");
    row.remove();

    autoNumOut();

    if (tableExternal.rows.length === 0) {
        const noExternal = tableExternal.insertRow();
        noExternal.classList.add("no-out-org");
        noExternal.innerHTML = `<td colspan = "6>**No available information**</td>`;
    }

}

function autoNumOut() {
    const rows = document.querySelectorAll("#emp-out-org-table tbody tr");
    rows.forEach((row, index) => {
        const outCell = row.querySelector('input[name="emp_out_org_num[]"]');
        if (outCell) {
            outCell.value = index + 1;
        }
    });

}