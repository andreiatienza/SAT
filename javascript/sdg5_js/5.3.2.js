document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

function confirmSubmission() {
            // Show confirmation dialog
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
                    submitForm(); // Call submitForm if confirmed
                }
            });
        }

        function validateFileUpload() {
            var fileInput = $("#evidence1")[0];
            // Removed the check for no file selected
            var file = fileInput.files[0];
            var fileType = file.type;
            var fileSize = file.size;

            var allowedTypes = [
                "application/pdf",
                "application/vnd.ms-excel",
                "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
            ];

            // Validate file type
            if (!allowedTypes.includes(fileType)) {
                Swal.fire("Invalid File Type", "Please upload a valid file format (PDF or Excel).", "warning");
                return false;
            }

            // Validate file size
            if (fileSize > 40 * 1024 * 1024) {
                Swal.fire("File Too Large", "Please upload a file smaller than 40MB.", "warning");
                return false;
            }

            return true; // Return true if all validations pass
        }

        function submitForm() {
    var formData = new FormData($("form")[0]);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_5/save_5.3.2.php",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (response) {
            if (response.status === 'success') {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset();
                document.getElementById("fileList1").innerHTML = "";
                setTimeout(function () {
                    window.location.href = "../../../../../../pages/office/office-dashboard.php";
                }, 1500);
            } else {
                Swal.fire("Error!", response.message || "An unknown error occurred", "error");
            }
        },
    error: function (xhr, status, error) {
        console.error("AJAX error:", status, error);
        console.log("Response text:", xhr.responseText); // Log the response text
        Swal.fire("Error!", "There was an error submitting your data. Please try again later.", "error");
    },
    });
}