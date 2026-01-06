// Function to add a new row in the table
function addTeachLoadRow() {
  const table = document
    .getElementById("teach-load-table")
    .getElementsByTagName("tbody")[0];

  // Remove the "No available information" row if it exists
  const noInfoRow = table.querySelector(".no-teach-load");
  if (noInfoRow) {
    noInfoRow.remove();
  }

  const row = table.insertRow();

  row.innerHTML = `
        <td><input type="number" min="0" name="emp_load_number[]" readonly/></td>
        <td><input type="text" name="emp_load_college[]" /></td>
        <td><input type="text" name="emp_load_level[]" /></td>
        <td><input type="number" name="emp_load_units[]" /></td>
        <td><div class="delete-btn"><button type="button" id="emp-del-teach-load"
        onclick="delLoad(this)">&times;</button></div></td>
    `;
  autoNumTeachload();

  const delTeachLoad = newRow.querySelector("#emp-del-teach-load");
  delTeachLoad.addEventListener("click", function () {
    delLoad(this);
  });
  // Ensure new delete button respects the checkbox state
  if (isChecked) {
    delTeachLoad.disabled = true;
  }
}
// Function to delete a children row
function delLoad(button) {
  const table = document
    .getElementById("teach-load-table")
    .getElementsByTagName("tbody")[0];
  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  autoNumTeachload();
  // Check if the table is now empty, and if so, add the "No available information" row
  if (table.rows.length === 0) {
    const noInfoRow = table.insertRow();
    noInfoRow.classList.add("no-teach-load"); // Add a class to identify this row
    noInfoRow.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

// Function to update load numbers based on the current rows in the table
function autoNumTeachload() {
  const rows = document.querySelectorAll("#teach-load-table tbody tr");
  rows.forEach((row, index) => {
    const OrgCell = row.querySelector('input[name="emp_load_number[]"]');
    if (OrgCell) {
      OrgCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}

//--------------------------------------------------------------------------------------

// Function to add a new row in the table
function addNonTeachRow() {
  const table = document
    .getElementById("non-teach-load-table")
    .getElementsByTagName("tbody")[0];

  // Remove the "No available information" row if it exists
  const noPosition = table.querySelector(".no-position");
  if (noPosition) {
    noPosition.remove();
  }

  const row = table.insertRow();

  row.innerHTML = `
        <td><input type="number" name="position_number[]" readonly /></td>
        <td><input type="text" name="position_campus[]" /></td>
        <td><input type="text" name="position_office[]" /></td>
        <td><input type="text" name="position_position[]" /></td>
        <td><div class="delete-btn"><button type="button" id="emp-del-non-teach"
        onclick="delNonTeachRow(this)">&times;</button></div></td>
    `;
  // Update load numbers after deletion
  updatePositions();

  const delNonTeach = newRow.querySelector("#emp-del-non-teach");
  delNonTeach.addEventListener("click", function () {
    delNonTeachRow(this);
  });
  // Ensure new delete button respects the checkbox state
  if (isChecked) {
    delNonTeach.disabled = true;
  }
}
// Function to delete a children row
function delNonTeachRow(button) {
  const table = document
    .getElementById("non-teach-load-table")
    .getElementsByTagName("tbody")[0];
  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  // Update load numbers after deletion
  updatePositions();
  // Check if the table is now empty, and if so, add the "No available information" row
  if (table.rows.length === 0) {
    const noPosition = table.insertRow();
    noPosition.classList.add("no-position"); // Add a class to identify this row
    noPosition.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

// Function to update load numbers based on the current rows in the table
function updatePositions() {
  const rows = document.querySelectorAll("#non-teach-load-table tbody tr");
  rows.forEach((row, index) => {
    const positionCell = row.querySelector('input[name="position_number[]"]');
    if (positionCell) {
      positionCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}

//--------------------------------------------------------------------------------------

// Function to add a new row in the table
function addDesignationRow() {
  const table = document
    .getElementById("designation-table")
    .getElementsByTagName("tbody")[0];

      // Remove the "No available information" row if it exists
  const noDesignation = table.querySelector(".no-designation");
  if (noDesignation) {
    noDesignation.remove();
  }

  const row = table.insertRow();

  row.innerHTML = `
        <td><input type="number" name="desig_number[]" readonly /></td>
        <td><input type="text" name="desig_campus[]" /></td>
        <td><input type="text" name="desig_office[]" /></td>
        <td><input type="text" name="desig_position[]" /></td>
        <td><div class="delete-btn"><button type="button" id="emp-desig-delete"
        onclick="delDesignationRow(this)">&times;</button></div></td>
    `;

  updateDesignations();

  const delDesignation = newRow.querySelector("#emp-desig-delete");
  delDesignation.addEventListener("click", function () {
    delDesignationRow(this);
  });
  // Ensure new delete button respects the checkbox state
  if (isChecked) {
    delDesignation.disabled = true;
  }
}
// Function to delete a children row
function delDesignationRow(button) {
    const table = document
    .getElementById("designation-table")
    .getElementsByTagName("tbody")[0];
  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  updateDesignations();
    // Check if the table is now empty, and if so, add the "No available information" row
    if (table.rows.length === 0) {
        const noDesignation = table.insertRow();
        noDesignation.classList.add("no-designation"); // Add a class to identify this row
        noDesignation.innerHTML = `<td colspan="6">**No available information**</td>`;
      }
}

// Function to update load numbers based on the current rows in the table
function updateDesignations() {
  const rows = document.querySelectorAll("#designation-table tbody tr");
  rows.forEach((row, index) => {
    const designationCell = row.querySelector('input[name="desig_number[]"]');
    if (designationCell) {
      designationCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}

//--------------------------------------------------------------------------------------

// Function to add a new row in the table
function addWorkExpe() {
  const table = document
    .getElementById("work-experience-table")
    .getElementsByTagName("tbody")[0];

  // Remove the "No available information" row if it exists
  const noWorkExpe = table.querySelector(".no-work-expe");
  if (noWorkExpe) {
    noWorkExpe.remove();
  }

  const row = table.insertRow();

  row.innerHTML = `
        <td><input type="number" min="0" name="non_emp_work_load_number[]" readonly /></td>
        <td><input type="text" name="non_emp_inclu_det[]" /></td>
        <td><input type="text" name="non_emp_pos_title[]" /></td>
        <td><input type="text" name="non_emp_dept[]" /></td>
        <td><input type="number" min="0" name="non_emp_montly_sal[]" /></td>
        <td><input type="number" min="0" name="non_emp_job_sal[]" /></td>
        <td><input type="text" name="non_emp_stats_app[]" /></td>
        <td>
            <select name="non_emp_goverment[]">
                <option value="" hidden></option>
                <option value="Yes">
                    Yes
                </option>
                <option value="No">
                    No
                </option>
            </select>
        </td>
        <td><div class="delete-btn"><button type="button" id="emp-del-work-expe"
        onclick="delWorlExpe(this)">&times;</button></div></td>
    `;

  updateWorkExpe();

  const delLoad = newRow.querySelector("#emp-del-work-expe");
  delLoad.addEventListener("click", function () {
    delWorlExpe(this);
  });
  // Ensure new delete button respects the checkbox state
  if (isChecked) {
    delLoad.disabled = true;
  }
}
// Function to delete a children row
function delWorlExpe(button) {
  const table = document
    .getElementById("work-experience-table")
    .getElementsByTagName("tbody")[0];
  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  updateWorkExpe();
  // Check if the table is now empty, and if so, add the "No available information" row
  if (table.rows.length === 0) {
    const noWorkExpe = table.insertRow();
    noWorkExpe.classList.add("no-work-expe"); // Add a class to identify this row
    noWorkExpe.innerHTML = `<td colspan="9">**No available information**</td>`;
  }
}

// Function to update load numbers based on the current rows in the table
function updateWorkExpe() {
  const rows = document.querySelectorAll("#work-experience-table tbody tr");
  rows.forEach((row, index) => {
    const workExpeCell = row.querySelector(
      'input[name="non_emp_work_load_number[]"]'
    );
    if (workExpeCell) {
      workExpeCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}

//--------------------------------------------------------------------------------------

// Function to add a new row in the table
function addEmpOutside() {
  const table = document
    .getElementById("emp-out-list-table")
    .getElementsByTagName("tbody")[0];

  // Remove the "No available information" row if it exists
  const noOtherWork = table.querySelector(".no-other-work");
  if (noOtherWork) {
    noOtherWork.remove();
  }
  const row = table.insertRow();

  row.innerHTML = `
        <td><input type="text" name="emp_out_num[]" readonly /></td>
        <td><input type="text" name="emp_out_name[]" /></td>
        <td><input type="number" name="emp_out_hrs[]" /></td>
        <td><input type="number" name="emp_out_months[]" /></td>
        <td><div class="delete-btn"><button type="button" id="emp-outside-del"
        onclick="delEmpOutise(this)">&times;</button></div></td>
    `;

  updateEmpOutside();

  const delLoad = newRow.querySelector("#emp-outside-del");
  delLoad.addEventListener("click", function () {
    delEmpOutise(this);
  });

  // Ensure new delete button respects the checkbox state
  if (isChecked) {
    delLoad.disabled = true;
  }
}

// Function to delete a children row
function delEmpOutise(button) {
    const table = document
    .getElementById("emp-out-list-table")
    .getElementsByTagName("tbody")[0];

  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  updateEmpOutside();

  if (table.rows.length === 0) {
    const noOtherWork = table.insertRow();
    noOtherWork.classList.add("no-other-work"); // Add a class to identify this row
    noOtherWork.innerHTML = `<td colspan="5">**No available information**</td>`;
  }
}

// Function to update load numbers based on the current rows in the table
function updateEmpOutside() {
  const rows = document.querySelectorAll("#emp-out-list-table tbody tr");
  rows.forEach((row, index) => {
    const empOutsideCell = row.querySelector('input[name="emp_out_num[]"]');
    if (empOutsideCell) {
      empOutsideCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}
