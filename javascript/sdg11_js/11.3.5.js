document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
    const fileList2 = document.getElementById('fileList2');
                // Initialize the file list as hidden with no margin
    if (fileList && fileList2) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
        
        fileList2.style.display = 'none';
        fileList2.style.marginTop = '0';
    }
});

function confirmSubmission() {
  if (!validateFileUpload('evidence1') || !validateFileUpload('evidence2')) {
    // File validation errors are handled within `validateFileUpload`.
    return; // Stop execution if file validation fails
  } 
  else {
    // If file validation passes, confirm submission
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

function validateFileUpload(fileInputId) {
  var fileInput = $("#" + fileInputId)[0]; // Get the file input element
  if (fileInput.files.length === 0) {
    return true;
  }

  var allowedTypes = [
    "application/pdf",
    "application/vnd.ms-excel",
    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
  ];

  for (var i = 0; i < fileInput.files.length; i++) {
    var file = fileInput.files[i];
    var fileType = file.type;
    var fileSize = file.size;

    // Check file type
    if (!allowedTypes.includes(fileType)) {
      Swal.fire(
        "Invalid File Type",
        "Please upload a valid file format (PDF or Excel).",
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
  }

  // If no errors, return true
  return true;
}

function submitForm() {
  // Validate year selection
  const yearSelect = document.querySelector('select[name="year"]');
  if (!yearSelect.value) {
    Swal.fire("Validation Error", "Please select a year before submitting.", "warning");
    return;
  }

  var formData = new FormData($("#performancesDonationsForm")[0]);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_11/save_11.3.5.php", // Update URL as needed
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",
    success: function (response) {
      console.log("Response from server:", response);

      if (response.success) {
        const message = response.message || "Data submitted successfully!";
        Swal.fire("Success!", message, "success");
        $("#performancesDonationsForm")[0].reset(); // Clear the form
        document.getElementById("fileList1").innerHTML = "";
        document.getElementById("fileList2").innerHTML = "";
        setTimeout(function () {
          window.location.href =
            "../../../../../../pages/office/office-dashboard.php";
        }, 1500); // 1500 milliseconds = 1.5 seconds
      } else {
        const errorMessage = response.message || "An unknown error occurred";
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

      Swal.fire("Error!", errorMessage, "error");
    },
  });
}

// Attach the confirmSubmission function to the form's submit event
$(document).ready(function () {
  $("#performancesDonationsForm").on("submit", function (e) {
    e.preventDefault(); // Prevent the default form submission
    confirmSubmission(); // Call the confirmSubmission function
  });
});