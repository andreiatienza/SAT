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


    <form id="form-sdg14" action="../../process/save_office.php" method="POST">
        <input type="hidden" name="sdg_id" value="14">
        <!-- Modal for Office Selection -->
        <?php 
            $sdg_id = 14; // Set the SDG ID for the office selection component
            include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal14" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel14" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg14" id="sdgModalLabel14">SDG 14: LIFE BELOW WATER
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>14.1 Research on life below water</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.1.1 Research on life below water">
                                <span>14.1.1 Research on life below water</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>14.2 Supporting aquatic ecosystems through education</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.2.1 Fresh-water ecosystems (community outreach)">
                                <span>14.2.1 Fresh-water ecosystems (community outreach)</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.2.2 Sustainable fisheries (community outreach)">
                                <span>14.2.2 Sustainable fisheries (community outreach)</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.2.3 Overfishing (community outreach)">
                                <span>14.2.3 Overfishing (community outreach)</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>14.3 Supporting aquatic ecosystems through action</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.3.1 Conservation and sustainable utilization of the oceans (events)">
                                <span>14.3.1 Conservation and sustainable utilization of the oceans (events)</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.3.2 Food from aquatic ecosystems (policy)">
                                <span>14.3.2 Food from aquatic ecosystems (policy)</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.3.3 Maintain ecosystems and their biodiversity (direct work)">
                                <span>14.3.3 Maintain ecosystems and their biodiversity (direct work)</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.3.4 Technologies towards aquatic ecosystem damage prevention (direct work)">
                                <span>14.3.4 Technologies towards aquatic ecosystem damage prevention (direct
                                    work)</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>14.4 Water sensitive waste disposal</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.4.1 Water discharge guidelines and standards">
                                <span>14.4.1 Water discharge guidelines and standards</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.4.2 Action plan to reducing plastic waste">
                                <span>14.4.2 Action plan to reducing plastic waste</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.4.3 Reducing marine pollution (policy)">
                                <span>14.4.3 Reducing marine pollution (policy)</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>14.5 Maintaining a local system</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.5.1 Minimizing alteration of aquatic ecosystems (plan)">
                                <span>14.5.1 Minimizing alteration of aquatic ecosystems (plan)</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.5.2 Monitoring the health of aquatic ecosystems">
                                <span>14.5.2 Monitoring the health of aquatic ecosystems</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.5.3 Programmes towards good aquatic stewardship practices">
                                <span>14.5.3 Programmes towards good aquatic stewardship practices</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.5.4 Collaboration for shared aquatic ecosystems">
                                <span>14.5.4 Collaboration for shared aquatic ecosystems</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="14.5.5 Watershed management strategy">
                                <span>14.5.5 Watershed management strategy</span>
                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-bs-target="#sdg14" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal14']");
            const sdgForm = document.getElementById("form-sdg14");
            const officeModal = document.getElementById('sdg14');
            const indicatorModal = document.getElementById('sdgModal14');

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
                let saveBtn = document.getElementById('saveChangesBtn14');
                let saveBtnText = document.getElementById('saveBtnText14');
                let saveBtnLoader = document.getElementById('saveBtnLoader14');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn14');
                    saveBtnText = officeModal.querySelector('#saveBtnText14');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader14');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG14:', {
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