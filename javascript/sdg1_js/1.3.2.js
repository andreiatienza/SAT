let rowCount = 0; // Initialize row count globally

document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addPPAButton").click(function () {
        // Capture data from modal inputs
        var programList = $("#totalGraduatesProgram").val() || "";
        var totalMale = $("#totalGraduatesMale").val() || "";
        var totalFemale = $("#totalGraduatesFemale").val() || "";

        // Increment row count
        rowCount++;

        // Append new row to the table
        var newRow = `<tr>
                                    <td>${programList}<input type="hidden" name="admitted_students_program[]" value="${programList}"></td>
                                    <td>${totalMale}<input type="hidden" name="total_admitted_students_male[]" value="${totalMale}"></td>
                                    <td>${totalFemale}<input type="hidden" name="total_admitted_students_female[]" value="${totalFemale}"></td>
                                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

        $("#programTable tbody").append(newRow);

        // Clear modal inputs
        $("#totalGraduatesProgram").val("");
        $("#totalGraduatesMale").val("");
        $("#totalGraduatesFemale").val("");

        // Close the modal
        $("#programModal").modal("hide");
        updateNoMessage(); // Update the no data message after adding a row
    });

    // Remove row functionality
    $("#programTable").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        rowCount--;
        updateNoMessage(); // Update the no data message after removing a row
    });
});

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
    var formData = new FormData(document.getElementById("programForm"));

    // Debugging: Log form data
    for (var pair of formData.entries()) {
        console.log(pair[0] + ": " + pair[1]);
    }

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_1/save_1.3.2.php",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (response) {
            console.log("Response from server:", response);

            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#programTable tbody").empty(); // Clear the table
                rowCount = 0; // Reset row count
                updateNoMessage(); // Update no data message after submission
                document.getElementById("fileList1").innerHTML = "";
                setTimeout(function () {
                    window.location.href =
                        "../../../../../../pages/office/office-dashboard.php";
                }, 1500);
            } else {
                Swal.fire("Error!", response.message, "error");
            }
        },
        error: function (xhr, status, error) {
            console.error("AJAX Error:", {
                xhr: xhr,
                status: status,
                error: error,
                responseText: xhr.responseText,
            });

            Swal.fire(
                "Error!",
                "There was an error submitting your data. Please try again later.",
                "error"
            );
        },
    });
}

// Function to update the no data message
function updateNoMessage() {
    var tbody = $("#programTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="4" class="text-center"><i>No Program entries added yet. Click "Add Program Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}