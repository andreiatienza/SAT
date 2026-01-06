let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addResearchButton").click(function () {
        // Capture data from modal inputs
        var title = $("#researchTitle").val();
        var researchAuth = $("#researchAuthor").val();
        var yearPublication = $("#yearOfPublication").val();
        var clinicalCitations = $("#clinicalCitations").val();
        var totalCitations = $("#totalCitations").val();

        // Validate inputs before proceeding
        if (
            title &&
            researchAuth &&
            yearPublication &&
            clinicalCitations &&
            totalCitations
        ) {
            // Increment row count
            rowCount++;

            // Append new row to the table
            var newRow = `<tr>
                                    <td>${title}<input type="hidden" name="research_title[]" value="${title}"></td>
                                    <td>${researchAuth}<input type="hidden" name="research_author[]" value="${researchAuth}"></td>
                                    <td>${yearPublication}<input type="hidden" name="year_of_publication[]" value="${yearPublication}"></td>
                                    <td>${clinicalCitations}<input type="hidden" name="clinical_citations[]" value="${clinicalCitations}"></td>
                                    <td>${totalCitations}<input type="hidden" name="total_citations[]" value="${totalCitations}"></td>
                                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

            $("#researchTable tbody").append(newRow);

            // Update total count display
            $("#totalResearch").val(rowCount);

            // Clear modal inputs
            $("#researchTitle").val("");
            $("#researchAuthor").val("");
            $("#yearOfPublication").val("");
            $("#clinicalCitations").val("");
            $("#totalCitations").val("");

            // Close the modal
            $("#researchModal").modal("hide");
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
    $("#researchTable").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        rowCount--;
        $("#totalResearch").val(rowCount);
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

function validateTable() {
    return $("#researchTable tbody tr").length > 0;
}

function submitForm() {
    var formData = new FormData(document.getElementById("researchForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_3/save_3.1.1.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#researchTable tbody").empty(); // Clear the table
                $("#totalResearch").val("0"); // Reset total count display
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
            
            // Try to parse response for more specific error message
            let errorMessage = "There was an error submitting your data. Please try again later.";
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) {
                    errorMessage = response.message;
                }
            } catch (e) {
                // If parsing fails, use the raw response text if it's not HTML
                if (xhr.responseText && !xhr.responseText.includes('<html')) {
                    errorMessage = xhr.responseText;
                }
            }
            
            Swal.fire(
                "Error!",
                errorMessage,
                "error"
            );
        },
    });
}

// Function to update the no data message
function updateNoMessage() {
    var tbody = $("#researchTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="6" class="text-center"><i>No Research entries added yet. Click "Add Research" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}