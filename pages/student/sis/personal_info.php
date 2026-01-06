<?php include '../../../process/sis/sis_retrieve_backend/stud_personal_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/sis_css/personal_info.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    
</head>

<body>
    <div class="card">
        <h2>Personal Information</h2>
        <p>Click below to fill out your student information. <br>Ensure all details are correct</p>
        <button onclick="openPopup()">Open Form</button>
    </div>
    <div class="popup" id="popupForm">
        <div class="personal-container">
            <span class="close" onclick="closePopup()">&times;</span>
            <h3>Student Information Sheet (SIS)</h3>
            <form method="POST">
                <div class="personal-form">
                    <h3>Personal Information</h3>

                    <div class="personal-form-group">
                        <label for="first-name">First Name:</label>
                        <input type="text" id="first-name" value="<?php echo htmlspecialchars($first_name); ?>"
                            name="first_name">
                    </div>

                    <div class="personal-form-group">
                        <label for="middle-name">Middle Name:</label>
                        <input type="text" id="middle-name" value="<?php echo htmlspecialchars($middle_name); ?>"
                            name="middle_name">
                    </div>

                    <div class="personal-form-group">
                        <label for="last_name">Last Name:</label>
                        <input type="text" id="last_name" value="<?php echo htmlspecialchars($last_name); ?>"
                            name="last_name">
                    </div>

                    <div class="personal-form-group">
                        <label for="sr-code">SR Code:</label>
                        <input type="text" id="sr-code" value="<?php echo htmlspecialchars($sr_code); ?>"
                            name="sr-code">
                    </div>

                    <div class="personal-form-group">
                        <label for="program">Program:</label>
                        <select id="program" name="program">
                            <option value="" selected disabled hidden></option>
                            <option value="Bachelor of Public Administration" <?php if ($program == 'Bachelor of Public Administration')
                                echo 'selected'; ?>>Bachelor of Public Administration
                            </option>
                            <option value="Bachelor of Science Business Administration Major in Human Resource Management" <?php if ($program == 'Bachelor of Science Business Administration Major in Human Resource Management')
                                echo 'selected'; ?>>Bachelor of Science Business Administration Major in Human Resource Management
                            </option>
                            <option value="Bachelor of Science Business Administration Major in Marketing Resource Management" <?php if ($program == 'Bachelor of Science Business Administration Major in Marketing Resource Management')
                                echo 'selected'; ?>>Bachelor of Science Business Administration Major in Marketing Resource Management
                            </option>
                            <option value=" Bachelor of Science Business Administration Major in Operations Management" <?php if ($program == ' Bachelor of Science Business Administration Major in Operations Management')
                                echo 'selected'; ?>> Bachelor of Science Business Administration Major in Operations Management
                            </option>
                            <option value="Bachelor of Science in Management Accounting" <?php if ($program == 'Bachelor of Science in Management Accounting')
                                echo 'selected'; ?>>Bachelor of Science in Management Accounting
                            </option>
                            <option value="Bachelor of Science in Psychology" <?php if ($program == 'Bachelor of Science in Psychology')
                                echo 'selected'; ?>>Bachelor of Science in Psychology
                            </option>
                            <option value="Bachelor of Arts in Communication" <?php if ($program == 'Bachelor of Arts in Communication')
                                echo 'selected'; ?>>Bachelor of Arts in Communication
                            </option>
                            <option value="Bachelor of Science in Industrial Engineering" <?php if ($program == 'Bachelor of Science in Industrial Engineering')
                                echo 'selected'; ?>>Bachelor of Science in Industrial Engineering
                            </option>
                            <option value="Bachelor of Industrial Technology - Electrical Technology" <?php if ($program == 'Bachelor of Industrial Technology - Electrical Technology')
                                echo 'selected'; ?>>Bachelor of Industrial Technology - Electrical Technology
                            </option>
                            <option value="Bachelor of Industrial Technology - Electronics Technology" <?php if ($program == 'Bachelor of Industrial Technology - Electronics Technology')
                                echo 'selected'; ?>>Bachelor of Industrial Technology - Electronics Technology
                            </option>
                            <option value="Bachelor of Industrial Technology - Instrumental and Control Technology" <?php if ($program == 'Bachelor of Industrial Technology - Instrumental and Control Technology')
                                echo 'selected'; ?>>Bachelor of Industrial Technology - Instrumental and Control Technology
                            </option>
                            <option value="Bachelor of Industrial Technology - Computer Technology" <?php if ($program == 'Bachelor of Industrial Technology - Computer Technology')
                                echo 'selected'; ?>>Bachelor of Industrial Technology - Computer Technology
                            </option>
                            <option value="Bachelor of Science in Computer Science" <?php if ($program == 'Bachelor of Science in Computer Science')
                                echo 'selected'; ?>>Bachelor of Science in Computer Science
                            </option>
                            <option value="Bachelor of Science in Information Technology" <?php if ($program == 'Bachelor of Science in Information Technology')
                                echo 'selected'; ?>>Bachelor of Science in Information Technology
                            </option>
                            <option value="Bachelor of Secondary Education Major in English" <?php if ($program == 'Bachelor of Secondary Education Major in English')
                                echo 'selected'; ?>>Bachelor of Secondary Education Major in English
                            </option>
                            <option value="Bachelor of Secondary Education Major in Mathematics" <?php if ($program == 'Bachelor of Secondary Education Major in Mathematics')
                                echo 'selected'; ?>>Bachelor of Secondary Education Major in Mathematics
                            </option>
                            <option value="Bachelor of Secondary Education Major in Sciences" <?php if ($program == 'Bachelor of Secondary Education Major in Sciences')
                                echo 'selected'; ?>>Bachelor of Secondary Education Major in Sciences
                            </option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="year-level">Year Level:</label>
                        <select id="year-level" name="year-level">
                            <option value="" selected disabled hidden></option>
                            <option value="First Year" <?php if ($year == 'First Year')
                                echo 'selected'; ?>>First Year
                            </option>
                            <option value="Second Year" <?php if ($year == 'Second Year')
                                echo 'selected'; ?>>Second Year
                            </option>
                            <option value="Third Year" <?php if ($year == 'Third Year')
                                echo 'selected'; ?>>Third Year
                            </option>
                            <option value="Fourth Year" <?php if ($year == 'Fourth Year')
                                echo 'selected'; ?>>Fourth Year
                            </option>
                             <option value="Fifth Year" <?php if ($year == 'Fifth Year')
                                echo 'selected'; ?>>Fifth Year
                            </option>

                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="date-of-birth">Date of Birth:</label>
                        <input type="date" id="date-of-birth" value="<?php echo htmlspecialchars($birthdate); ?>"
                            name="date-of-birth">
                    </div>

                    <div class="personal-form-group">
                        <label for="sex">Sex:</label>
                        <select id="sex" name="sex">
                            <option value="" selected disabled hidden></option>
                            <option value="Male" <?php if ($sex == 'Male')
                                echo 'selected'; ?>>Male</option>
                            <option value="Female" <?php if ($sex == 'Female')
                                echo 'selected'; ?>>Female</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="civil-status">Civil Status:</label>
                        <select id="civil-status" name="civil-status">
                            <option value="" selected disabled hidden></option>
                            <option value="Single" <?php if ($civil_stats == 'Single')
                                echo 'selected'; ?>>Single
                            </option>
                            <option value="Married" <?php if ($civil_stats == 'Married')
                                echo 'selected'; ?>>Married
                            </option>
                            <option value="Annulled/Divorced" <?php if ($civil_stats == 'Annulled/Divorced')
                                echo 'selected'; ?>>Annulled/Divorced</option>
                            <option value="Legally Separated" <?php if ($civil_stats == 'Legally Separated')
                                echo 'selected'; ?>>Legally Separated</option>
                            <option value="Widowed" <?php if ($civil_stats == 'Widowed')
                                echo 'selected'; ?>>Widowed
                            </option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="citizenship">Citizenship:</label>
                        <select id="citizenship" name="citizenship">
                            <option value="" selected disabled hidden></option>
                            <option value="Filipino" <?php if ($citizenship == 'Filipino')
                                echo 'selected'; ?>>
                                Filipino</option>
                            <option value="Non-Filipino" <?php if ($citizenship == 'Non-Filipino')
                                echo 'selected'; ?>>
                                Non-Filipino</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="dual-citizen">Dual Citizenship</label>
                        <select id="dual-citizen" name="dual-citizen">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($dual_citizen == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($dual_citizen == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>
                    <p>*If dual citizen, please indicate the countries</p>

                    <div class="personal-form-group">
                        <label for="country-one">Country 1</label>
                        <select id="country-one" name="country-one">
                            <option value="">Select a country</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="country-two">Country 2</label>
                        <select id="country-two" name="country-two">
                            <option value="">Select a country</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="religion">Religion</label>
                        <select id="religion" name="religion">
                            <option value="" selected disabled hidden>Select an option</option>
                            <option value="Aglipayan" <?php if ($religion == 'Aglipayan') echo 'selected'; ?>>Aglipayan</option>
                            <option value="Born Again" <?php if ($religion == 'Born Again') echo 'selected'; ?>>Born Again</option>
                            <option value="Buddhism" <?php if ($religion == 'Buddhism') echo 'selected'; ?>>Buddhism</option>
                            <option value="Hinduism" <?php if ($religion == 'Hinduism') echo 'selected'; ?>>Hinduism</option>
                            <option value="Iglesia ni Cristo" <?php if ($religion == 'Iglesia ni Cristo') echo 'selected'; ?>>Iglesia ni Cristo</option>
                            <option value="Islam" <?php if ($religion == 'Islam') echo 'selected'; ?>>Islam</option>
                            <option value="Jehovah's Witnesses" <?php if ($religion == "Jehovah's Witnesses") echo 'selected'; ?>>Jehovah's Witnesses</option>
                            <option value="Latter-Day Saints" <?php if ($religion == 'Latter-Day Saints') echo 'selected'; ?>>Latter-Day Saints</option>
                            <option value="Protestant" <?php if ($religion == 'Protestant') echo 'selected'; ?>>Protestant</option>
                            <option value="Roman Catholic" <?php if ($religion == 'Roman Catholic') echo 'selected'; ?>>Roman Catholic</option>
                            <option value="Seventh-day Adventists" <?php if ($religion == 'Seventh-day Adventists') echo 'selected'; ?>>Seventh-day Adventists</option>
                            <option value="Others" <?php if ($religion == 'Others') echo 'selected'; ?>>Others</option>
                            <option value="None" <?php if ($religion == 'None') echo 'selected'; ?>>None</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="telephone">Telephone</label>
                        <input type="tel" id="telephone" value="<?php echo htmlspecialchars($telephone); ?>"
                            name="telephone">
                    </div>

                    <div class="personal-form-group">
                        <label for="mobile">Mobile</label>
                        <input type="text" id="mobile" value="<?php echo htmlspecialchars($mobile); ?>" name="mobile">
                    </div>

                    <div class="personal-form-group">
                        <label for="email">Email</label>
                        <input type="text" id="email" value="<?php echo htmlspecialchars($email); ?>" name="email">
                    </div><br>

                    <fieldset class="personal-address">
                        <legend>Permanent Address</legend>
                        <div class="personal-form-group">
                            <label for="per-province">Province:</label>
                            <input type="text" id="per-province" value="<?php echo htmlspecialchars($per_prov); ?>"
                                name="per-province"></input>
                        </div>

                        <div class="personal-form-group">
                            <label for="per-city">City/Municipality:</label>
                            <input type="text" id="per-city" value="<?php echo htmlspecialchars($per_city); ?>"
                                name="per-city"></input>
                        </div>

                        <div class="personal-form-group">
                            <label for="per-brgy">Barangay:</label>
                            <input type="text" id="per-brgy" value="<?php echo htmlspecialchars($per_brgy); ?>"
                                name="per-brgy"></input>
                        </div>

                        <div class="personal-form-group">
                            <label for="per-home">Home</label>
                            <input type="text" id="per-home" value="<?php echo htmlspecialchars($per_home); ?>"
                                name="per-home"></input>
                        </div>

                    </fieldset><br>

                    <fieldset class="personal-pre-address">
                        <legend>Present Address</legend>
                        <div class="personal-form-group">
                            <label for="pre-province">Province:</label>
                            <input type="text" id="pre-province" value="<?php echo htmlspecialchars($pre_prov); ?>"
                                name="pre-province"></input>
                        </div>

                        <div class="personal-form-group">
                            <label for="pre-city">City/Municipality:</label>
                            <input type="text" id="pre-city" value="<?php echo htmlspecialchars($pre_city); ?>"
                                name="pre-city"></input>
                        </div>

                        <div class="personal-form-group">
                            <label for="pre-brgy">Barangay:</label>
                            <input type="text" id="pre-brgy" value="<?php echo htmlspecialchars($pre_brgy); ?>"
                                name="pre-brgy"></input>
                        </div>

                        <div class="personal-form-group">
                            <label for="pre-home">Home</label>
                            <input type="text" id="pre-home" value="<?php echo htmlspecialchars($pre_home); ?>"
                                name="pre-home"></input>
                        </div>
                    </fieldset><br>


                    <div class="personal-form-group">
                        <label for="lgbtqia-member">Are you a member of LGBTQIA+?</label>
                        <select id="lgbtqia-member" name="lgbtqia-member">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($lgbtq == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" selected disabled hidden></option>
                            <option value="No" <?php if ($lgbtq == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="Prefer not to say" <?php if ($lgbtq == 'Prefer not to say')
                                echo 'selected'; ?>>Prefer not to say</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="hand-dominance">Which hand do you primarily use for writing?</label>
                        <select id="hand-dominance" name="hand-dominance">
                            <option value="" selected disabled hidden></option>
                            <option value="Left" <?php if ($hand_writing == 'Left')
                                echo 'selected'; ?>>Left</option>
                            <option value="Right" <?php if ($hand_writing == 'Right')
                                echo 'selected'; ?>>Right
                            </option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="indigenous-group">Are you a member of any indigenous group?</label>
                        <select id="indigenous-group" name="indigenous-group">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($indigenous_member == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($indigenous_member == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="indigenous">If yes, please identify:</label>
                        <input type="text" id="indigenous" value="<?php echo htmlspecialchars($indigenous_tribe); ?>"
                            name="indigenous"></input>
                    </div>

                    <div class="personal-form-group">
                        <label for="displaced-person">Are you an internally displaced person?</label>
                        <select id="displaced-person" name="displaced-person">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($internally_displaced == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($internally_displaced == 'No')
                                echo 'selected'; ?>>No
                            </option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="displaced">If yes, please provide some details:</label>
                        <input type="text" id="displaced" value="<?php echo htmlspecialchars($displaced_details); ?>"
                            name="displaced"></input>
                    </div>

                    <div class="personal-form-group">
                        <label for="refugee">Are you a refugee?</label>
                        <select id="refugee" name="refugee">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($refugee == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($refugee == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="type-refugee">If yes, what type of refugee?</label>
                        <input type="text" id="type-refugee" value="<?php echo htmlspecialchars($refugee_type); ?>"
                            name="type-refugee"></input>
                    </div>

                    <div class="personal-form-group">
                        <label for="country-refugee">If yes, from what country?</label>
                        <select id="country-refugee" name="country-refugee">
                            <option value="">Select a country</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="foreign-student">Are you a foreign student?</label>
                        <select id="foreign-student" name="foreign-student">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($foreign_student == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($foreign_student == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="personal-form-group">
                        <label for="country-stud">If yes, from what country?</label>
                        <select id="country-stud" name="country-stud">
                            <option value="">Select a country</option>
                        </select>
                    </div>

                    <fieldset class="personal-spouse">
                        <legend>Spouse Information</legend>

                        <div class="personal-form-group">
                            <label for="no-spouse">Not Applicable</label>
                            <input class="no-spouse" type="checkbox" id="no-spouse" name="no_spouse">
                        </div>

                        <div class="personal-form-group">
                            <label for="spouse-name">Spouse's Name</label>
                            <input type="text" id="spouse-name" value="<?php echo htmlspecialchars($spouse_name); ?>"
                                name="spouse_name">
                        </div>

                        <div class="personal-form-group">
                            <label for="spouse-birth">Date of Birth: </label>
                            <?php if ($spouse_birthday == "0000-00-00"): ?>
                                <!-- Show "N/A" Text Input if the date is 0000-00-00 -->
                                <input type="text" id="spouse-birth-na" value="N/A" name="spouse_birth_na" disabled>
                                <!-- Hidden Date Input -->
                                <input type="date" id="spouse-birth" name="spouse_birth" style="display: none;">
                            <?php else: ?>
                                <!-- Show Date Input if a valid date is present -->
                                <input type="date" id="spouse-birth"
                                    value="<?php echo htmlspecialchars($spouse_birthday); ?>" name="spouse_birth">
                                <!-- Hidden "N/A" Text Input -->
                                <input type="text" id="spouse-birth-na" value="N/A" name="spouse_birth_na"
                                    style="display: none;" disabled>
                            <?php endif; ?>
                        </div>

                        <div class="personal-form-group">
                            <label for="spouse-no">Contact Number:<br>
                                <small>Format: ****-***-****</small>
                            </label>
                            <input type="tel" id="spouse-no" value="<?php echo htmlspecialchars($spouse_contact_no); ?>"
                                name="spouse_no" autocomplete="false">
                        </div>

                        <div class="personal-form-group">
                            <label for="spouse-educ">Highest Educational Attainment: </label>
                            <input type="text" id="spouse-educ"
                                value="<?php echo htmlspecialchars($spouse_high_educ_attainment); ?>"
                                name="spouse_educ">
                        </div>

                        <div class="personal-form-group">
                            <label for="spouse-work">Nature of Work: </label>
                            <input type="text" id="spouse-work"
                                value="<?php echo htmlspecialchars($spouse_work_nature); ?>" name="spouse_work">
                        </div>

                        <div class="personal-form-group">
                            <label for="spouse-emp">Location of Employment: </label>
                            <input type="text" id="spouse-emp"
                                value="<?php echo htmlspecialchars($spouse_employment_location); ?>" name="spouse_emp">
                        </div>

                    </fieldset><br>

                    <fieldset class="personal-children">
                        <legend>Children Information</legend>
                        <div class="personal-form-group">
                            <label for="no-child">Not Applicable</label>
                            <input type="checkbox" class="no-child" id="no-child" name="no_child">
                        </div>
                        <div class="add-child">
                            <button type="button" id="add-child-btn" onclick="addChildRow()">
                                <i class="fa-solid fa-user-plus"></i> Add child..
                            </button>
                        </div>
                        <br>

                        <table id="add-child-table">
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
                                            <td><input type="number" name="child_num[]"
                                                    value="<?php echo htmlspecialchars($children['child_num']) ?>" readonly />
                                            </td>
                                            <td><input type="text" name="child_name[]"
                                                    value="<?php echo htmlspecialchars($children['child_name']); ?>" /></td>
                                            <td><input type="date" name="child_dob[]"
                                                    value="<?php echo htmlspecialchars($children['child_birthday']); ?>" /></td>
                                            <td><input type="number" name="child_age[]"
                                                    value="<?php echo htmlspecialchars($children['child_age']); ?>" /></td>
                                            <td><input type="text" name="child_school[]"
                                                    value="<?php echo htmlspecialchars($children['child_school_company']); ?>" />
                                            </td>
                                            <td><input type="text" name="child_education[]"
                                                    value="<?php echo htmlspecialchars($children['child_high_educ_attainment']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-child"
                                                        onclick="deleteChlid(this)">&times;</div>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-child">
                                        <td colspan="7">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <br>

                        <div class="personal-form-group">
                            <label for="solo-parent">Are you a solo parent? : </label>
                            <select id="solo-parent" name="solo-parent">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($solo_parent == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($solo_parent == 'No')
                                    echo 'selected'; ?>>No</option>
                            </select>
                        </div>

                        <div class="personal-form-group">
                            <label for="solo-parent-id">Do you have a Solo Parent ID? </label>
                            <select id="solo-parent-id" name="solo-parent-id">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($solo_parent_id == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($solo_parent_id == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="N/A" hidden <?php if ($solo_parent_id == 'N/A')
                                    echo 'selected'; ?>>N/A
                                </option>
                            </select>
                        </div>
                        <div class="personal-form-group">
                            <label for="id-no">If yes, please provide ID No.:</label>
                            <input type="text" id="id-no" value="<?php echo htmlspecialchars($parent_id_no); ?>"
                                name="id-no">
                        </div>
                    </fieldset><br>

                    <fieldset class="personal-parent">
                        <legend>Parent's Information</legend>
                        <h4>Father</h4>
                        <div class="personal-form-group">
                            <label for="no-father">Not Applicable</label>
                            <input class="no-father" type="checkbox" name="no_father">
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-name">Father's Name:</label>
                            <input type="text" id="fathers-name" value="<?php echo htmlspecialchars($father_name); ?>"
                                name="fathers_name">
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-age">Age:</label>
                            <input type="text" id="fathers-age" value="<?php echo htmlspecialchars($father_age); ?>"
                                name="fathers_age">
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-living">Living:</label>
                            <select id="fathers-living" name="fathers_living">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($father_living == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($father_living == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="N/A" hidden>N/A</option>
                            </select>
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-mobile-number">Mobile Number:</label>
                            <input type="tel" id="fathers-mobile-number"
                                value="<?php echo htmlspecialchars($father_mobile_no); ?>" name="fathers_mobile_number">
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-educational-attainment">Highest Educational Attainment:</label>
                            <select id="fathers-educational-attainment" name="fathers_educational_attainment">
                                <option value="" selected disabled hidden></option>
                                <option value="N/A" <?php if ($father_high_educ_attainment == 'N/A')
                                    echo 'selected'; ?>>
                                    N/A</option>
                                <option value="Pre-elementary Graduate" <?php if ($father_high_educ_attainment == 'Pre-elementary Graduate')
                                    echo 'selected'; ?>>
                                    Pre-elementary Graduate</option>
                                <option value="Elementary Graduate" <?php if ($father_high_educ_attainment == 'Elementary Graduate')
                                    echo 'selected'; ?>>
                                    Elementary Graduate</option>
                                <option value="Junior High School Graduate" <?php if ($father_high_educ_attainment == 'Junior High School Graduate')
                                    echo 'selected'; ?>>
                                    Junior High School Graduate</option>
                                <option value="Senior High School Graduate" <?php if ($father_high_educ_attainment == 'Senior High School Graduate')
                                    echo 'selected'; ?>>
                                    Senior High School Graduate</option>
                                <option value="Trade / Vocational Course Graduate" <?php if ($father_high_educ_attainment == 'Trade / Vocational Course Graduate')
                                    echo 'selected'; ?>>Trade / Vocational Course Graduate</option>
                                <option value="College Undergraduate" <?php if ($father_high_educ_attainment == 'College Undergraduate')
                                    echo 'selected'; ?>>
                                    College Undergraduate</option>
                                <option value="College Graduate" <?php if ($father_high_educ_attainment == 'College Graduate')
                                    echo 'selected'; ?>>College Graduate</option>
                                <option value="With MA/MS Units" <?php if ($father_high_educ_attainment == 'With MA/MS Units')
                                    echo 'selected'; ?>>With MA/MS Units</option>
                                <option value="Master's Degree" <?php if ($father_high_educ_attainment == "Master's Degree")
                                    echo 'selected'; ?>>Master's Degree</option>
                                <option value="With Doctorate Units" <?php if ($father_high_educ_attainment == 'With Doctorate Units')
                                    echo 'selected'; ?>>With Doctorate Units</option>
                                <option value="Doctorate" <?php if ($father_high_educ_attainment == 'Doctorate')
                                    echo 'selected'; ?>>Doctorate</option>
                                <option value="Post Doctorate" <?php if ($father_high_educ_attainment == 'Post Doctorate')
                                    echo 'selected'; ?>>Post Doctorate</option>
                            </select>
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-nature-of-work">Nature of Work:</label>
                            <input type="text" id="fathers-nature-of-work"
                                value="<?php echo htmlspecialchars($father_work_nature); ?>"
                                name="fathers_nature_of_work">
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-name-of-company-business">Name of Company/Business:</label>
                            <input type="text" id="fathers-name-of-company-business"
                                value="<?php echo htmlspecialchars($father_company_business_name); ?>"
                                name="fathers_name_of_company_business">
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-office-number">Office Number:</label>
                            <input type="text" id="fathers-office-number"
                                value="<?php echo htmlspecialchars($father_office_no); ?>" name="fathers_office_number">
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-location-of-employment-business">Location of
                                Employment/Business:</label>
                            <input type="text" id="fathers-location-of-employment-business"
                                value="<?php echo htmlspecialchars($father_loc_employ_business); ?>"
                                name="fathers_location_of_employment_business">
                        </div>

                        <div class="personal-form-group">
                            <label for="fathers-country">If OFW, what country? (Father)</label>
                            <select id="fathers-country" name="fathers-country">
                                <option value="">Select a country</option>
                            </select>
                        </div>


                        <h4>Mother</h4>
                        <div class="personal-form-group">
                            <label for="no_mother"> Not Applicable</label>
                            <input class="no_mother" type="checkbox" name="no_mother">
                        </div>

                        <div class="personal-form-group">
                            <label for="mothers-name">Mother's Name:</label>
                            <input type="text" id="mothers-name" value="<?php echo htmlspecialchars($mother_name); ?>"
                                name="mothers_name">
                        </div>

                        <div class="personal-form-group">
                            <label for="mothers-age">Age:</label>
                            <input type="text" id="mothers-age" value="<?php echo htmlspecialchars($mother_age); ?>"
                                name="mothers_age">
                        </div>

                        <div class="personal-form-group">
                            <label for="mother-living">Living:</label>
                            <select id="mother-living" name="mother_living">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($mother_living == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($mother_living == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="N/A" <?php if ($mother_living == 'N/A')
                                    echo 'selected'; ?>>N/A
                                </option>
                            </select>
                        </div>

                        <div class="personal-form-group">
                            <label for="mothers-mobile-number">Mobile Number:</label>
                            <input type="text" id="mothers-mobile-number"
                                value="<?php echo htmlspecialchars($mother_mobile_no); ?>" name="mothers_mobile_number">
                        </div>


                        <div class="personal-form-group">
                            <label for="mothers-educational-attainment">Highest Educational Attainment:</label>
                            <select id="mothers-educational-attainment" name="mothers_educational_attainment">
                                <option value="" selected disabled hidden></option>
                                <option value="N/A" <?php if ($mother_high_educ_attainment == 'N/A')
                                    echo 'selected'; ?>>
                                    N/A</option>
                                <option value="Pre-elementary Graduate" <?php if ($mother_high_educ_attainment == 'Pre-elementary Graduate')
                                    echo 'selected'; ?>>
                                    Pre-elementary Graduate</option>
                                <option value="Elementary Graduate" <?php if ($mother_high_educ_attainment == 'Elementary Graduate')
                                    echo 'selected'; ?>>
                                    Elementary Graduate</option>
                                <option value="Junior High School Graduate" <?php if ($mother_high_educ_attainment == 'Junior High School Graduate')
                                    echo 'selected'; ?>>
                                    Junior High School Graduate</option>
                                <option value="Senior High School Graduate" <?php if ($mother_high_educ_attainment == 'Senior High School Graduate')
                                    echo 'selected'; ?>>
                                    Senior High School Graduate</option>
                                <option value="Trade / Vocational Course Graduate" <?php if ($mother_high_educ_attainment == 'Trade / Vocational Course Graduate')
                                    echo 'selected'; ?>>Trade / Vocational Course Graduate</option>
                                <option value="College Undergraduate" <?php if ($mother_high_educ_attainment == 'College Undergraduate')
                                    echo 'selected'; ?>>
                                    College Undergraduate</option>
                                <option value="College Graduate" <?php if ($mother_high_educ_attainment == 'College Graduate')
                                    echo 'selected'; ?>>College Graduate</option>
                                <option value="With MA/MS Units" <?php if ($mother_high_educ_attainment == 'With MA/MS Units')
                                    echo 'selected'; ?>>With MA/MS Units</option>
                                <option value="Master's Degree" <?php if ($mother_high_educ_attainment == "Master's Degree")
                                    echo 'selected'; ?>>Master's Degree</option>
                                <option value="With Doctorate Units" <?php if ($mother_high_educ_attainment == 'With Doctorate Units')
                                    echo 'selected'; ?>>With Doctorate Units</option>
                                <option value="Doctorate" <?php if ($mother_high_educ_attainment == 'Doctorate')
                                    echo 'selected'; ?>>Doctorate</option>
                                <option value="Post Doctorate" <?php if ($mother_high_educ_attainment == 'Post Doctorate')
                                    echo 'selected'; ?>>Post Doctorate</option>
                            </select>
                        </div>

                        <div class="personal-form-group">
                            <label for="mothers-nature-of-work">Nature of Work:</label>
                            <input type="text" id="mothers-nature-of-work"
                                value="<?php echo htmlspecialchars($mother_work_nature); ?>"
                                name="mothers_nature_of_work">
                        </div>

                        <div class="personal-form-group">
                            <label for="mothers-name-of-company-business">Name of Company/Business:</label>
                            <input type="text" id="mothers-name-of-company-business"
                                value="<?php echo htmlspecialchars($mother_company_business); ?>"
                                name="mothers_name_of_company_business">
                        </div>

                        <div class="personal-form-group">
                            <label for="mothers-office-number">Office Number:</label>
                            <input type="text" id="mothers-office-number"
                                value="<?php echo htmlspecialchars($mother_office_no); ?>" name="mothers_office_number">
                        </div>

                        <div class="personal-form-group">
                            <label for="mothers-location-of-employment-business">Location of
                                Employment/Business:</label>
                            <input type="text" id="mothers-location-of-employment-business"
                                value="<?php echo htmlspecialchars($mother_loc_employ_business); ?>"
                                name="mothers_location_of_employment_business">
                        </div>

                        <div class="personal-form-group">
                            <label for="mothers-country">If OFW, what country? (Mother)</label>
                            <select id="mothers-country" name="mothers-country">
                                <option value="">Select a country</option>
                            </select>
                        </div>

                        <div class="personal-form-group">
                            <label for="parent-marital-status">Parent's Marital Status:</label>
                            <select id="parent-marital-status" name="parent_marital_status">
                                <option value="" selected disabled hidden></option>
                                <option value="Married" <?php if ($parents_marital_status == 'Married')
                                    echo 'selected'; ?>>Married</option>
                                <option value="Unmarried and Living Together" <?php if ($parents_marital_status == 'Unmarried and Living Together')
                                    echo 'selected'; ?>>
                                    Unmarried and Living Together</option>
                                <option value="Separated" <?php if ($parents_marital_status == 'Separated')
                                    echo 'selected'; ?>>Separated</option>
                                <option value="Annulled/Divorced" <?php if ($parents_marital_status == 'Annulled/Divorced')
                                    echo 'selected'; ?>>
                                    Annulled/Divorced</option>
                                <option value="Widowed" <?php if ($parents_marital_status == 'Widowed')
                                    echo 'selected'; ?>>Widowed</option>
                                <option value="Not Applicable" <?php if ($parents_marital_status == 'Not Applicable')
                                    echo 'selected'; ?>>Not Applicable</option>
                            </select>
                        </div>
                    </fieldset><br>

                    <fieldset class="personal-guardian">
                        <legend>Guardian Information</legend>
                        <div class="personal-form-group">
                            <label for="not-guardian"> Not Applicable</label>
                            <input class="not-guardian" id="not-guardian" type="checkbox" name="no_guardian">
                        </div>

                        <div class="personal-form-group">
                            <label for="guardian-name">Guardian's Name:</label>
                            <input type="text" id="guardian-name"
                                value="<?php echo htmlspecialchars($guardian_name); ?>" name="guardian_name">
                        </div>

                        <div class="personal-form-group">
                            <label for="guardian-home-address">Home Address:</label>
                            <input type="text" id="guardian-home-address"
                                value="<?php echo htmlspecialchars($guardian_home_address); ?>"
                                name="guardian_home_address">
                        </div>

                        <div class="personal-form-group">
                            <label for="guardian-home-phone-number">Home Phone Number:</label>
                            <input type="text" id="guardian-home-phone-number"
                                value="<?php echo htmlspecialchars($guardian_phone_no); ?>"
                                name="guardian_home_phone_number">
                        </div>

                        <div class="personal-form-group">
                            <label for="guardian-mobile-number">Mobile Number:</label>
                            <input type="text" id="guardian-mobile-number"
                                value="<?php echo htmlspecialchars($guardian_mobile_no); ?>"
                                name="guardian_mobile_number">
                        </div>

                        <div class="personal-form-group">
                            <label for="guardian-relationship">Relationship to you:</label>
                            <input type="text" id="guardian-relationship"
                                value="<?php echo htmlspecialchars($guardian_relationship); ?>"
                                name="guardian_relationship">
                        </div>

                    </fieldset><br>

                    <fieldset class="personal-siblings">
                        <legend>Siblings Information</legend>

                        <div class="personal-form-group">
                            <label for="only-child">Not Applicable</label>
                            <input type="checkbox" class="only-child" id="only-child" name="only_child"><br><br>
                        </div>

                        <div class="add-sibling">
                            <button type="button" id="add-sibling-btn" onclick="addSiblingRow()">
                                <i class="fa-solid fa-user-plus"></i> Add sibling..
                            </button>
                        </div><br>

                        <table id="siblings-table">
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
                                            <td><input type="number" name="siblings_num[]"
                                                    value="<?php echo htmlspecialchars($sibling['siblings_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="siblings_name[]"
                                                    value="<?php echo htmlspecialchars($sibling['siblings_name']); ?>" /></td>
                                            <td><input type="date" name="siblings_dob[]"
                                                    value="<?php echo htmlspecialchars($sibling['siblings_birthday']); ?>" />
                                            </td>
                                            <td><input type="number" name="siblings_age[]"
                                                    value="<?php echo htmlspecialchars($sibling['siblings_age']); ?>" /></td>
                                            <td><input type="text" name="siblings_school[]"
                                                    value="<?php echo htmlspecialchars($sibling['siblings_school_company']); ?>" />
                                            </td>
                                            <td><input type="text" name="siblings_education[]"
                                                    value="<?php echo htmlspecialchars($sibling['siblings_high_educ_attainment']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-siblings"
                                                        onclick="deleteSibling(this)">&times;</div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-siblings">
                                        <td colspan="7">No siblings information available.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset><br>

                    <button type="button" class="personal-submit-btn" onclick="studPersonalConfirm()">Submit</button>

            </form>


        </div>
    </div>

    </div>

    
    
    

    
    

    

    

    

</body>

</html>