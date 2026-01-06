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
        var title = $("#ppaTitle").val();
        var description = $("#ppaDescription").val();
        var totalCost = $("#totalCost").val();
        var fundSource = $("#fundSource").val();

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
        $("#totalPPAsImplemented").val(rowCount);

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
        $("#totalPPAsImplemented").val(rowCount);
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

    // Check if a file is selected before appending
    var fileInput = $("#evidence1")[0];
    if (fileInput.files.length > 0) {
        formData.append("evidence1", fileInput.files[0]);
    } else {
        console.log("No file selected. Proceeding without file.");
    }

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_3/save_3.2.7.php",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (response) {
            console.log("Response from server:", response);

            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset(); // Clear the form
                $("#ppaTable tbody").empty(); // Clear the table
                $("#totalPPAsImplemented").val("0"); // Reset total count display
                rowCount = 0; // Reset row count
                document.getElementById("fileList1").innerHTML = "";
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
                "There was an error submitting your data. Please try again later.",
                "error"
            );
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