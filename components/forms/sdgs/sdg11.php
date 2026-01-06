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


    <form id="form-sdg11" action="../../process/save_office.php" id="sdgForm" method="POST">
        <input type="hidden" name="sdg_id" value="11">
        <!-- Modal for Office Selection -->
        <?php 
            $sdg_id = 11; // Set the SDG ID for the office selection component
            include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal11" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel11" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg11" id="sdgModalLabel11">SDG 11: SUSTAINABLE CITIES AND
                            COMMUNITIES
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>11.1 Research on sustainable cities and communities</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value = "11.1.1 Research on sustainable cities and communities">
                                <span>11.1.1 Research on sustainable cities and communities</span>
                            </div>
                        </div>
                        <h5>11.2 Campus land use</h5>
                        <div class="option">
                            <input type="checkbox" class="checkbox" name="selected_indicators[]"
                            value = "11.2.1 Campus land use">
                            <span class="highlight">11.2.1 Campus land use</span>
                        </div>
                        <div class="sdg-category">
                            <h5>11.3 Support of arts and heritage</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value = "11.3.1 Public access to buildings">
                                <span>11.3.1 Public access to buildings</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value = "11.3.2 Public access to libraries">
                                <span>11.3.2 Public access to libraries</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox"  name="selected_indicators[]"
                                value = "11.3.3 Public access to museums">
                                <span>11.3.3 Public access to museums</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox"  name="selected_indicators[]"
                                value = "11.3.4 Public access to green spaces">
                                <span>11.3.4 Public access to green spaces</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value = "11.3.5 Arts and heritage contribution">
                                <span>11.3.5 Arts and heritage contribution</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value = "11.3.6 Record and preserve cultural heritage">
                                <span>11.3.6 Record and preserve cultural heritage</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value = "11.3.7 Other campus’ support for arts and heritage">
                                <span>11.3.7 Other campus’ support for arts and heritage</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>11.4 Expenditure on arts and heritage</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.4.1 Arts and heritage expenditure">
                                <span>11.4.1 Arts and heritage expenditure</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>11.5 Sustainable practices</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.2 Promote sustainable commuting">
                                <span>11.5.2 Promote sustainable commuting</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.3 Allow remote working">
                                <span>11.5.3 Allow remote working</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.4 Proportion of employees that practice remote working">
                                <span>11.5.4 Proportion of employees that practice remote working</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.5 Affordable housing for employees">
                                <span>11.5.5 Affordable housing for employees</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.6 Affordable housing for students">
                                <span>11.5.6 Affordable housing for students</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.7 Pedestrian priority on campus">
                                <span>11.5.7 Pedestrian priority on campus</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.8 Local authority collaboration regarding planning and development">
                                <span>11.5.8 Local authority collaboration regarding planning and development</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.9 Planning development-new build standards">
                                <span>11.5.9 Planning development-new build standards</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                value="11.5.10 Build on brownfield sites">
                                <span>11.5.10 Build on brownfield sites</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-primary" data-bs-target="#sdg11" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal11']");
            const sdgForm = document.getElementById("form-sdg11");
            const officeModal = document.getElementById('sdg11');
            const indicatorModal = document.getElementById('sdgModal11');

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
                let saveBtn = document.getElementById('saveChangesBtn11');
                let saveBtnText = document.getElementById('saveBtnText11');
                let saveBtnLoader = document.getElementById('saveBtnLoader11');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn11');
                    saveBtnText = officeModal.querySelector('#saveBtnText11');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader11');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG11:', {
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