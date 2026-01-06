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
  var formData = new FormData(document.getElementById("electricityConsumptionForm"));
  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_7/save_7.3.2.1.php",
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",
    success: function (response) {
      console.log("Response from server:", response);

      if (response.status === "success") {
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset(); // Clear the form
        $("#ppaTable tbody").empty(); // Clear the table
        $("#totalPPAs").val("0"); // Reset total count display
        setTimeout(function () {
          window.location.href =
            "../../../../../../pages/office/office-dashboard.php";
        }, 1500); // 1500 milliseconds = 1.5 seconds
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
        "There was an error submitting your data. Please try again later.",
        "error"
      );
    },
  });
}