let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addBtn").click(function () {
        // Capture data from modal inputs
        var title = $("#titlePPA").val();
        var description = $("#shortDescription").val();
        var totalCost = $("#totalCost").val();
        var fundSource = $("#fundSource").val();

        // Validate inputs before proceeding
        if (title && description && totalCost && fundSource) {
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
            $("#totalGADObservances").val(rowCount);

            // Clear modal inputs
            $("#titlePPA").val("");
            $("#shortDescription").val("");
            $("#totalCost").val("");
            $("#fundSource").val("");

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
        $("#totalGADObservances").val(rowCount);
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
    var formElement = document.getElementById("gadObservanceForm");

    if (!formElement) {
        console.error("Form element with ID 'gadObservanceForm' not found.");
        Swal.fire(
            "Error!",
            "The form could not be found. Please check your setup.",
            "error"
        );
        return;
    }

    var formData = new FormData(formElement);
    formData.append("total_count", rowCount);

    // Proceed with the AJAX request
    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_5/save_5.9.2.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            console.log("Response from server:", response);

            try {
                var jsonResponse =
                    typeof response === "string" ? JSON.parse(response) : response;
                if (jsonResponse.status === "success") {
                    Swal.fire("Success!", jsonResponse.message, "success");
                    $("form")[0].reset();
                    $("#ppaTable tbody").empty();
                    $("#totalGADObservances").val("0");
                    rowCount = 0;
                    updateNoMessage(); // Update the no data message after submission

                    var fileListElement = document.getElementById("fileList1");
                    if (fileListElement) {
                        fileListElement.innerHTML = "";
                    }

                    setTimeout(function () {
                        window.location.href =
                            "../../../../../../pages/office/office-dashboard.php";
                    }, 1500);
                } else {
                    Swal.fire("Error!", jsonResponse.message, "error");
                }
            } catch (e) {
                console.error("Error parsing JSON response:", e);
                Swal.fire(
                    "Error!",
                    "There was an error processing your request. Please try again later.",
                    "error"
                );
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
        tbody.html('<tr id="noData"><td colspan="5" class="text-center"><i>No PPA entries added yet. Click "Add Observance Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}