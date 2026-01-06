document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

function confirmSubmission() {
            
            if (validateFileUpload()) {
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


        function validateFileUpload() {
            const fileInput = document.getElementById("evidence1");
            const allowedTypes = ["application/pdf", "application/vnd.ms-excel", "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"];
            let totalSize = 0;

            if (fileInput.files.length === 0) {
                return true;
            }

            for (let i = 0; i < fileInput.files.length; i++) {
                const file = fileInput.files[i];
                totalSize += file.size;

                if (!allowedTypes.includes(file.type)) {
                    Swal.fire("Invalid File Type", `File "${file.name}" is not a valid format.`, "warning");
                    return false;
                }
            }

            if (totalSize > 40 * 1024 * 1024) {
                Swal.fire("File Too Large", "The total file size must not exceed 40 MB.", "warning");
                return false;
            }

            return true;
        }

        function submitForm() {
            const formData = new FormData(document.getElementById("researchIncomeForm"));

            $.ajax({
                type: "POST",
                url: "../../../../../../process/save/sdg_9/save_9.3.1.php",
                data: formData,
                processData: false,
                contentType: false,
                dataType: "json",
                success: function (response) {
                    console.log("Response from server:", response);

                    if (response.success) {
                        Swal.fire("Success!", response.message, "success");
                        $("form")[0].reset();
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