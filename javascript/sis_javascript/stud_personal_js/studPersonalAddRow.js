function addChildRow() {
  const tableBody = document.querySelector("#add-child-table tbody");
  const isChecked = document.getElementById("no-child").checked;

  if (isChecked) {
    return;
  }

  const noChild = tableBody.querySelector(".no-child");
  if (noChild) {
    noChild.remove();
  }

  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
        <td><input type="number" name="child_num[]" readonly /></td>
        <td><input type="text" name="child_name[]" /></td>
        <td><input type="date" name="child_dob[]" /></td>
        <td><input type="number" name="child_age[]" /></td>
        <td><input type="text" name="child_school[]" /></td>
        <td><input type="text" name="child_education[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-child"
        onclick="deleteChlid(this)">&times;</div></td>
    `;

  autoNumChild();

  const delChlid = newRow.querySelector("#del-child");
  delChlid.addEventListener("click", function () {
    deleteChlid(this);
  });

  if (isChecked) {
    delChlid.disabled = true;
  }
}

function deleteChlid(button) {
  const tableBody = document.querySelector("#add-child-table tbody");
  const row = button.closest("tr");
  row.remove();

  autoNumChild();

  if (tableBody.rows.length === 0) {
    const noChild = tableBody.insertRow();
    noChild.classList.add("no-child");
    noChild.innerHTML = `<td colspan="7">**No available information**</td>`;
  }
}

function autoNumChild() {
  const rows = document.querySelectorAll("#add-child-table tbody tr");
  rows.forEach((row, index) => {
    const workExpeCell = row.querySelector('input[name="child_num[]"]');
    if (workExpeCell) {
      workExpeCell.value = index + 1;
    }
  });
}

//------------------------------------------------------------

function addSiblingRow() {
  const tableBody = document.querySelector("#siblings-table tbody");
  const isChecked = document.getElementById("only-child").checked;

  if (isChecked) {
    return;
  }

  const noSiblings = tableBody.querySelector(".no-siblings");
  if (noSiblings) {
    noSiblings.remove();
  }

  const newRow = tableBody.insertRow();

  newRow.innerHTML = `
        <td><input type="number" name="siblings_num[]" readonly /></td>
        <td><input type="text" name="siblings_name[]" /></td>
        <td><input type="date" name="siblings_dob[]" /></td>
        <td><input type="number" name="siblings_age[]" /></td>
        <td><input type="text" name="siblings_school[]" /></td>
        <td><input type="text" name="siblings_education[]" /></td>
        <td><div class="delete-btn"><button type="button" id="del-siblings"
        onclick="deleteSibling(this)">&times;</button></div></td>
    `;

  autoNumSiblings();

  const delSibling = newRow.querySelector("#del-siblings");
  delSibling.addEventListener("click", function () {
    deleteSibling(this);
  });

  if (isChecked) {
    delSibling.disabled = true;
  }
}

function deleteSibling(button) {
  const tableBody = document.querySelector("#siblings-table tbody");
  const row = button.closest("tr");
  row.remove();

  autoNumSiblings();

  if (tableBody.rows.length === 0) {
    const noSiblings = tableBody.insertRow();
    noSiblings.classList.add("no-siblings");
    noSiblings.innerHTML = `<td colspan="7">**No available information**</td>`;
  }
}

function autoNumSiblings() {
  const rows = document.querySelectorAll("#siblings-table tbody tr");
  rows.forEach((row, index) => {
    const noSibling = row.querySelector('input[name="siblings_num[]"]');
    if (noSibling) {
      noSibling.value = index + 1;
    }
  });
}
