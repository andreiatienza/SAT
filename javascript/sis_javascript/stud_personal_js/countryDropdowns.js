// Function to populate country dropdowns
async function populateCountries() {
    // List of dropdowns to populate
    const countryDropdowns = [
      document.getElementById("country-one"),
      document.getElementById("country-two"),
      document.getElementById("country-refugee"),
      document.getElementById("country-stud"),
      document.getElementById("fathers-country"),
      document.getElementById("mothers-country"),
    ];
  
    // Set loading message for all dropdowns
    countryDropdowns.forEach((dropdown) => {
      if (dropdown) {
        // Clear existing options
        dropdown.innerHTML = "";
  
        // Add loading option
        const loadingOption = document.createElement("option");
        loadingOption.value = "";
        loadingOption.textContent = "Loading Countries...";
        dropdown.appendChild(loadingOption);
        dropdown.disabled = true;
      }
    });
  
    try {
      const response = await fetch("https://restcountries.com/v3.1/all");
      const countries = await response.json();
  
      // Sort countries alphabetically by name
      countries.sort((a, b) => a.name.common.localeCompare(b.name.common));
  
      countryDropdowns.forEach((dropdown) => {
        if (dropdown) {
          // Clear existing options
          dropdown.innerHTML = "";
  
          // Add default option
          const defaultOption = document.createElement("option");
          defaultOption.value = "";
          defaultOption.textContent = "Select a country";
          dropdown.appendChild(defaultOption);
          
          // Add "Country selection not required" option
          const notRequiredOption = document.createElement("option");
          notRequiredOption.value = "Country selection not required";
          notRequiredOption.textContent = "Country selection not required";
          dropdown.appendChild(notRequiredOption);
  
          // Add country options
          countries.forEach((country) => {
            const option = document.createElement("option");
            option.value = country.name.common;
            option.textContent = country.name.common;
            dropdown.appendChild(option);
          });
  
          // Preselect saved country if available (PHP)
          const savedCountry = {
            "country-one": countryOneValue,
            "country-two": countryTwoValue,
            "country-refugee": refugeeCountryValue,
            "country-stud": foreignCountryValue,
            "fathers-country": fatherOfwCountryValue,
            "mothers-country": motherOfwCountryValue,
          };
  
          if (savedCountry[dropdown.id] && savedCountry[dropdown.id] !== "") {
            dropdown.value = savedCountry[dropdown.id];
          }
  
          // Check if this dropdown should be disabled based on predecessor fields
          checkDropdownState(dropdown);
        }
      });
    } catch (error) {
      console.error("Error fetching country data:", error);
  
      // Handle error by showing error message in dropdowns
      countryDropdowns.forEach((dropdown) => {
        if (dropdown) {
          dropdown.innerHTML = "";
          const errorOption = document.createElement("option");
          errorOption.value = "";
          errorOption.textContent = "Error loading countries. Please try again.";
          dropdown.appendChild(errorOption);
          dropdown.disabled = true;
        }
      });
    }
  }
  
  // Function to check if a dropdown should be disabled based on predecessor fields
  function checkDropdownState(dropdown) {
    if (!dropdown) return;
  
    // Check dual citizenship dropdowns
    if (dropdown.id === "country-one" || dropdown.id === "country-two") {
      const dualCitizen = document.getElementById("dual-citizen");
      if (dualCitizen && dualCitizen.value === "No") {
        dropdown.disabled = true; // Use disabled to prevent selection
        dropdown.value = "Country selection not required"; // Set the value to the special option
      } else {
        dropdown.disabled = false;
        dropdown.value = "";
      }
    }
  
    // Check refugee country dropdown
    if (dropdown.id === "country-refugee") {
      const refugee = document.getElementById("refugee");
      if (refugee && refugee.value === "No") {
        dropdown.disabled = true; // Use disabled to prevent selection
        dropdown.value = "Country selection not required"; // Set the value to the special option
      } else {
        dropdown.disabled = false;
        dropdown.value = "";
      }
    }
  
    // Check foreign student country dropdown
    if (dropdown.id === "country-stud") {
      const foreignStud = document.getElementById("foreign-student");
      if (foreignStud && foreignStud.value === "No") {
        dropdown.disabled = true; // Use disabled to prevent selection
        dropdown.value = "Country selection not required"; // Set the value to the special option
      } else {
        dropdown.disabled = false;
        dropdown.value = "";
      }
    }
  
    // Check father's country dropdown
    if (dropdown.id === "fathers-country") {
      const fatherCheckbox = document.querySelector(".no-father");
      if (fatherCheckbox && fatherCheckbox.checked) {
        dropdown.disabled = true; // Use disabled to prevent selection
        dropdown.value = "Country selection not required"; // Set the value to the special option
      } else {
        dropdown.disabled = false;
        dropdown.value = "";
      }
    }
  
    // Check mother's country dropdown
    if (dropdown.id === "mothers-country") {
      const motherCheckbox = document.querySelector(".no_mother");
      if (motherCheckbox && motherCheckbox.checked) {
        dropdown.disabled = true; // Use disabled to prevent selection
        dropdown.value = "Country selection not required"; // Set the value to the special option
      } else {
        dropdown.disabled = false;
        dropdown.value = "";
      }
    }
  }
  
  // Load countries on page load
  document.addEventListener("DOMContentLoaded", function () {
    populateCountries();
  
    // Add event listeners to predecessor fields to update dropdown states
    const dualCitizen = document.getElementById("dual-citizen");
    if (dualCitizen) {
      dualCitizen.addEventListener("change", function () {
        const countryOne = document.getElementById("country-one");
        const countryTwo = document.getElementById("country-two");
        if (this.value === "No") {
          if (countryOne) {
            countryOne.disabled = true;
            countryOne.value = "Country selection not required";
          }
          if (countryTwo) {
            countryTwo.disabled = true;
            countryTwo.value = "Country selection not required";
          }
        } else {
          if (countryOne) {
            countryOne.disabled = false;
            countryOne.value = "";
          }
          if (countryTwo) {
            countryTwo.disabled = false;
            countryTwo.value = "";
          }
        }
      });
    }
  
    const refugee = document.getElementById("refugee");
    if (refugee) {
      refugee.addEventListener("change", function () {
        const refCount = document.getElementById("country-refugee");
        if (this.value === "No") {
          if (refCount) {
            refCount.disabled = true;
            refCount.value = "Country selection not required";
          }
        } else {
          if (refCount) {
            refCount.disabled = false;
            refCount.value = "";
          }
        }
      });
    }
  
    const foreignStud = document.getElementById("foreign-student");
    if (foreignStud) {
      foreignStud.addEventListener("change", function () {
        const foreignCount = document.getElementById("country-stud");
        if (this.value === "No") {
          if (foreignCount) {
            foreignCount.disabled = true;
            foreignCount.value = "Country selection not required";
          }
        } else {
          if (foreignCount) {
            foreignCount.disabled = false;
            foreignCount.value = "";
          }
        }
      });
    }
  
    const fatherCheckbox = document.querySelector(".no-father");
    if (fatherCheckbox) {
      fatherCheckbox.addEventListener("change", function () {
        const fathersCountry = document.getElementById("fathers-country");
        if (this.checked) {
          if (fathersCountry) {
            fathersCountry.disabled = true;
            fathersCountry.value = "Country selection not required";
          }
        } else {
          if (fathersCountry) {
            fathersCountry.disabled = false;
            fathersCountry.value = "";
          }
        }
      });
    }
  
    const motherCheckbox = document.querySelector(".no_mother");
    if (motherCheckbox) {
      motherCheckbox.addEventListener("change", function () {
        const mothersCountry = document.getElementById("mothers-country");
        if (this.checked) {
          if (mothersCountry) {
            mothersCountry.disabled = true;
            mothersCountry.value = "Country selection not required";
          }
        } else {
          if (mothersCountry) {
            mothersCountry.disabled = false;
            mothersCountry.value = "";
          }
        }
      });
    }
  });