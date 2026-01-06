// Enhanced radio button fading effect
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize the file list as hidden with no margin
            const fileList = document.getElementById('fileList1');
            fileList.style.display = 'none';
            fileList.style.marginTop = '0';
            
            const radioButtons = document.querySelectorAll('input[name="sdg_education_commitment"]');
            
            radioButtons.forEach(radio => {
                radio.addEventListener('change', function() {
                    // Add a stronger fade effect
                    radioButtons.forEach(btn => {
                        const label = document.querySelector('label[for="' + btn.id + '"]');
                        if (btn.checked) {
                            label.style.opacity = '1';
                            label.style.transform = 'scale(1.05)';
                        } else {
                            label.style.opacity = '0.6';
                            label.style.transform = 'scale(1)';
                        }
                    });
                });
            });
        });

        function confirmSubmission() {
            // Allow submission even if the form is empty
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
            const formData = new FormData(document.getElementById("sdgEducationCommitmentForm"));

            $.ajax({
                type: "POST",
                url: "../../../../../../process/save/sdg_17/save_17.4.1.php",
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function (response) {
                    console.log("Response from server:", response);

                    if (response.success) {
                        Swal.fire("Success!", response.message, "success");
                        $("form")[0].reset(); // Clear the form
                        setTimeout(() => {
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