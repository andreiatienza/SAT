let rowCount = 0; // Initialize row count globally

// Function to update the no data message
function updateNoDataMessage() {
  if (rowCount === 0) {
    if (!$("#sportsTable tbody .no-data").length) {
      $("#sportsTable tbody").html('<tr class="no-data"><td colspan="6" class="text-center"><i>No data available. Click "Add Sports Details" to get started.</i></td></tr>');
    }
  } else {
    $("#sportsTable tbody .no-data").remove();
  }
}

$(document).ready(function () {
  $("#addSportsButton").click(function () {
    // Capture data from modal inputs
    var facilityType = $("#facilityType").val();
    var comLvl = $("#communityLevel").val();
    var eventTitle = $("#eventTitle").val();
    var numWorkHrs = $("#numberOfHours").val();
    var paid = $("#isPaid").val();

    // Increment row count
    rowCount++;

    // Append new row to the table
    var newRow = `<tr>
                  <td>${facilityType}<input type="hidden" name="facility_type[]" value="${facilityType}"></td>
                  <td>${comLvl}<input type="hidden" name="community_level[]" value="${comLvl}"></td>
                  <td>${eventTitle}<input type="hidden" name="event_title[]" value="${eventTitle}"></td>
                  <td>${numWorkHrs}<input type="hidden" name="number_of_hours[]" value="${numWorkHrs}"></td>
                  <td>${paid}<input type="hidden" name="is_paid[]" value="${paid}"></td>
                  <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                  </tr>`;

    $("#sportsTable tbody").append(newRow);

    // Update total count display
    $("#totalApprovedRequests").val(rowCount);

    // Clear modal inputs
    $("#facilityType").val("");
    $("#communityLevel").val("");
    $("#eventTitle").val("");
    $("#fundSource").val("");
    $("#isPaid").val("");

    // Close the modal
    $("#sportsModal").modal("hide");

    // Update no data message
    updateNoDataMessage();
  });

  // Remove row functionality
  $("#sportsTable").on("click", ".remove-btn", function () {
    $(this).closest("tr").remove();
    rowCount--;
    $("#totalApprovedRequests").val(rowCount);
    updateNoDataMessage(); // Update message when a row is removed
  });

  // Initial check to display no data message
  updateNoDataMessage();
});

// Confirmation and submission logic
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
  var formData = new FormData(document.getElementById("sportsForm"));
  formData.append("total_approved_requests", rowCount);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_3/save_3.2.3.php",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      if (response.success) {
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset(); // Clear the form
        $("#sportsTable tbody").empty(); // Clear the table
        $("#totalApprovedRequests").val("0"); // Reset total count display
        rowCount = 0; // Reset row count
        updateNoDataMessage(); // Ensure message persists
        // Add a timer before redirecting
        setTimeout(function () {
          window.location.href =
            "../../../../../../pages/office/office-dashboard.php";
        }, 1500); // 1.5 seconds
      } else {
        Swal.fire("Error!", response.message, "error");
      }
    },
    error: function (xhr, status, error) {
      console.error("AJAX error:", status, error);
      console.log("Response text:", xhr.responseText);

      Swal.fire(
        "Error!",
        "There was an error submitting your data: " + error,
        "error"
      );
    },
  });
}
