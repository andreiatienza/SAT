let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addPPAButton").click(function () {
        // Capture data from modal inputs
        var title = $("#ppaTitle").val();
        var description = $("#ppaDescription").val();
        var totalCost = $("#totalCost").val();
        var fundSource = $("#fundSource").val();

        // Append new row to the table without validation
        rowCount++;

        var newRow = `<tr>
                                    <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                    <td>${description}<input type="hidden" name="ppa_description[]" value="${description}"></td>
                                    <td>${totalCost}<input type="hidden" name="total_cost[]" value="${totalCost}"></td>
                                    <td>${fundSource}<input type="hidden" name="fund_source[]" value="${fundSource}"></td>
                                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

        $("#ppaTable tbody").append(newRow);

        // Update total count display
        $("#totalHungerInterventions").val(rowCount);

        // Clear modal inputs
        $("#ppaTitle").val("");
        $("#ppaDescription").val("");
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
        $("#totalHungerInterventions").val(rowCount);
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
    var formData = new FormData(document.getElementById("ppaForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_2/save_2.3.4.php",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json", // Specify that we're expecting JSON
        success: function (response) {
            console.log("Response from server:", response);

            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#ppaTable tbody").empty(); // Clear the table
                $("#totalHungerInterventions").val("0"); // Reset total count display
                rowCount = 0; // Reset row count
                updateNoMessage(); // Update no data message after submission
                setTimeout(function () {
                    window.location.href =
                        "../../../../../../pages/office/office-dashboard.php";
                }, 1500); // 1500 milliseconds = 1.5 seconds
            } else {
                Swal.fire("Error!", response.message, "error");
            }
        },
        error: function (xhr, status, error) {
            console.error("AJAX Error:", {
                xhr: xhr,
                status: status,
                error: error,
                responseText: xhr.responseText
            });

            // Try to parse the response as JSON
            let errorMessage = "There was an error submitting your data. Please try again later.";
            try {
                // Look for JSON at the end of the response
                const jsonStart = xhr.responseText.lastIndexOf('{');
                if (jsonStart !== -1) {
                    const jsonString = xhr.responseText.substring(jsonStart);
                    const response = JSON.parse(jsonString);
                    if (response.success) {
                        // If the operation was actually successful despite the warning
                        Swal.fire("Success!", response.message, "success");
                        $("form")[0].reset(); // Clear the form
                        $("#ppaTable tbody").empty(); // Clear the table
                        $("#totalHungerInterventions").val("0"); // Reset total count display
                        rowCount = 0; // Reset row count
                        updateNoMessage(); // Update no data message after submission
                        setTimeout(function () {
                            window.location.href = "../../../../../../pages/office/office-dashboard.php";
                        }, 1500);
                        return;
                    }
                    if (response.message) {
                        errorMessage = response.message;
                    }
                }
            } catch (e) {
                console.error("Error parsing response:", e);
            }

            Swal.fire("Error!", errorMessage, "error");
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