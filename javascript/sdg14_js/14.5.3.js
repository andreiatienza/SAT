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
    updateNoDataMessage(); // Initial call to set the no data message

    $("#addBtn").click(function () {
        // Capture data from modal inputs
        var title = $("#projectTitle").val();
        var decs = $("#description").val();
        var male = $("#maleEnrollees").val();
        var female = $("#femaleEnrollees").val();
        var tolCost = $("#totalCost").val();
        var fundSrc = $("#fundSource").val();

        // Validate inputs before proceeding
        if (title && decs && male && female && tolCost && fundSrc) {
            // Increment row count
            rowCount++;
            console.log("Row Count Incremented:", rowCount);

            // Append new row to the table
            var newRow = `<tr>
                                <td>${title}<input type="hidden" name="program_title[]" value="${title}"></td>
                                <td>${decs}<input type="hidden" name="program_description[]" value="${decs}"></td>
                                <td>${male}<input type="hidden" name="total_male[]" value="${male}"></td>
                                <td>${female}<input type="hidden" name="total_female[]" value="${female}"></td>
                                <td>${tolCost}<input type="hidden" name="total_cost[]" value="${tolCost}"></td>
                                <td>${fundSrc}<input type="hidden" name="fund_source[]" value="${fundSrc}"></td>
                                <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                            </tr>`;

            $("#projectTable tbody").append(newRow);
            console.log("New Row Added:", newRow);

            // Update total count display
            $("#totalPrograms").val(rowCount);
            console.log("Total PPAs Updated:", rowCount);

            // Clear modal inputs
            $("#projectTitle").val("");
            $("#description").val("");
            $("#maleEnrollees").val("");
            $("#femaleEnrollees").val("");
            $("#totalCost").val("");
            $("#fundSource").val("");

            // Close the modal
            $("#projectModal").modal("hide");
            updateNoDataMessage(); // Update the no data message after adding a row
        } else {
            console.warn("Incomplete Data: Some fields are empty.");
            Swal.fire(
                "Incomplete Data",
                "Please fill in all fields before adding.",
                "warning"
            );
        }
    });

    // Remove row functionality
    $("#projectTable").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        rowCount--;
        console.log("Row Removed. New Row Count:", rowCount);
        $("#totalPrograms").val(rowCount);
        updateNoDataMessage(); // Update the no data message after removing a row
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
            console.log("Submission confirmed.");
            submitForm();
        }
    });
}

function submitForm() {
    var formData = new FormData(
        document.getElementById("aquaticStewardshipProgramsForm")
    );
    formData.append("total_count", rowCount);
    console.log("Form Data Prepared for Submission:", formData);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_14/save_14.5.3.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            console.log("Server Response:", response);

            // Ensure response is JSON if expected
            try {
                // Parse response if it's not already an object
                if (typeof response === "string") {
                    response = JSON.parse(response);
                }

                if (response.success) {
                    Swal.fire(
                        "Success!",
                        response.message || "Data has been successfully saved!",
                        "success"
                    );

                    // Clear the form
                    $("form")[0].reset();
                    $("#projectTable tbody").empty(); // Clear the table
                    $("#totalPrograms").val("0"); // Reset total count display
                    rowCount = 0; // Reset row count
                    document.getElementById("fileList1").innerHTML = "";
                    updateNoDataMessage(); // Update no data message after submission

                    // Redirect after a short delay
                    setTimeout(function () {
                        window.location.href =
                            "../../../../../../pages/office/office-dashboard.php";
                    }, 1500);
                } else {
                    // Handle server-side reported errors
                    Swal.fire(
                        "Error!",
                        response.message || "There was an issue saving your data.",
                        "error"
                    );
                }
            } catch (e) {
                // Handle unexpected response formats or parsing errors
                console.error("Error processing the server response:", e, response);
                Swal.fire(
                    "Unexpected Error!",
                    "An error occurred while processing the server response. Please try again.",
                    "error"
                );
            }
        },
        error: function (xhr, status, error) {
            // Log detailed debug information to the console
            console.error("AJAX Error:", {
                xhr: xhr,
                status: status,
                error: error,
                responseText: xhr.responseText,
            });

            // Display detailed error in SweetAlert
            Swal.fire({
                title: "Submission Error",
                html: `
                    <p>An error occurred while submitting your data:</p>
                    <p><strong>Status:</strong> ${status}</p>
                    <p><strong>Error:</strong> ${error}</p>
                    <p><strong>Response:</strong></p>
                    <pre>${xhr.responseText}</pre>
                `,
                icon: "error",
            });
        },
    });
}

// Function to update the no data message
function updateNoDataMessage() {
    var tbody = $("#projectTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="8" class="text-center"><i>No Project entries added yet. Click "Add Project Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}