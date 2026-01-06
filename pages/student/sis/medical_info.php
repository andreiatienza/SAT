<?php include '../../../process/sis/sis_retrieve_backend/stud_medic_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/sis_css/medic_info.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    
</head>


<body>

    <div class="medic-card">
        <h2>Medical and Nutritional</h2>
        <p>Click below to fill out your student information. <br>Ensure all details are correct</p>
        <button onclick="medicopenPopup()">Open Form</button>
    </div>

    <div class="medicpopup" id="medicpopupForm">
        <div class="medic-container">
            <span class="close" onclick="medicclosePopup()">&times;</span>
            <form action="../../../process/sis/submit_medical_information.php" method="POST">
                <div class="medic-form">
                    <h3>Medical Information</h3>
                    <div class="medic-form-group">
                        <label for="height">Height (m)</label>
                        <input type="number" name="height" id="height" value="<?php echo htmlspecialchars($height); ?>"
                            min="0" step="any" required>
                    </div>

                    <div class="medic-form-group">
                        <label for="weight">Weight (kg)</label>
                        <input type="number" name="weight" id="weight" value="<?php echo htmlspecialchars($weight); ?>"
                            min="0" required>
                    </div>

                    <div class="medic-form-group">
                        <label for="blood">Blood Type</label>
                        <input type="text" name="blood" id="blood" value="<?php echo htmlspecialchars($blood_type); ?>"
                            required>
                    </div>


                    <div class="medic-form-group">
                        <label for="disability">Are you a person with a disability?</label>
                        <select id="disability" name="disability" required>
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($person_with_disability == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($person_with_disability == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="medic-form-group">
                        <label for="med-cert">Do you have a medical certificate as proof of your disability?</label>
                        <select id="med-cert" name="med_cert" required>
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($disability == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($disability == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="N/A" <?php if ($disability == 'N/A')
                                echo 'selected'; ?>>N/A</option>
                        </select>
                    </div>
                    <div class="med-condition-field">
                        <label for="disable">Check all that apply</label>
                        <div class="condition-field">
                            <div class="checkbox-container">

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="condition[]" value="Psychiatric Disorder" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Psychiatric Disorder", $data['condition'])) ? 'checked' : ''; ?>>
                                    Psychiatric Disorder
                                </label><br>

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="condition[]" value="chronic illness" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("chronic illness", $data['condition'])) ? 'checked' : ''; ?>>
                                    Disability caused by chronic illness (Diabetes, cancer, kidney-failure)
                                </label><br>

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="condition[]" value="Learning disability" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Learning disability", $data['condition'])) ? 'checked' : ''; ?>>
                                    Learning disability
                                </label><br>

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="condition[]"
                                        value="Visual Disability (Total Blindness; Partial Blindness; Low-vision)" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Visual Disability (Total Blindness; Partial Blindness; Low-vision)", $data['condition'])) ? 'checked' : ''; ?>>
                                    Visual Disability (Total Blindness; Partial Blindness; Low-vision)
                                </label><br>

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="condition[]" value="Orthopedic/Locomotor Disability"
                                        <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Orthopedic/Locomotor Disability", $data['condition'])) ? 'checked' : ''; ?>>
                                    Orthopedic/Locomotor Disability
                                </label><br>

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="condition[]" value="Communication Disability" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Communication Disability", $data['condition'])) ? 'checked' : ''; ?>>
                                    Communication Disability
                                </label><br>

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="condition[]" value="Congenital" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Congenital", $data['condition'])) ? 'checked' : ''; ?>>
                                    Congenital
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="medic-form-group">
                        <label for="pwd-id">Do you have a PWD ID?</label>
                        <select id="pwd-id" name="pwd_id">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($pwd_id == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($pwd_id == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="N/A" <?php if ($pwd_id == 'N/A')
                                echo 'selected'; ?>>N/A</option>
                        </select>
                    </div>

                    <div class="medic-form-group">
                        <label for="pwd-id-no">If yes, please provide ID No</label>
                        <input type="text" id="pwd-id-no" value="<?php echo htmlspecialchars($pwd_id_no); ?>"
                            name="pwd_id_no">
                    </div>



                    <div class="medic-form-group">
                        <label for="medical-treatment">Have you received medical treatment, surgery, therapy, or
                            counseling in
                            the past?</label>
                        <select id="medical-treatment" name="medical_treatment">
                            <<option value="" selected disabled hidden>
                                </option>
                                <option value="Yes" <?php if ($past_med_treatment == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($past_med_treatment == 'No')
                                    echo 'selected'; ?>>No
                                </option>
                        </select>
                    </div>

                    <p>If yes, please list them below:</p>


                    <fieldset class="medical-table">
                        <legend>List of received medical treatment, surgery, therapy, or counseling</legend>

                        <br>
                        <div class="add-medical-condition">
                            <button type="button" id="add-medical-condition-btn" onclick="addMedicalCondition()">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>

                        <table id="medical-condition-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Medical Condition</th>
                                    <th>Age</th>
                                    <th>Year</th>
                                    <th>Hospital/Clinic Name</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($condition)): ?>
                                    <?php foreach ($condition as $treatments): ?>
                                        <tr>
                                            <td><input type="number" name="condition num[]"
                                                    value="<?php echo htmlspecialchars($treatments['condition_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="condition_name[]"
                                                    value="<?php echo htmlspecialchars($treatments['condition_name']); ?>" />
                                            </td>
                                            <td><input type="number" min="0" name="age[]"
                                                    value="<?php echo htmlspecialchars($treatments['age']); ?>" /></td>
                                            <td><input type="number" min="0" name="year[]"
                                                    value="<?php echo htmlspecialchars($treatments['year']); ?>" /></td>
                                            <td><input type="text" name="hospital_clinic[]"
                                                    value="<?php echo htmlspecialchars($treatments['hospital_clinic']); ?>" />
                                            </td>
                                            <td>
                                                <select name="status[]">
                                                    <option value="" hidden></option>
                                                    <option value="Confined" <?php echo ($treatments['status'] === 'Confined') ? 'selected' : ''; ?>>Confined</option>
                                                    <option value="Outpatient" <?php echo ($treatments['status'] === 'Outpatient') ? 'selected' : ''; ?>>
                                                        Outpatient</option>
                                                </select>
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-med-condition"
                                                        onclick="deleteMedicalCondition(this)">&times;</div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-info">
                                        <td colspan="6">No available information</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset><br>


                    <div class="medic-form-group">
                        <label for="current-medical-condition">Do you have any current medical condition?</label>
                        <select id="current-medical-condition" name="current_medical_condition">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($curr_med_condition == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($curr_med_condition == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="medic-form-group current-medical-condition-info">
                        <label for="med-condition-details">If yes, please specify:</label>
                        <input type="text" id="med-condition-details"
                            value="<?php echo htmlspecialchars($condition_spec); ?>"
                            name="med_condition_details"></input>
                    </div>


                    <div class="medic-form-group">
                        <label for="family-medical-history">Do you have a family history of medical and/or
                            psychological
                            problems?</label>
                        <select id="family-medical-history" name="family_medical_history">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($med_history == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($med_history == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="medic-form-group family-medical-history-info">
                        <label for="family-medical-history-details">If yes, please specify:</label>
                        <input type="text" id="family-medical-history-details"
                            value="<?php echo htmlspecialchars($history_spec); ?>"
                            name="family_history_details"></input>
                    </div>

                    <div class="medic-form-group">
                        <label for="current-medications">Are you currently taking any medications?</label>
                        <select id="current-medications" name="current_medications">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($curr_take_med == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($curr_take_med == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <p>If yes, please list them below:</p>

                    <fieldset class="list-meds">
                        <legend>List of Medications</legend>

                        <br>
                        <div class="add-meds-list">
                            <button type="button" id="add-meds-list-btn" onclick="addMedList()">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>

                        <table id="meds-list-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Medication</th>
                                    <th>Dosage</th>
                                    <th>Frequency</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($medlist)): ?>
                                    <?php foreach ($medlist as $medlists): ?>
                                        <tr>
                                            <td><input type="number" name="med_num[]"
                                                    Value="<?php echo htmlspecialchars($medlists['medical_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="medication[]"
                                                    value="<?php echo htmlspecialchars($medlists['medication_name']); ?>" />
                                            </td>
                                            <td><input type="text" name="dosage[]"
                                                    value="<?php echo htmlspecialchars($medlists['dosage']); ?>" />
                                            </td>
                                            <td><input type="text" name="frequency[]"
                                                    value="<?php echo htmlspecialchars($medlists['frequency']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-medlist"
                                                        onclick="deleteMedList(this);">&times;</div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-medication">
                                        <td colspan="6">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset><br>

                    <div class="problems-group">
                        <label for="problems-cause" class="problems-cause">Indicate which might have
                            applied during your childhood and/or adolescence</label>
                    
                    <div class="problem-field">
                        <div class="problem-checkbox-container">
                            <label for="checkbox-inline">
                                <input type="checkbox" name="condition[]" value="Psychiatric Disorder" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Psychiatric Disorder", $data['condition'])) ? 'checked' : ''; ?>>
                                Psychiatric Disorder
                            </label><br>

                            <label for="checkbox-inline">
                                <input type="checkbox" name="condition[]" value="chronic illness" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("chronic illness", $data['condition'])) ? 'checked' : ''; ?>>
                                Disability caused by chronic illness (Diabetes, cancer, kidney-failure)
                            </label><br>

                            <label for="checkbox-inline">
                                <input type="checkbox" name="condition[]" value="Learning disability" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Learning disability", $data['condition'])) ? 'checked' : ''; ?>>
                                Learning disability
                            </label><br>

                            <label for="checkbox-inline">
                                <input type="checkbox" name="condition[]"
                                    value="Visual Disability (Total Blindness; Partial Blindness; Low-vision)" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Visual Disability (Total Blindness; Partial Blindness; Low-vision)", $data['condition'])) ? 'checked' : ''; ?>>
                                Visual Disability (Total Blindness; Partial Blindness; Low-vision)
                            </label><br>

                            <label for="checkbox-inline">
                                <input type="checkbox" name="condition[]" value="Orthopedic/Locomotor Disability" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Orthopedic/Locomotor Disability", $data['condition'])) ? 'checked' : ''; ?>>
                                Orthopedic/Locomotor Disability
                            </label><br>

                            <label for="checkbox-inline">
                                <input type="checkbox" name="condition[]" value="Communication Disability" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Communication Disability", $data['condition'])) ? 'checked' : ''; ?>>
                                Communication Disability
                            </label><br>

                            <label for="checkbox-inline">
                                <input type="checkbox" name="condition[]" value="Congenital" <?php echo (isset($data['condition']) && is_array($data['condition']) && in_array("Congenital", $data['condition'])) ? 'checked' : ''; ?>>
                                Congenital
                            </label>
                            </div>
                        </div>
                    </div>

                    <section class="pwd">
                        <h2></h2>

                        <div class="medic-form-group">
                            <label for="fam-abuse">Have you experience any kind of abuse from the family
                                members?</label>
                            <select id="fam-abuse" name="fam_abuse">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($fam_abuse == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($fam_abuse == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($fam_abuse == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="fam-group">
                            <label for="abuse">If yes, what type of abuse?</label>
                            <div class="fam-field">
                                <div class="fam-checkbox-container">
                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="fam_abuse_type[]" value="Physical Abuse" <?php echo (isset($data['fam_abuse_type']) && is_array($data['fam_abuse_type']) && in_array("Physical Abuse", $data['fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Physical Abuse
                                    </label><br>

                                    <label class="fam-checkbox-inline">
                                        <input type="checkbox" name="fam_abuse_type[]"
                                            value="Psychological/Emotional Abuse" <?php echo (isset($data['fam_abuse_type']) && is_array($data['fam_abuse_type']) && in_array("Psychological/Emotional Abuse", $data['fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Psychological/Emotional Abuse
                                    </label><br>

                                    <label class="fam-checkbox-inline">
                                        <input type="checkbox" name="fam_abuse_type[]" value="Sexual Abuse" <?php echo (isset($data['fam_abuse_type']) && is_array($data['fam_abuse_type']) && in_array("Sexual Abuse", $data['fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Sexual Abuse
                                    </label><br>

                                    <label class="fam-checkbox-inline">
                                        <input type="checkbox" name="fam_abuse_type[]" value="Verbal Abuse" <?php echo (isset($data['fam_abuse_type']) && is_array($data['fam_abuse_type']) && in_array("Verbal Abuse", $data['fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Verbal Abuse
                                    </label><br>

                                    <label class="fam-checkbox-inline">
                                        <input type="checkbox" name="fam_abuse_type[]" value="Economic Abuse" <?php echo (isset($data['fam_abuse_type']) && is_array($data['fam_abuse_type']) && in_array("Economic Abuse", $data['fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Economic Abuse
                                    </label><br>

                                    <label class="fam-checkbox-inline">
                                        <input type="checkbox" name="fam_abuse_type[]" value="Prefer not to say" <?php echo (isset($data['fam_abuse_type']) && is_array($data['fam_abuse_type']) && in_array("Prefer not to say", $data['fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Prefer not to say
                                    </label><br>

                                    <label class="fam-checkbox-inline">
                                        <input type="checkbox" name="fam_abuse_type[]" value="Others" <?php echo (isset($data['fam_abuse_type']) && is_array($data['fam_abuse_type']) && in_array("Others", $data['fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Others
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="medic-form-group">
                            <label for="fam-other">If others, Please specify</label>
                            <input type="text" name="fam_other" value="<?php echo htmlspecialchars($fam_others); ?>"
                                id="fam-other"></input>
                        </div>

                        <div class="medic-form-group">
                            <label for="fam-report">Did you report it to the authorities?</label>
                            <select id="fam-report" name="fam_report">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($fam_report == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($fam_report == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($fam_report == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>


                    </section>

                    <section class="partner-abuse">
                        <h2></h2>

                        <div class="medic-form-group">
                            <label for="partner-abuse">Have you experience any kind of abuse from your former and/or
                                current
                                partner?</label>
                            <select id="partner-abuse" name="partner_abuse">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($partner_abuse == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($partner_abuse == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($partner_abuse == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="partner-group">
                            <label for="partnet-abuse">If yes, what type of abuse?</label>
                            <div class="partner-field">
                                <div class="partner-checkbox-container">
                                    <label class="partner-checkbox-inline">
                                        <input type="checkbox" name="partner_abuse_type[]" value="Physical Abuse" <?php echo (isset($data['partner_abuse_type']) && is_array($data['partner_abuse_type']) && in_array("Physical Abuse", $data['partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Physical Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="partner_abuse_type[]"
                                            value="Psychological/Emotional Abuse" <?php echo (isset($data['partner_abuse_type']) && is_array($data['partner_abuse_type']) && in_array("Psychological/Emotional Abuse", $data['partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Psychological/Emotional Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="partner_abuse_type[]" value="Sexual Abuse" <?php echo (isset($data['partner_abuse_type']) && is_array($data['partner_abuse_type']) && in_array("Sexual Abuse", $data['partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Sexual Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="partner_abuse_type[]" value="Verbal Abuse" <?php echo (isset($data['partner_abuse_type']) && is_array($data['partner_abuse_type']) && in_array("Verbal Abuse", $data['partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Verbal Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="partner_abuse_type[]" value="Economic Abuse" <?php echo (isset($data['partner_abuse_type']) && is_array($data['partner_abuse_type']) && in_array("Economic Abuse", $data['partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Economic Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="partner_abuse_type[]" value="Prefer not to say"
                                            <?php echo (isset($data['partner_abuse_type']) && is_array($data['partner_abuse_type']) && in_array("Prefer not to say", $data['partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Prefer not to say
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="partner_abuse_type[]" value="Others" <?php echo (isset($data['partner_abuse_type']) && is_array($data['partner_abuse_type']) && in_array("Others", $data['partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Others
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="medic-form-group">
                            <label for="partner-other">If others, Please specify</label>
                            <input type="text" name="partner_other"
                                value="<?php echo htmlspecialchars($partner_other); ?>" id="partner-other"></input>
                        </div>

                        <div class="medic-form-group">
                            <label for="partner-report">Did you report it to the authorities?</label>
                            <select id="partner-report" name="partner_report">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($partner_report == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($partner_report == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($partner_report == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>
                    </section>

                    <section class="other-abuse">
                        <h2></h2>

                        <div class="medic-form-group">
                            <label for="other-people">Have you experience any kind of abuse from other
                                people?</label>
                            <select id="other-people" name="people_abuse">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($people_abuse == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($people_abuse == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($people_abuse == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="people-group">
                            <label for="people-abuse">If yes, what type of abuse?</label>
                            <div class="people-field">
                                <div class="people-checkbox-container">
                                    <label class="people-checkbox-inline">
                                        <input type="checkbox" name="people_abuse_type[]" value="Physical Abuse" <?php echo (isset($data['people_abuse_type']) && is_array($data['people_abuse_type']) && in_array("Physical Abuse", $data['people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Physical Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="people_abuse_type[]"
                                            value="Psychological/Emotional Abuse" <?php echo (isset($data['people_abuse_type']) && is_array($data['people_abuse_type']) && in_array("Psychological/Emotional Abuse", $data['people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Psychological/Emotional Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="people_abuse_type[]" value="Sexual Abuse" <?php echo (isset($data['people_abuse_type']) && is_array($data['people_abuse_type']) && in_array("Sexual Abuse", $data['people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Sexual Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="people_abuse_type[]" value="Verbal Abuse" <?php echo (isset($data['people_abuse_type']) && is_array($data['people_abuse_type']) && in_array("Verbal Abuse", $data['people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Verbal Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="people_abuse_type[]" value="Economic Abuse" <?php echo (isset($data['people_abuse_type']) && is_array($data['people_abuse_type']) && in_array("Economic Abuse", $data['people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Economic Abuse
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="people_abuse_type[]" value="Prefer not to say"
                                            <?php echo (isset($data['people_abuse_type']) && is_array($data['people_abuse_type']) && in_array("Prefer not to say", $data['people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Prefer not to say
                                    </label><br>

                                    <label class="checkbox-inline">
                                        <input type="checkbox" name="people_abuse_type[]" value="Others" <?php echo (isset($data['people_abuse_type']) && is_array($data['people_abuse_type']) && in_array("Others", $data['people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Others
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="medic-form-group">
                            <label for="people-other">If others, Please specify</label>
                            <input type="text" name="people_other"
                                value="<?php echo htmlspecialchars($people_other); ?>" id="people-other"></input>
                        </div>

                        <div class="medic-form-group">
                            <label for="people-report">Did you report it to the authorities?</label>
                            <select id="people-report" name="people_report">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($people_report == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($people_report == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($people_report == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="trusted-person">Did you confide the abuse with any trusted person?</label>
                            <select id="trusted-person" name="trusted_person">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($confide == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($confide == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($confide == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                    </section>

                    <section class="sex-info">
                        <h2></h2>

                        <div class="medic-form-group">
                            <label for="sex-active">Are you sexually active?</label>
                            <select id="sex-active" name="sex_active">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($sexually_active == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($sexually_active == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($sexually_active == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="HIV-AIDS">Have you ever been tested for HIV/AIDS?</label>
                            <select id="HIV-AIDS" name="HIV_AIDS">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($tested_hiv_aids == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($tested_hiv_aids == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($tested_hiv_aids == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="HIV-test">How many months ago was the most recent HIV test?</label>
                            <select id="HIV-test" name="HIV_test">
                                <option value="" selected disabled hidden></option>
                                <option value="N/A" <?php if ($month_tested_hiv == 'N/A')
                                    echo 'selected'; ?>>
                                    N/A</option>
                                <option value="Less than 1 year ago" <?php if ($month_tested_hiv == 'Less than 1 year ago')
                                    echo 'selected'; ?>>Less than 1 year ago</option>
                                <option value="1 year ago or more" <?php if ($month_tested_hiv == '1 year ago or more')
                                    echo 'selected'; ?>>1 year ago or more</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="result">Did you get the result?</label>
                            <select id="result" name="result">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($get_hiv_result == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($get_hiv_result == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Not Applicable" <?php if ($get_hiv_result == 'Not Applicable')
                                    echo 'selected'; ?>>Not Applicable</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="test-loc">Where was the test done?</label>
                            <select id="test-loc" name="test_loc">
                                <option value="N/A" <?php if ($where_hiv_test == 'N/A')
                                    echo 'selected'; ?>>N/A
                                </option>
                                <option value="Public Sector" <?php if ($where_hiv_test == 'Public Sector')
                                    echo 'selected'; ?>>Public Sector</option>
                                <option value="Private Sector" <?php if ($where_hiv_test == 'Private Sector')
                                    echo 'selected'; ?>>Private Sector</option>
                                <option value="Others" <?php if ($where_hiv_test == 'Others')
                                    echo 'selected'; ?>>
                                    Others
                                </option>
                                <option value="Not Applicable" <?php if ($where_hiv_test == 'Not Applicable')
                                    echo 'selected'; ?>>Not Applicable</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="other-loc">If others, Please specify</label>
                            <input type="text" name="other_loc"
                                value="<?php echo htmlspecialchars($hiv_others_specify); ?>" id="other-loc"></input>
                        </div>

                        <div class="medic-form-group">
                            <label for="pregnant">Are you currently pregnant?</label>
                            <select id="pregnant" name="pregnant">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($pregnant == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($pregnant == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($pregnant == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="preg-month">If yes, how many months?</label>
                            <select id="preg-month" name="preg_month">
                                <option value="" selected disabled hidden></option>
                                <option value="N/A" <?php if ($preg_months == 'N/A')
                                    echo 'selected'; ?>>N/A
                                </option>
                                <option value="Less than a month" <?php if ($preg_months == 'Less than a month')
                                    echo 'selected'; ?>>Less than a month</option>
                                <option value="1-3 months" <?php if ($preg_months == '1-3 months')
                                    echo 'selected'; ?>>1-3
                                    months</option>
                                <option value="4-6 months" <?php if ($preg_months == '4-6 months')
                                    echo 'selected'; ?>>4-6
                                    months</option>
                                <option value="7-9 months" <?php if ($preg_months == '7-9 months')
                                    echo 'selected'; ?>>7-9
                                    months</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="given-birth">Have you ever given birth?</label>
                            <select id="given-birth" name="given_birth">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($given_birth == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($given_birth == 'No')
                                    echo 'selected'; ?>>No</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="birth-times">If yes, how many times have you given birth?</label>
                            <select id="birth-times" name="birth_times">
                                <option value="" selected disabled hidden></option>
                                <option value="N/A" <?php if ($time_given_birth == 'N/A')
                                    echo 'selected'; ?>>N/A
                                </option>
                                <option value="Once" <?php if ($time_given_birth == 'Once')
                                    echo 'selected'; ?>>Once
                                </option>
                                <option value="Twice" <?php if ($time_given_birth == 'Twice')
                                    echo 'selected'; ?>>
                                    Twice
                                </option>
                                <option value="Thrice or more" <?php if ($time_given_birth == 'Thrice or more')
                                    echo 'selected'; ?>>Thrice or more</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="preg-loss">With pregnancy loss?</label>
                            <select id="preg-loss" name="preg_loss">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($pregnancy_loss == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($pregnancy_loss == 'No')
                                    echo 'selected'; ?>>No</option>
                            </select>
                        </div>

                        <div class="medic-form-group">
                            <label for="impregnated">Have you ever impregnated anyone?</label>
                            <select id="impregnated" name="impregnated">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($impregnated == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($impregnated == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($impregnated == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>
                    </section>

                    <h3>Nutritional Information</h3>

                    <div class="medic-form-group">
                        <label for="food-security">In the last 12 months, did you or other adults in your household
                            ever
                            cut the
                            size of your meals or skip meals because there wasn't enough money for food?</label>
                        <select id="food-security" name="food_security">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($cut_skip == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($cut_skip == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>
                    <div class="medic-form-group">
                        <label for="eating-less">In the last 12 months, did you ever eat less than you felt you
                            should
                            because
                            there wasn't enough money for food?</label>
                        <select id="eating-less" name="eating_less">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($eat_less == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($eat_less == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>
                    <div class="medic-form-group">
                        <label for="hunger">In the last 12 months, were you ever hungry but didn't eat because there
                            wasn't
                            enough money for food?</label>
                        <select id="hunger" name="hunger">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($did_not_eat == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($did_not_eat == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>
                    <div class="medic-form-group">
                        <label for="weight-loss">In the last 12 months, did you lose weight because there wasn't
                            enough
                            money
                            for food?</label>
                        <select id="weight-loss" name="weight_loss">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($lose_weight == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($lose_weight == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <button type="button" class="medic-submit-btn" onclick="studMedicConfirm()">Submit</button>

            </form>
        </div>
    </div>
    </div>

    
    

    




</body>

</html>