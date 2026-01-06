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


    <form id="form-sdg17" action="../../process/save_office.php" method="POST">
        <input type="hidden" name="sdg_id" value="17">
        <!-- Modal for Office Selection -->
        <?php 
            $sdg_id = 17; // Set the SDG ID for the office selection component
            include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal17" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel17" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg17" id="sdgModalLabel17">SDG 17: PARTNERSHIPS FOR THE GOALS
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>17.1 Research into partnership for the goals</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.1.1 Research into partnership for the goals">
                                <span>17.1.1 Research into partnership for the goals</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>17.2 Relationships to support the goals</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.2.1 Relationships with regional NGOs and government for SDG policy">
                                <span>17.2.1 Relationships with regional NGOs and government for SDG policy</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.2.2 Cross sectoral dialogue about SDGs">
                                <span>17.2.2 Cross sectoral dialogue about SDGs</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.2.3 International collaboration data gathering for SDG">
                                <span>17.2.3 International collaboration data gathering for SDG</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.2.4 Collaboration for SDG best practice">
                                <span>17.2.4 Collaboration for SDG best practice</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.2.5 Collaboration with NGOs for SDGs">
                                <span>17.2.5 Collaboration with NGOs for SDGs</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>17.3 Publication of SDG Reports </h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.3.1 Publication of SDG reports - per SDG">
                                <span>17.3.1 Publication of SDG reports - per SDG</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>17.4 Education for the SDGs</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.4.1. Education for SDGs commitment to meaningful education">
                                <span>17.4.1. Education for SDGs commitment to meaningful education</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.4.2 Education for SDGs: specific courses on sustainability">
                                <span>17.4.2 Education for SDGs: specific courses on sustainability</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.4.3 Education for SDGs in the wider community">
                                <span>17.4.3 Education for SDGs in the wider community</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>17.5 Local and international partnerships</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.5.1 Number of local partnerships">
                                <span>17.5.1 Number of local partnerships</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="17.5.2 Number of international partnerships">
                                <span>17.5.2 Number of international partnerships</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-target="#sdg17" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal17']");
            const sdgForm = document.getElementById("form-sdg17");
            const officeModal = document.getElementById('sdg17');
            const indicatorModal = document.getElementById('sdgModal17');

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
                let saveBtn = document.getElementById('saveChangesBtn17');
                let saveBtnText = document.getElementById('saveBtnText17');
                let saveBtnLoader = document.getElementById('saveBtnLoader17');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn17');
                    saveBtnText = officeModal.querySelector('#saveBtnText17');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader17');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG17:', {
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