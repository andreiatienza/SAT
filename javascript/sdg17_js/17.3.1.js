document.addEventListener('DOMContentLoaded', function() {
    // Get DOM elements
    const yesRadio = document.getElementById('yes');
    const noRadio = document.getElementById('no');
    const checkboxes = document.querySelectorAll('#sdgChecklist input[type="checkbox"]');
    const fileList = document.getElementById('fileList1');
    
    // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
    
    // Initialize checkboxes as disabled by default
    if (!yesRadio.checked) {
        checkboxes.forEach(checkbox => {
            checkbox.disabled = true;
            checkbox.parentNode.style.opacity = '0.5';
        });
    }
    
    // Show checklist when "Yes" is selected
    yesRadio.addEventListener('click', () => {
        checkboxes.forEach(checkbox => {
            checkbox.disabled = false;
            checkbox.parentNode.style.opacity = '1';
        });
    });
    
    // Disable checkboxes and fade them when "No" is selected
    noRadio.addEventListener('click', () => {
        checkboxes.forEach(checkbox => {
            checkbox.checked = false;
            checkbox.disabled = true;
            checkbox.parentNode.style.opacity = '0.5';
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

function validateFileUpload() {
    // Remove file upload validation
    return true; // Always return true to allow submission
}

function submitForm() {
    const formData = new FormData(document.getElementById("sdgPublicationsForm"));

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_17/save_17.3.1.php",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (response) {
            console.log("Response from server:", response);

            if (response.status === "success") {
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