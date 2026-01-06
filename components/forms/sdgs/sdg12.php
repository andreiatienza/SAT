<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

</head>

<body>


    <form id="form-sdg12" action="../../process/save_office.php"  method="POST">
        <input type="hidden" name="sdg_id" value="12">
        <!-- Modal for Office Selection -->
        <?php 
            $sdg_id = 12; // Set the SDG ID for the office selection component
            include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal12" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel12" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg12" id="sdgModalLabel12">SDG 12: RESPONSIBLE CONSUMPTION
                            AND
                            PRODUCTION
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>12.1 Research on responsible consumption and production</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.1.1 Research on responsible consumption and production">
                                <span>12.1.1 Research on responsible consumption and production</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>12.2 Operational measures</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.2.1 Ethical sourcing policy">
                                <span>12.2.1 Ethical sourcing policy</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.2.2 Policy waste disposal -hazardous materials">
                                <span>12.2.2 Policy waste disposal -hazardous materials</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.2.3 Policy waste disposal -landfill policy">
                                <span>12.2.3 Policy waste disposal -landfill policy</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.2.4 Policy for minimization of plastic use">
                                <span>12.2.4 Policy for minimization of plastic use</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.2.5 Policy for minimization of disposable items">
                                <span>12.2.5 Policy for minimization of disposable items</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.2.6 Disposable policy: extensions to services">
                                <span>12.2.6 Disposable policy: extensions to services</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.2.7 Minimization policies extended to suppliers">
                                <span>12.2.7 Minimization policies extended to suppliers</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>12.3 Proportion of recycled waste</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.3.1 Waste tracking">
                                <span>12.3.1 Waste tracking</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>12.4 Publication of a sustainability report</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.4.1 Publication of a campus sustainability report">
                                <span>12.4.1 Publication of a campus sustainability report</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>12.5 Campus Procurement</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.5.1 Campus Procurement">
                                <span>12.5.1 Campus Procurement</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.5.2 Food concessionaires">
                                <span>12.5.2 Food concessionaires</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>12.6 Responsible consumption and production in the community</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="12.6.1 Responsible consumption and production in the community">
                                <span>12.6.1 Responsible consumption and production in the community</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-bs-target="#sdg12" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal12']");
      const sdgForm = document.getElementById("form-sdg12");
      const officeModal = document.getElementById('sdg12');
      const indicatorModal = document.getElementById('sdgModal12');

      chooseIndicatorsBtn.addEventListener("click", function (e) {
        const selectedOffices = document.querySelectorAll("input[name='selected_office[]']:checked");
        if (selectedOffices.length === 0) {
          e.preventDefault();
          e.stopPropagation();
          Swal.fire({
            icon: "warning",
            title: "No Office Selected",
            text: "Please select at least one office before proceeding.",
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
        // Try to find button - it might be in the modal
        let saveBtn = document.getElementById('saveChangesBtn12');
        let saveBtnText = document.getElementById('saveBtnText12');
        let saveBtnLoader = document.getElementById('saveBtnLoader12');
        
        // If not found, try querying from the office modal
        if (!saveBtn && officeModal) {
          saveBtn = officeModal.querySelector('#saveChangesBtn12');
          saveBtnText = officeModal.querySelector('#saveBtnText12');
          saveBtnLoader = officeModal.querySelector('#saveBtnLoader12');
        }
        
        if (saveBtn && saveBtnText && saveBtnLoader) {
          saveBtn.disabled = true;
          saveBtn.style.cursor = 'not-allowed';
          saveBtnText.style.display = 'none';
          saveBtnLoader.style.display = 'inline-flex';
          saveBtnLoader.style.alignItems = 'center';
        } else {
          console.error('Button elements not found for SDG12:', {
            saveBtn: !!saveBtn, 
            saveBtnText: !!saveBtnText, 
            saveBtnLoader: !!saveBtnLoader,
            officeModal: !!officeModal
          });
        }
        
        $.ajax({
          url: sdgForm.action,
          type: 'POST',
          data: $(sdgForm).serialize(),
          dataType: 'json',
          success: function (response) {
            // Hide loading effect and re-enable button
            if (saveBtn && saveBtnText && saveBtnLoader) {
              saveBtn.disabled = false;
              saveBtn.style.cursor = 'pointer';
              saveBtnText.style.display = 'inline';
              saveBtnLoader.style.display = 'none';
            }
            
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
            // Hide loading effect and re-enable button
            if (saveBtn && saveBtnText && saveBtnLoader) {
              saveBtn.disabled = false;
              saveBtn.style.cursor = 'pointer';
              saveBtnText.style.display = 'inline';
              saveBtnLoader.style.display = 'none';
            }
            
            Swal.fire({
              icon: "error",
              title: "Error",
              text: "An error occurred while saving the data.",
            });
          }
        });
      });
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

</body>

</html>