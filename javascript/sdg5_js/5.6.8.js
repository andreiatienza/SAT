let studentRowCount = 0; // Initialize student row count globally
let employeeRowCount = 0; // Initialize employee row count globally

$(document).ready(function () {
    updateNoMessage("#ppaTableStud", "student"); // Initial call for student table
    updateNoMessage("#employeeTable", "employee"); // Initial call for employee table

    // Student Section
    $("#addPPAStudButton").click(function () {
        // Capture data from modal inputs
        var titleStud = $("#titlePPAStudent").val();
        var descStudent = $("#shortDescriptionStudent").val();
        var totalCostStud = $("#totalCostStudent").val();
        var fundSourceStud = $("#fundSourceStudent").val();

        // Validate inputs before proceeding
        if (titleStud && descStudent && totalCostStud && fundSourceStud) {
            // Increment row count
            studentRowCount++;

            // Append new row to the student table
            var newRow = `<tr>
                                        <td>${titleStud}<input type="hidden" name="ppa_title_stud[]" value="${titleStud}"></td>
                                        <td>${descStudent}<input type="hidden" name="ppa_description_stud[]" value="${descStudent}"></td>
                                        <td>${totalCostStud}<input type="hidden" name="total_cost_stud[]" value="${totalCostStud}"></td>
                                        <td>${fundSourceStud}<input type="hidden" name="fund_source_stud[]" value="${fundSourceStud}"></td>
                                        <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                        </tr>`;

            $("#ppaTableStud tbody").append(newRow);

            // Update total count display
            $("#totalMentoringSchemes").val(studentRowCount);

            // Clear modal inputs
            $("#titlePPAStudent").val("");
            $("#shortDescriptionStudent").val("");
            $("#totalCostStudent").val("");
            $("#fundSourceStudent").val("");

            // Close the modal
            $("#ppaModalStud").modal("hide");
            updateNoMessage("#ppaTableStud", "student"); // Update no message after adding row
        } else {
            Swal.fire(
                "Incomplete Data",
                "Please fill in all fields before adding.",
                "warning"
            );
        }
    });

    // Remove student row functionality
    $("#ppaTableStud").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        studentRowCount--;
        $("#totalMentoringSchemes").val(studentRowCount);
        updateNoMessage("#ppaTableStud", "student"); // Update no message after removing row
    });

    // Employee Section
    $("#addPPAEmpButton").click(function () {
        // Capture data from employee modal inputs
        var titleEmp = $("#titlePPAEmp").val();
        var descEmp = $("#shortDescriptionEmp").val();
        var totalEmp = $("#totalCostEmp").val();
        var fundSourceEmp = $("#fundSourceEmp").val();

        // Validate inputs before proceeding
        if (titleEmp && descEmp && totalEmp && fundSourceEmp) {
            // Increment employee row count
            employeeRowCount++;

            // Append new row to the employee table
            var newEmployeeRow = `<tr>
                                                <td>${titleEmp}<input type="hidden" name="ppa_title_emp[]" value="${titleEmp}"></td>
                                                <td>${descEmp}<input type="hidden" name="ppa_desc_emp[]" value="${descEmp}"></td>
                                                <td>${totalEmp}<input type="hidden" name="total_cost_emp[]" value="${totalEmp}"></td>
                                                <td>${fundSourceEmp}<input type="hidden" name="fund_source_emp[]" value="${fundSourceEmp}"></td>
                                                <td><button type="button" class="btn btn-danger remove-emp-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                                </tr>`;

            $("#employeeTable tbody").append(newEmployeeRow);

            // Update total count display
            $("#totalMentoringSchemesFemaleEmployees").val(employeeRowCount);

            // Clear modal inputs
            $("#titlePPAEmp").val("");
            $("#shortDescriptionEmp").val("");
            $("#totalCostEmp").val("");
            $("#fundSourceEmp").val("");

            // Close the modal
            $("#employeeModal").modal("hide");
            updateNoMessage("#employeeTable", "employee"); // Update no message after adding row
        } else {
            Swal.fire(
                "Incomplete Data",
                "Please fill in all fields before adding.",
                "warning"
            );
        }
    });

    // Remove employee row functionality
    $("#employeeTable").on("click", ".remove-emp-btn", function () {
        $(this).closest("tr").remove();
        employeeRowCount--;
        $("#totalMentoringSchemesFemaleEmployees").val(employeeRowCount);
        updateNoMessage("#employeeTable", "employee"); // Update no message after removing row
    });
});

// Confirm submission for both Student and Employee sections
function confirmSubmission() {
    Swal.fire({
        title: "Are you sure?",
        text: "Once submitted, you will not be able to change the data!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3e8e41",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, submit it!",
        cancelButtonText: "No, cancel!",
    }).then((result) => {
        if (result.isConfirmed) {
            submitForm();
        }
    });
}

function submitForm() {
    var formData = new FormData(document.getElementById("ppaForm"));
    formData.append("total_students", studentRowCount);
    formData.append("total_employees", employeeRowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_5/save_5.6.8.php",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json", // Specify that we're expecting JSON
        success: function (response) {
            console.log("Response from server:", response);
            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#ppaTableStud tbody").empty(); // Clear the student table
                $("#employeeTable tbody").empty(); // Clear the employee table
                $("#totalMentoringSchemes").val("0"); // Reset total student count display
                $("#totalMentoringSchemesFemaleEmployees").val("0"); // Reset total employee count display
                studentRowCount = 0; // Reset student row count
                employeeRowCount = 0; // Reset employee row count
                updateNoMessage("#ppaTableStud", "student"); // Update no message after submission
                updateNoMessage("#employeeTable", "employee"); // Update no message after submission
                // Add a timer before redirecting
                setTimeout(function () {
                    window.location.href =
                        "../../../../../../pages/office/office-dashboard.php";
                }, 1500); // 1500 milliseconds = 1.5 seconds
            } else {
                Swal.fire(
                    "Error!",
                    response.message || "An unknown error occurred",
                    "error"
                );
            }
        },
        error: function (xhr, status, error) {
            console.error("AJAX error:", status, error);
            console.log("Response text:", xhr.responseText);

            Swal.fire(
                "Error!",
                "There was an error submitting your data. Please try again later.",
                "error"
            );
        },
    });
}

// Function to update the no data message for a given table
function updateNoMessage(tableId, type) {
    var tbody = $(tableId + " tbody");
    if (tbody.children("tr").length === 0) {
        let message = "";
        if (type === "student") {
            message = 'No student mentoring schemes added yet. Click "Add Student PPA Details" to get started.';
        } else if (type === "employee") {
            message = 'No employee mentoring schemes added yet. Click "Add Employee PPA Details" to get started.';
        }
        tbody.html(`<tr id="noData"><td colspan="5" class="text-center"><i>${message}<i></td></tr>`);
    } else {
        tbody.find("#noData").remove();
    }
}