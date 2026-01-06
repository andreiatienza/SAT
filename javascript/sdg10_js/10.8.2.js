document.addEventListener('DOMContentLoaded', function() {
    const fileList1 = document.getElementById('fileList1');
    const fileList2 = document.getElementById('fileList2');
                // Initialize the file list as hidden with no margin
    if (fileList1 && fileList2) {
        fileList1.style.display = 'none';
        fileList1.style.marginTop = '0';
        
        fileList2.style.display = 'none';
        fileList2.style.marginTop = '0';
    }
});

// Function to confirm submission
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
}

// Function to validate file uploads
function validateFileUpload() {
  // Validate student applicants evidence
  const fileInput1 = document.getElementById("evidence1");
  const fileInput2 = document.getElementById("evidence2");

  // Validate the first file input
  if (fileInput1.files.length > 0) {
    for (let i = 0; i < fileInput1.files.length; i++) {
      const file = fileInput1.files[i];
      const fileType = file.type;
      const fileSize = file.size;

      // Check file type (allow PDF and Excel)
      const allowedTypes = [
        "application/pdf",
        "application/vnd.ms-excel",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
      ];

      if (!allowedTypes.includes(fileType)) {
        Swal.fire(
          "Invalid File Type",
          "Please upload a PDF or Excel file for Student applicants.",
          "warning"
        );
        return false;
      }

      // Check file size (limit to 40MB)
      if (fileSize > 40 * 1024 * 1024) {
        Swal.fire(
          "File Too Large",
          "Please upload a file smaller than 40MB for Student applicants.",
          "warning"
        );
        return false;
      }
    }
  }

  // Validate the second file input
  if (fileInput2.files.length > 0) {
    for (let i = 0; i < fileInput2.files.length; i++) {
      const file = fileInput2.files[i];
      const fileType = file.type;
      const fileSize = file.size;

      // Check file type (allow PDF and Excel)
      const allowedTypes = [
        "application/pdf",
        "application/vnd.ms-excel",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
      ];

      if (!allowedTypes.includes(fileType)) {
        Swal.fire(
          "Invalid File Type",
          "Please upload a PDF or Excel file for Job applicants.",
          "warning"
        );
        return false;
      }

      // Check file size (limit to 40MB)
      if (fileSize > 40 * 1024 * 1024) {
        Swal.fire(
          "File Too Large",
          "Please upload a file smaller than 40MB for Job applicants.",
          "warning"
        );
        return false;
      }
    }
  }

  return true;
}

// Function to submit the form
function submitForm() {
  var formData = new FormData(document.getElementById("accessUniversityForm"));
  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_10/save_10.8.2.php",
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      console.log("Response from server:", response); // Log the entire response

      try {
        // Try to parse the response if it's a string
        if (typeof response === "string") {
          response = JSON.parse(response);
        }

        // Check if the response is now an object
        if (typeof response === "object") {
          // Use the response directly
          if (response.success) {
            Swal.fire("Success!", response.message, "success");

            // Clear the form
            document.getElementById("accessUniversityForm").reset();
            document.getElementById("fileList1").innerHTML = "";
            document.getElementById("fileList2").innerHTML = "";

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
      } catch (e) {
        console.error("Error parsing response:", e);
        Swal.fire(
          "Error!",
          "There was an error processing the server response.",
          "error"
        );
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