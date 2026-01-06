let rowCount = 0; // Initialize row count globally

document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

// Reusable file validation function
function validateFileUpload() {
    var fileInput = $("#evidence1")[0]; // Update to match your file input's ID
    if (fileInput.files.length === 0) {
        return true;
    }

    var file = fileInput.files[0];
    var fileType = file.type;
    var fileSize = file.size;

    // Check file type (allow PDF and Excel)
    var allowedTypes = [
        "application/pdf",
        "application/vnd.ms-excel",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    ];
    if (!allowedTypes.includes(fileType)) {
        Swal.fire(
            "Invalid File Type",
            "Please upload a valid file format (PDF or Excel).",
            "warning"
        );
        return false;
    }

    // Check file size (limit to 40MB)
    if (fileSize > 40 * 1024 * 1024) {
        Swal.fire(
            "File Too Large",
            "Please upload a file smaller than 40MB.",
            "warning"
        );
        return false;
    }

    // If no errors, return true
    return true;
}

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addBtn").click(function () {
        // Capture data from modal inputs
        var title = $("#ppaTitle").val();
        var decs = $("#ppaDescrip").val();
        var tolCost = $("#totalCost").val();
        var fundSrc = $("#fundSource").val();

        // Log captured data
        console.log("Captured Data:", { title, decs, tolCost, fundSrc });

        // Validate inputs before proceeding
        if (title && decs && tolCost && fundSrc) {
            // Increment row count
            rowCount++;
            console.log("Row Count Incremented:", rowCount);

            // Append new row to the table
            var newRow = `<tr>
                                <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                <td>${decs}<input type="hidden" name="ppa_description[]" value="${decs}"></td>
                                <td>${tolCost}<input type="hidden" name="total_cost[]" value="${tolCost}"></td>
                                <td>${fundSrc}<input type="hidden" name="fund_source[]" value="${fundSrc}"></td>
                                <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                </tr>`;

            $("#ppaTable tbody").append(newRow);
            console.log("New Row Added:", newRow);

            // Update total count display
            $("#totalPPAs").val(rowCount);
            console.log("Total PPAs Updated:", rowCount);

            // Clear modal inputs
            $("#ppaTitle").val("");
            $("#ppaDescrip").val("");
            $("#totalCost").val("");
            $("#fundSource").val("");

            // Close the modal
            $("#acoomoModel").modal("hide");
            updateNoMessage(); // Update the no data message after adding a row
        } else {
            console.warn("Incomplete Data: Some fields are empty.");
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
        console.log("Row Removed. New Row Count:", rowCount);
        $("#totalPPAs").val(rowCount);
        updateNoMessage(); // Update the no data message after removing a row
    });
});

function validateForm() {
    // Check if year is selected
    // const year = $("select[name='year']").val();
    // if (!year) {
    //     Swal.fire('Required Field', 'Please select a year', 'warning');
    //     return false;
    // }

    // // Check if total policies is entered
    // const totalPolicies = $("#totalPolicies").val();
    // if (!totalPolicies || totalPolicies < 0) {
    //     Swal.fire('Required Field', 'Please enter a valid number of policies', 'warning');
    //     return false;
    // }

    // // Check if at least one PPA is added when policies exist
    // if (totalPolicies > 0 && rowCount === 0) {
    //     Swal.fire('Required Field', 'Please add at least one PPA detail', 'warning');
    //     return false;
    // }

    return true;
}

function confirmSubmission() {
    // First validate the form
    if (!validateForm()) {
        return;
    }

    // Then validate file upload
    if (!validateFileUpload()) {
        return;
    }

    Swal.fire({
        title: "Are you sure?",
        text: "Once submitted, you will not be able to change the data!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3e8e41",
        cancelButtonColor: "#d33",
        confirmButtonText: "Yes, submit it!",
        cancelButtonText: "No, cancel!"
    }).then((result) => {
        if (result.isConfirmed) {
            submitForm();
        }
    });
}

function submitForm() {
    // Show loading state
    Swal.fire({
        title: 'Submitting...',
        html: 'Please wait while we process your submission',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    var formData = new FormData(document.getElementById("pwdAccommodationPolicyForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_10/save_10.8.10.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            try {
                // Parse response if it's a string
                const result = typeof response === 'string' ? JSON.parse(response) : response;

                if (result.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: result.message || 'Data has been successfully saved!',
                        icon: 'success',
                        allowOutsideClick: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Clear form and redirect
                            $("form")[0].reset();
                            $("#ppaTable tbody").empty();
                            $("#totalPPAs").val("0");
                            rowCount = 0;
                            document.getElementById("fileList1").innerHTML = "";
                            window.location.href = "../../../../../../pages/office/office-dashboard.php";
                        }
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: result.message || 'There was an issue saving your data.',
                        icon: 'error'
                    });
                }
            } catch (e) {
                console.error("Error processing response:", e);
                Swal.fire({
                    title: 'Error!',
                    text: 'An unexpected error occurred. Please try again.',
                    icon: 'error'
                });
            }
        },
        error: function(xhr, status, error) {
            console.error("AJAX Error:", {xhr, status, error});
            Swal.fire({
                title: 'Submission Error',
                html: `An error occurred while submitting your data. Please try again or contact support if the problem persists.<br><br>Error: ${error}`,
                icon: 'error'
            });
        }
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