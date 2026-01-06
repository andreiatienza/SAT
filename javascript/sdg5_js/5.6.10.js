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
      customClass: {
        confirmButton: "my-custom-confirm", // Custom class for the confirm button
        cancelButton: "my-custom-cancel", // Optional: Custom class for the cancel button
      },
    }).then((result) => {
      if (result.isConfirmed) {
        submitForm();
      }
      // No action needed for cancellation
    });
}


function submitForm() {
  var formData = $("form").serialize();

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_5/save_5.6.10.php",
    data: formData,
    success: function (response) {
      Swal.fire("Success!", "Data submitted successfully.", "success");
      $("form")[0].reset(); // Clear the form
      setTimeout(function () {
        window.location.href =
          "../../../../../../pages/office/office-dashboard.php";
      }, 1500); // 1.5 seconds
    },
    error: function (xhr, status, error) {
      Swal.fire(
        "Error!",
        "There was an error submitting your data: " + error,
        "error"
      );
    },
  });
}
