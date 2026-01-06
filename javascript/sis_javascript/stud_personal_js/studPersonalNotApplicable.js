document.addEventListener("DOMContentLoaded", function () {
  // Spouse Information
  const noSpouseCheckbox = document.getElementById("no-spouse");
  const spouseFields = [
    document.getElementById("spouse-name"),
    document.getElementById("spouse-birth"),
    document.getElementById("spouse-no"),
    document.getElementById("spouse-educ"),
    document.getElementById("spouse-work"),
    document.getElementById("spouse-emp"),
  ];

  const dateInput = document.getElementById("spouse-birth");
  const dateNaInput = document.getElementById("spouse-birth-na"); // N/A Text input

  if (noSpouseCheckbox) {
    noSpouseCheckbox.addEventListener("change", function () {
      if (this.checked) {
        // Set all fields to 'N/A' and disable them
        spouseFields.forEach(function (field) {
          if (field) {
            field.value = "N/A";
            field.setAttribute("disabled", "disabled");
          }
        });

        // Hide date input and show 'N/A' text input
        if (dateInput) dateInput.style.display = "none";
        if (dateNaInput) dateNaInput.style.display = "block";
      } else {
        // Clear all fields and enable them
        spouseFields.forEach(function (field) {
          if (field) {
            field.value = "";
            field.removeAttribute("disabled");
          }
        });

        // Show date input and hide 'N/A' text input
        if (dateInput) dateInput.style.display = "block";
        if (dateNaInput) dateNaInput.style.display = "none";
      }
    });
  }

  // Child Information
  const noChildCheckbox = document.getElementById("no-child");
  if (noChildCheckbox) {
    noChildCheckbox.addEventListener("change", toggleChildInfo);
  }

  // Function to toggle the child information inputs
  function toggleChildInfo() {
    const isChecked = document.getElementById("no-child").checked; // Check if the checkbox is checked
    const childInput = document.querySelectorAll("#add-child-table input"); // Get all input fields in the table
    const childButton = document.getElementById("add-child-btn"); // Get the add child button
    const deleteButtons = document.querySelectorAll(
      "#add-child-table .delete-btn button"
    ); // Get all delete buttons in the table

    // Enable or disable the input fields based on the checkbox status
    childInput.forEach((input) => {
      input.disabled = isChecked; // Disable if checkbox is checked, enable otherwise
    });

    // Disable the add button if the checkbox is checked
    if (childButton) childButton.disabled = isChecked;

    // Disable all delete buttons if the checkbox is checked
    deleteButtons.forEach((button) => {
      button.disabled = isChecked;
    });

    // Optionally, clear input values when disabling
    if (isChecked) {
      childInput.forEach((input) => {
        input.value = ""; // Clear input fields when disabling
      });
    }
  }

  // Father's Fields
  const fatherCheckbox = document.querySelector(".no-father");
  const fathersFields = {
    name: document.querySelector("#fathers-name"),
    age: document.querySelector("#fathers-age"),
    living: document.querySelector("#fathers-living"),
    mobileNumber: document.querySelector("#fathers-mobile-number"),
    education: document.querySelector("#fathers-educational-attainment"),
    natureOfWork: document.querySelector("#fathers-nature-of-work"),
    companyName: document.querySelector("#fathers-name-of-company-business"),
    officeNumber: document.querySelector("#fathers-office-number"),
    employmentLocation: document.querySelector(
      "#fathers-location-of-employment-business"
    ),
    country: document.querySelector("#fathers-country"),
  };

  if (fatherCheckbox) {
    fatherCheckbox.addEventListener("change", function () {
      if (fatherCheckbox.checked) {
        for (let field in fathersFields) {
          if (fathersFields[field]) {
            if (fathersFields[field].tagName === "SELECT") {
              if (field === "country") {
                fathersFields[field].value = "Country selection not required";
              } else {
                fathersFields[field].value = "N/A";
              }
              fathersFields[field].disabled = true;
            } else {
              fathersFields[field].value = "N/A";
              fathersFields[field].disabled = true;
            }
          }
        }
      } else {
        for (let field in fathersFields) {
          if (fathersFields[field]) {
            fathersFields[field].value = "";
            fathersFields[field].disabled = false;
          }
        }
      }
    });
  }

  // Mother's Fields
  const motherCheckbox = document.querySelector(".no_mother");
  const mothersFields = {
    name: document.querySelector("#mothers-name"),
    age: document.querySelector("#mothers-age"),
    living: document.querySelector("#mother-living"),
    mobileNumber: document.querySelector("#mothers-mobile-number"),
    education: document.querySelector("#mothers-educational-attainment"),
    natureOfWork: document.querySelector("#mothers-nature-of-work"),
    companyName: document.querySelector("#mothers-name-of-company-business"),
    officeNumber: document.querySelector("#mothers-office-number"),
    employmentLocation: document.querySelector(
      "#mothers-location-of-employment-business"
    ),
    country: document.querySelector("#mothers-country"),
  };

  if (motherCheckbox) {
    motherCheckbox.addEventListener("change", function () {
      if (motherCheckbox.checked) {
        for (let field in mothersFields) {
          if (mothersFields[field]) {
            if (mothersFields[field].tagName === "SELECT") {
              if (field === "country") {
                mothersFields[field].value = "Country selection not required";
              } else {
                mothersFields[field].value = "N/A";
              }
              mothersFields[field].disabled = true;
            } else {
              mothersFields[field].value = "N/A";
              mothersFields[field].disabled = true;
            }
          }
        }
      } else {
        for (let field in mothersFields) {
          if (mothersFields[field]) {
            mothersFields[field].value = "";
            mothersFields[field].disabled = false;
          }
        }
      }
    });
  }

  // Guardian Information
  const notGuardianCheckbox = document.querySelector("#not-guardian");
  if (notGuardianCheckbox) {
    notGuardianCheckbox.addEventListener("change", function () {
      let guardianFields = document.querySelectorAll(
        "#guardian-name, #guardian-home-address, #guardian-home-phone-number, #guardian-mobile-number, #guardian-relationship"
      );

      if (this.checked) {
        guardianFields.forEach((field) => {
          field.value = "N/A"; // Set the field value to N/A
          field.setAttribute("disabled", "disabled"); // Disable the field
        });
      } else {
        guardianFields.forEach((field) => {
          field.value = ""; // Clear the field value
          field.removeAttribute("disabled"); // Enable the field
        });
      }
    });
  }

  // Sibling Information
  const onlyChildCheckbox = document.getElementById("only-child");
  if (onlyChildCheckbox) {
    onlyChildCheckbox.addEventListener("change", toggleSiblingInfo);
  }

  // Function to toggle the sibling information inputs
  function toggleSiblingInfo() {
    const isChecked = document.getElementById("only-child").checked; // Check if the checkbox is checked
    const siblingInputs = document.querySelectorAll("#siblings-table input"); // Get all input fields in the table
    const siblingButton = document.getElementById("add-sibling-btn"); // Get the add sibling button
    const deleteButtons = document.querySelectorAll(
      "#siblings-table .delete-btn button"
    ); // Get all delete buttons in the table

    // Enable or disable the input fields based on the checkbox status
    siblingInputs.forEach((input) => {
      input.disabled = isChecked; // Disable if checkbox is checked, enable otherwise
    });

    // Disable the add button if the checkbox is checked
    if (siblingButton) siblingButton.disabled = isChecked;

    // Disable all delete buttons if the checkbox is checked
    deleteButtons.forEach((button) => {
      button.disabled = isChecked;
    });

    // Optionally, clear input values when disabling
    if (isChecked) {
      siblingInputs.forEach((input) => {
        input.value = ""; // Clear input fields when disabling
      });
    }
  }

  // Dual Citizenship
  document
    .getElementById("dual-citizen")
    .addEventListener("change", handleDualCitizenship);
  function handleDualCitizenship() {
    const dualCitizen = document.getElementById("dual-citizen").value;
    const countryOne = document.getElementById("country-one");
    const countryTwo = document.getElementById("country-two");

    if (dualCitizen === "No") {
      countryOne.value = "Country selection not required"; // Explicitly set the value
      countryTwo.value = "Country selection not required"; // Explicitly set the value
      countryOne.disabled = true;
      countryTwo.disabled = true;
    } else if (dualCitizen === "Yes") {
      countryOne.value = "";
      countryTwo.value = "";
      countryOne.disabled = false;
      countryTwo.disabled = false;
    }
  }

  // Refugee Student
  document.getElementById("refugee").addEventListener("change", refugeeStudent);
  function refugeeStudent() {
    const refStud = document.getElementById("refugee").value;
    const refType = document.getElementById("type-refugee");
    const refCount = document.getElementById("country-refugee");

    if (refStud === "No") {
      refType.value = "N/A";
      refCount.value = "Country selection not required"; // Explicitly set the value
      refType.readOnly = true;
      refCount.disabled = true;
    } else if (refStud === "Yes") {
      refType.value = "";
      refCount.value = "";
      refType.readOnly = false;
      refCount.disabled = false;
    }
  }

  // Foreign Student
  document
    .getElementById("foreign-student")
    .addEventListener("change", foreignStudent);
  function foreignStudent() {
    const foreignStud = document.getElementById("foreign-student").value;
    const foreignCount = document.getElementById("country-stud");

    if (foreignStud === "No") {
      foreignCount.value = "Country selection not required"; // Explicitly set the value
      foreignCount.disabled = true;
    } else if (foreignStud === "Yes") {
      foreignCount.value = "";
      foreignCount.disabled = false;
    }
  }

  // Initialize checkboxes based on current values
  initializeCheckboxes();

  function initializeCheckboxes() {
    // Check father's checkbox
    const fatherCheckbox = document.querySelector(".no-father");
    if (fatherCheckbox && fatherCheckbox.checked) {
      for (let field in fathersFields) {
        if (fathersFields[field]) {
          if (fathersFields[field].tagName === "SELECT") {
            if (field === "country") {
              fathersFields[field].value = "Country selection not required";
            } else {
              fathersFields[field].value = "N/A";
            }
            fathersFields[field].disabled = true;
          } else {
            fathersFields[field].value = "N/A";
            fathersFields[field].disabled = true;
          }
        }
      }
    }

    // Check mother's checkbox
    const motherCheckbox = document.querySelector(".no_mother");
    if (motherCheckbox && motherCheckbox.checked) {
      for (let field in mothersFields) {
        if (mothersFields[field]) {
          if (mothersFields[field].tagName === "SELECT") {
            if (field === "country") {
              mothersFields[field].value = "Country selection not required";
            } else {
              mothersFields[field].value = "N/A";
            }
            mothersFields[field].disabled = true;
          } else {
            mothersFields[field].value = "N/A";
            mothersFields[field].disabled = true;
          }
        }
      }
    }
  }
});
