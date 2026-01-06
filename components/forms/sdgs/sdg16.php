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


    <form id="form-sdg16" action="../../process/save_office.php" method="POST">
        <input type="hidden" name="sdg_id" value="16">
        <!-- Modal for Office Selection -->
        <?php 
            $sdg_id = 16; // Set the SDG ID for the office selection component
            include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal16" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel16" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg16" id="sdgModalLabel16">SDG 16: PEACE, JUSTICE AND STRONG
                            INSTITUTIONS</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>16.1 Research on peace and justice</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.1.1 Research on peace and justice">
                                <span>16.1.1 Research on peace and justice</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>16.2 University governance measures</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.2.1 Elected representation">
                                <span>16.2.1 Elected representation</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.2.2 Students’ organizations">
                                <span>16.2.2 Students’ organizations</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.2.3 Identify and engage with local stakeholders">
                                <span>16.2.3 Identify and engage with local stakeholders</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.2.4 Participatory bodies for stakeholder engagement">
                                <span>16.2.4 Participatory bodies for stakeholder engagement</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.2.5 University principles on corruption and bribery">
                                <span>16.2.5 University principles on corruption and bribery</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.2.6 Academic freedom policy">
                                <span>16.2.6 Academic freedom policy</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.2.7 Publish financial data">
                                <span>16.2.7 Publish financial data</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>16.3 Working with government</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.3.1 Provide expert advice to government">
                                <span>16.3.1 Provide expert advice to government</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.3.2 Policy and lawmakers outreach and education">
                                <span>16.3.2 Policy and lawmakers outreach and education</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.3.3 Participation in government research">
                                <span>16.3.3 Participation in government research</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="16.3.4 Neutral platform to discuss issues">
                                <span>16.3.4 Neutral platform to discuss issues</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-bs-target="#sdg16" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal16']");
            const sdgForm = document.getElementById("form-sdg16");
            const officeModal = document.getElementById('sdg16');
            const indicatorModal = document.getElementById('sdgModal16');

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
                let saveBtn = document.getElementById('saveChangesBtn16');
                let saveBtnText = document.getElementById('saveBtnText16');
                let saveBtnLoader = document.getElementById('saveBtnLoader16');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn16');
                    saveBtnText = officeModal.querySelector('#saveBtnText16');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader16');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG16:', {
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