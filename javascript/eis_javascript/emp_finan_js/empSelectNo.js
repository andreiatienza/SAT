document.getElementById("emp-status-employment").addEventListener("change", function () {
    var scholarSelect = document.getElementById("emp-status-other");

        if (this.value === "Others") {
        scholarSelect.value = ""; // Set value to N/A
        scholarSelect.disabled = false; // Disable the dropdown
        } else {
        scholarSelect.value = "N/A"; // Clear the value if Yes is selected
        scholarSelect.disabled = true; // Enable the dropdown
        }
    });
   
   
   document.getElementById("emp-scholarship").addEventListener("change", function () {
        var scholarSelect = document.getElementById("emp-scholar");

        if (this.value === "No") {
            scholarSelect.value = "N/A"; // Set value to N/A
            scholarSelect.disabled = true; // Disable the dropdown
        } else {
            scholarSelect.value = ""; // Clear the value if Yes is selected
            scholarSelect.disabled = false; // Enable the dropdown
        }
    });


    document.getElementById("emp-working-stud").addEventListener("change", function () {
        var addBtn = document.getElementById("add-emp-outside-btn");
        var inputs = document.querySelectorAll("#emp-out-list-table input");
        var delButtons = document.querySelectorAll("#emp-out-list-table button");

        if (this.value === "No") {
            addBtn.disabled = true; // Disable the add button
            inputs.forEach(input => input.disabled = true); // Disable all input fields
            delButtons.forEach(button => button.disabled = true); // Disable all delete buttons
        } else {
            addBtn.disabled = false; // Enable the add button
            inputs.forEach(input => input.disabled = false); // Enable all input fields
            delButtons.forEach(button => button.disabled = false); // Enable all delete buttons
        }
    });


    document.getElementById("living").addEventListener("change", function () {
        var otherLiving = document.getElementById("other");

        if (this.value != "Others") {
            otherLiving.value = "N/A"; // Set value to N/A
            otherLiving.disabled = true; // Disable the input text
        } else {
            otherLiving.value = ""; // Clear the value if Yes is selected
            otherLiving.disabled = false; // Enable the input text
        }
    });

    document.getElementById("travel").addEventListener("change", function () {
        var otherTravel = document.getElementById("transport");

        if (this.value != "Others") {
            otherTravel.value = "N/A";
            otherTravel.disabled = true;
        }else{
            otherTravel.value = "";
            otherTravel.disabled = false;
        }
    });



