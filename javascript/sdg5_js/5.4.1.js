document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

function confirmSubmission() {
            const isFormValid = validateForm();
            // const isFileValid = validateFileUpload(); // Removed file validation

            if (isFormValid) {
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
            } else {
                Swal.fire(
                    "Incomplete Data",
                    "Please fill in all  fields before submitting.",
                    "warning"
                );
            }
            // The file upload validation has been removed, so no need to add a generic message here.
        }

        function validateForm() {
            let isValid = true;

            // Validate  input fields
            $("form input").each(function () {
                if ($(this).prop("") && $(this).val() === "") {
                    isValid = false;
                    $(this).addClass("error"); // Highlight invalid fields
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
                url: "../../../../../../process/save/sdg_5/save_5.4.1.php",
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function (response) {
                    console.log("Response from server:", response);

                    if (response.success) {
                        Swal.fire("Success!", response.message, "success");
                        $("form")[0].reset(); // Clear the form
                        document.getElementById("fileList1").innerHTML = "";
                        setTimeout(function () {
                            window.location.href =
                                "../../../../../../pages/office/office-dashboard.php";
                        }, 1500); // 1500 milliseconds = 1.5 seconds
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
         console.log("Status Code:", xhr.status); // Log the status code
         console.log("Response Headers:", xhr.getAllResponseHeaders()); // Log response headers
         Swal.fire(
             "Error!",
             "There was an error submitting your data. Please try again later.",
             "error"
         );
     },
            });
        }