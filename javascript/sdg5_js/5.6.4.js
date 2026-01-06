document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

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
                    } else {
                    }
                });
        }

        function validateForm() {
            let isValid = true;

            // Validate file input
            const fileInput = $("#evidence1")[0];
            if (fileInput.files.length === 0) {
                isValid = true;
            } else {
                const file = fileInput.files[0];
                const allowedTypes = [
                    "application/pdf",
                    "application/vnd.ms-excel",
                    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
                ];
                const maxSize = 40 * 1024 * 1024; // 40MB

                if (!allowedTypes.includes(file.type)) {
                    isValid = false;
                    console.log("Invalid file type:", file.type); // Debugging statement
                    Swal.fire("Invalid File Type", "Please upload a PDF or Excel file.", "warning");
                } else if (file.size > maxSize) {
                    isValid = false;
                    console.log("File too large:", file.size); // Debugging statement
                    Swal.fire("File Too Large", "Please upload a file smaller than 40MB.", "warning");
                }
            }

            return isValid;
        }

        function submitForm() {
            var formData = new FormData(document.getElementById("leaveAvailmentForm"));

            $.ajax({
                type: "POST",
                url: "../../../../../../process/save/sdg_5/save_5.6.4.php",
                data: formData,
                processData: false, // Important: Prevent jQuery from processing the data
                contentType: false, // Important: Prevent jQuery from overriding content type
                success: function (response) {
                    if (response.success) {
                        Swal.fire("Success!", response.message, "success");
                        $("form")[0].reset();
                        document.getElementById("fileList1").innerHTML = "";
                        setTimeout(function () {
                            window.location.href =
                                "../../../../../../pages/office/office-dashboard.php";
                        }, 1500);
                    } else {
                        Swal.fire("Error!", response.message, "error");
                    }
                },
                error: function (xhr, status, error) {
                    console.error("AJAX error:", error);
                    Swal.fire(
                        "Error!",
                        "There was an error submitting your data: " + error,
                        "error"
                    );
                },
            });
        }