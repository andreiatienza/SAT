function addOrgRow() {
  const orgTable = document.querySelector("#organization-table tbody");
  const orgValue = document.getElementById("internal-org").value;


  if (orgValue === "No") {
    return;
  }

  const noOrg = orgTable.querySelector(".no-org");
  if (noOrg) {
    noOrg.remove();
  }
  const newRow = orgTable.insertRow();

  newRow.innerHTML = `
        <td><input type="number" min="0" name="org_number[]" readonly /></td>
        <td><input type="text" name="org_name[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-org-btn"
        onclick="deleteWorkList(this)">&times;</button></div>
        </td>
    `;

    autoNumOrg();

  const deleteButton = newRow.querySelector("#del-org-btn");
  deleteButton.addEventListener("click", function () {
    deleteWorkList(this);
  });
}


function deleteWorkList(button) {
    const orgTable = document.querySelector("#organization-table tbody");
  const row = button.closest("tr");
  row.remove(); 

  autoNumOrg();

  if (orgTable.rows.length === 0) {
    const noOrg = orgTable.insertRow();
    noOrg.classList.add("no-org");
    noOrg.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

function autoNumOrg() {
    const rows = document.querySelectorAll("#organization-table tbody tr");
    rows.forEach((row, index) => {
      const orgCell = row.querySelector('input[name="org_number[]"]');
      if (orgCell) {
        orgCell.value = index + 1;
      }
    });
  }

//------------------------------------------------

// Function to add a new work experience row
function addOutOrgRow() {
  const outsideOrgTable = document.querySelector("#outside-org-table tbody"); // Select the tbody of the table
  const outsideOrgValue = document.getElementById("external-org").value; // Check the selected value of the dropdown

  // Prevent adding a new row if "No" is selected
  if (outsideOrgValue === "No") {
    return; // Exit the function if "No" is selected
  }

  const noOutsideOrg = outsideOrgTable.querySelector(".no-outside-org");
  if (noOutsideOrg) {
    noOutsideOrg.remove();
  }

  // Insert a new row in the tbody
  const newRow = outsideOrgTable.insertRow();

  newRow.innerHTML = `
        <td><input type="number" min="0" name="org_outside_num[]" /></td>
        <td><input type="text" name="org_outside_name[]" /></td>
        <td><input type="number" name="org_outside_year[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-outside-org-btn"
        onclick="deleteOutsideOrg(this)">&times;</div>
        </td>
`;

autoNumOutOrg();

  const delOutside = newRow.querySelector("#del-outside-org-btn");
  delOutside.addEventListener("click", function () {
    deleteOutsideOrg(this);
  });

  // Disable the delete button if "No" is selected in the dropdown
  const outsideFields = outsideOrgValue === "No";
  delOutside.disabled = outsideFields;
}

// Function to delete a work experience row
function deleteOutsideOrg(button) {
    const outsideOrgTable = document.querySelector("#outside-org-table tbody");
    const row = button.closest("tr");
    row.remove(); // Remove the row containing the clicked button

    autoNumOutOrg();

  if (outsideOrgTable.rows.length === 0) {
    const noOutsideOrg = outsideOrgTable.insertRow();
    noOutsideOrg.classList.add("no-outside-org");
    noOutsideOrg.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

function autoNumOutOrg() {
    const rows = document.querySelectorAll("#outside-org-table tbody tr");
    rows.forEach((row, index) => {
      const workExpeCell = row.querySelector('input[name="org_outside_num[]"]');
      if (workExpeCell) {
        workExpeCell.value = index + 1;
      }
    });
  }
