// Function to add a new child row
function addChildRow() {
  const tableBody = document.querySelector("#emp-child-table tbody"); // Select the tbody of the table
  const isChecked = document.getElementById("emp-no-child").checked; // Check if the "Not Applicable" checkbox is checked

  // Prevent adding a new row if the checkbox is checked
  if (isChecked) {
    return; // Exit the function if checkbox is checked
  }

  // Remove the "No available information" row if it exists
  const noChild = tableBody.querySelector(".no-child");
  if (noChild) {
    noChild.remove();
  }

  // Insert a new row in the tbody
  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
    <td><input type="number" name="emp_child_num[]" readonly /></td>
    <td><input type="text" name="emp_child_name[]" /></td>
    <td><input type="date" name="emp_child_dob[]" /></td>
    <td><input type="number" name="emp_child_age[]" /></td>
    <td><input type="text" name="emp_child_school[]" /></td>
    <td><input type="text" name="emp_child_education[]" /></td>
    <td><div class="delete-btn"><button type="button" id="del-siblings"
    onclick="deleteChlid(this)">&times;</div></td>
`;

  autoNumChild();

  const delChlid = newRow.querySelector("#del-child");
  delChlid.addEventListener("click", function () {
    deleteChlid(this);
  });

  // Ensure new delete button respects the checkbox state
  if (isChecked) {
    delChlid.disabled = true;
  }
}

// Function to delete a children row
function deleteChlid(button) {
  const tableBody = document.querySelector("#emp-child-table tbody");
  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  autoNumChild();
  // Check if the table is now empty, and if so, add the "No available information" row
  if (tableBody.rows.length === 0) {
    const noChild = tableBody.insertRow();
    noChild.classList.add("no-child"); // Add a class to identify this row
    noChild.innerHTML = `<td colspan="7">**No available information**</td>`;
  }
}

// Function to update load numbers based on the current rows in the table
function autoNumChild() {
  const rows = document.querySelectorAll("#emp-child-table tbody tr");
  rows.forEach((row, index) => {
    const gradCell = row.querySelector('input[name="emp_child_num[]"]');
    if (gradCell) {
      gradCell.value = index + 1; // Ensure numbering starts from 1
    }
  });
}

// Function to add a new child row
function addSiblingRow() {
  const tableBody = document.querySelector("#siblingsInfoTable tbody"); // Select the tbody of the table
  const isChecked = document.getElementById("emp_only_child").checked; // Check if the "Not Applicable" checkbox is checked

  // Prevent adding a new row if the checkbox is checked
  if (isChecked) {
    return; // Exit the function if checkbox is checked
  }

    // Remove the "No available information" row if it exists
    const noSiblings = tableBody.querySelector(".no-siblings");
    if (noSiblings) {
      noSiblings.remove();
    }
  

  // Insert a new row in the tbody
  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
        <td><input type="number" name="emp_siblings_num[]" /></td>
        <td><input type="text" name="emp_siblings_name[]" /></td>
        <td><input type="date" name="emp_siblings_dob[]" /></td>
        <td><input type="number" name="emp_siblings_age[]" /></td>
        <td><input type="text" name="emp_siblings_school[]" /></td>
        <td><input type="text" name="emp_siblings_education[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-siblings"
        onclick="deleteSibling(this)">&times;</div></td>
    `;
    autoNumSiblings()

  const delSibling = newRow.querySelector("#del-child");
  delSibling.addEventListener("click", function () {
    deleteSibling(this);
  });

  // Ensure new delete button respects the checkbox state
  if (isChecked) {
    delSibling.disabled = true;
  }
}

// Function to delete a children row
function deleteSibling(button) {
    const tableBody = document.querySelector("#siblingsInfoTable tbody");
  const row = button.closest("tr");
  row.remove(); // Remove the row containing the clicked button

  autoNumSiblings()
    // Check if the table is now empty, and if so, add the "No available information" row
    if (tableBody.rows.length === 0) {
        const noSiblings = tableBody.insertRow();
        noSiblings.classList.add("no-siblings"); // Add a class to identify this row
        noSiblings.innerHTML = `<td colspan="7">**No available information**</td>`;
      }
}

// Function to update load numbers based on the current rows in the table
function autoNumSiblings() {
    const rows = document.querySelectorAll("#siblingsInfoTable tbody tr");
    rows.forEach((row, index) => {
      const gradCell = row.querySelector('input[name="emp_siblings_num[]"]');
      if (gradCell) {
        gradCell.value = index + 1; // Ensure numbering starts from 1
      }
    });
  }
