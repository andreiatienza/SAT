<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <title>Document</title>
</head>

<body>


    <form id="form-sdg5" action="../../process/save_office.php" method="POST">
        <input type="hidden" name="sdg_id" value="5">
        <!-- Modal for Office Selection -->
        <?php 
            $sdg_id = 5; // Set the SDG ID for the office selection component
            include 'office_selection.php'; 
        ?>

        <div class="modal fade" id="sdgModal5" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="sdgModalLabel5" aria-hidden="true">
            <div class="modal-dialog modal-lg"> <!-- modal-lg for larger modal size -->
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title sdg-header sdg5" id="sdgModalLabel5">SDG 5: GENDER QUALITY</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <!-- SDG Cards Content -->
                        <div class="sdg-category">
                            <h5>5.1 Research on gender equality</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.1.1 Research on gender equality">
                                <span>5.1.1 Research on gender equality</span>
                            </div>
                        </div>

                        <!--<div class="sdg-category">-->
                        <!--    <h5>5.2 First-Generation Female Students</h5>-->
                        <!--    <div class="option">-->
                        <!--        <input type="checkbox" class="checkbox" name="selected_indicators[]"-->
                        <!--            value="5.2.1 Proportion of First-Generation Female Students">-->
                        <!--        <span>5.2.1 Proportion of First-Generation Female Students</span>-->
                        <!--    </div>-->
                        <!--</div>-->

                        <div class="sdg-category">
                            <h5>5.3 Tracking Access Measures of Students and Employees</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.3.1 Tracking access measures for students">
                                <span>5.3.1 Tracking access measures for students</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.3.2 Tracking access measures for employees">
                                <span>5.3.2 Tracking access measures for employees</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.3.3 Policy for women applications and entry">
                                <span>5.3.3 Policy for women applications and entry</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.3.4 Women’s access schemes (Internal/External)" onclick="checkUncheck(main)">
                                <span>5.3.4 Women’s access schemes (Internal/External)</span>

                                <!--<div class="sub-option">-->
                                <!--    <input type="checkbox" name="selected_indicators[]" class="sub-checkbox"-->
                                <!--        value="Scholarships">-->
                                <!--    <span>Scholarships</span>-->
                                <!--</div>-->
                                <!--<div class="sub-option">-->
                                <!--    <input type="checkbox" name="selected_indicators[]" class="sub-checkbox"-->
                                <!--        value="Other provisions">-->
                                <!--    <span>Other provisions</span>-->
                                <!--</div>-->

                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.3.5 Women’s application in underrepresented subjects">
                                <span>5.3.5 Women’s application in underrepresented subjects</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>5.4 Proportion of Senior Female Academics</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.4.1 Proportion of senior female academics">
                                <span>5.4.1 Proportion of senior female academics</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>5.5 Proportion of women receiving degrees</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.5.1 Proportion of female graduates">
                                <span>5.5.1 Proportion of female graduates</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.5.2 Proportion of applicants for graduation to total number of graduates">
                                <span>5.5.2 Proportion of applicants for graduation to total number of graduates</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.5.3 Number of graduates by broad subject areas">
                                <span>5.5.3 Number of graduates by broad subject areas</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.5.4 Proportion of female graduates by broad subject areas">
                                <span>5.5.4 Proportion of female graduates by broad subject areas</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>5.6 Women’s progress measures for students and employees</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.1 Policy of non-discrimination against women">
                                <span>5.6.1 Policy of non-discrimination against women</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.2 Non-discrimination policies for transgender">
                                <span>5.6.2 Non-discrimination policies for transgender</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.3 Maternity and paternity policies">
                                <span>5.6.3 Maternity and paternity policies</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.4 Leave privileges of employees">
                                <span>5.6.4 Leave privileges of employees</span>
                            </div>
                            <!--<div class="option">-->
                            <!--    <input type="checkbox" class="checkbox" name="selected_indicators[]"-->
                            <!--        value="5.6.5 Solo parent">-->
                            <!--    <span>5.6.5 Solo parent</span>-->
                            <!--</div>-->
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.6 Childcare facilities for students">
                                <span>5.6.6 Childcare facilities for students</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.7 Childcare facilities for staff and faculty">
                                <span>5.6.7 Childcare facilities for staff and faculty</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.8 Women’s mentoring schemes" onclick="checkUncheck(event)">
                                <span>5.6.8 Women’s mentoring schemes</span>
                                <!--<div class="sub-option">-->
                                <!--    <input type="checkbox" name="selected_indicators[]" class="sub-checkbox"-->
                                <!--        value="Mentoring schemes for students">-->
                                <!--    <span>Mentoring schemes for students</span>-->
                                <!--</div>-->
                                <!--<div class="sub-option">-->
                                <!--    <input type="checkbox" name="selected_indicators[]" class="sub-checkbox"-->
                                <!--        value="Mentoring schemes for employees">-->
                                <!--    <span>Mentoring schemes for employees</span>-->
                                <!--</div>-->
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.9 Policies protecting those reporting discrimination">
                                <span>5.6.9 Policies protecting those reporting discrimination</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.6.10 Reports against discrimination">
                                <span>5.6.10 Reports against discrimination</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>5.7 Functional GAD Mechanisms</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.7.1 GAD Focal Point System">
                                <span>5.7.1 GAD Focal Point System</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.7.2 Committee on Decorum and Investigation CODI">
                                <span>5.7.2 Committee on Decorum and Investigation CODI</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.7.3 Reports against sexual harassment">
                                <span>5.7.3 Reports against sexual harassment</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.7.4 VAW desk and officer">
                                <span>5.7.4 VAW desk and officer</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.7.5 Reports on VAWC cases">
                                <span>5.7.5 Reports on VAWC cases</span>
                            </div>
                            <!--<div class="option">-->
                            <!--    <input type="checkbox" class="checkbox" name="selected_indicators[]"-->
                            <!--        value="5.7.6 Statistics on abuse">-->
                            <!--    <span>5.7.6 Statistics on abuse</span>-->
                            <!--</div>-->
                            <!--<div class="option">-->
                            <!--    <input type="checkbox" class="checkbox" name="selected_indicators[]"-->
                            <!--        value="5.7.6.1 Students">-->
                            <!--    <span>5.7.6.1 Students</span>-->
                            <!--</div>-->
                            <!--<div class="option">-->
                            <!--    <input type="checkbox" class="checkbox" name="selected_indicators[]"-->
                            <!--        value="5.7.6.1 Employees">-->
                            <!--    <span>5.7.6.1 Employees</span>-->
                            <!--</div>-->
                        </div>
                        <div class="sdg-category">
                            <h5>5.8 GAD Budget Allocation and Utilization</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.8.1 GAD Plan and Budget">
                                <span>5.8.1 GAD Plan and Budget</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.8.2 GAD Accomplishment Report">
                                <span>5.8.2 GAD Accomplishment Report</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>5.9 GAD Advocacies</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.9.1 Capacity Development Sessions">
                                <span>5.9.1 Capacity Development Sessions</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.9.2 GAD Observances">
                                <span>5.9.2 GAD Observances</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.9.3 GAD IEC Materials">
                                <span>5.9.3 GAD IEC Materials</span>
                            </div>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.9.4 Library Resources">
                                <span>5.9.4 Library Resources</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>5.10 Gender Equality in Instruction</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.10.1 Courses integrated with gender perspective">
                                <span>5.10.1 Courses integrated with gender perspective</span>
                            </div>
                        </div>
                        <div class="sdg-category">
                            <h5>5.11 Gender Equality in Extension</h5>
                            <div class="option">
                                <input type="checkbox" class="checkbox" name="selected_indicators[]"
                                    value="5.11.1 Extension PPAs integrated with gender perspective">
                                <span>5.11.1 Extension PPAs integrated with gender perspective</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-target="#sdg5" data-bs-toggle="modal" data-bs-dismiss="modal">Choose Offices</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const chooseIndicatorsBtn = document.querySelector("[data-bs-target='#sdgModal5']");
            const sdgForm = document.getElementById("form-sdg5");
            const officeModal = document.getElementById('sdg5');
            const indicatorModal = document.getElementById('sdgModal5');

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
                let saveBtn = document.getElementById('saveChangesBtn5');
                let saveBtnText = document.getElementById('saveBtnText5');
                let saveBtnLoader = document.getElementById('saveBtnLoader5');
                
                // If not found, try querying from the office modal
                if (!saveBtn && officeModal) {
                    saveBtn = officeModal.querySelector('#saveChangesBtn5');
                    saveBtnText = officeModal.querySelector('#saveBtnText5');
                    saveBtnLoader = officeModal.querySelector('#saveBtnLoader5');
                }
                
                if (saveBtn && saveBtnText && saveBtnLoader) {
                    saveBtn.disabled = true;
                    saveBtn.style.cursor = 'not-allowed';
                    saveBtnText.style.display = 'none';
                    saveBtnLoader.style.display = 'inline-flex';
                    saveBtnLoader.style.alignItems = 'center';
                } else {
                    console.error('Button elements not found for SDG5:', {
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