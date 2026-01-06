let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoDataMessage(); // Initial call to set the no data message

    $("#addBtn").click(function () {
        // Capture data from modal inputs
        var title = $("#ppaTitle").val();
        var decs = $("#ppaDescription").val();
        var tolCost = $("#totalCost").val();
        var fundSrc = $("#fundSource").val();

        // Validate inputs before proceeding
        if (title && decs && tolCost && fundSrc) {
            // Increment row count
            rowCount++;

            // Append new row to the table
            var newRow = `<tr>
                                <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                <td>${decs}<input type="hidden" name="description[]" value="${decs}"></td>
                                <td>${tolCost}<input type="hidden" name="total_cost[]" value="${tolCost}"></td>
                                <td>${fundSrc}<input type="hidden" name="fund_source[]" value="${fundSrc}"></td>
                                <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                            </tr>`;

            $("#ppaTable tbody").append(newRow);

            // Update total count display
            $("#totalPPAs").val(rowCount);

            // Clear modal inputs
            $("#ppaTitle").val("");
            $("#ppaDescription").val("");
            $("#totalCost").val("");
            $("#fundSource").val(""); // Clear the total citations input

            // Close the modal
            $("#foodModal").modal("hide");
            updateNoDataMessage(); // Update the no data message after adding a row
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
        $("#totalPPAs").val(rowCount);
        updateNoDataMessage(); // Update the no data message after removing a row
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
    // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

function confirmSubmission() {
    const isFormValid = validateForm();
    const isFileValid = validateFileUpload();

    if (isFormValid && isFileValid) {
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
    } else if (!isFormValid) {
        Swal.fire(
            "Incomplete Data",
            "Please fill in all required fields before submitting.",
            "warning"
        );
    }
    // The file upload validation will handle its own errors, so no need to add a generic message here.
}

function validateForm() {
    let isValid = true;

    // Validate required input fields
    $("form input").each(function () {
        if ($(this).prop("required") && $(this).val() === "") {
            isValid = false;
            $(this).addClass("error"); // Highlight invalid fields
        } else {
            $(this).removeClass("error");
        }
    });

    return isValid;
}

function validateFileUpload() {
    var fileInput = $("#evidence1")[0];
    if (fileInput.files.length === 0) {
        // Swal.fire("No File Selected", "Please select a file to upload.", "warning");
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
    var formData = new FormData(document.getElementById("sustainableFoodPoliciesForm"));
    formData.append("total_count", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_15/save_15.4.2.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            if (response.success) {
                // Check for 'success' status
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#ppaTable tbody").empty(); // Clear the table
                $("#totalPPAs").val("0"); // Reset total count display
                rowCount = 0; // Reset row count
                document.getElementById("fileList1").innerHTML = "";
                updateNoDataMessage(); // Update no data message after submission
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
function updateNoDataMessage() {
    var tbody = $("#ppaTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="5" class="text-center"><i>No PPA entries added yet. Click "Add PPA Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}