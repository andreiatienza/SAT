// Function to add a new work experience row
function addWorkRow() {
  const workListTable = document.querySelector("#work-list-table tbody"); // Select the tbody of the table
  const internValue = document.getElementById("working-stud").value; // Check the selected value of the dropdown

  // Prevent adding a new row if "No" is selected
  if (internValue === "No") {
    return; // Exit the function if "No" is selected
  }

  const noWork = workListTable.querySelector(".no-work");
  if (noWork) {
    noWork.remove();
  }

  // Insert a new row in the tbody
  const newRow = workListTable.insertRow();

  newRow.innerHTML = `
        <td><input type="number" name="work_num[]" readonly /></td>
        <td><input type="text" name="nature_work[]" /></td>
        <td><input type="number" name="hour_week[]" /></td>
        <td><div class="delete-btn"><button type="button" id="delete-work"
        onclick="deleteWorkList(this)">&times;</div></td>
    `;

  autoNumWorkList();

  const deleteButton = newRow.querySelector("#delete-work");
  deleteButton.addEventListener("click", function () {
    deleteWorkList(this);
  });

  // Disable the delete button if "No" is selected in the dropdown
  const disableFields = internValue === "No";
  deleteButton.disabled = disableFields;
}

// Function to delete a work experience row
function deleteWorkList(button) {
  const workListTable = document.querySelector("#work-list-table tbody");
  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  autoNumWorkList();

  if (workListTable.rows.length === 0) {
    const noWork = workListTable.insertRow();
    noWork.classList.add("no-work");
    noWork.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

function autoNumWorkList() {
  const rows = document.querySelectorAll("#work-list-table tbody tr");
  rows.forEach((row, index) => {
    const workList = row.querySelector('input[name="work_num[]"]');
    if (workList) {
      workList.value = index + 1;
    }
  });
}
