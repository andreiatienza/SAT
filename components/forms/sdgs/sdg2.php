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


    <form id="form-sdg2" action="../../process/save_office.php" method="POST">
        <input type="hidden" name="sdg_id" value="2">
        <!-- Modal for Office Selection -->
        
        <?php 
        $sdg_id = 2; // Set the SDG ID for the office selection component
        include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal2" aria-hidden="true" aria-labelledby="sdg2Label" tabindex="-1">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg2" id="sdg2Label">SDG 2: ZERO HUNGER</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <div class="sdg-category">
                                <h5>2.1 Research on hunger</h5>
                                <input type="checkbox" class="checkbox" name="selected_indicators[]" value="2.1.1 Research on hunger">
                                <span>2.1.1 Research on hunger</span>
                            </div>
                            <h5>2.2 Campus food waste</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.2.1 Total campus food waste">
                                <span>2.2.1 Total campus food waste</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.2.2 Food waste per capita">
                                <span>2.2.2 Food waste per capita</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>2.3 Student and employee hunger</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.3.2 Student food insecurity and hunger">
                                <span>2.3.2 Student food insecurity and hunger</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.3.4 Students and staff hunger interventions">
                                <span>2.3.4 Students and staff hunger interventions</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.3.5 Sustainable, healthy and affordable food choices on campus">
                                <span>2.3.5 Sustainable, healthy and affordable food choices on campus</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>2.4 National Hunger</h5> <!-- Extension Service -->
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.4.1 Access to food security knowledge">
                                <span>2.4.1 Access to food security knowledge</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.4.2 Events for local farmers and food producers">
                                <span>2.4.2 Events for local farmers and food producers</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.4.3 Access of local farmers and food producers to University facilities">
                                <span>2.4.3 Access of local farmers and food producers to University facilities</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="2.4.4 Sustainable food purchases">
                                <span>2.4.4 Sustainable food purchases</span>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-target="#sdg2" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal2']");
            const sdgForm = document.getElementById("form-sdg2");
            const officeModal = document.getElementById('sdg2');
            const indicatorModal = document.getElementById('sdgModal2');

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
                let saveBtn = document.getElementById('saveChangesBtn2');
                let saveBtnText = document.getElementById('saveBtnText2');
                let saveBtnLoader = document.getElementById('saveBtnLoader2');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn2');
                    saveBtnText = officeModal.querySelector('#saveBtnText2');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader2');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG2:', {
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