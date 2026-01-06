document.addEventListener("DOMContentLoaded", function () {
    const fileList = document.getElementById("fileList1");

    // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = "none";
        fileList.style.marginTop = "0";
    }

    // Attach event listener to file input
    document.getElementById("evidence1").addEventListener("change", function () {
        displayFileNames("evidence1", "fileList1");
    });

    // Attach event listener to submit button
    document.querySelector(".submit-btn").addEventListener("click", confirmSubmission);
});

function confirmSubmission() {
    if (!validateFileUpload()) {
        return;
    }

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
    var fileInput = document.getElementById("evidence1");

    if (!fileInput) {
        console.error("File input #evidence1 not found! Check if it exists in the HTML.");
        return false;
    }

    if (fileInput.files.length === 0) {
        return true; // No file upload is allowed, return true
    }

    var file = fileInput.files[0];
    var fileType = file.type;
    var fileSize = file.size;

    var allowedTypes = [
        "application/pdf",
        "application/vnd.ms-excel",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
    ];

    if (!allowedTypes.includes(fileType)) {
        Swal.fire("Invalid File Type", "Please upload a valid file format (PDF or Excel).", "warning");
        return false;
    }

    if (fileSize > 40 * 1024 * 1024) {
        Swal.fire("File Too Large", "Please upload a file smaller than 40MB.", "warning");
        return false;
    }

    return true;
}

function submitForm() {
    var form = document.getElementById("spinOffDataForm");
    
    if (!form) {
        console.error("Form not found! Check if #spinOffDataForm exists.");
        return;
    }

    var formData = new FormData(form);

    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_9/save_9.2.1.php",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (response) {
            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                form.reset();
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
            console.log("Response text:", xhr.responseText);
            Swal.fire(
                "Error!",
                "There was an error submitting your data. Please try again later.",
                "error"
            );
        },
    });
}

function displayFileNames(inputId, listId) {
    var input = document.getElementById(inputId);
    var fileList = document.getElementById(listId);

    if (!input || !fileList) {
        console.error(`Element not found: #${inputId} or #${listId}`);
        return;
    }

    fileList.innerHTML = "";
    if (input.files.length > 0) {
        fileList.style.display = "block";
        for (var i = 0; i < input.files.length; i++) {
            var listItem = document.createElement("li");
            listItem.textContent = input.files[i].name;
            fileList.appendChild(listItem);
        }
    } else {
        fileList.style.display = "none";
    }
}
