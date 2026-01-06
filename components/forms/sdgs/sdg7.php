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


    <form id="form-sgd7" action="../../process/save_office.php" id="sdgForm" method="POST">
        <input type="hidden" name="sdg_id" value="7">
        <!-- Modal for Office Selection -->
        <?php 
            $sdg_id = 7; // Set the SDG ID for the office selection component
            include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal7" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel7" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg7" id="sdgModalLabel7">SDG 7: AFFORDABLE AND CLEAN ENERGY
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>7.1 Research on clean energy</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.1.1 Research on clean energy">
                                <span>7.1.1 Research on clean energy</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>7.2 Campus measures towards affordable and clean energy</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.2.1 Energy-efficient renovation and building">
                                <span>7.2.1 Energy-efficient renovation and building</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.2.2 Upgrade buildings to higher energy efficiency">
                                <span>7.2.2 Upgrade buildings to higher energy efficiency</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.2.3 Carbon reduction and emission process">
                                <span>7.2.3 Carbon reduction and emission process</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.2.4 Plan to reduce energy consumption">
                                <span>7.2.4 Plan to reduce energy consumption</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.2.5 Energy wasted identification">
                                <span>7.2.5 Energy wasted identification</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.2.6 Divestment Policy">
                                <span>7.2.6 Divestment Policy</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>7.3 Energy use density</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.3.1 Total energy used">
                                <span>7.3.1 Total energy used</span>
                            </div>
                            <div class="option">
                                <!--<input type="checkbox" class="checkbox" name="selected_indicators[]"-->
                                <!-- onclick="checkUncheck(this)" value="7.3.2 Energy from non-renewable sources">-->
                                <span>7.3.2 Energy from non-renewable sources</span>
                                <div class="sub-option">
                                    <input type="checkbox" class="sub-checkbox" name="selected_indicators[]"
                                        value="7.3.2.1 (Electricity Consumption)">
                                    <span>7.3.2.1 (Electricity Consumption)</span>
                                </div>
                                <div class="sub-option">
                                    <input type="checkbox" class="sub-checkbox" name="selected_indicators[]"
                                        value="7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption)">
                                    <span>7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption)</span>
                                </div>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.3.3 Energy from renewable sources">
                                <span>7.3.3 Energy from renewable sources</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>7.4 Energy and the community</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.4.1 Local community outreach for energy efficiency">
                                <span>7.4.1 Local community outreach for energy efficiency</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.4.2 100% renewable energy pledge">
                                <span>7.4.2 100% renewable energy pledge</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.4.3 Energy efficiency services for industry">
                                <span>7.4.3 Energy efficiency services for industry</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.4.4 Policy development for clean energy technology">
                                <span>7.4.4 Policy development for clean energy technology</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="7.4.5 Assistance to low-carbon innovation">
                                <span>7.4.5 Assistance to low-carbon innovation</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-target="#sdg7" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal7']");
            const sdgForm = document.getElementById("form-sgd7");
            const officeModal = document.getElementById('sdg7');
            const indicatorModal = document.getElementById('sdgModal7');

            chooseIndicatorsBtn.addEventListener("click", function(e) {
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

            sdgForm.addEventListener("submit", function(e) {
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
                let saveBtn = document.getElementById('saveChangesBtn7');
                let saveBtnText = document.getElementById('saveBtnText7');
                let saveBtnLoader = document.getElementById('saveBtnLoader7');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn7');
                    saveBtnText = officeModal.querySelector('#saveBtnText7');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader7');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG7:', {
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
                    success: function(response) {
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
                    error: function(xhr, status, error) {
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