<?php include '../../../process/eis/eis_retrieve_backend/emp_personal_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/eis_css/emp_personal.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    


</head>

<body>
    <div class="empcard">
        <h2>Personal Information</h2>
        <p>Click below to fill out your employee information. <br>Ensure all details are correct</p>
        <button onclick="openPopup()">Open Form</button>
    </div>


    <div class="emppopup" id="emppopupForm">
        <div class="emp-personal-container">
            <span class="close" onclick="closePopup()">&times;</span>
            <h3>Employee Information Sheet (EIS)</h3>
            <form action="" method="POST">
                <div class="emp-personal-form">
                    <h3>Personal Information</h3>
                    <div class="emp-personal-form-group">
                        <label for="emp-first-name">First Name:</label>
                        <input type="text" id="emp-first-name" value="<?php echo htmlspecialchars($emp_first_name); ?>"
                            name="emp_first_name">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-middle-name">Middle Name:</label>
                        <input type="text" id="emp-middle-name"
                            value="<?php echo htmlspecialchars($emp_middle_name); ?>" name="emp_middle_name">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-last-name">Last Name:</label>
                        <input type="text" id="emp-last-name" value="<?php echo htmlspecialchars($emp_last_name); ?>"
                            name="emp_last_name">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-sr-code">Employee ID:</label>
                        <input type="text" id="emp-sr-code" value="<?php echo htmlspecialchars($emp_sr_code); ?>"
                            name="emp_sr_code">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-date-of-birth">Date of Birth:</label>
                        <input type="date" id="emp-date-of-birth"
                            value="<?php echo htmlspecialchars($emp_birthdate); ?>" name="emp_date_of_birth">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-place-birth">Place of Birth:</label>
                        <input type="text" id="emp-place-birth"
                            value="<?php echo htmlspecialchars($emp_birth_place); ?>" name="emp_place_birth">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-sex">Sex:</label>
                        <select id="emp-sex" name="emp_sex">
                            <option value="" selected disabled hidden></option>
                            <option value="Male" <?php if ($emp_sex == 'Male')
                                echo 'selected'; ?>>Male</option>
                            <option value="Female" <?php if ($emp_sex == 'Female')
                                echo 'selected'; ?>>Female</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-civil-status">Civil Status:</label>
                        <select id="emp-civil-status" name="emp_civil_status">
                            <option value="" selected disabled hidden></option>
                            <option value="Single" <?php if ($emp_civil_stats == 'Single')
                                echo 'selected'; ?>>Single
                            </option>
                            <option value="Married" <?php if ($emp_civil_stats == 'Married')
                                echo 'selected'; ?>>Married
                            </option>
                            <option value="Annulled/Divorced" <?php if ($emp_civil_stats == 'Annulled/Divorced')
                                echo 'selected'; ?>>Annulled/Divorced</option>
                            <option value="Legally Separated" <?php if ($emp_civil_stats == 'Legally Separated')
                                echo 'selected'; ?>>Legally Separated</option>
                            <option value="Widowed" <?php if ($emp_civil_stats == 'Widowed')
                                echo 'selected'; ?>>Widowed
                            </option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-citizenship">Citizenship:</label>
                        <select id="emp-citizenship" name="emp_citizenship">
                            <option value="" selected disabled hidden></option>
                            <option value="Filipino" <?php if ($emp_citizenship == 'Filipino')
                                echo 'selected'; ?>>
                                Filipino</option>
                            <option value="Non-Filipino" <?php if ($emp_citizenship == 'Non-Filipino')
                                echo 'selected'; ?>>Non-Filipino</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-dual-citizen">Dual Citizenship:</label>
                        <select id="emp-dual-citizen" name="emp_dual_citizen">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_dual_citizen == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_dual_citizen == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <p>*If dual citizen, please indicate the countries</p>

                    <div class="emp-personal-form-group">
                        <label for="emp-country-one">Country 1:</label>
                        <select id="emp-country-one" name="emp_country_one">
                            <option value="">Select a country</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-country-two">Country 2:</label>
                        <select id="emp-country-two" name="emp_country_two">
                            <option value="">Select a country</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-religion">Religion:</label>
                        <select id="emp-religion" name="emp_religion">
                            <option value="" selected disabled hidden>Select an option</option>
                            <option value="Aglipayan" <?php if ($emp_religion == 'Aglipayan')
                                echo 'selected'; ?>>
                                Aglipayan</option>
                            <option value="Born Again" <?php if ($emp_religion == 'Born Again')
                                echo 'selected'; ?>>Born
                                Again</option>
                            <option value="Buddhism" <?php if ($emp_religion == 'Buddhism')
                                echo 'selected'; ?>>Buddhism
                            </option>
                            <option value="Hinduism" <?php if ($emp_religion == 'Hinduism')
                                echo 'selected'; ?>>Hinduism
                            </option>
                            <option value="Iglesia ni Cristo" <?php if ($emp_religion == 'Iglesia ni Cristo')
                                echo 'selected'; ?>>Iglesia ni Cristo</option>
                            <option value="Islam" <?php if ($emp_religion == 'Islam')
                                echo 'selected'; ?>>Islam</option>
                            <option value="Jehovah's Witnesses" <?php if ($emp_religion == "Jehovah's Witnesses")
                                echo 'selected'; ?>>Jehovah's Witnesses</option>
                            <option value="Latter-Day Saints" <?php if ($emp_religion == 'Latter-Day Saints')
                                echo 'selected'; ?>>Latter-Day Saints</option>
                            <option value="Protestant" <?php if ($emp_religion == 'Protestant')
                                echo 'selected'; ?>>
                                Protestant</option>
                            <option value="Roman Catholic" <?php if ($emp_religion == 'Roman Catholic')
                                echo 'selected'; ?>>Roman Catholic</option>
                            <option value="Seventh-day Adventists" <?php if ($emp_religion == 'Seventh-day Adventists')
                                echo 'selected'; ?>>Seventh-day Adventists</option>
                            <option value="Others" <?php if ($emp_religion == 'Others')
                                echo 'selected'; ?>>Others
                            </option>
                            <option value="None" <?php if ($emp_religion == 'None')
                                echo 'selected'; ?>>None</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-telephone">Telephone</label>
                        <input type="tel" id="emp-telephone" value="<?php echo htmlspecialchars($emp_telephone); ?>"
                            name="emp_telephone">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-mobile">Mobile</label>
                        <input type="text" id="emp-mobile" value="<?php echo htmlspecialchars($emp_mobile); ?>"
                            name="emp_mobile">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-email">Email</label>
                        <input type="text" id="emp-email" value="<?php echo htmlspecialchars($emp_email); ?>"
                            name="emp_email">
                    </div>


                    <fieldset class="emp-ids">
                        <legend>Valid IDs</legend>

                        <div class="emp-personal-form-group">
                            <label for="emp-gsis-na">Not Applicable</label>
                            <input class="gsis-na" type="checkbox" id="emp-gsis-na" name="emp_gsis_na">
                            <br>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-gsis-id">GSIS ID No.</label>
                            <input type="text" id="emp-gsis-id" value="<?php echo htmlspecialchars($emp_gsis); ?>"
                                name="emp_gsis_id">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-sss-na">Not Applicable</label>
                            <input class="sss-na" type="checkbox" id="emp-sss-na" name="emp_sss_na">
                            <br>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-sss-id">SSS ID No.</label>
                            <input type="text" id="emp-sss-id" value="<?php echo htmlspecialchars($emp_sss); ?>"
                                name="emp_sss_id">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-pagibig-na">Not Applicable</label>
                            <input class="pagibig-na" type="checkbox" id="emp-pagibig-na" name="emp_pagibig_na">
                            <br>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-pagibig-id">Pag-IBIG ID No.</label>
                            <input type="text" id="emp-pagibig-id" value="<?php echo htmlspecialchars($emp_pagibig); ?>"
                                name="emp_pagibig_id">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-philhealth-na">Not Applicable</label>
                            <input class="philhealth-na" type="checkbox" id="emp-philhealth-na"
                                name="emp_philhealth_na">
                            <br>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-philhealth-id">PhilHealth ID No.</label>
                            <input type="text" id="emp-philhealth-id"
                                value="<?php echo htmlspecialchars($emp_philhealth); ?>" name="emp_philhealth_id">
                        </div>
                    </fieldset><br>

                    <fieldset class="personal-address">
                        <legend>Permanent Address</legend>
                        <div class="emp-personal-form-group">
                            <label for="emp-per-province">Province:</label>
                            <input type="text" id="emp-per-province"
                                value="<?php echo htmlspecialchars($emp_per_prov); ?>" name="emp_per_province">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-per-city">City/Municipality:</label>
                            <input type="text" id="emp-per-city" value="<?php echo htmlspecialchars($emp_per_city); ?>"
                                name="emp_per_city">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-per-brgy">Barangay:</label>
                            <input type="text" id="emp-per-brgy" value="<?php echo htmlspecialchars($emp_per_brgy); ?>"
                                name="emp_per_brgy">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-per-home">Home</label>
                            <input type="text" id="emp-per-home" value="<?php echo htmlspecialchars($emp_per_home); ?>"
                                name="emp_per_home">
                        </div>
                    </fieldset><br>

                    <fieldset class="personal-pre-address">
                        <legend>Present Address</legend>
                        <div class="emp-personal-form-group">
                            <label for="emp-pre-province">Province:</label>
                            <input type="text" id="emp-pre-province"
                                value="<?php echo htmlspecialchars($emp_pre_prov); ?>" name="emp_pre_province">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-pre-city">City/Municipality:</label>
                            <input type="text" id="emp-pre-city" value="<?php echo htmlspecialchars($emp_pre_city); ?>"
                                name="emp_pre_city">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-pre-brgy">Barangay:</label>
                            <input type="text" id="emp-pre-brgy" value="<?php echo htmlspecialchars($emp_pre_brgy); ?>"
                                name="emp_pre_brgy">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-pre-home">Home</label>
                            <input type="text" id="emp-pre-home" value="<?php echo htmlspecialchars($emp_pre_home); ?>"
                                name="emp_pre_home">
                        </div>
                    </fieldset><br>

                    <div class="emp-personal-form-group">
                        <label for="emp-lgbtqia-member">Are you a member of LGBTQIA+?</label>
                        <select id="emp-lgbtqia-member" name="emp_lgbtqia_member">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_lgbtq == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" selected disabled hidden></option>
                            <option value="No" <?php if ($emp_lgbtq == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="Prefer not to say" <?php if ($emp_lgbtq == 'Prefer not to say')
                                echo 'selected'; ?>>Prefer not to say</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-hand-dominance">Which hand do you primarily use for writing?</label>
                        <select id="emp-hand-dominance" name="emp_hand_dominance">
                            <option value="" selected disabled hidden></option>
                            <option value="Left" <?php if ($emp_hand_writing == 'Left')
                                echo 'selected'; ?>>Left</option>
                            <option value="Right" <?php if ($emp_hand_writing == 'Right')
                                echo 'selected'; ?>>Right
                            </option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-indigenous-group">Are you a member of any indigenous group?</label>
                        <select id="emp-indigenous-group" name="emp_indigenous_group">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_indigenous_member == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_indigenous_member == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-indigenous">If yes, please identify:</label>
                        <input type="text" id="emp-indigenous"
                            value="<?php echo htmlspecialchars($emp_indigenous_tribe); ?>" name="emp_indigenous">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-displaced-person">Are you an internally displaced person?</label>
                        <select id="emp-displaced-person" name="emp_displaced_person">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_internally_displaced == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_internally_displaced == 'No')
                                echo 'selected'; ?>>No
                            </option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-displaced">If yes, please provide some details:</label>
                        <input type="text" id="emp-displaced"
                            value="<?php echo htmlspecialchars($emp_displaced_details); ?>" name="emp_displaced">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-refugee">Are you a refugee?</label>
                        <select id="emp-refugee" name="emp_refugee">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_refugee == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_refugee == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-type-refugee">If yes, what type of refugee?</label>
                        <input type="text" id="emp-type-refugee"
                            value="<?php echo htmlspecialchars($emp_refugee_type); ?>" name="emp_type_refugee">
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-country-refugee">If yes, from what country?</label>
                        <select id="emp-country-refugee" name="emp_country_refugee">
                            <option value="">Select a country</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-foreign-student">Are you a foreign employee?</label>
                        <select id="emp-foreign-student" name="emp_foreign_student">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_foreign_student == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_foreign_student == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-personal-form-group">
                        <label for="emp-country-stud">If yes, from what country?</label>
                        <select id="emp-country-stud" name="emp_country_stud">
                            <option value="">Select a country</option>
                        </select>
                    </div>

                    <fieldset class="emp-personal-spouse">
                        <legend>Spouse Information</legend>

                        <div class="emp-personal-form-group">
                            <label for="emp-no-spouse">Not Applicable</label>
                            <input class="no-spouse" type="checkbox" id="emp-no-spouse" name="emp_no_spouse">
                            <br><br>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-spouse-name">Spouse's Name</label>
                            <input type="text" id="emp-spouse-name"
                                value="<?php echo htmlspecialchars($emp_spouse_name); ?>" name="emp_spouse_name">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-spouse-birth">Date of Birth: </label>

                            <?php if ($emp_spouse_birthday == "0000-00-00"): ?>
                                <!-- Show "N/A" Text Input if the date is 0000-00-00 -->
                                <input type="text" id="emp-spouse-birth-na" value="N/A" name="emp_spouse_birth_na" disabled>
                                <!-- Hidden Date Input -->
                                <input type="date" id="emp-spouse-birth" name="emp_spouse_birth" style="display: none;">
                            <?php else: ?>
                                <!-- Show Date Input if a valid date is present -->
                                <input type="date" id="emp-spouse-birth"
                                    value="<?php echo htmlspecialchars($emp_spouse_birthday); ?>" name="emp_spouse_birth">
                                <!-- Hidden "N/A" Text Input -->
                                <input type="text" id="emp-spouse-birth-na" value="N/A" name="emp_spouse_birth_na"
                                    style="display: none;" disabled>
                            <?php endif; ?>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-spouse-no">Contact Number:<br>
                                <small>Format: ****-***-****</small>
                            </label>
                            <input type="tel" id="emp-spouse-no"
                                value="<?php echo htmlspecialchars($emp_spouse_contact_no); ?>" name="emp_spouse_no"
                                autocomplete="false">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-spouse-educ">Highest Educational Attainment: </label>
                            <input type="text" id="emp-spouse-educ"
                                value="<?php echo htmlspecialchars($emp_spouse_high_educ_attainment); ?>"
                                name="emp_spouse_educ">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-spouse-work">Nature of Work: </label>
                            <input type="text" id="emp-spouse-work"
                                value="<?php echo htmlspecialchars($emp_spouse_work_nature); ?>" name="emp_spouse_work">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-spouse-emp">Location of Employment: </label>
                            <input type="text" id="emp-spouse-emp"
                                value="<?php echo htmlspecialchars($emp_spouse_employment_location); ?>"
                                name="emp_spouse_emp">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-spouse-marital">Marital Status:</label>
                            <select id="emp-spouse-marital" name="emp_spouse_marital">
                                <option value="" selected disabled hidden></option>
                                <option value="Married" <?php if ($emp_spouse_marital == 'Married')
                                    echo 'selected'; ?>>
                                    Married</option>
                                <option value="Unmarried and Living Together" <?php if ($emp_spouse_marital == 'Unmarried and Living Together')
                                    echo 'selected'; ?>>Unmarried and Living Together</option>
                                <option value="Separated" <?php if ($emp_spouse_marital == 'Separated')
                                    echo 'selected'; ?>>Separated</option>
                                <option value="Annulled/Divorced" <?php if ($emp_spouse_marital == 'Annulled/Divorced')
                                    echo 'selected'; ?>>Annulled/Divorced</option>
                                <option value="Widowed" <?php if ($emp_spouse_marital == 'Widowed')
                                    echo 'selected'; ?>>
                                    Widowed</option>
                                <option value="Not Applicable" <?php if ($emp_spouse_marital == 'Not Applicable')
                                    echo 'selected'; ?>>Not Applicable</option>
                            </select>
                        </div>


                    </fieldset><br>

                    <fieldset class="emp-personal-children">
                        <legend>Children Information</legend>
                        <div class="emp-personal-form-group">
                            <label for="emp-no-child">Not Applicable</label>
                            <input class="emp-no-child" type="checkbox" id="emp-no-child" name="emp_no_child"><br><br>
                        </div>

                        <div class="add-child">
                            <button type="button" id="add-child-btn" onclick="addChildRow()">
                                <i class="fa-solid fa-user-plus"></i> Add child..
                            </button>
                        </div>
                        <br>


                        <table id="emp-child-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Full Name</th>
                                    <th>Date of Birth</th>
                                    <th>Age</th>
                                    <th>School/Company</th>
                                    <th>Highest Educational Attainment</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($child)): ?>
                                    <?php foreach ($child as $children): ?>
                                        <tr>
                                            <td><input type="number" name="emp_child_num[]"
                                                    value="<?php echo htmlspecialchars($children['emp_child_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="emp_child_name[]"
                                                    value="<?php echo htmlspecialchars($children['emp_child_name']); ?>" /></td>
                                            <td><input type="date" name="emp_child_dob[]"
                                                    value="<?php echo htmlspecialchars($children['emp_child_birthday']); ?>" />
                                            </td>
                                            <td><input type="number" name="emp_child_age[]"
                                                    value="<?php echo htmlspecialchars($children['emp_child_age']); ?>" /></td>
                                            <td><input type="text" name="emp_child_school[]"
                                                    value="<?php echo htmlspecialchars($children['emp_child_school_company']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_child_education[]"
                                                    value="<?php echo htmlspecialchars($children['emp_child_high_educ_attainment']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-child"
                                                        onclick="deleteChlid(this)">&times;</div>
                                            </td>

                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-child">
                                        <td colspan="7">No siblings information available.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table><br>

                        <div class="emp-personal-form-group">
                            <label for="emp-solo-parent">Are you a solo parent? :</label>
                            <select id="emp-solo-parent" name="emp_solo_parent">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_solo_parent == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($emp_solo_parent == 'No')
                                    echo 'selected'; ?>>No</option>
                            </select>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-solo-parent-id">Do you have a Solo Parent ID?</label>
                            <select id="emp-solo-parent-id" name="emp_solo_parent_id">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_solo_parent_id == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($emp_solo_parent_id == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="N/A" hidden <?php if ($emp_solo_parent_id == 'N/A')
                                    echo 'selected'; ?>>N/A
                                </option>
                            </select>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-id-no">If yes, please provide ID No.:</label>
                            <input type="text" id="emp-id-no" value="<?php echo htmlspecialchars($emp_parent_id_no); ?>"
                                name="emp_id_no">
                        </div>
                    </fieldset><br>

                    <fieldset class="emp-personal-parent">
                        <legend>Parent's Information</legend>
                        <h4>Father</h4>
                        <div class="emp-personal-form-group">
                            <label for="emp-no-father">Not Applicable</label>
                            <input class="emp-no-father" type="checkbox" name="emp_no_father">
                            <br><br>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-name">Father's Name:</label>
                            <input type="text" id="emp-fathers-name"
                                value="<?php echo htmlspecialchars($emp_father_name); ?>" name="emp_fathers_name">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-age">Age:</label>
                            <input type="text" id="emp-fathers-age"
                                value="<?php echo htmlspecialchars($emp_father_age); ?>" name="emp_fathers_age">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-living">Living:</label>
                            <select id="emp-fathers-living" name="emp_fathers_living">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_father_living == 'Yes')
                                    echo 'selected'; ?>>Yes </option>
                                <option value="No" <?php if ($emp_father_living == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="N/A" <?php if ($emp_father_living == 'N/A')
                                    echo 'selected'; ?>>N/A</option>
                            </select>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-mobile-number">Mobile Number:</label>
                            <input type="tel" id="emp-fathers-mobile-number"
                                value="<?php echo htmlspecialchars($emp_father_mobile_no); ?>"
                                name="emp_fathers_mobile_number">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-educational-attainment">Highest Educational Attainment:</label>
                            <select id="emp-fathers-educational-attainment" name="emp-fathers-educational-attainment">
                                <option value="" selected disabled hidden></option>
                                <option value="N/A" <?php if ($emp_father_high_educ_attainment == 'N/A')
                                    echo 'selected'; ?>>N/A</option>
                                <option value="Pre-elementary Graduate" <?php if ($emp_father_high_educ_attainment == 'Pre-elementary Graduate')
                                    echo 'selected'; ?>>
                                    Pre-elementary Graduate</option>
                                <option value="Elementary Graduate" <?php if ($emp_father_high_educ_attainment == 'Elementary Graduate')
                                    echo 'selected'; ?>>
                                    Elementary Graduate</option>
                                <option value="Junior High School Graduate" <?php if ($emp_father_high_educ_attainment == 'Junior High School Graduate')
                                    echo 'selected'; ?>>Junior High School Graduate</option>
                                <option value="Senior High School Graduate" <?php if ($emp_father_high_educ_attainment == 'Senior High School Graduate')
                                    echo 'selected'; ?>>Senior High School Graduate</option>
                                <option value="Trade / Vocational Course Graduate" <?php if ($emp_father_high_educ_attainment == 'Trade / Vocational Course Graduate')
                                    echo 'selected'; ?>>Trade / Vocational Course Graduate</option>
                                <option value="College Undergraduate" <?php if ($emp_father_high_educ_attainment == 'College Undergraduate')
                                    echo 'selected'; ?>>
                                    College Undergraduate</option>
                                <option value="College Graduate" <?php if ($emp_father_high_educ_attainment == 'College Graduate')
                                    echo 'selected'; ?>>College Graduate</option>
                                <option value="With MA/MS Units" <?php if ($emp_father_high_educ_attainment == 'With MA/MS Units')
                                    echo 'selected'; ?>>With MA/MS Units</option>
                                <option value="Master’s Degree" <?php if ($emp_father_high_educ_attainment == 'Master’s Degree')
                                    echo 'selected'; ?>>Master’s Degree</option>
                                <option value="With Doctorate Units" <?php if ($emp_father_high_educ_attainment == 'With Doctorate Units')
                                    echo 'selected'; ?>>With Doctorate Units</option>
                                <option value="Doctorate" <?php if ($emp_father_high_educ_attainment == 'Doctorate')
                                    echo 'selected'; ?>>Doctorate</option>
                                <option value="Post Doctorate" <?php if ($emp_father_high_educ_attainment == 'Post Doctorate')
                                    echo 'selected'; ?>>Post Doctorate</option>
                            </select>
                        </div>


                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-nature-of-work">Nature of Work:</label>
                            <input type="text" id="emp-fathers-nature-of-work"
                                value="<?php echo htmlspecialchars($emp_father_work_nature); ?>"
                                name="emp-fathers-nature-of-work">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-name-of-company-business">Name of Company/Business:</label>
                            <input type="text" id="emp-fathers-name-of-company-business"
                                value="<?php echo htmlspecialchars($emp_father_company_business_name); ?>"
                                name="emp-fathers-name-of-company-business">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-office-number">Office Number:</label>
                            <input type="text" id="emp-fathers-office-number"
                                value="<?php echo htmlspecialchars($emp_father_office_no); ?>"
                                name="emp-fathers-office-number">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-location-of-employment-business">Location of
                                Employment/Business:</label>
                            <input type="text" id="emp-fathers-location-of-employment-business"
                                value="<?php echo htmlspecialchars($emp_father_loc_employ_business); ?>"
                                name="emp-fathers-location-of-employment-business">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-fathers-country">If OFW, what country?</label>
                            <select id="emp-fathers-country" name="emp-fathers-country">
                                <option value="">Select a country</option>
                            </select>
                        </div>

                        <h4>Mother</h4>
                        <div class="emp-personal-form-group">
                            <label for="emp-no_mother"> Not Applicable</label>
                            <input class="emp-no_mother" type="checkbox" name="emp_no_mother">
                            <br><br>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-mothers-name">Mother's Name:</label>
                            <input type="text" id="emp-mothers-name"
                                value="<?php echo htmlspecialchars($emp_mother_name); ?>" name="emp-mothers-name">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-mothers-age">Age:</label>
                            <input type="text" id="emp-mothers-age"
                                value="<?php echo htmlspecialchars($emp_mother_age); ?>" name="emp-mothers-age">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-mother-living">Living:</label>
                            <select id="emp-mother-living" name="emp-mother-living">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_mother_living == 'Yes')
                                    echo 'selected'; ?>>Yes </option>
                                <option value="No" <?php if ($emp_mother_living == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="N/A" <?php if ($emp_mother_living == 'N/A')
                                    echo 'selected'; ?>>N/A </option>
                            </select>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp-mothers-mobile-number">Mobile Number:</label>
                            <input type="text" id="emp-mothers-mobile-number"
                                value="<?php echo htmlspecialchars($emp_mother_mobile_no); ?>"
                                name="emp-mothers-mobile-number">
                        </div>


                        <div class="emp-personal-form-group">
                            <label for="emp_mothers-educational-attainment">Highest Educational Attainment:</label>
                            <select id="emp_mothers-educational-attainment" name="emp_mothers-educational-attainment">
                                <option value="" selected disabled hidden></option>
                                <option value="N/A" <?php if ($emp_mother_high_educ_attainment == 'N/A')
                                    echo 'selected'; ?>>N/A</option>
                                <option value="Pre-elementary Graduate" <?php if ($emp_mother_high_educ_attainment == 'Pre-elementary Graduate')
                                    echo 'selected'; ?>>
                                    Pre-elementary Graduate</option>
                                <option value="Elementary Graduate" <?php if ($emp_mother_high_educ_attainment == 'Elementary Graduate')
                                    echo 'selected'; ?>>
                                    Elementary Graduate</option>
                                <option value="Junior High School Graduate" <?php if ($emp_mother_high_educ_attainment == 'Junior High School Graduate')
                                    echo 'selected'; ?>>Junior High School Graduate</option>
                                <option value="Senior High School Graduate" <?php if ($emp_mother_high_educ_attainment == 'Senior High School Graduate')
                                    echo 'selected'; ?>>Senior High School Graduate</option>
                                <option value="Trade / Vocational Course Graduate" <?php if ($emp_mother_high_educ_attainment == 'Trade / Vocational Course Graduate')
                                    echo 'selected'; ?>>Trade / Vocational Course Graduate</option>
                                <option value="College Undergraduate" <?php if ($emp_mother_high_educ_attainment == 'College Undergraduate')
                                    echo 'selected'; ?>>
                                    College Undergraduate</option>
                                <option value="College Graduate" <?php if ($emp_mother_high_educ_attainment == 'College Graduate')
                                    echo 'selected'; ?>>College Graduate</option>
                                <option value="With MA/MS Units" <?php if ($emp_mother_high_educ_attainment == 'With MA/MS Units')
                                    echo 'selected'; ?>>With MA/MS Units</option>
                                <option value="Master’s Degree" <?php if ($emp_mother_high_educ_attainment == 'Master’s Degree')
                                    echo 'selected'; ?>>Master’s Degree</option>
                                <option value="With Doctorate Units" <?php if ($emp_mother_high_educ_attainment == 'With Doctorate Units')
                                    echo 'selected'; ?>>With Doctorate Units</option>
                                <option value="Doctorate" <?php if ($emp_mother_high_educ_attainment == 'Doctorate')
                                    echo 'selected'; ?>>Doctorate</option>
                                <option value="Post Doctorate" <?php if ($emp_mother_high_educ_attainment == 'Post Doctorate')
                                    echo 'selected'; ?>>Post Doctorate</option>
                            </select>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_mothers-nature-of-work">Nature of Work:</label>
                            <input type="text" id="emp_mothers-nature-of-work" name="emp_mothers-nature-of-work"
                                value="<?php echo htmlspecialchars($emp_mother_work_nature); ?>">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_mothers-name-of-company-business">Name of Company/Business:</label>
                            <input type="text" id="emp_mothers-name-of-company-business"
                                name="emp_mothers-name-of-company-business"
                                value="<?php echo htmlspecialchars($emp_mother_company_business); ?>">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_mothers-office-number">Office Number:</label>
                            <input type="text" id="emp_mothers-office-number" name="emp_mothers-office-number"
                                value="<?php echo htmlspecialchars($emp_mother_office_no); ?>">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_mothers-location-of-employment-business">Location of
                                Employment/Business:</label>
                            <input type="text" id="emp_mothers-location-of-employment-business"
                                name="emp_mothers-location-of-employment-business"
                                value="<?php echo htmlspecialchars($emp_mother_loc_employ_business); ?>">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_mothers-country">If OFW, what country?</label>
                            <select id="emp-mothers-country" name="emp-mothers-country">
                                <option value="">Select a country</option>
                            </select>
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_parent-marital-status">Parent’s Marital Status:</label>
                            <select id="emp_parent-marital-status" name="emp_parent-marital-status">
                                <option value="" selected disabled hidden></option>
                                <option value="Married" <?php if ($emp_parents_marital_status == 'Married')
                                    echo 'selected'; ?>>Married</option>
                                <option value="Unmarried and Living Together" <?php if ($emp_parents_marital_status == 'Unmarried and Living Together')
                                    echo 'selected'; ?>>
                                    Unmarried and Living Together</option>
                                <option value="Separated" <?php if ($emp_parents_marital_status == 'Separated')
                                    echo 'selected'; ?>>Separated</option>
                                <option value="Annulled/Divorced" <?php if ($emp_parents_marital_status == 'Annulled/Divorced')
                                    echo 'selected'; ?>>
                                    Annulled/Divorced</option>
                                <option value="Widowed" <?php if ($emp_parents_marital_status == 'Widowed')
                                    echo 'selected'; ?>>Widowed</option>
                                <option value="Not Applicable" <?php if ($emp_parents_marital_status == 'Not Applicable')
                                    echo 'selected'; ?>>Not Applicable</option>
                            </select>
                        </div>


                    </fieldset><br>

                    <fieldset class="emp-personal-siblings">
                        <legend>Siblings Information</legend>

                        <div class="emp-personal-form-group">
                            <label for="emp_only_child">Not Applicable</label>
                            <input class="only_child" type="checkbox" id="emp_only_child"
                                name="emp_not_applicable"><br><br>
                        </div>

                        <table id="siblingsInfoTable">
                            <div class="add-sibling">
                                <button type="button" id="add-sibling-btn" onclick="addSiblingRow()">
                                    <i class="fa-solid fa-user-plus"></i> Add siblings..
                                </button>
                            </div>
                            <br>

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Full Name</th>
                                    <th>Date of Birth</th>
                                    <th>Age</th>
                                    <th>School/Company</th>
                                    <th>Highest Educational Attainment</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($siblings)): ?>
                                    <?php foreach ($siblings as $sibling): ?>
                                        <tr>
                                            <td><input type="number" name="emp_siblings_num[]"
                                                    value="<?php echo htmlspecialchars($sibling['emp_siblings_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="emp_siblings_name[]"
                                                    value="<?php echo htmlspecialchars($sibling['emp_siblings_name']); ?>" />
                                            </td>
                                            <td><input type="date" name="emp_siblings_dob[]"
                                                    value="<?php echo htmlspecialchars($sibling['emp_siblings_birthday']); ?>" />
                                            </td>
                                            <td><input type="number" name="emp_siblings_age[]"
                                                    value="<?php echo htmlspecialchars($sibling['emp_siblings_age']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_siblings_school[]"
                                                    value="<?php echo htmlspecialchars($sibling['emp_siblings_school_company']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_siblings_education[]"
                                                    value="<?php echo htmlspecialchars($sibling['emp_siblings_high_educ_attainment']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-siblings"
                                                        onclick="deleteSibling(this)">&times;</div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-siblings">
                                        <td colspan="7">**No available information **</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                    </fieldset><br>

                    <fieldset class="emp-personal-contact">
                        <legend>Contact details in case of emergency</legend>
                        <br>

                        <div class="emp-personal-form-group">
                            <label for="emp_person-name">Person</label>
                            <input type="text" id="emp_person-name" name="emp_person_name"
                                value="<?php echo htmlspecialchars($emp_contact_person); ?>">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_person-relation">Relation</label>
                            <input type="text" id="emp_person-relation" name="emp_person_relation"
                                value="<?php echo htmlspecialchars($emp_contact_relation); ?>">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_person-telno">Telephone No.</label>
                            <input type="text" id="emp_person-telno" name="emp_person_telno"
                                value="<?php echo htmlspecialchars($emp_contact_tel); ?>">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_person-mobile">Mobile No.</label>
                            <input type="text" id="emp_person-mobile" name="emp_person_mobile"
                                value="<?php echo htmlspecialchars($emp_contact_mobile); ?>">
                        </div>

                        <div class="emp-personal-form-group">
                            <label for="emp_personal-address">Address</label>
                            <input type="text" id="emp_personal-address" name="emp_personal_address"
                                value="<?php echo htmlspecialchars($emp_contact_add); ?>">
                        </div>
                    </fieldset><br>

                    <button type="button" class="personal-submit-btn" onclick="empPersonalConfirm()">Submit</button>



            </form>

        </div>
    </div>

    </div>

    
    
    
    

    

    
    
    
</body>

</html>