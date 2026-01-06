// Initialize row counts globally
let aprServeVehicleCount = 0;
let fuelConsumptionCount = 0;
let privateVehicleCount = 0;

document.addEventListener('DOMContentLoaded', function() {
    const fileList = document.getElementById('fileList2');
                // Initialize the file list as hidden with no margin
    if (fileList) {
        fileList.style.display = 'none';
        fileList.style.marginTop = '0';
    }
});

$(document).ready(() => {
  // Add Approved and Served Vehicle Request
  $("#addAprServeVehicle").click(() => {
    // Capture data from modal inputs
    const vehicleDescription = $("#vehicleDescription").val();
    const vehicleCategory = $("#vehicleCategory").val();
    const januaryRequests = $("#januaryRequests").val() || "0";
    const februaryRequests = $("#februaryRequests").val() || "0";
    const marchRequests = $("#marchRequests").val() || "0";
    const aprilRequests = $("#aprilRequests").val() || "0";
    const mayRequests = $("#mayRequests").val() || "0";
    const juneRequests = $("#juneRequests").val() || "0";
    const julyRequests = $("#julyRequests").val() || "0";
    const augustRequests = $("#augustRequests").val() || "0";
    const septemberRequests = $("#septemberRequests").val() || "0";
    const octoberRequests = $("#octoberRequests").val() || "0";
    const novemberRequests = $("#novemberRequests").val() || "0";
    const decemberRequests = $("#decemberRequests").val() || "0";

    // Validate inputs before proceeding
    if (vehicleDescription && vehicleCategory) {
      // Increment row count
      aprServeVehicleCount++;
      updateTotalVehicles();

      // Append new row to the table
      const newRow = `<tr>
                <td>${vehicleDescription}
                    <input type="hidden" name="vehicle_description[]" value="${vehicleDescription}">
                    <input type="hidden" name="table_type[]" value="approved_served">
                </td>
                <td>${vehicleCategory}
                    <input type="hidden" name="vehicle_category[]" value="${vehicleCategory}">
                </td>
                <td>${januaryRequests}
                    <input type="hidden" name="january[]" value="${januaryRequests}">
                </td>
                <td>${februaryRequests}
                    <input type="hidden" name="february[]" value="${februaryRequests}">
                </td>
                <td>${marchRequests}
                    <input type="hidden" name="march[]" value="${marchRequests}">
                </td>
                <td>${aprilRequests}
                    <input type="hidden" name="april[]" value="${aprilRequests}">
                </td>
                <td>${mayRequests}
                    <input type="hidden" name="may[]" value="${mayRequests}">
                </td>
                <td>${juneRequests}
                    <input type="hidden" name="june[]" value="${juneRequests}">
                </td>
                <td>${julyRequests}
                    <input type="hidden" name="july[]" value="${julyRequests}">
                </td>
                <td>${augustRequests}
                    <input type="hidden" name="august[]" value="${augustRequests}">
                </td>
                <td>${septemberRequests}
                    <input type="hidden" name="september[]" value="${septemberRequests}">
                </td>
                <td>${octoberRequests}
                    <input type="hidden" name="october[]" value="${octoberRequests}">
                </td>
                <td>${novemberRequests}
                    <input type="hidden" name="november[]" value="${novemberRequests}">
                </td>
                <td>${decemberRequests}
                    <input type="hidden" name="december[]" value="${decemberRequests}">
                </td>
                <td>
                    <button type="button" class="btn btn-danger remove-btn"><i class="fa-solid fa-trash-can"></i> Remove</button>
                </td>
            </tr>`;

      $("#elidgeTable tbody").append(newRow);

      // Clear modal inputs
      $("#vehicleDescription").val("");
      $("#vehicleCategory").val("");
      $("#januaryRequests").val("");
      $("#februaryRequests").val("");
      $("#marchRequests").val("");
      $("#aprilRequests").val("");
      $("#mayRequests").val("");
      $("#juneRequests").val("");
      $("#julyRequests").val("");
      $("#augustRequests").val("");
      $("#septemberRequests").val("");
      $("#octoberRequests").val("");
      $("#novemberRequests").val("");
      $("#decemberRequests").val("");

      // Close the modal
      $("#apprServeModal").modal("hide");
      updateNoDataMessage(); // Update the no data message after adding a row
    } else {
      Swal.fire("Incomplete Data", "Please fill in at least the vehicle description and category.", "warning");
    }
  });

  // Add Fuel Consumption Vehicle
  $("#addFuelConsumption").click(() => {
    // Capture data from modal inputs
    const vehicleDescription = $("#fuelVehicleDescription").val();
    const vehicleCategory = $("#fuelVehicleCategory").val();
    const januaryFuel = $("#januaryFuel").val() || "0";
    const februaryFuel = $("#februaryFuel").val() || "0";
    const marchFuel = $("#marchFuel").val() || "0";
    const aprilFuel = $("#aprilFuel").val() || "0";
    const mayFuel = $("#mayFuel").val() || "0";
    const juneFuel = $("#juneFuel").val() || "0";
    const julyFuel = $("#julyFuel").val() || "0";
    const augustFuel = $("#augustFuel").val() || "0";
    const septemberFuel = $("#septemberFuel").val() || "0";
    const octoberFuel = $("#octoberFuel").val() || "0";
    const novemberFuel = $("#novemberFuel").val() || "0";
    const decemberFuel = $("#decemberFuel").val() || "0";

    // Validate inputs before proceeding
    if (vehicleDescription && vehicleCategory) {
      // Increment row count
      fuelConsumptionCount++;
      updateTotalVehicles();

      // Append new row to the table
      const newRow = `<tr>
                <td>${vehicleDescription}
                    <input type="hidden" name="fuel_vehicle_description[]" value="${vehicleDescription}">
                    <input type="hidden" name="fuel_table_type[]" value="fuel_consumption">
                </td>
                <td>${vehicleCategory}
                    <input type="hidden" name="fuel_vehicle_category[]" value="${vehicleCategory}">
                </td>
                <td>${januaryFuel}
                    <input type="hidden" name="fuel_january[]" value="${januaryFuel}">
                </td>
                <td>${februaryFuel}
                    <input type="hidden" name="fuel_february[]" value="${februaryFuel}">
                </td>
                <td>${marchFuel}
                    <input type="hidden" name="fuel_march[]" value="${marchFuel}">
                </td>
                <td>${aprilFuel}
                    <input type="hidden" name="fuel_april[]" value="${aprilFuel}">
                </td>
                <td>${mayFuel}
                    <input type="hidden" name="fuel_may[]" value="${mayFuel}">
                </td>
                <td>${juneFuel}
                    <input type="hidden" name="fuel_june[]" value="${juneFuel}">
                </td>
                <td>${julyFuel}
                    <input type="hidden" name="fuel_july[]" value="${julyFuel}">
                </td>
                <td>${augustFuel}
                    <input type="hidden" name="fuel_august[]" value="${augustFuel}">
                </td>
                <td>${septemberFuel}
                    <input type="hidden" name="fuel_september[]" value="${septemberFuel}">
                </td>
                <td>${octoberFuel}
                    <input type="hidden" name="fuel_october[]" value="${octoberFuel}">
                </td>
                <td>${novemberFuel}
                    <input type="hidden" name="fuel_november[]" value="${novemberFuel}">
                </td>
                <td>${decemberFuel}
                    <input type="hidden" name="fuel_december[]" value="${decemberFuel}">
                </td>
                <td>
                    <button type="button" class="btn btn-danger remove-fuel-btn"><i class="fa-solid fa-trash-can"></i> Remove</button>
                </td>
            </tr>`;

      $("#fuelTable tbody").append(newRow);

      // Clear modal inputs
      $("#fuelVehicleDescription").val("");
      $("#fuelVehicleCategory").val("");
      $("#januaryFuel").val("");
      $("#februaryFuel").val("");
      $("#marchFuel").val("");
      $("#aprilFuel").val("");
      $("#mayFuel").val("");
      $("#juneFuel").val("");
      $("#julyFuel").val("");
      $("#augustFuel").val("");
      $("#septemberFuel").val("");
      $("#octoberFuel").val("");
      $("#novemberFuel").val("");
      $("#decemberFuel").val("");

      // Close the modal
      $("#fuelConsuptionModal").modal("hide");
      updateNoDataMessage(); // Update the no data message after adding a row
    } else {
      Swal.fire("Incomplete Data", "Please fill in at least the vehicle description and category.", "warning");
    }
  });

  // Add Private Vehicle Entry
  $("#addPrivateCampus").click(() => {
    // Capture data from modal inputs
    const januaryPrivate = $("#januaryPrivate").val() || "0";
    const februaryPrivate = $("#februaryPrivate").val() || "0";
    const marchPrivate = $("#marchPrivate").val() || "0";
    const aprilPrivate = $("#aprilPrivate").val() || "0";
    const mayPrivate = $("#mayPrivate").val() || "0";
    const junePrivate = $("#junePrivate").val() || "0";
    const julyPrivate = $("#julyPrivate").val() || "0";
    const augustPrivate = $("#augustPrivate").val() || "0";
    const septemberPrivate = $("#septemberPrivate").val() || "0";
    const octoberPrivate = $("#octoberPrivate").val() || "0";
    const novemberPrivate = $("#novemberPrivate").val() || "0";
    const decemberPrivate = $("#decemberPrivate").val() || "0";

    // Validate that at least one month has data
    if (
      januaryPrivate ||
      februaryPrivate ||
      marchPrivate ||
      aprilPrivate ||
      mayPrivate ||
      junePrivate ||
      julyPrivate ||
      augustPrivate ||
      septemberPrivate ||
      octoberPrivate ||
      novemberPrivate ||
      decemberPrivate
    ) {
      // Only allow one row for private vehicles
      if (privateVehicleCount === 0) {
        privateVehicleCount++;

        // Append new row to the table
        const newRow = `<tr>
                    <td>${januaryPrivate}
                        <input type="hidden" name="private_january" value="${januaryPrivate}">
                    </td>
                    <td>${februaryPrivate}
                        <input type="hidden" name="private_february" value="${februaryPrivate}">
                    </td>
                    <td>${marchPrivate}
                        <input type="hidden" name="private_march" value="${marchPrivate}">
                    </td>
                    <td>${aprilPrivate}
                        <input type="hidden" name="private_april" value="${aprilPrivate}">
                    </td>
                    <td>${mayPrivate}
                        <input type="hidden" name="private_may" value="${mayPrivate}">
                    </td>
                    <td>${junePrivate}
                        <input type="hidden" name="private_june" value="${junePrivate}">
                    </td>
                    <td>${julyPrivate}
                        <input type="hidden" name="private_july" value="${julyPrivate}">
                    </td>
                    <td>${augustPrivate}
                        <input type="hidden" name="private_august" value="${augustPrivate}">
                    </td>
                    <td>${septemberPrivate}
                        <input type="hidden" name="private_september" value="${septemberPrivate}">
                    </td>
                    <td>${octoberPrivate}
                        <input type="hidden" name="private_october" value="${octoberPrivate}">
                    </td>
                    <td>${novemberPrivate}
                        <input type="hidden" name="private_november" value="${novemberPrivate}">
                    </td>
                    <td>${decemberPrivate}
                        <input type="hidden" name="private_december" value="${decemberPrivate}">
                    </td>
                    <td>
                        <button type="button" class="btn btn-danger remove-private-btn"><i class="fa-solid fa-trash-can"></i> Remove</button>
                    </td>
                </tr>`;

        $("#privateVehicleTable tbody").append(newRow);

        // Clear modal inputs
        $("#januaryPrivate").val("");
        $("#februaryPrivate").val("");
        $("#marchPrivate").val("");
        $("#aprilPrivate").val("");
        $("#mayPrivate").val("");
        $("#junePrivate").val("");
        $("#julyPrivate").val("");
        $("#augustPrivate").val("");
        $("#septemberPrivate").val("");
        $("#octoberPrivate").val("");
        $("#novemberPrivate").val("");
        $("#decemberPrivate").val("");

        // Close the modal
        $("#privateVehicleModal").modal("hide");
        updateNoDataMessage(); // Update the no data message after adding a row
      } else {
        Swal.fire(
          "Entry Exists",
          "You can only add one entry for private vehicles. Please edit or remove the existing entry.",
          "warning",
        );
      }
    } else {
      Swal.fire("Incomplete Data", "Please fill in at least one month's data.", "warning");
    }
  });

  // Remove row functionality for approved and served vehicles
  $("#elidgeTable").on("click", ".remove-btn", function () {
    $(this).closest("tr").remove();
    aprServeVehicleCount--;
    updateTotalVehicles();
    updateNoDataMessage(); // Update the no data message after removing a row
  });

  // Remove row functionality for fuel consumption
  $("#fuelTable").on("click", ".remove-fuel-btn", function () {
    $(this).closest("tr").remove();
    fuelConsumptionCount--;
    updateTotalVehicles();
    updateNoDataMessage(); // Update the no data message after removing a row
  });

  // Remove row functionality for private vehicles
  $("#privateVehicleTable").on("click", ".remove-private-btn", function () {
    $(this).closest("tr").remove();
    privateVehicleCount = 0;
    updateNoDataMessage(); // Update the no data message after removing a row
  });

  // Add this line to show the "no data" messages when the page loads
  updateNoDataMessage();
});

// Function to update the no data message for each table
function updateNoDataMessage() {
  // Update for Approved and Served Vehicles
  const aprServeTbody = $("#elidgeTable tbody");
  if (aprServeTbody.children("tr").length === 0) {
    aprServeTbody.html('<tr id="noData"><td colspan="14" class="text-center"><i>No Approved and Served Vehicle entries added yet. Click "Add Approved and Served Vehicle" to get started.</i></td></tr>');
  } else {
    aprServeTbody.find("#noData").remove();
  }

  // Update for Fuel Consumption Vehicles
  const fuelTbody = $("#fuelTable tbody");
  if (fuelTbody.children("tr").length === 0) {
    fuelTbody.html('<tr id="noData"><td colspan="14" class="text-center"><i>No Fuel Consumption entries added yet. Click "Add Fuel Consumption Vehicle" to get started.</i></td></tr>');
  } else {
    fuelTbody.find("#noData").remove();
  }

  // Update for Private Vehicles
  const privateTbody = $("#privateVehicleTable tbody");
  if (privateTbody.children("tr").length === 0) {
    privateTbody.html('<tr id="noData"><td colspan="12" class="text-center"><i>No Private Vehicle entries added yet. Click "Add Private Vehicle" to get started.</i></td></tr>');
  } else {
    privateTbody.find("#noData").remove();
  }
}

// Update total vehicles count
function updateTotalVehicles() {
  // The total is the sum of approved/served vehicles and fuel consumption vehicles
  // We assume these are the same vehicles, so we take the maximum count
  const totalVehicles = Math.max(aprServeVehicleCount, fuelConsumptionCount);
  $("#totalCampusVehicles").val(totalVehicles);
}

// Update the confirmSubmission function to include file validation
function confirmSubmission() {
  // Check if at least one vehicle has been added
//   if (aprServeVehicleCount === 0 && fuelConsumptionCount === 0) {
//     Swal.fire("No Data", "Please add at least one vehicle before submitting.", "warning");
//     return;
//   }

  // Validate file uploads before proceeding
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

// Add file validation function
function validateFileUpload() {
  // Validate first evidence upload
  var fileInput1 = $("#evidence1")[0];
  if (fileInput1.files.length > 0) {
    for (let i = 0; i < fileInput1.files.length; i++) {
      const file = fileInput1.files[i];
      const fileType = file.type;
      const fileSize = file.size;

      // Check file type (allow PDF and Excel)
      var allowedTypesEvidence1 = [
        "application/pdf",
        "application/vnd.ms-excel",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
      ];
      if (!allowedTypesEvidence1.includes(fileType)) {
        Swal.fire("Invalid File Type", "Please upload PDF or Excel files only for evidence 1.", "warning");
        return false;
      }

      // Check file size (limit to 40MB)
      if (fileSize > 40 * 1024 * 1024) {
        Swal.fire("File Too Large", "Please upload files smaller than 40MB for evidence 1.", "warning");
        return false;
      }
    }
  }

  // Validate second evidence upload
  var fileInput2 = $("#evidence2")[0];
  if (fileInput2.files.length > 0) {
    for (let i = 0; i < fileInput2.files.length; i++) {
      const file = fileInput2.files[i];
      const fileType = file.type;
      const fileSize = file.size;

      // Check file type (allow PDF and Excel)
      var allowedTypesEvidence2 = [
        "application/pdf",
        "application/vnd.ms-excel",
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
      ];
      if (!allowedTypesEvidence2.includes(fileType)) {
        Swal.fire("Invalid File Type", "Please upload PDF or Excel files only for evidence 2.", "warning");
        return false;
      }

      // Check file size (limit to 40MB)
      if (fileSize > 40 * 1024 * 1024) {
        Swal.fire("File Too Large", "Please upload files smaller than 40MB for evidence 2.", "warning");
        return false;
      }
    }
  }

  return true;
}

// Update submitForm function with better error handling
function submitForm() {
  var formElement = document.getElementById("vehicleFuelConsumptionForm");

  if (!formElement) {
    console.error("Form not found: #vehicleFuelConsumptionForm");
    Swal.fire("Error!", "Form not found. Please refresh the page.", "error");
    return;
  }

  var formData = new FormData(formElement);
  formData.append("apr_serve_count", aprServeVehicleCount);
  formData.append("fuel_consumption_count", fuelConsumptionCount);
  formData.append("private_vehicle_count", privateVehicleCount);

  $.ajax({
    type: "POST",
    url: "../../../../../../process/save/sdg_7/save_7.3.2.2.php",
    data: formData,
    processData: false,
    contentType: false,
    dataType: "json",
    success: (response) => {
      console.log("Response from server:", response);

      if (response.success) {
        Swal.fire("Success!", response.message, "success");
        // Reset the form
        formElement.reset();
        // Clear the tables
        $("#elidgeTable tbody").empty();
        $("#fuelTable tbody").empty();
        $("#privateVehicleTable tbody").empty();
        // Reset counters
        aprServeVehicleCount = 0;
        fuelConsumptionCount = 0;
        privateVehicleCount = 0;
        updateTotalVehicles();
        // Clear file lists
        $("#fileList1").empty();
        $("#fileList2").empty();

        // Redirect after successful submission
        setTimeout(() => {
          window.location.href = "../../../../../../pages/office/office-dashboard.php";
        }, 1500); // 1500 milliseconds = 1.5 seconds
      } else {
        Swal.fire("Error!", response.message, "error");
      }
    },
    error: (xhr, status, error) => {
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