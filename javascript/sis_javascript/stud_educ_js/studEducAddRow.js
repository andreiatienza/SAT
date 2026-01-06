// Function to add a new work experience row
function addRow() {
  const workTable = document.querySelector("#work-experience-table tbody"); // Select the tbody of the table
  const internshipValue = document.getElementById("internship").value; // Check the selected value of the dropdown

  // Prevent adding a new row if "No" is selected
  if (internshipValue === "No") {
    return; // Exit the function if "No" is selected
  }

  const noWork = workTable.querySelector(".no-ojt");
  if (noWork) {
    noWork.remove();
  }

  // Insert a new row in the tbody
  const newRow = workTable.insertRow();

  newRow.innerHTML = `
    <td><input type="number" name="company_num[]" readonly /></td>
        <td><input type="text" name="company_name[]" /></td>
        <td><input type="number" min="0" name="hours_work[]" /></td>
        <td><select name="compensation[]">
            <option value="" hidden></option>
            <option value="Paid">Paid</option>
            <option value="Unpaid">Unpaid</option>
        </select></td>
        <td><input type="number" min="0" name="months_service[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-ojt" onclick="deleteOjtList(this)">&times;</button></div></td>
    `;

    autoNumWork();

  const deleteButton = newRow.querySelector("#del-ojt");
  deleteButton.addEventListener("click", function () {
    deleteOjtList(this);
  });

  // Check if inputs need to be disabled
  const disableFields = internshipValue === "No";
  if (disableFields) {
    toggleRowInputs(newRow, disableFields); // Disable the new row if needed
  }
}

// Function to delete a row
function deleteOjtList(button) {
    const workTable = document.querySelector("#work-experience-table tbody");
    const row = button.closest("tr");
    row.remove();

    autoNumWork();

  if (workTable.rows.length === 0) {
    const noWork = workTable.insertRow();
    noWork.classList.add("no-ojt");
    noWork.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

function autoNumWork() {
    const rows = document.querySelectorAll("#work-experience-table tbody tr");
    rows.forEach((row, index) => {
      const workExpeCell = row.querySelector('input[name="company_num[]"]');
      if (workExpeCell) {
        workExpeCell.value = index + 1;
      }
    });
  }