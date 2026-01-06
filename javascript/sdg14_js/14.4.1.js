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
    updateNoDataMessage(); // Initial call to set the no data message

    $("#addBtn").click(function () {
        var title = $("#ppaTitle").val();
        var decs = $("#ppaDescription").val();
        var tolCost = $("#totalCost").val();
        var fundSrc = $("#fundSource").val();

        console.log("Captured Data:", { title, decs, tolCost, fundSrc });

        if (title && decs && tolCost && fundSrc) {
            rowCount++;
            console.log("Row Count Incremented:", rowCount);

            var newRow = `<tr>
                                <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                <td>${decs}<input type="hidden" name="ppa_description[]" value="${decs}"></td>
                                <td>${tolCost}<input type="hidden" name="total_cost[]" value="${tolCost}"></td>
                                <td>${fundSrc}<input type="hidden" name="fund_source[]" value="${fundSrc}"></td>
                                <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                            </tr>`;

            $("#ppaTable tbody").append(newRow);
            console.log("New Row Added:", newRow);

            $("#totalPPAs").val(rowCount);
            console.log("Total PPAs Updated:", rowCount);

            $("#ppaTitle").val("");
            $("#ppaDescription").val("");
            $("#totalCost").val("");
            $("#fundSource").val("");

            $("#ppamodal").modal("hide");
            updateNoDataMessage();
        } else {
            console.warn("Incomplete Data: Some fields are empty.");
            Swal.fire("Incomplete Data", "Please fill in all fields before adding.", "warning");
        }
    });

    $("#ppaTable").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        rowCount--;
        console.log("Row Removed. New Row Count:", rowCount);
        $("#totalPPAs").val(rowCount);
        updateNoDataMessage();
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
                console.log("Submission confirmed.");
                submitForm();
            }
        });
    }
}

function validateFileUpload() {
    var fileInput = $("#evidence1")[0];
    if (fileInput.files.length === 0) {
        return true; // No file selected, allow submission
    }

    var file = fileInput.files[0];
    var fileType = file.type;
    var fileSize = file.size;
    var allowedTypes = [
        "application/pdf",
        "application/vnd.ms-excel",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    ];

    if (!allowedTypes.includes(fileType)) {
        Swal.fire("Invalid File Type", "Please upload a PDF or Excel file.", "warning");
        return false;
    }

    if (fileSize > 40 * 1024 * 1024) {
        Swal.fire("File Too Large", "Please upload a file smaller than 40MB.", "warning");
        return false;
    }
    return true;
}

function submitForm() {
    var formData = new FormData(document.getElementById("waterQualityStandardsForm"));
    formData.append("total_count", rowCount);
    console.log("Form Data Prepared for Submission:", formData);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_14/save_14.4.1.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            console.log("Server Response:", response);
            
            try {
                if (typeof response === "string") {
                    response = JSON.parse(response);
                }

                if (response.success) {
                    Swal.fire("Success!", response.message || "Data has been successfully saved!", "success");
                    $("form")[0].reset();
                    $("#ppaTable tbody").empty();
                    $("#totalPPAs").val("0");
                    rowCount = 0;
                    document.getElementById("fileList1").innerHTML = "";
                    updateNoDataMessage();

                    setTimeout(function () {
                        window.location.href = "../../../../../../pages/office/office-dashboard.php";
                    }, 1500);
                } else {
                    Swal.fire("Error!", response.message || "There was an issue saving your data.", "error");
                }
            } catch (e) {
                console.error("Error processing the server response:", e, response);
                Swal.fire("Unexpected Error!", "An error occurred while processing the server response. Please try again.", "error");
            }
        },
        error: function (xhr, status, error) {
            console.error("AJAX Error:", { xhr: xhr, status: status, error: error, responseText: xhr.responseText });
            Swal.fire({
                title: "Submission Error",
                html: `<p>An error occurred while submitting your data:</p><p><strong>Status:</strong> ${status}</p><p><strong>Error:</strong> ${error}</p><p><strong>Response:</strong></p><pre>${xhr.responseText}</pre>`,
                icon: "error",
            });
        },
    });
}

function updateNoDataMessage() {
    var tbody = $("#ppaTable tbody");
    if (tbody.children("tr").length === 0) {
        tbody.html('<tr id="noData"><td colspan="5" class="text-center"><i>No PPA entries added yet. Click "Add PPA Details" to get started.<i></td></tr>');
    } else {
        tbody.find("#noData").remove();
    }
}