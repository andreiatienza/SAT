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
                        submitForm(); // Submit the form regardless of file upload
                    }
                });
            } else {
                Swal.fire(
                    "Incomplete Data",
                    "Please fill in all required fields before submitting.",
                    "warning"
                );
            }
        }
        
        function validateForm() {
            let isValid = true;
        
            // Validate required input fields
            $("form input").each(function () {
                if ($(this).prop("required") && $(this).val() === "") {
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
                url: "../../../../../../process/save/sdg_16/save_16.2.2.php",
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function (response) {
                    console.log("Response from server:", response);
        
                    if (response.success) {
                        Swal.fire({
                            title: "Success!",
                            text: response.message,
                            icon: "success"
                        });
                        $("form")[0].reset(); // Clear the form
                        document.getElementById("fileList1").innerHTML = "";
                        setTimeout(function () {
                            window.location.href =
                                "../../../../../../pages/office/office-dashboard.php";
                        }, 1500); // 1500 milliseconds = 1.5 seconds
                    } else {
                        Swal.fire({
                            title: "Error!",
                            text: response.message || "An unknown error occurred",
                            icon: "error"
                        });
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