let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    // Add new PPA row when the Add button is clicked
    $("#addPPAButton").click(function () {
        // Capture data from modal inputs
        var title = $("#titlePPA").val();
        var description = $("#shortDescription").val();
        var totalCost = $("#totalCost").val();
        var fundSource = $("#fundSource").val();

        // Skip validation and allow submission even if inputs are empty
        // Increment row count
        rowCount++;

        // Append new row to the table
        var newRow = `<tr>
                                    <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                    <td>${description}<input type="hidden" name="ppa_description[]" value="${description}"></td>
                                    <td>${totalCost}<input type="hidden" name="total_cost[]" value="${totalCost}"></td>
                                    <td>${fundSource}<input type="hidden" name="fund_source[]" value="${fundSource}"></td>
                                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

        $("#ppaTable tbody").append(newRow);

        // Update total count display
        $("#totalPrograms").val(rowCount);

        // Clear modal inputs
        $("#titlePPA").val("");
        $("#shortDescription").val("");
        $("#totalCost").val("");
        $("#fundSource").val("");

        // Close the modal
        $("#ppaModal").modal("hide");
        updateNoMessage(); // Update the no data message after adding a row
    });

    // Remove row functionality
    $("#ppaTable").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        rowCount--;
        $("#totalPrograms").val(rowCount);
        updateNoMessage(); // Update the no data message after removing a row
    });

    // Trigger the submission confirmation when the Submit button is clicked
    $("#submitButton").click(function () {
        confirmSubmission();
    });
});

// Confirm submission dialog
function confirmSubmission() {
    // Skip the table data check and directly proceed with submission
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

// Submit the form after confirmation
function submitForm() {
    var formData = new FormData(document.getElementById("ppaForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_3/save_3.2.2.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#ppaTable tbody").empty(); // Clear the table
                $("#totalPrograms").val("0"); // Reset total count display
                rowCount = 0; // Reset row count
                updateNoMessage(); // Update no data message after submission
                // Add a timer before redirecting
                setTimeout(function () {
                    window.location.href =
                        "../../../../../../pages/office/office-dashboard.php";
                }, 1500); // 1.5 seconds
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
                "There was an error submitting your data: " + error,
                "error"
            );
        },
    });
}

// Function to update the no data message
function updateNoMessage() {
    var tbody = $("#ppaTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="5" class="text-center"><i>No PPA entries added yet. Click "Add PPA Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}