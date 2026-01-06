function confirmSubmission() {
            if (validateForm()) {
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
            // $("form input").each(function () {
            //     if ($(this).prop("required") && $(this).val() === "") {
            //         isValid = false;
            //         $(this).addClass("error"); // Optional: Highlight invalid fields
            //     } else {
            //         $(this).removeClass("error");
            //     }
            // });
            return isValid;
        }

        function submitForm() {
            var formData = $("form").serialize();

            $.ajax({
                type: "POST",
                url: "../../../../../../process/save/sdg_6/save_6.3.1.php",
                data: formData,
                success: function (response) {
                    Swal.fire("Success!", "Your data has been submitted.", "success");
                    $("form")[0].reset(); // Clear the form
                    setTimeout(function () {
                        window.location.href =
                            "../../../../../../pages/office/office-dashboard.php";
                    }, 1500); // 1.5 seconds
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