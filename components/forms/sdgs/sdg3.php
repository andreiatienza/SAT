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


    <form id="form-sdg3" action="../../process/save_office.php" method="POST">
        <input type="hidden" name="sdg_id" value="3">
        <!-- Modal for Office Selection -->
        <?php 
        $sdg_id = 3; // Set the SDG ID for the office selection component
        include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal3" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel3" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg3" id="sdgModalLabel3">SDG 3: GOOD HEALTH AND WELL BEING
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>3.1 Research on Health and Wellbeing</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="3.1.1 Research on health and wellbeing">
                                <span>3.1.1 Research on health and wellbeing</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>3.2 Collaborations and health services</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="3.2.1 Current collaborations with health institutions">
                                <span>3.2.1 Current collaborations with health institutions</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="3.2.2 Health outreach programmes (extension project/activity)">
                                <span>3.2.2 Health outreach programmes (extension project/activity)</span>
                                <!-- (extension project/activity) -->
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="3.2.3 Shared sport facilities">
                                <span>3.2.3 Shared sport facilities</span>
                            </div>

                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="3.2.4 Sexual and reproductive health care services for students">
                                <span>3.2.4 Sexual and reproductive health care services for students</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="3.2.5 Sexual and reproductive health care services for employees">
                                <span>3.2.5 Sexual and reproductive health care services for employees</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="3.2.6 Mental health support for students and employees">
                                <span>3.2.6 Mental health support for students and employees</span>
                            </div>

                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="3.2.7 Smoke/vape-free policy">
                                <span>3.2.7 Smoke/vape-free policy</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-target="#sdg3" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal3']");
            const sdgForm = document.getElementById("form-sdg3");
            const officeModal = document.getElementById('sdg3');
            const indicatorModal = document.getElementById('sdgModal3');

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
                let saveBtn = document.getElementById('saveChangesBtn3');
                let saveBtnText = document.getElementById('saveBtnText3');
                let saveBtnLoader = document.getElementById('saveBtnLoader3');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn3');
                    saveBtnText = officeModal.querySelector('#saveBtnText3');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader3');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG3:', {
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