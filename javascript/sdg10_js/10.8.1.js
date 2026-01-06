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
  updateNoDataMessage();

  $("#addBtn").click(function () {
    var title = $("#ppaTitle").val();
    var description = $("#ppaDescrip").val();
    var totalCost = $("#totalCost").val();
    var fundSource = $("#fundSource").val();

    rowCount++;

    var newRow = `<tr>
                  <td>${title}<input type="hidden" name="ppa_title[]" value="${title}"></td>
                  <td>${description}<input type="hidden" name="ppa_description[]" value="${description}"></td>
                  <td>${totalCost}<input type="hidden" name="total_cost[]" value="${totalCost}"></td>
                  <td>${fundSource}<input type="hidden" name="fund_source[]" value="${fundSource}"></td>
                  <td><button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button></td>
                </tr>`;

    $("#ppaTable tbody").append(newRow);
    $("#totalPPAs").val(rowCount);
    $("#ppaTitle, #ppaDescrip, #totalCost, #fundSource").val("");
    $("#admissionModal").modal("hide");
    updateNoDataMessage();
  });

  $("#ppaTable").on("click", ".remove-btn", function () {
    $(this).closest("tr").remove();
    rowCount--;
    $("#totalPPAs").val(rowCount);
    updateNoDataMessage();
  });
});

function updateNoDataMessage() {
  var tbody = $("#ppaTable tbody");
  if (tbody.children("tr").length === 0) {
    tbody.html('<tr id="noData"><td colspan="5" class="text-center"><i>No data available. Click "Add PPA Details" to get started.<i></td></tr>');
  } else {
    tbody.find("#noData").remove();
  }
}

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
  var fileInput = $("#evidence1")[0];
  if (fileInput.files.length === 0) {
    return true;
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
    Swal.fire("Invalid File Type", "Please upload a PDF or Excel file.", "warning");
    return false;
  }

  if (fileSize > 40 * 1024 * 1024) {
    Swal.fire("File Too Large", "Please upload a file smaller than 40MB.", "warning");
    return false;
  }

  return true;
}

function submitForm() {
  var formData = new FormData(document.getElementById("admissionPolicyForm"));
  formData.append("total_count", rowCount);

  var fileInput = $("#evidence1")[0];
  if (fileInput.files.length > 0) {
    formData.append("evidence1", fileInput.files[0]);
  }

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_10/save_10.8.1.php",
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",
    success: function (response) {
      console.log("Response from server:", response);

      if (response.success) {
        Swal.fire("Success!", response.message, "success");
        $("form")[0].reset();
        $("#ppaTable tbody").empty();
        $("#totalPPAs").val("0");
        rowCount = 0;
        updateNoDataMessage();
        setTimeout(() => {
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