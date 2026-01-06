document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

function confirmSubmission() {
  if (!validateForm()) {
    Swal.fire(
      "Incomplete Data",
      "Please fill in all required fields before submitting.",
      "warning"
    );
  } else {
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

function validateForm() {
  let isValid = true;
  $("form input, form select, form textarea").each(function () {
    if ($(this).prop("required") && $(this).val().trim() === "") {
      isValid = false;
      $(this).addClass("error");
    } else {
      $(this).removeClass("error");
    }
  });
  return isValid;
}

function submitForm() {
  var formData = new FormData($("form")[0]);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_5/save_5.5.1.php",
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",
    success: function (response) {
      console.log("Response from server:", response);

      if (response.success) {
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset();
        document.getElementById("fileList1").innerHTML = "";
        setTimeout(function () {
          window.location.href =
            "../../../../../../pages/office/office-dashboard.php";
        }, 1500);
      } else {
        Swal.fire(
          "Error!",
          response.message || "An unknown error occurred",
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
        "There was an error submitting your data. Please try again later.",
        "error"
      );
    },
  });
}
