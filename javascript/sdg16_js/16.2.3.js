let rowCount = 0; // Initialize row count globally

document.addEventListener('DOMContentLoaded', function() {
    // Get DOM elements
    const fileList = document.getElementById('fileList1');
    
    // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
    
});

$(document).ready(function () {
  // Check if the table is empty and display a message
  function checkTableEmpty() {
    if (rowCount === 0) {
      $('#ppaTable tbody').html('<tr><td colspan="5" class="text-center"><i>No PPA entries added yet. Click "Add PPA Details" to get started.</i></td></tr>');
    }
  }

  // Initial check on page load
  checkTableEmpty();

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
      $("#stakeholdersModal").modal("hide");

      // Remove the 'no entries' message if present
      $('#ppaTable tbody tr:contains("No PPA entries added yet.")').remove();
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

    // Check if the table is empty after removal
    checkTableEmpty();
  });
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
//   return $("#ppaTable tbody tr").length > 0;
// }

function submitForm() {
  // Validate year selection
  const yearSelect = document.querySelector('select[name="year"]');
  if (!yearSelect.value) {
    Swal.fire("Validation Error", "Please select a year before submitting.", "warning");
    return;
  }

  var formData = new FormData(document.getElementById("stakeholdersEngagementForm"));
  formData.append("total_count", rowCount);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_16/save_16.2.3.php",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      // Handle both response.status and response.success for robustness
      if (response.status === "success" || response.success) {
        const message = response.message || "Data submitted successfully!";
        Swal.fire("Success!", message, "success");
        $("form")[0].reset(); // Clear the form
        $("#ppaTable tbody").empty(); // Clear the table
        $("#totalPPAs").val("0"); // Reset total count display
        rowCount = 0; // Reset row count
        setTimeout(function () {
          window.location.href =
            "../../../../../../pages/office/office-dashboard.php";
        }, 1500);
      } else {
        const errorMessage = response.message || "An error occurred while submitting data.";
        Swal.fire("Error!", errorMessage, "error");
      }
    },
    error: function (xhr, status, error) {
      console.error("AJAX Error:", {
        xhr: xhr,
        status: status,
        error: error,
        responseText: xhr.responseText,
      });
      
      // Try to parse response for more specific error message
      let errorMessage = "There was an error submitting your data. Please try again later.";
      try {
        const response = JSON.parse(xhr.responseText);
        if (response.message) {
          errorMessage = response.message;
        }
      } catch (e) {
        // If parsing fails, use the raw response text if it's not HTML
        if (xhr.responseText && !xhr.responseText.includes('<html')) {
          errorMessage = xhr.responseText;
        }
      }
      
      Swal.fire(
        "Error!",
        errorMessage,
        "error"
      );
    },
  });
}
