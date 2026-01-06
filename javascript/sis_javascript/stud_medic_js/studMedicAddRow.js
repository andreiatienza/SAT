function addMedicalCondition() {
  const tableBody = document.querySelector("#medical-condition-table tbody");

  const noInfoRow = tableBody.querySelector(".no-info");
  if (noInfoRow) {
    noInfoRow.remove();
  }

  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
        <td><input type="number" name="condition num[]" readonly /></td>
        <td><input type="text" name="condition_name[]" /></td>
        <td><input type="number" name="age[]" /></td>
        <td><input type="text" name="year[]" /></td>
        <td><input type="text" name="hospital_clinic[]" /></td>
        <td><select name="status[]">
            <option value="" hidden></option>
            <option value="Confined">Confined</option>
            <option value="Outpatient">Outpatient</option>
        </select>
        </td>
        <td><div class="delete-btn"><button type="button" id="del-med-condition"
        onclick="deleteMedicalCondition(this)">&times;</div></td>
    `;

  autoNumCollege();

  const deleteButton = newRow.querySelector("#del-med-condition");
  deleteButton.addEventListener("click", function () {
    deleteMedicalCondition(this);
  });
}

function deleteMedicalCondition(button) {
  const row = button.closest("tr");
  row.remove();
  autoNumCollege();

  const tableBody = document.querySelector("#medical-condition-table tbody");
  if (tableBody.rows.length === 0) {
    const noInfoRow = document.createElement("tr");
    noInfoRow.classList.add("no-info");
    noInfoRow.innerHTML = '<td colspan="6">**No available information**</td>';
    tableBody.appendChild(noInfoRow);
  }
}

function autoNumCollege() {
  const rows = document.querySelectorAll("#medical-condition-table tbody tr");
  rows.forEach((row, index) => {
    const noCondition = row.querySelector('input[name="condition num[]"]');
    if (noCondition) {
      noCondition.value = index + 1;
    }
  });
}

//------------------------------------------

function addMedList() {
  const tableBody = document.querySelector("#meds-list-table tbody");

  const noMedlist = tableBody.querySelector(".no-medication");
  if (noMedlist) {
    noMedlist.remove();
  }

  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
        <td><input type="number" name="med_num[]" readonly /></td>
        <td><input type="text" name="medication[]" /></td>
        <td><input type="text" name="dosage[]" /></td>
        <td><input type="text" name="frequency[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-medlist"
        onclick="deleteMedList(this);">&times;</div></td>
    `;

    autoNumMedlist();

  const medListDeleteButton = newRow.querySelector("#del-medlist");
  medListDeleteButton.addEventListener("click", function () {
    deleteMedList(this);
  });
}

function deleteMedList(button) {
  const row = button.closest("tr");
  row.remove();

  autoNumMedlist();

  const tableBody = document.querySelector("#meds-list-table tbody");
  if (tableBody.rows.length === 0) {
    const noMedlist = document.createElement("tr");
    noMedlist.classList.add("no-medication");
    noMedlist.innerHTML = '<td colspan="6">**No available information**</td>';
    tableBody.appendChild(noMedlist);
  }
}

function autoNumMedlist() {
    const rows = document.querySelectorAll("#meds-list-table tbody tr");
    rows.forEach((row, index) => {
      const medlistCell = row.querySelector('input[name="med_num[]"]');
      if (medlistCell) {
        medlistCell.value = index + 1;
      }
    });
  }
