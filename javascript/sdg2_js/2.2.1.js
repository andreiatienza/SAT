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
      // Call the submitForm function to submit the form
      submitForm()
    }
  })
}

// The validateForm function is no longer needed, so we can remove it

function submitForm() {
  var formData = new FormData($("form")[0])

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_2/save_2.2.1.php",
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",
    success: (response) => {
      console.log("Response from server:", response)

      if (response.success) {
        Swal.fire("Success!", response.message, "success")
        $("form")[0].reset() // Clear the form
        setTimeout(() => {
          window.location.href = "../../../../../../pages/office/office-dashboard.php"
        }, 1500) // 1500 milliseconds = 1.5 seconds
      } else {
        Swal.fire("Error!", response.message || "An unknown error occurred", "error")
      }
    },
    error: (xhr, status, error) => {
      console.error("AJAX Error:", {
        xhr: xhr,
        status: status,
        error: error,
        responseText: xhr.responseText,
      })

      Swal.fire("Error!", "There was an error submitting your data. Please try again later.", "error")
    },
  })
}

// Add this to ensure the button is clickable
$(document).ready(() => {
  $(".submit-btn").click(() => {
    confirmSubmission()
  })
})
