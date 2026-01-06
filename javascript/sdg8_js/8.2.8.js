document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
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
          submitForm();
        }
      });
    } 
  //   else {
  //     Swal.fire(
  //       "Incomplete Data",
  //       "Ensure table rows and a valid file are added before submission.",
  //       "warning"
  //     );
  //   }
  }
  
  function validateFileUpload() {
    var fileInput = $("#evidence1")[0];
    if (fileInput.files.length === 0) {
      return true; // No file uploaded, consider it valid (or adjust logic as needed)
    }
  
    var file = fileInput.files[0];
    var fileType = file.type;
    var fileSize = file.size;
  
    // Check file type (allow PDF and Excel)
    var allowedTypes = [
      "application/pdf",
      "application/vnd.ms-excel",
      "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    ];
    if (!allowedTypes.includes(fileType)) {
      Swal.fire(
        "Invalid File Type",
        "Please upload a PDF or Excel file.",
        "warning"
      );
      return false;
    }
  
    // Check file size (limit to 40MB)
    if (fileSize > 40 * 1024 * 1024) {
      Swal.fire(
        "File Too Large",
        "Please upload a file smaller than 40MB.",
        "warning"
      );
      return false;
    }
  
    return true;
  }
  
  function submitForm() {
    var formData = new FormData(document.getElementById("employeeCountForm"));
  
    $.ajax({
      type: "POST",
      url: "../../../../../../process/save/sdg_8/save_8.2.8.php",
      data: formData,
      processData: false,
      contentType: false,
      success: function (response) {
        console.log("Response from server:", response); // Log the entire response
  
        // Check if the response is already an object
        if (typeof response === "object") {
          // Use the response directly
          if (response.success) {
            Swal.fire("Success!", response.message, "success");
            $("form")[0].reset(); // Clear the form
            rowCount = 0; // Reset row count
            document.getElementById("fileList1").innerHTML = ""; // clear the file list below evidence
            // Add a timer before redirecting
            setTimeout(function () {
              window.location.href =
                "../../../../../../pages/office/office-dashboard.php";
            }, 1500); // 1500 milliseconds = 1.5 seconds
          } else {
            Swal.fire("Error!", response.message, "error");
          }
        } else {
          // If response is not an object, handle it as an error
          console.error("Unexpected response format:", response);
          Swal.fire(
            "Error!",
            "Unexpected response format. Please try again later.",
            "error"
          );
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