<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Add jQuery library -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

</head>

<body>


    <form id="from-sdg8" action="../../process/save_office.php" id="sdgForm" method="POST">
        <input type="hidden" name="sdg_id" value="8">
        <!-- Modal for Office Selection -->
        <?php 
            $sdg_id = 8; // Set the SDG ID for the office selection component
            include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal8" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel8" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg8" id="sdgModalLabel8">SDG 8: DECENT WORK AND ECONOMIC
                            GROWTH
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>8.1 Research on economic growth and employment</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.1.1 Research on economic growth and employment">
                                <span>8.1.1 Research on economic growth and employment</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>8.2 Employment Practice</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.2.3 Employment practice union">
                                <span>8.2.3 Employment practice union</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.2.4 Employment policy on discrimination">
                                <span>8.2.4 Employment policy on discrimination</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.2.5 Employment policy modern slavery">
                                <span>8.2.5 Employment policy modern slavery</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.2.6 Employment practice equivalent rights outsourcing">
                                <span>8.2.6 Employment practice equivalent rights outsourcing</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.2.7 Employment policy pay scale equity">
                                <span>8.2.7 Employment policy pay scale equity</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.2.8 Tracking pay scale for gender equity">
                                <span>8.2.8 Tracking pay scale for gender equity</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.2.9 Employment practice appeal process">
                                <span>8.2.9 Employment practice appeal process</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>8.3 Expenditure per employee</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.3.1 Employee population">
                                <span>8.3.1 Employee population</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.3.2 Campus expenditure">
                                <span>8.3.2 Campus expenditure</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.3.3 Campus expenditure per employee">
                                <span>8.3.3 Campus expenditure per employee</span>
                            </div>
                        </div>

                        <div class="sdg-category">
                            <h5>8.5 Proportion of employees on secure contracts</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.5.1 Proportion of employees with secure contracts">
                                <span>8.5.1 Proportion of employees with secure contracts</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>8.6 Community employment</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="8.6.1 Community employment">
                                <span>8.6.1 Community employment</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-bs-target="#sdg8" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal8']");
            const sdgForm = document.getElementById("from-sdg8");
            const officeModal = document.getElementById('sdg8');
            const indicatorModal = document.getElementById('sdgModal8');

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
                let saveBtn = document.getElementById('saveChangesBtn8');
                let saveBtnText = document.getElementById('saveBtnText8');
                let saveBtnLoader = document.getElementById('saveBtnLoader8');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn8');
                    saveBtnText = officeModal.querySelector('#saveBtnText8');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader8');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG8:', {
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