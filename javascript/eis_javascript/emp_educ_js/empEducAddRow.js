function addCollegeRow() {
  const tableBody = document.querySelector("#college-table tbody");
  const isChecked = document.getElementById("emp-not-college").checked;

  if (isChecked) {
    return;
  }

  const noColl = tableBody.querySelector(".no-college");
  if (noColl) {
    noColl.remove();
  }

  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
    <td><input type="number" name="emp_college_num[]" readonly /></td>
    <td><input type="text" name="emp_college_school[]" /></td>
    <td><input type="text" name="emp_college_degree[]" /></td>
    <td><input type="number" name="emp_college_year[]" /></td>
    <td><input type="text" name="emp_college_awards[]" /></td>
    <td><div class="delete-btn"><button type="button"
    id="emp-del-college" onclick="deleteCollegeRow(this)">&times;</button></div></td>
    `;

  autoNumCollege();

  const deleteButton = newRow.querySelector("#emp-del-college");
  deleteButton.addEventListener("click", function () {
    deleteRow(this);
  });
}

function deleteCollegeRow(button) {
  const tableBody = document.querySelector("#college-table tbody");

  const row = button.closest("tr");
  row.remove();

  autoNumCollege();

  if (tableBody.rows.length === 0) {
    const noColl = tableBody.insertRow();
    noColl.classList.add("no-college");
    noColl.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

function autoNumCollege() {
  const rows = document.querySelectorAll("#college-table tbody tr");
  rows.forEach((row, index) => {
    const workExpeCell = row.querySelector('input[name="emp_college_num[]"]');
    if (workExpeCell) {
      workExpeCell.value = index + 1;
    }
  });
}

function addGraduateRow() {
  // Function to add a new college
  const tableBody = document.querySelector("#grad-table tbody"); // Select the tbody of the table
  const isChecked = document.getElementById("emp-not-graduate").checked; // Check if the "Not Applicable" checkbox is checked

  // Prevent adding a new row if the checkbox is checked
  if (isChecked) {
    return; // Exit the function if checkbox is checked
  }

  // Remove the "No available information" row if it exists
  const noGrad = tableBody.querySelector(".no-grad");
  if (noGrad) {
    noGrad.remove();
  }

  // Insert a new row in the tbody
  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
    <td><input type="number" name="emp_grad_num[]" readonly /></td>
    <td><input type="text" name="emp_grad_school[]" /></td>
    <td><input type="text" name="emp_grad_degree[]" /></td>
    <td><input type="number" name="emp_grad_year[]" /></td>
    <td><input type="text" name="emp_grad_awards[]" /></td>
    <td><div class="delete-btn"><button type="button" id="emp-del-grad"
    onclick="deleteGradRow(this)">&times;</div></td>
    `;

  autoNumGrad();

  const deleteButton = newRow.querySelector("#emp-del-grad");
  deleteButton.addEventListener("click", function () {
    deleteRow(this);
  });
}

function deleteGradRow(button) {
  // Function to delete a row
  const tableBody = document.querySelector("#grad-table tbody"); // Select the tbody of the table
  const row = button.closest("tr"); // Get the row containing the button and remove it
  row.remove();

  autoNumGrad();
  // Check if the table is now empty, and if so, add the "No available information" row
  if (tableBody.rows.length === 0) {
    const noGrad = tableBody.insertRow();
    noGrad.classList.add("no-grad"); // Add a class to identify this row
    noGrad.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

// Function to update load numbers based on the current rows in the table
function autoNumGrad() {
  const rows = document.querySelectorAll("#grad-table tbody tr");
  rows.forEach((row, index) => {
    const gradCell = row.querySelector('input[name="emp_grad_num[]"]');
    if (gradCell) {
      gradCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}

function addPostGradRow() {
  const tableBody = document.querySelector("#post-grad-table tbody"); // Select the tbody of the table
  const isChecked = document.getElementById("emp-not-post-grad").checked; // Check if the "Not Applicable" checkbox is checked

  // Prevent adding a new row if the checkbox is checked
  if (isChecked) {
    return; // Exit the function if checkbox is checked
  }

  // Remove the "No available information" row if it exists
  const noPost = tableBody.querySelector(".no-post-grad");
  if (noPost) {
    noPost.remove();
  }

  // Insert a new row in the tbody
  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
        <td><input type="number" name="emp_post_grad_num[]" readonly /></td>
        <td><input type="text" name="emp_post_grad_school[]" /></td>
        <td><input type="text" name="emp_post_grad_degree[]" /></td>
        <td><input type="number" name="emp_post_grad_year[]" /></td>
        <td><input type="text" name="emp_post_grad_awards[]" /></td>
        <td><div class="delete-btn"><button type="button" id="emp-del-post-grad"
        onclick="deleteRow(this)">&times;</button></div></td>
    `;
  autoNumPost();

  // Attach deleteRow function to the delete button
  const deleteButton = newRow.querySelector("#emp-del-post-grad");
  deleteButton.addEventListener("click", function () {
    deleteRow(this);
  });
}

// Function to delete a row
function deleteRow(button) {
  // Get the row containing the button and remove it
  const row = button.closest("tr");
  const tableBody = document.querySelector("#post-grad-table tbody");
  row.remove();

  autoNumPost();
  // Check if the table is now empty, and if so, add the "No available information" row
  if (tableBody.rows.length === 0) {
    const noPost = tableBody.insertRow();
    noPost.classList.add("no-post-grad"); // Add a class to identify this row
    noPost.innerHTML = `<td colspan="6">**No available information**</td>`;
  }
}

// Function to update load numbers based on the current rows in the table
function autoNumPost() {
  const rows = document.querySelectorAll("#post-grad-table tbody tr");
  rows.forEach((row, index) => {
    const gradCell = row.querySelector('input[name="emp_post_grad_num[]"]');
    if (gradCell) {
      gradCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}
