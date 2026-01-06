let rowCount = 0; // Initialize row count globally

// Function to update the no data message
function updateNoDataMessage() {
  if (rowCount === 0) {
    if (!$("#ppaTable tbody .no-data").length) {
      $("#ppaTable tbody").html('<tr class="no-data"><td colspan="5" class="text-center"><i>No ppa entries added yet. Click "Add PPA Details" to get started.</i></td></tr>');
    }
  } else {
    $("#ppaTable tbody .no-data").remove();
  }
}

$(document).ready(function () {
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
      $("#totalDialogue").val(rowCount);

      // Clear modal inputs
      $("#ppaTitle").val("");
      $("#ppaDescription").val("");
      $("#totalCost").val("");
      $("#fundSource").val(""); // Clear the total citations input

      // Close the modal
      $("#crossSectorModal").modal("hide");

      // Update message
      updateNoDataMessage();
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
    $("#totalDialogue").val(rowCount);
    updateNoDataMessage(); // Update message after removing a row
  });

  updateNoDataMessage(); // Initial call to set the message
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

function submitForm() {
  var formData = new FormData(document.getElementById("sdgDialogueForm"));
  formData.append("total_count", rowCount);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_17/save_17.2.2.php",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      if (response.status === "success") {
        // Check for 'success' status
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset(); // Clear the form
        $("#ppaTable tbody").empty(); // Clear the table
        $("#totalDialogue").val("0"); // Reset total count display
        rowCount = 0; // Reset row count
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