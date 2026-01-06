let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addPPAButton").click(function () {
        // Capture data from modal inputs
        var title = $("#titlePPA").val();
        var author = $("#shortDescription").val();
        var yearPublication = $("#totalCost").val();
        var totalCitations = $("#fundSource").val();

        // Validate inputs before proceeding
        if (title && author && yearPublication && totalCitations) {
            // Increment row count
            rowCount++;

            // Append new row to the table
            var newRow = `<tr>
                                    <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                    <td>${author}<input type="hidden" name="short_description[]" value="${author}"></td>
                                    <td>${yearPublication}<input type="hidden" name="total_cost[]" value="${yearPublication}"></td>
                                    <td>${totalCitations}<input type="hidden" name="fund_source[]" value="${totalCitations}"></td>
                                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

            $("#ppaTable tbody").append(newRow);
            // Update total count display
            $("#totalBuildingStandards").val(rowCount);

            // Clear modal inputs
            $("#titlePPA").val("");
            $("#shortDescription").val("");
            $("#totalCost").val("");
            $("#fundSource").val(""); // Clear the total citations input

            // Close the modal
            $("#ppaModal").modal("hide");
            updateNoMessage(); // Update the no data message after adding a row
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
        $("#totalBuildingStandards").val(rowCount);
        updateNoMessage(); // Update the no data message after removing a row
    });
});

function confirmSubmission() {
    console.log("Confirm submission function called");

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
        } else {
        }
    });

}

function submitForm() {
    var formData = new FormData(document.getElementById("buildingStandardsForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_6/save_6.3.4.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            if (response.status === "success") {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#ppaTable tbody").empty(); // Clear the table
                $("#totalBuildingStandards").val("0"); // Reset total count display
                rowCount = 0; // Reset row count
                updateNoMessage(); // Update no data message after submission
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
function updateNoMessage() {
    var tbody = $("#ppaTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="5" class="text-center"><i>No PPA entries added yet. Click "Add PPA Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}