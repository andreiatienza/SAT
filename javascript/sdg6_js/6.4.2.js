function confirmSubmission() {
            if (validateForm()) { // Call custom validation function
                Swal.fire({
                    title: "Are you sure?",
                    text: "Once submitted, you will not be able to change the data!",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#3e8e41",
                    cancelButtonColor: "#d33",
                    confirmButtonText: "Yes, submit it!",
                    cancelButtonText: "No, cancel!"
                }).then((result) => {
                    if (result.isConfirmed) {
                        submitForm();
                    }
                    // else {
                    //     Swal.fire("Cancelled", "Your data is safe :)", "error");
                    // }
                });
            } else {
                Swal.fire("Incomplete Data", "Please fill in all required fields before submitting.", "warning");
            }
        }

        function validateForm() {
            let isValid = true;
            return isValid;
        }

        function submitForm() {
            var formData = $("#treatedWastewaterForm").serialize(); // Fixed selector

            $.ajax({
                type: "POST",
                url: "../../../../../../process/save/sdg_6/save_6.4.2.php",
                data: formData,
                success: function (response) {
                    Swal.fire("Success!", "Your data has been submitted.", "success");
                    $("#treatedWastewaterForm")[0].reset(); // Clear the form
                    setTimeout(function () {
                        window.location.href =
                            "../../../../../../pages/office/office-dashboard.php";
                    }, 1500); // 1500 milliseconds = 1.5 seconds
                },
                error: function (xhr, status, error) {
                    Swal.fire("Error!", "There was an error submitting your data: " + error, "error");
                }
            });
        }