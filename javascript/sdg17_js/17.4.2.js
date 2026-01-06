let rowCount = 0; // Initialize row count globally

// Function to update the no data message
function updateNoDataMessage() {
  if (rowCount === 0) {
    if (!$("#courseTable tbody .no-data").length) {
      $("#courseTable tbody").html('<tr class="no-data"><td colspan="6" class="text-center"><i>No course entries added yet. Click "Add Course Details" to get started.</i></td></tr>');
    }
  } else {
    $("#courseTable tbody .no-data").remove();
  }
}

$(document).ready(function () {
  $("#courseBtn").click(function () {
    // Capture data from modal inputs
    var course = $("#course").val();
    var type = $("#type").val();
    var decsrip = $("#description").val();
    var cost = $("#totalCost").val();
    var fund = $("#fundSource").val();

    // Validate inputs before proceeding
    if (course && type && decsrip && cost && fund ) {
      // Increment row count
      rowCount++;

      // Append new row to the table
      var newRow = `<tr>
                    <td>${course}<input type="hidden" name="course_title[]" value="${course}"></td>
                    <td>${type}<input type="hidden" name="type_course[]" value="${type}"></td>
                    <td>${decsrip}<input type="hidden" name="description[]" value="${decsrip}"></td>
                    <td>${cost}<input type="hidden" name="total_cost[]" value="${cost}"></td>
                    <td>${fund}<input type="hidden" name="fund_source[]" value="${fund}"></td>
                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                    </tr>`;

      $("#courseTabletbody").append(newRow);

      // Update total count display
      $("#totalSpecificCourses").val(rowCount);

      // Clear modal inputs
      $("#course").val("");
      $("#type").val("");
      $("#description").val("");
      $("#totalCost").val(""); // Clear the total citations input
      $("#fundSource").val("");

      // Close the modal
      $("#courseModal").modal("hide");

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
  $("#courseTable").on("click", ".remove-btn", function () {
    $(this).closest("tr").remove();
    rowCount--;
    $("#totalSpecificCourses").val(rowCount);

    updateNoDataMessage();
  });

  updateNoDataMessage();
});

function confirmSubmission() {
//   if (validateTable()) {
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
//   } else {
//     Swal.fire(
//       "No Data",
//       "Please add at least one Research before submitting.",
//       "warning"
//     );
//   }
}

// function validateTable() {
//   return $("#courseTable tbody tr").length > 0;
// }

function submitForm() {
  var formData = new FormData(document.getElementById("sustainabilityCoursesForm"));
  formData.append("total_count", rowCount);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_17/save_17.4.2.php",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      if (response.status === "success") {
        // Check for 'success' status
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset(); // Clear the form
        $("#courseTable tbody").empty(); // Clear the table
        $("#totalSpecificCourses").val("0"); // Reset total count display
        rowCount = 0; // Reset row count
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