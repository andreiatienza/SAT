let rowCount = 0; // Initialize row count globally

document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
    // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

$(document).ready(function () {
    updateNoMessage(); // Initial call to set the no data message for all tables

    // Functionality for adding eligible graduates
    $("#addElidgeGrads").click(function () {
        var maleGraduates = $("#maleElidge").val();
        var femaleGraduates = $("#femaleElidge").val();
        var program = $("#elidgePrograms").val();

        rowCount++;

        var newRow = `<tr>
                      <td>${maleGraduates}<input type="hidden" name="male_graduates[]" value="${maleGraduates}"></td>
                      <td>${femaleGraduates}<input type="hidden" name="female_graduates[]" value="${femaleGraduates}"></td>
                      <td>${program}<input type="hidden" name="program[]" value="${program}"></td>
                      <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                      </tr>`;

        $("#elidgeTable tbody").append(newRow);
        $("#maleElidge").val("");
        $("#femaleElidge").val("");
        $("#elidgePrograms").val("");
        $("#gradEligModal").modal("hide");

        updateNoMessage(); // Update the no data message after adding a row
    });

    // Functionality for adding taking graduates
    $("#addTakingGrads").click(function () {
        var maleTaking = $("#maleTaking").val();
        var femaleTaking = $("#femaleTaking").val();
        var takedProgram = $("#takedPrograms").val();

        rowCount++;

        var newRow = `<tr>
                      <td>${maleTaking}<input type="hidden" name="male_taking[]" value="${maleTaking}"></td>
                      <td>${femaleTaking}<input type="hidden" name="female_taking[]" value="${femaleTaking}"></td>
                      <td>${takedProgram}<input type="hidden" name="taked_program[]" value="${takedProgram}"></td>
                      <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                      </tr>`;

        $("#takedTable tbody").append(newRow);
        $("#maleTaking").val("");
        $("#femaleTaking").val("");
        $("#takedPrograms").val("");
        $("#gradTakeModal").modal("hide");

        updateNoMessage(); // Update the no data message after adding a row
    });

    // Functionality for Graduates Acquiring Licenses
    $("#addAcqLicsenceGrads").click(function () {
        var maleAcq = $("#maleAcq").val();
        var femaleAcq = $("#femaleAcq").val();
        var acqProgram = $("#AcqPrograms").val();

        rowCount++;

        var newRow = `<tr>
                      <td>${maleAcq}<input type="hidden" name="male_acquiring[]" value="${maleAcq}"></td>
                      <td>${femaleAcq}<input type="hidden" name="female_acquiring[]" value="${femaleAcq}"></td>
                      <td>${acqProgram}<input type="hidden" name="acquiring_program[]" value="${acqProgram}"></td>
                      <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                      </tr>`;

        $("#failTable tbody").append(newRow);
        $("#maleAcq").val("");
        $("#femaleAcq").val("");
        $("#AcqPrograms").val("");
        $("#gradAcqLicenseModal").modal("hide");

        updateNoMessage(); // Update the no data message after adding a row
    });

    // Functionality for Graduates Failing Licensure Examination
    $("#addFailedGrads").click(function () {
        var maleFail = $("#maleFail").val();
        var femaleFail = $("#femaleFail").val();
        var gradFailProgram = $("#gradFailPorg").val();

        rowCount++;

        var newRow = `<tr>
                      <td>${maleFail}<input type="hidden" name="male_failing[]" value="${maleFail}"></td>
                      <td>${femaleFail}<input type="hidden" name="female_failing[]" value="${femaleFail}"></td>
                      <td>${gradFailProgram}<input type="hidden" name="failing_program[]" value="${gradFailProgram}"></td>
                      <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                      </tr>`;

        $("#AcqTable tbody").append(newRow);
        $("#maleFail").val("");
        $("#femaleFail").val("");
        $("#gradFailPorg").val("");
        $("#gradsFailLicenseModal").modal("hide");

        updateNoMessage(); // Update the no data message after adding a row
    });

    // Remove row functionality for other tables
    $("#elidgeTable, #takedTable, #failTable, #AcqTable").on("click", ".remove-btn", function () {
        $(this).closest("tr").remove();
        rowCount--;
        updateNoMessage(); // Update the no data message after removing a row
    });

    // Add a jQuery event handler for the submit button as an alternative to the onclick
    $(".submit-btn").on("click", function() {
        confirmSubmission();
    });
});

// Function to confirm form submission - placed in global scope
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
        }
    });
}

// Submit form function - placed in global scope
function submitForm() {
    var formData = new FormData(document.getElementById("licensureExamForm"));
    
    var fileInput = document.getElementById("evidence1");
    if (fileInput && fileInput.files && fileInput.files.length > 0) {
        formData.append("evidence_file", fileInput.files[0]);
    }
    
    $.ajax({
        type: "POST",
        url: "../../../../../../process/save/sdg_4/save_4.2.1.php",
        data: formData,
        processData: false,
        contentType: false,
        dataType: "json",
        success: function (response) {
            console.log("Response from server:", response);

            if (response.success) {
                Swal.fire("Success!", response.message, "success");
                $("form")[0].reset();
                $("#programTable tbody").empty();
                document.getElementById("fileList1").innerHTML = "";
                setTimeout(function () {
                    window.location.href = "../../../../../../pages/office/office-dashboard.php";
                }, 1500);
            } else {
                Swal.fire("Error!", response.message, "error");
            }
        },
        error: function (xhr, status, error) {
            console.error("AJAX Error:", {
                xhr: xhr,
                status: status,
                error: error,
                responseText: xhr.responseText,
            });

            Swal.fire("Error!", "There was an error submitting your data. Please try again later.", "error");
        },
    });
}

// Function to update the no data message for all tables
function updateNoMessage() {
    // Check eligible graduates table
    var elidgeTbody = $("#elidgeTable tbody");
    if (elidgeTbody.children("tr").length === 0) {
        elidgeTbody.html('<tr id="noData"><td colspan="4" class="text-center"><i>No Eligible Graduates added yet. Click "Add Eligible Graduates" to get started.</i></td></tr>');
    } else {
        elidgeTbody.find("#noData").remove();
    }

    // Check taking graduates table
    var takedTbody = $("#takedTable tbody");
    if (takedTbody.children("tr").length === 0) {
        takedTbody.html('<tr id="noData"><td colspan="4" class="text-center"><i>No Taking Graduates added yet. Click "Add Taking Graduates" to get started.</i></td></tr>');
    } else {
        takedTbody.find("#noData").remove();
    }

    // Check acquiring licenses table
    var failTbody = $("#failTable tbody");
    if (failTbody.children("tr").length === 0) {
        failTbody.html('<tr id="noData"><td colspan="4" class="text-center"><i>No Graduates Acquiring Licenses added yet. Click "Add Graduates Acquiring Licenses" to get started.</i></td></tr>');
    } else {
        failTbody.find("#noData").remove();
    }

    // Check failing graduates table
    var acqTbody = $("#AcqTable tbody");
    if (acqTbody.children("tr").length === 0) {
        acqTbody.html('<tr id="noData"><td colspan="4" class="text-center"><i>No Graduates Failing Licensure Examination added yet. Click "Add Graduates Failing Licensure Examination" to get started.</i></td></tr>');
    } else {
        acqTbody.find("#noData").remove();
    }
}