let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addResearchButton").click(function () {
        // Capture data from modal inputs
        var title = $("#researchTitle").val();
        var author = $("#researchAuthor").val();
        var femaleAuth = $("#femaleAuthors").val();
        var yearPublication = $("#yearOfPublication").val();
        var totalCitations = $("#totalCitations").val();

        // Validate inputs before proceeding
        if (title && author && femaleAuth && yearPublication && totalCitations) {
            // Increment row count
            rowCount++;

            // Append new row to the table
            var newRow = `<tr>
                                        <td>${title}<input type="hidden" name="research_title[]" value="${title}"></td>
                                        <td>${author}<input type="hidden" name="author[]" value="${author}"></td>
                                        <td>${femaleAuth}<input type="hidden" name="female_authors[]" value="${femaleAuth}"></td>
                                        <td>${yearPublication}<input type="hidden" name="year_publication[]" value="${yearPublication}"></td>
                                        <td>${totalCitations}<input type="hidden" name="total_citations[]" value="${totalCitations}"></td>
                                        <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                        </tr>`;

            $("#researchTable tbody").append(newRow);

            // Update total count display
            $("#totalResearch").val(rowCount);

            // Clear modal inputs
            $("#researchTitle").val("");
            $("#researchAuthor").val("");
            $("#femaleAuthors").val("");
            $("#yearOfPublication").val("");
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


function submitForm() {
    var formData = new FormData(document.getElementById("researchForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_5/save_5.1.1.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            if (response.status === "success") {
                // Check for 'success' status
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#researchTable tbody").empty(); // Clear the table
                $("#totalResearch").val("0"); // Reset total count display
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
    var tbody = $("#researchTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="6" class="text-center"><i>No Research entries added yet. Click "Add Research" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}