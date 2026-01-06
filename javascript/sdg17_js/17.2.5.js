let rowCount = 0; // Initialize row count globally

// Function to update the no data message
function updateNoDataMessage() {
  if (rowCount === 0) {
    if (!$("#collaborationTable tbody .no-data").length) {
      $("#collaborationTable tbody").html('<tr class="no-data"><td colspan="5" class="text-center"><i>No collaboration entries added yet. Click "Add Collaboration Details" to get started.</i></td></tr>');
    }
  } else {
    $("#collaborationTable tbody .no-data").remove();
  }
}

$(document).ready(function () {
  $("#collabBtn").click(function () {
    // Capture data from modal inputs
    var course = $("#ppaTitle").val();
    var decsrip = $("#description").val();
    var cost = $("#totalCost").val();
    var fund = $("#fundSource").val();

    // Validate inputs before proceeding
    if (course && decsrip && cost && fund) {
      // Increment row count
      rowCount++;

      // Append new row to the table
      var newRow = `<tr>
                    <td>${course}<input type="hidden" name="ppa_title[]" value="${course}"></td>
                    <td>${decsrip}<input type="hidden" name="description[]" value="${decsrip}"></td>
                    <td>${cost}<input type="hidden" name="total_cost[]" value="${cost}"></td>
                    <td>${fund}<input type="hidden" name="fund_source[]" value="${fund}"></td>
                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                    </tr>`;

      $("#collaborationTable tbody").append(newRow);

      // Clear modal inputs
      $("#ppaTitle").val("");
      $("#description").val("");
      $("#totalCost").val(""); // Clear the total citations input
      $("#fundSource").val("");

      // Close the modal
      $("#collabModal").modal("hide");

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
  $("#collaborationTable").on("click", ".remove-btn", function () {
    $(this).closest("tr").remove();
    rowCount--; // Decrement row count
    updateNoDataMessage(); // Update message after removal
  });

  // Initial call to update the no data message
  updateNoDataMessage();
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
  var formData = new FormData(document.getElementById("sdgProjectsForm"));
  formData.append("total_count", rowCount);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_17/save_17.2.5.php",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      if (response.status === "success") {
        // Check for 'success' status
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset(); // Clear the form
        $("#collaborationTable tbody").empty(); // Clear the table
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