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
  var formData = new FormData(
    document.getElementById("childcareFacilityUsageStaffFacultyForm")
  );

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_5/save_5.6.7.php",
    data: formData,
    processData: false, // Important: Prevent jQuery from processing the data
    contentType: false, // Important: Prevent jQuery from overriding content type
    dataType: "json", // Ensure response is interpreted as JSON
    success: function (response) {

      try {
        const result =
          typeof response === "string" ? JSON.parse(response) : response;

        if (result.success) {
          Swal.fire("Success!", result.message, "success");
          $("form")[0].reset(); // Clear the form
          $("#ppaTable tbody").empty(); // Clear the table
          setTimeout(function () {
            window.location.href =
              "../../../../../../pages/office/office-dashboard.php";
          }, 1500);
        } else {
          Swal.fire("Error!", result.message, "error");
        }
      } catch (e) {
        console.error("JSON parse error:", e);
        console.error("Raw response:", response);
        Swal.fire(
          "Error!",
          "Unexpected server response. Please try again later.",
          "error"
        );
      }
    },
    error: function (xhr, status, error) {
      console.error("AJAX error:", error);
      console.error("Response text:", xhr.responseText);
      Swal.fire(
        "Error!",
        "There was an error submitting your data: " + error,
        "error"
      );
    },
  });
}
