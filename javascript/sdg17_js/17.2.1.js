let rowCount = 0; // Initialize row count globally

// Function to update the no data message
function updateNoDataMessage() {
  if (rowCount === 0) {
    if (!$("#policyTable tbody .no-data").length) {
      $("#policyTable tbody").html('<tr class="no-data"><td colspan="5" class="text-center"><i>No policy entries added yet. Click "Add Policy Details" to get started.</i></td></tr>');
    }
  } else {
    $("#policyTable tbody .no-data").remove();
  }
}

$(document).ready(function () {
  $("#addBtn").click(function () {
    // Capture data from modal inputs
    var title = $("#policyTitle").val();
    var decs = $("#policyDescrip").val();
    var tolCost = $("#totalCost").val();
    var fundSrc = $("#fundSource").val();

    // Increment row count
    rowCount++;

    // Append new row to the table
    var newRow = `<tr>
                  <td>${title}<input type="hidden" name="policy_title[]" value="${title}"></td>
                  <td>${decs}<input type="hidden" name="description[]" value="${decs}"></td>
                  <td>${tolCost}<input type="hidden" name="total_cost[]" value="${tolCost}"></td>
                  <td>${fundSrc}<input type="hidden" name="fund_source[]" value="${fundSrc}"></td>
                  <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                  </tr>`;

    $("#policyTable tbody").append(newRow);

    // Update total count display
    $("#totalInvolvement").val(rowCount);

    // Clear modal inputs
    $("#policyTitle").val("");
    $("#policyDescrip").val("");
    $("#totalCost").val("");
    $("#fundSource").val("");

    // Close the modal
    $("#involvementModal").modal("hide");

    // Update message
    updateNoDataMessage();
  });

  // Remove row functionality
  $("#policyTable").on("click", ".remove-btn", function () {
    $(this).closest("tr").remove();
    rowCount--;
    $("#totalInvolvement").val(rowCount);
    updateNoDataMessage();
  });

  updateNoDataMessage();
});

// Confirm submission function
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

// Submit form function
function submitForm() {
  var formData = new FormData(document.getElementById("sdgPolicyForm"));
  formData.append("total_count", rowCount);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_17/save_17.2.1.php",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      console.log(response); // Log the response to check its structure
      if (response.status === "success") {
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset(); // Clear the form
        $("#policyTable tbody").empty(); // Clear the table
        rowCount = 0; // Reset row count
        $("#totalInvolvement").val("0"); // Reset total count display
        updateNoDataMessage(); // Ensure message persists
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