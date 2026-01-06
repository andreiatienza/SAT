document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList1');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

$(document).ready(function () {
  let rowCount = 0; // Initialize row count

  // Function to update the no data message
  function updateNoDataMessage() {
    if (rowCount === 0) {
      if (!$("#programTable tbody .no-data").length) {
        $("#programTable tbody").html('<tr class="no-data"><td colspan="4" class="text-center"><i>No Enrolle entries added yet. Click "Add Enrollee Details" to get started.</i></td></tr>');
      }
    } else {
      $("#programTable tbody .no-data").remove();
    }
  }

  $("#addProgramButton").click(function () {
    var programSel = $("#program").val();
    var enrolledMale = $("#maleEnrolles").val().trim();
    var enrolledFemale = $("#femaleEnrolles").val().trim();

    if (!programSel || programSel === "") {
      Swal.fire("Invalid Selection", "Please select a valid program.", "warning");
      return;
    }

    if (!enrolledMale || isNaN(enrolledMale) || parseInt(enrolledMale) < 0) {
      Swal.fire("Invalid Input", "Please enter a valid number of male enrollees.", "warning");
      return;
    }

    if (!enrolledFemale || isNaN(enrolledFemale) || parseInt(enrolledFemale) < 0) {
      Swal.fire("Invalid Input", "Please enter a valid number of female enrollees.", "warning");
      return;
    }

    rowCount++;

    var newRow = `<tr>
                    <td>${enrolledMale}<input type="hidden" name="enrolled_male[]" value="${enrolledMale}"></td>
                    <td>${enrolledFemale}<input type="hidden" name="enrolled_female[]" value="${enrolledFemale}"></td>
                    <td>${programSel}<input type="hidden" name="program_select[]" value="${programSel}"></td>
                    <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                  </tr>`;

    $("#programTable tbody").append(newRow);
    $("#maleEnrolles, #femaleEnrolles").val("");
    $("#program").val("");
    $("#programModal").modal("hide");
    updateNoDataMessage();
  });

  $("#programTable").on("click", ".remove-btn", function () {
    $(this).closest("tr").remove();
    rowCount--;
    updateNoDataMessage();
  });

  $(".submit-btn").on("click", function () {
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
  });

  function submitForm() {
    var formData = new FormData(document.getElementById("programForm"));
    var fileInput = document.getElementById("evidence1");

    if (fileInput && fileInput.files && fileInput.files.length > 0) {
      formData.append("evidence_file", fileInput.files[0]);
    }

    $.ajax({
      type: "POST",
      url: "../../../../../../process/save/sdg_5/save_5.3.1.php",
      data: formData,
      processData: false,
      contentType: false,
      dataType: "json",
      success: function (response) {
        console.log("Response from server:", response);

        if (response.status === "success") {
          Swal.fire("Success!", response.message, "success");
          $("form")[0].reset();
          $("#programTable tbody").empty();
          document.getElementById("fileList1").innerHTML = "";
          rowCount = 0;
          updateNoDataMessage();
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

  updateNoDataMessage();
});