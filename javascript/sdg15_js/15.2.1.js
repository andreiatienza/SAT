let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoDataMessage(); // Initial call to set the no data message

    // Add research row to the table
    $("#addPPAButton").click(function () {
        // Capture data from modal inputs
        var title = $("#ppaTitle").val();
        var description = $("#ppaDescription").val();
        var cost = $("#totalCost").val();
        var fund = $("#fundSource").val();

        // Validate inputs before proceeding
        if (title && description && cost && fund) {
            // Increment row count
            rowCount++;

            // Append new row to the table
            var newRow = `<tr>
                                <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                <td>${description}<input type="hidden" name="description[]" value="${description}"></td>
                                <td>${cost}<input type="hidden" name="total_cost[]" value="${cost}"></td>
                                <td>${fund}<input type="hidden" name="fund_source[]" value="${fund}"></td>
                                <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                            </tr>`;

            $("#ppaTable tbody").append(newRow);

            // Update total count display
            $("#totalPPAs").val(rowCount);

            // Clear modal inputs
            $("#ppaTitle").val("");
            $("#ppaDescription").val("");
            $("#totalCost").val("");
            $("#fundSource").val("");

            // Close the modal
            $("#ppaModal").modal("hide");
            updateNoDataMessage(); // Update the no data message after adding a row
        } else {
            Swal.fire(
                "Incomplete Data",
                "Please fill in all fields before adding.",
                "warning"
            );
        }
    });

    // Remove row functionality
    $("#ppaTable").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        rowCount--;
        $("#totalPPAs").val(rowCount);
        updateNoDataMessage(); // Update the no data message after removing a row
    });
});

// Confirm submission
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

// Submit the form data via AJAX
function submitForm() {
    var formData = new FormData(document.getElementById("ppaForm"));
    formData.append("total_events", rowCount); // Ensure you're sending the correct total

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_15/save_15.2.1.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            if (response.status === "success") {
                // Check for 'success' instead of 'status'
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#ppaTable tbody").empty(); // Clear the table
                $("#totalPPAs").val("0"); // Reset total count display
                rowCount = 0; // Reset row count
                updateNoDataMessage(); // Update no data message after submission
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
                "There was an error submitting your data: " + error,
                "error"
            );
        },
    });
}

// Function to update the no data message
function updateNoDataMessage() {
    var tbody = $("#ppaTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="5" class="text-center"><i>No PPA entries added yet. Click "Add PPA Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}