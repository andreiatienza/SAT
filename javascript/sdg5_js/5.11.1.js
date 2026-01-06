let rowCount = 0; // Initialize row count globally

document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addPPAButton").click(function () {
        // Capture data from modal inputs
        var title = $("#titlePPA").val();
        var description = $("#shortDescription").val();
        var maleBen = $("#maleBeneficiary").val();
        var femaleBen = $("#femaleBeneficiary").val();
        var totalCost = $("#totalCost").val();
        var fundSource = $("#fundSource").val();

        // Validate inputs before proceeding
        if (
            title &&
            description &&
            maleBen &&
            femaleBen &&
            totalCost &&
            fundSource
        ) {
            // Increment row count
            rowCount++;

            // Append new row to the table
            var newRow = `<tr>
                                        <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                        <td>${description}<input type="hidden" name="ppa_description[]" value="${description}"></td>
                                        <td>${maleBen}<input type="hidden" name="male_beneficiary[]" value="${maleBen}"></td>
                                        <td>${femaleBen}<input type="hidden" name="female_beneficiary[]" value="${femaleBen}"></td>
                                        <td>${totalCost}<input type="hidden" name="total_cost[]" value="${totalCost}"></td>
                                        <td>${fundSource}<input type="hidden" name="fund_source[]" value="${fundSource}"></td>
                                        <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                        </tr>`;

            $("#ppaTable tbody").append(newRow);

            // Update total count display
            $("#totalPPAsIntegrated").val(rowCount);

            // Clear modal inputs
            $("#titlePPA").val("");
            $("#shortDescription").val("");
            $("#maleBeneficiary").val("");
            $("#femaleBeneficiary").val("");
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
        $("#totalPPAsIntegrated").val(rowCount);
        updateNoMessage(); // Update the no data message after removing a row
    });
});

function confirmSubmission() {
    if (validateFileUpload()) {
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
    } else {
        Swal.fire(
            "Incomplete Data",
            "Ensure table rows and a valid file are added before submission.",
            "warning"
        );
    }
}


function validateFileUpload() {
    var fileInput = $("#evidence1")[0];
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
            "Please upload a PDF or Excel file.",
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

    return true;
}

function submitForm() {
    var formData = new FormData(document.getElementById("extensionPpaForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_5/save_5.11.1.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            console.log("Response from server:", response); // Log the entire response

            // Check if the response is already an object
            if (typeof response === "object") {
                // Use the response directly
                if (response.success) {
                    Swal.fire("Success!", response.message, "success");
                    $("form")[0].reset(); // Clear the form
                    $("#ppaTable tbody").empty(); // Clear the table
                    $("#totalPPAsIntegrated").val("0"); // Reset total count display
                    rowCount = 0; // Reset row count
                    document.getElementById("fileList1").innerHTML = "";
                    updateNoMessage(); // Update the no data message after submission
                    // Add a timer before redirecting
                    setTimeout(function () {
                        window.location.href =
                            "../../../../../../pages/office/office-dashboard.php";
                    }, 1500); // 1500 milliseconds = 1.5 seconds
                } else {
                    Swal.fire("Error!", response.message, "error");
                }
            } else {
                // If response is not an object, handle it as an error
                console.error("Unexpected response format:", response);
                Swal.fire(
                    "Error!",
                    "Unexpected response format. Please try again later.",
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
        tbody.html('<tr id="noData"><td colspan="8" class="text-center"><i>No PPAs entries added yet. Click "Add PPA Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}