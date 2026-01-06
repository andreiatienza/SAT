document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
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
  var formData = new FormData($("form")[0]);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_1/save_1.3.1.php", // Update URL as needed
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",
    success: function (response) {
      console.log("Response from server:", response);

      if (response.status === "success") {
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset(); // Clear the form
        document.getElementById("fileList1").innerHTML = "";
        setTimeout(function () {
          window.location.href =
            "../../../../../../pages/office/office-dashboard.php";
        }, 1500); // Redirect after 1.5 seconds
      } else {
        Swal.fire(
          "Error!",
          response.message || "An unknown error occurred",
          "error"
        );
      }
    },
    error: function (xhr, status, error) {
      console.error("AJAX error:", status, error);
      console.log("Response text:", xhr.responseText);

      Swal.fire(
        "Error!",
        "There was an error submitting your data. Please try again later.",
        "error"
      );
    },
  });
}
