<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
  <!-- Add jQuery library -->
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
</head>

<body>
  <form id="sdgForm" action="../../process/save_office.php" method="POST">
    <input type="hidden" name="sdg_id" value="1">
    <?php 
    $sdg_id = 1; // Set the SDG ID for the office selection component
    include 'office_selection.php'; 
    ?>

    <!-- Modal for SDG Indicators -->
    <div class="modal fade" id="sdgModal1" data-bs-backdrop="static" aria-hidden="true" aria-labelledby="sdg1Label2"
      tabindex="-1">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5 sdg-header sdg1" id="sdg1Label2">SDG 1: NO POVERTY</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <!-- SDG Indicators Content -->
            <div class="sdg-category">
              <h5>1.1 Research on poverty</h5>
              <div class="option">
                <input type="checkbox" class="checkbox" name="selected_indicators[]" value="1.1.1 Research on poverty">
                1.1 Research on poverty
              </div>
            </div>
            <div class="sdg-category">
                <h5>1.2 Financial aid to low-income students</h5>
                <div class="option">
                    <input type="checkbox" class="checkbox" name="selected_indicators[]" value="1.2.2 Vouchers for study related expenses">
                    1.2.2 Vouchers for study related expenses
                </div>
                 <div class="option">
                    <input type="checkbox" class="checkbox" name="selected_indicators[]" value="1.2.3 Other low-income support for students">
                    1.2.3 Other low-income support for students
                </div>
            </div>

            <div class="sdg-category">
              <h5>1.3 University anti-poverty programmes</h5>
              <div class="option">
                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                  value="1.3.1 Admission target of low-income students"> 1.3.1 Admission target of
                low-income
                students
              </div>
              <div class="option">
                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                  value="1.3.2 Graduation/completion targets of low-income students"> 1.3.2 Graduation/completion
                targets
                of low-income students
              </div>
              <div class="option">
                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                  value="1.3.3 Low-income student support"> 1.3.3 Low-income student
                support
              </div>
            </div>
            <div class="sdg-category">
              <h5>1.4 Community anti-poverty programmes</h5>
              <div class="option">
                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                  value="1.4.1 Local Start-Up Assistance"> 1.4.1 Local Start-Up
                Assistance
              </div>
              <div class="option">
                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                  value="1.4.2 Local Start-up Financial Assistance"> 1.4.2 Local Start-up
                Financial
                Assistance
              </div>
              <div class="option">
                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                  value="1.4.3 Programmes for services access (extension services)"> 1.4.3 Programmes for
                services access
                (extension services)
              </div>
            </div>
            <div class="sdg-category">
              <h5>1.5 Policy addressing poverty</h5>
              <div class="option">
                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                  value="1.5.1 Participation in policy addressing poverty"> 1.5.1 Participation in policy
                addressing poverty
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-primary" data-bs-target="#sdg1" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
          </div>
        </div>
      </div>
    </div>
  </form>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const chooseOfficesBtn = document.querySelector("[data-bs-target='#sdg1']");
      const sdgForm = document.getElementById("sdgForm");
      const officeModal = document.getElementById('sdg1');
      const indicatorModal = document.getElementById('sdgModal1');

      chooseOfficesBtn.addEventListener("click", function (e) {
        const selectedIndicators = document.querySelectorAll("input[name='selected_indicators[]']:checked");
        if (selectedIndicators.length === 0) {
          e.preventDefault();
          e.stopPropagation();
          Swal.fire({
            icon: "warning",
            title: "No Indicators Selected",
            text: "Please select at least one indicator before proceeding.",
          });
        }
      });

      sdgForm.addEventListener("submit", function (e) {
        e.preventDefault();
        const selectedOffices = document.querySelectorAll("input[name='selected_office[]']:checked");
        const selectedIndicators = document.querySelectorAll("input[name='selected_indicators[]']:checked");

        if (selectedOffices.length === 0) {
          Swal.fire({
            icon: "warning",
            title: "No Office Selected",
            text: "Please select at least one office before saving.",
          });
          return;
        }

        if (selectedIndicators.length === 0) {
          Swal.fire({
            icon: "warning",
            title: "No Indicators Selected",
            text: "Please choose at least one indicator before submitting.",
          });
          return;
        }

        // If both offices and indicators are selected, submit the form via AJAX
        // Show loading effect inside button and disable button
        const saveBtn = document.getElementById('saveChangesBtn1');
        const saveBtnText = document.getElementById('saveBtnText1');
        const saveBtnLoader = document.getElementById('saveBtnLoader1');
        saveBtn.disabled = true;
        saveBtn.style.cursor = 'not-allowed';
        saveBtnText.style.display = 'none';
        saveBtnLoader.style.display = 'inline-flex';
        saveBtnLoader.style.alignItems = 'center';
        
        console.log('Submitting form data:', $(sdgForm).serialize());
        $.ajax({
          url: sdgForm.action,
          type: 'POST',
          data: $(sdgForm).serialize(),
          dataType: 'json',
          success: function (response) {
            console.log('Server response:', response);
            // Hide loading effect and re-enable button
            saveBtn.disabled = false;
            saveBtn.style.cursor = 'pointer';
            saveBtnText.style.display = 'inline';
            saveBtnLoader.style.display = 'none';
            
            if (response.status === 'success') {
              Swal.fire({
                icon: "success",
                title: "Success!",
                text: response.message,
                confirmButtonText: "OK",
              }).then(() => {
                // Clear all checkboxes
                $('input[type="checkbox"]').prop('checked', false);

                // Close both modals
                const officeModalInstance = bootstrap.Modal.getInstance(officeModal);
                const indicatorModalInstance = bootstrap.Modal.getInstance(indicatorModal);
                if (officeModalInstance) officeModalInstance.hide();
                if (indicatorModalInstance) indicatorModalInstance.hide();
              });
            } else {
              Swal.fire({
                icon: "error",
                title: "Error",
                text: response.message,
              });
            }
          },
          error: function (xhr, status, error) {
            console.error('AJAX Error:', {xhr: xhr, status: status, error: error});
            console.log('Response text:', xhr.responseText);
            // Hide loading effect and re-enable button
            saveBtn.disabled = false;
            saveBtn.style.cursor = 'pointer';
            saveBtnText.style.display = 'inline';
            saveBtnLoader.style.display = 'none';
            
            Swal.fire({
              icon: "error",
              title: "Error",
              text: "An error occurred while saving the data. Please check the console for details.",
            });
          }
        });
      });
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>