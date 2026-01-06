let rowCount = 0; // Initialize row count globally

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message

    $("#addPPAButton").click(function () {
        var title = $("#ppaTitle").val();
        var decs = $("#ppaDescription").val();
        var tolCost = $("#totalCost").val();
        var fundSrc = $("#fundSource").val();

        if (title && decs && tolCost && fundSrc) {
            rowCount++;
            var newRow = `<tr>
                                        <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                                        <td>${decs}<input type="hidden" name="ppa_description[]" value="${decs}"></td>
                                        <td>${tolCost}<input type="hidden" name="total_cost[]" value="${tolCost}"></td>
                                        <td>${fundSrc}<input type="hidden" name="fund_source[]" value="${fundSrc}"></td>
                                        <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                                        </tr>`;

            $("#ppaTable tbody").append(newRow);

            $("#totalPPAsWomen").val(rowCount);

            $("#ppaTitle").val("");
            $("#ppaDescription").val("");
            $("#totalCost").val("");
            $("#fundSource").val("");
            $("#ppaModal").modal("hide");
            updateNoMessage(); // Update the no data message after adding a row
        } else {
            Swal.fire("Incomplete Data", "Please fill in all fields before adding.", "warning");
        }
    });

    $("#ppaTable").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        rowCount--;
        $("#totalPPAsWomen").val(rowCount);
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

    // This is the correct field name as expected by PHP
    formData.append("total_ppas_women", rowCount);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_5/save_5.3.4.php",
        data: formData,
        processData: false,
        contentType: false,
        success: function (response) {
            // Since PHP returns JSON, parse it if needed
            if (typeof response === "string") {
                response = JSON.parse(response);
            }

            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset();
                $("#ppaTable tbody").empty();
                $("#totalPPAsWomen").val("0");
                rowCount = 0;
                updateNoMessage(); // Update the no data message after submission
                setTimeout(function () {
                    window.location.href = "../../../../../../pages/office/office-dashboard.php";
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
                "There was an error submitting your data: " + xhr.responseText,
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