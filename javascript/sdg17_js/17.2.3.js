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
      $("#totalCollaboration").val(rowCount);

      // Clear modal inputs
      $("#ppaTitle").val("");
      $("#ppaDescription").val("");
      $("#totalCost").val("");
      $("#fundSource").val(""); // Clear the fund source input

      // Close the modal
      $("#sdgDataModal").modal("hide");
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
    $("#totalCollaboration").val(rowCount);
    updateNoDataMessage(); // Update the no data message after removing a row
  });
});

// Function to update the no data message
function updateNoDataMessage() {
  var tbody = $("#ppaTable tbody");
  if (tbody.children("tr").length === 0) {
    tbody.html('<tr id="noData"><td colspan="5" class="text-center"><i>No ppa entries added yet. Click "Add PPA Details" to get started.<i></td></tr>');
  } else {
    tbody.find("#noData").remove();
  }
}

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
  var formData = new FormData(document.getElementById("sdgDataCollaborationForm"));
  formData.append("total_count", rowCount);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_17/save_17.2.3.php",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      console.log("Response:", response); // Log the response for debugging
      if (response.status === "success") {
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset(); // Clear the form
        $("#ppaTable tbody").empty(); // Clear the table
        $("#totalCollaboration").val("0"); // Reset total count display
        rowCount = 0; // Reset row count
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

      // Log the responseText to see what is being returned
      console.log("Response Text:", xhr.responseText);

      Swal.fire(
        "Error!",
        "There was an error submitting your data: " + error,
        "error"
      );
    },
  });
}