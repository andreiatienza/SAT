let rowCount = 0; // Initialize row count globally
let localCount = 0; // Initialize local collaboration count
let nationalCount = 0; // Initialize national collaboration count
let globalCount = 0; // Initialize global collaboration count

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addHealthInsitutions").click(function () {
        // Capture data from modal inputs
        var instituionName = $("#institutionName").val();
        var collabType = $("#collaborationType").val(); // Get the selected collaboration type
        var yearsCollab = $("#yearsInCollaboration").val();
        var project = $("#projectTitle").val();
        var totalCost = $("#totalCost").val();
        var fundSource = $("#fundSource").val();

        // Increment row count
        rowCount++;

        // Increment the corresponding collaboration count based on the selected type
        if (collabType === "Local") {
            localCount++;
        } else if (collabType === "National") {
            nationalCount++;
        } else if (collabType === "Global") {
            globalCount++;
        }

        // Append new row to the table
        var newRow = `<tr>
                                    <td>${instituionName}<input type="hidden" name="institution_name[]" value="${instituionName}"></td>
                                    <td>${collabType}<input type="hidden" name="collaboration_type[]" value="${collabType}"></td>
                                    <td>${yearsCollab}<input type="hidden" name="years_in_collaboration[]" value="${yearsCollab}"></td>
                                    <td>${project}<input type="hidden" name="project_title[]" value="${project}"></td>
                                    <td>${totalCost}<input type="hidden" name="total_cost[]" value="${totalCost}"></td>
                                    <td>${fundSource}<input type="hidden" name="fund_source[]" value="${fundSource}"></td>
                                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

        $("#healthTable tbody").append(newRow);

        // Update total count display
        $("#totalCollaborations").val(rowCount);
        $("#localCollaborations").val(localCount);
        $("#nationalCollaborations").val(nationalCount);
        $("#globalCollaborations").val(globalCount);

        // Clear modal inputs
        $("#institutionName").val("");
        $("#collaborationType").val(""); // Reset the dropdown
        $("#yearsInCollaboration").val("");
        $("#projectTitle").val("");
        $("#totalCost").val("");
        $("#fundSource").val("");

        // Close the modal
        $("#healthModal").modal("hide");
        updateNoMessage(); // Update the no data message after adding a row
    });

    // Remove row functionality
    $("#healthTable").on("click", ".remove-btn", function () {
        const row = $(this).closest("tr");
        const collabType = row.find("input[name='collaboration_type[]']").val();

        // Decrement the corresponding collaboration count based on the selected type
        if (collabType === "Local") {
            localCount--;
        } else if (collabType === "National") {
            nationalCount--;
        } else if (collabType === "Global") {
            globalCount--;
        }

        // Remove the row from the table
        row.remove();
        rowCount--; // Decrement the row count

        // Update total count display
        $("#totalCollaborations").val(rowCount);
        $("#localCollaborations").val(localCount);
        $("#nationalCollaborations").val(nationalCount);
        $("#globalCollaborations").val(globalCount);
        updateNoMessage(); // Update the no data message after removing a row
    });
});

function confirmSubmission() {
    // Remove validation to allow submission even if table is empty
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
    var formData = new FormData(document.getElementById("healthForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_3/save_3.2.1.php", // Keep your form submission URL
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            console.log("Raw Response:", response); // Log the raw response for debugging

            try {
                // Handle response parsing and success/error
                let result = typeof response === "string" ? JSON.parse(response) : response;
                if (result.success) {
                    Swal.fire({
                        icon: "success",
                        title: "Submission Successful",
                        text: result.message,
                    }).then(() => {
                        // Reset the form and optionally redirect after submission
                        document.getElementById("healthForm").reset();
                        $("#healthTable tbody").empty(); // Clear the table
                        $("#totalCollaborations").val(0); // Reset counts
                        $("#localCollaborations").val(0);
                        $("#nationalCollaborations").val(0);
                        $("#globalCollaborations").val(0);
                        rowCount = 0;
                        localCount = 0;
                        nationalCount = 0;
                        globalCount = 0;
                        updateNoMessage(); // Update no data message after submission
                        setTimeout(() => {
                            window.location.href =
                                "../../../../../../pages/office/office-dashboard.php"; // Redirect after 1.5 seconds
                        }, 1500);
                    });
                } else {
                    Swal.fire({
                        icon: "error",
                        title: "Submission Failed",
                        text: result.message,
                    });
                }
            } catch (error) {
                // If parsing fails, handle as plain text
                console.warn("Non-JSON response:", response);
                Swal.fire({
                    icon: "info",
                    title: "Notice",
                    text:
                        response.message ||
                        "Submission completed, but no detailed message was returned.",
                });
            }
        },
    });
}

// Function to update the no data message
function updateNoMessage() {
    var tbody = $("#healthTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="9" class="text-center"><i>No Collaboration entries added yet. Click "Add Collaboration" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}