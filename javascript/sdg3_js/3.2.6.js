let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addPPAButton").click(function () {
        // Capture data from modal inputs
        var title = $("#ppaTitle").val() || "";
        var decs = $("#ppaDescription").val() || "";
        var tolCost = $("#totalCost").val() || "";
        var fundSrc = $("#fundSource").val() || "";

        // Increment row count
        rowCount++;

        // Append new row to the table
        var newRow = `<tr>
                                    <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                    <td>${decs}<input type="hidden" name="ppadescription[]" value="${decs}"></td>
                                    <td>${tolCost}<input type="hidden" name="total_cost[]" value="${tolCost}"></td>
                                    <td>${fundSrc}<input type="hidden" name="fund_source[]" value="${fundSrc}"></td>
                                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

        $("#ppaTable tbody").append(newRow);

        // Update total count display
        $("#totalMentalHealthSupport").val(rowCount);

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
        $("#totalMentalHealthSupport").val(rowCount);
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

    // Ensure at least one empty value exists if no rows are added
    if (rowCount === 0) {
        formData.append("ppa_title[]", "");
        formData.append("ppa_description[]", "");
        formData.append("total_cost[]", "");
        formData.append("fund_source[]", "");
    }

    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_3/save_3.2.6.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            try {
                // If response is already an object, use it directly
                if (typeof response === 'object') {
                    handleResponse(response);
                } else {
                    // Try to parse the response if it's a string
                    const parsedResponse = JSON.parse(response);
                    handleResponse(parsedResponse);
                }
            } catch (e) {
                console.error("Error parsing response:", e);
                Swal.fire("Error!", "There was an error processing the server response.", "error");
            }
        },
        error: function(xhr, status, error) {
            console.error("AJAX error:", status, error);
            console.log("Response text:", xhr.responseText);

            try {
                // Try to parse the error response as JSON
                const errorResponse = JSON.parse(xhr.responseText);
                Swal.fire("Error!", errorResponse.message || "There was an error submitting your data.", "error");
            } catch (e) {
                Swal.fire("Error!", "There was an error submitting your data.", "error");
            }
        }
    });
}

function handleResponse(response) {
    if (response.success) {
        Swal.fire("Success!", response.message || "Your submitted successfully.", "success")
            .then(() => {
                $("form")[0].reset();
                $("#ppaTable tbody").empty();
                $("#totalMentalHealthSupport").val("0");
                rowCount = 0;
                updateNoMessage(); // Update the no data message after submission
                window.location.href = "../../../../../../pages/office/office-dashboard.php";
            });
    } else {
        Swal.fire("Error!", response.message || "There was an error submitting your data.", "error");
    }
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