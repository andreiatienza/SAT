let rowCount = 0; // Initialize row count globally

document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
    const fileList2 = document.getElementById('fileList2');
    const fileList3 = document.getElementById('fileList3');
                // Initialize the file list as hidden with no margin
    if (fileList && fileList2 && fileList3) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
        
        fileList2.style.display = 'none';
        fileList2.style.marginTop = '0';
        
        fileList3.style.display = 'none';
        fileList3.style.marginTop = '0';
    }
});

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    console.log("Document ready, initializing...");

    $("#addPPAButton").click(function () {
        console.log("Add PPA button clicked");

        // Capture data from modal inputs
        var title = $("#titlePPA").val();
        var author = $("#shortDescription").val();
        var yearPublication = $("#totalCost").val();
        var totalCitations = $("#fundSource").val();

        console.log("Captured input values:", { title, author, yearPublication, totalCitations });

        // Increment row count (no validation)
        rowCount++;

        // Append new row to the table
        var newRow = `<tr>
                                    <td>${title || ""}<input type="hidden" name="ppa_title[]" value="${title || ""}"></td>
                                    <td>${author || ""}<input type="hidden" name="short_description[]" value="${author || ""}"></td>
                                    <td>${yearPublication || ""}<input type="hidden" name="total_cost[]" value="${yearPublication || ""}"></td>
                                    <td>${totalCitations || ""}<input type="hidden" name="fund_source[]" value="${totalCitations || ""}"></td>
                                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

        $("#ppaTable tbody").append(newRow);
        $("#totalSoilConservation").val(rowCount);

        // Clear modal inputs
        $("#titlePPA").val("");
        $("#shortDescription").val("");
        $("#totalCost").val("");
        $("#fundSource").val("");

        // Close the modal
        $("#ppaModal").modal("hide");
        console.log("Modal closed");
        updateNoMessage(); // Update the no data message after adding a row
    });

    // Remove row functionality
    $("#ppaTable").on("click", ".remove-btn", function () {
        console.log("Remove button clicked");
        $(this).closest("tr").remove();
        rowCount--;
        $("#totalSoilConservation").val(rowCount);
        updateNoMessage(); // Update the no data message after removing a row
    });
});

function confirmSubmission() {
    console.log("Validation bypassed, showing confirmation dialog");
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
            console.log("Submission confirmed, calling submitForm()");
            submitForm();
        } else {
            console.log("Submission cancelled");
        }
    });
}

function validateTable() {
    return true; // Always allow submission
}

function validateFileUpload() {
    return true; // Allow submission without file uploads
}

function submitForm() {
    console.log("Submit form function called");
    var formData = new FormData(document.getElementById("campusGreeneryForm"));
    formData.append("total_count", rowCount);

    console.log("Form data prepared:", {
        formDataEntries: Array.from(formData.entries()),
        rowCount: rowCount,
    });

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_6/save_6.3.5.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            console.log("AJAX success, response received:", response);
            if (response.success) {
                console.log("Submission successful, clearing form and table");
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset();
                $("#ppaTable tbody").empty();
                $("#totalSoilConservation").val("0");
                rowCount = 0;
                document.getElementById("fileList1").innerHTML = "";
                updateNoMessage(); // Update no data message after submission
                setTimeout(function () {
                    console.log("Redirecting to dashboard");
                    window.location.href = "../../../../../../pages/office/office-dashboard.php";
                }, 1500);
            } else {
                console.log("Submission failed, showing error message");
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

            Swal.fire("Error!", "There was an error submitting your data: " + error, "error");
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