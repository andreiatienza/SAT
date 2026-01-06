<?php include '../../../process/eis/eis_retrieve_backend/emp_medic_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet</title>
</head>
<link rel="stylesheet" href="../../../styles/eis_css/emp_medic.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
    integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />



<body>

    <div class="emp-medic-card">
        <h2>Medical and Nutritional</h2>
        <p>Click below to fill out your employee information. <br>Ensure all details are correct</p>
        <button onclick="medicopenPopup()">Open Form</button>
    </div>

    <div class="emp-medicpopup" id="empmedicpopupForm">
        <div class="emp-medic-container">
            <span class="close" onclick="medicclosePopup()">&times;</span>
            <form method="POST">
                <div class="emp-medic-form">
                    <h3>Medical Information</h3>
                    <div class="emp-medic-form-group">
                        <label for="emp-height">Height (m)</label>
                        <input type="number" name="emp_height" id="emp-height"
                            value="<?php echo htmlspecialchars($emp_height); ?>" min="0" step="any" required>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-weight">Weight (kg)</label>
                        <input type="number" name="emp_weight" id="emp-weight"
                            value="<?php echo htmlspecialchars($emp_weight); ?>" min="0" step="any" required>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-blood">Blood Type</label>
                        <input type="text" name="emp_blood" id="emp-blood"
                            value="<?php echo htmlspecialchars($emp_blood_type); ?>" required>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-disability">Are you a person with a disability?</label>
                        <select id="emp-disability" name="emp_disability" required>
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_person_with_disability == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_person_with_disability == 'No')
                                echo 'selected'; ?>>No
                            </option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-med-cert">Do you have a medical certificate as proof of your disability?</label>
                        <select id="emp-med-cert" name="emp_med_cert" required>
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_disability == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_disability == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="N/A" <?php if ($emp_disability == 'N/A')
                                echo 'selected'; ?>>N/A</option>
                        </select>
                    </div>

                    <div class="emp-med-condition-field">
                        <label for="disable">Check all that apply</label>
                        <div class="condition-field">
                        <div class="checkbox-container">
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Psychiatric Disorder" name="emp_condition[]" <?php echo (isset($data['emp_condition']) && is_array($data['emp_condition']) && in_array("Psychiatric Disorder", $data['emp_condition'])) ? 'checked' : ''; ?>>
                                Psychiatric Disorder
                            </label><br>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Disability caused by chronic illness"
                                    name="emp_condition[]" <?php echo (isset($data['emp_condition']) && is_array($data['emp_condition']) && in_array("Disability caused by chronic illness", $data['emp_condition'])) ? 'checked' : ''; ?>>
                                Disability caused by chronic illness (Diabetes, cancer, kidney-failure)
                            </label><br>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Learning disability" name="emp_condition[]" <?php echo (isset($data['emp_condition']) && is_array($data['emp_condition']) && in_array("Learning disability", $data['emp_condition'])) ? 'checked' : ''; ?>>
                                Learning disability
                            </label><br>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Visual Disability" name="emp_condition[]" <?php echo (isset($data['emp_condition']) && is_array($data['emp_condition']) && in_array("Visual Disability", $data['emp_condition'])) ? 'checked' : ''; ?>>
                                Visual Disability (Total Blindness; Partial Blindness; Low-vision)
                            </label><br>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Orthopedic/Locomotor Disability" name="emp_condition[]"
                                    <?php echo (isset($data['emp_condition']) && is_array($data['emp_condition']) && in_array("Orthopedic/Locomotor Disability", $data['emp_condition'])) ? 'checked' : ''; ?>>
                                Orthopedic/Locomotor Disability
                            </label><br>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Communication Disability" name="emp_condition[]" <?php echo (isset($data['emp_condition']) && is_array($data['emp_condition']) && in_array("Communication Disability", $data['emp_condition'])) ? 'checked' : ''; ?>>
                                Communication Disability
                            </label><br>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Congenital" name="emp_condition[]" <?php echo (isset($data['emp_condition']) && is_array($data['emp_condition']) && in_array("Congenital", $data['emp_condition'])) ? 'checked' : ''; ?>>
                                Congenital
                            </label>
                        </div>
                    </div>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-pwd-id">Do you have a PWD ID?</label>
                        <select id="emp-pwd-id" name="emp_pwd_id">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_pwd_id == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_pwd_id == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="N/A" <?php if ($emp_pwd_id == 'N/A')
                                echo 'selected'; ?>>N/A</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-pwd-id-no">If yes, please provide ID No</label>
                        <input type="text" name="emp_pwd_id_no" id="emp-pwd-id-no"
                            value="<?php echo htmlspecialchars($emp_pwd_id_no); ?>">
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-medical-treatment">Have you received medical treatment, surgery, therapy, or
                            counseling in the past?</label>
                        <select id="emp-medical-treatment" name="emp_medical_treatment">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_past_med_treatment == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_past_med_treatment == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <h6>If yes, please list them below:</h6>

                    <fieldset class="emp-medical-table">
                        <legend>List of received medical treatment, surgery, therapy, or counseling</legend><br>
                        <div class="emp-add-medcert">
                            <button type="button" id="emp-add-medcert-btn" onclick="addMedCert()">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>

                        <table id="emp-medical-treatment-table">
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
                                <?php if (!empty($treatment)): ?>
                                    <?php foreach ($treatment as $treatments): ?>
                                        <tr>
                                            <td><input type="number" min="0" name="emp_condition_num[]"
                                                    value="<?php echo htmlspecialchars($treatments['emp_condition_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="emp_condition_name[]"
                                                    value="<?php echo htmlspecialchars($treatments['emp_condition_name']); ?>" />
                                            </td>
                                            <td><input type="number" min="0" name="emp_age[]"
                                                    value="<?php echo htmlspecialchars($treatments['emp_age']); ?>" /></td>
                                            <td><input type="number" min="0" name="emp_year[]"
                                                    value="<?php echo htmlspecialchars($treatments['emp_year']); ?>" /></td>
                                            <td><input type="text" name="emp_hospital_clinic[]"
                                                    value="<?php echo htmlspecialchars($treatments['emp_hospital_clinic']); ?>" />
                                            </td>
                                            <td>
                                                <select id="emp-status" name="emp_status[]">
                                                    <option value="" hidden></option>
                                                    <option value="Confined" <?php echo ($treatments['emp_status'] === 'Confined') ? 'selected' : ''; ?>>Confined</option>
                                                    <option value="Outpatient" <?php echo ($treatments['emp_status'] === 'Outpatient') ? 'selected' : ''; ?>>
                                                        Outpatient</option>
                                                </select>
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-med-condition"
                                                        onclick="deleteMedicalCondition(this);">&times;</div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-condition">
                                        <td colspan="7">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                    </fieldset><br>

                    <div class="emp-medic-form-group">
                        <label for="emp-current-medical-condition">Do you have any current medical condition?</label>
                        <select id="emp-current-medical-condition" name="emp_current_medical_condition">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_curr_med_condition == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_curr_med_condition == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group emp-current-medical-condition-info">
                        <label for="emp-med-condition-details">If yes, please specify:</label>
                        <input type="text" id="emp-med-condition-details"
                            value="<?php echo htmlspecialchars($emp_condition_spec); ?>"
                            name="emp_med_condition_details"></input>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-family-medical-history">Do you have a family history of medical and/or
                            psychological problems?</label>
                        <select id="emp-family-medical-history" name="emp_family_medical_history">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_med_history == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_med_history == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group emp-family-medical-history-info">
                        <label for="emp-family-medical-history-details">If yes, please specify:</label>
                        <input type="text" id="emp-family-medical-history-details"
                            value="<?php echo htmlspecialchars($emp_history_spec); ?>"
                            name="emp_family_history_details"></input>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-current-medications">Are you currently taking any medications?</label>
                        <select id="emp-current-medications" name="emp_current_medications">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_curr_take_med == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_curr_take_med == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <h6>If yes, please list them below:</h6>

                    <fieldset class="list-meds">
                        <legend>List of Medications</legend>
                        <div class="emp-add-medlist">
                            <button type="button" id="emp-add-medlist-btn" onclick="addMedList()">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>

                        <table id="emp-med-list-table">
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
                                            <td><input type="number" min="0" name="emp_medication_num[]"
                                                    value="<?php echo htmlspecialchars($medlists['emp_medication_num']); ?>"
                                                    readonly /></td>

                                            <td><input type="text" name="emp_medication[]"
                                                    value="<?php echo htmlspecialchars($medlists['emp_medication_name']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_dosage[]"
                                                    value="<?php echo htmlspecialchars($medlists['emp_dosage']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_frequency[]"
                                                    value="<?php echo htmlspecialchars($medlists['emp_frequency']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-medlist"
                                                        onclick="deleteMedList(this);">&times;
                                                </div>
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
                                    <input type="checkbox" value="School Problems" name="problem[]" <?php echo (isset($data['problem']) && is_array($data['problem']) && in_array("School Problems", $data['problem'])) ? 'checked' : ''; ?>>
                                    School Problems
                                </label>
                                <label for="checkbox-inline">
                                    <input type="checkbox" value="Family Problems" name="problem[]" <?php echo (isset($data['problem']) && is_array($data['problem']) && in_array("Family Problems", $data['problem'])) ? 'checked' : ''; ?>>
                                    Family Problems
                                </label>
                                <label for="checkbox-inline">
                                    <input type="checkbox" value="Medical Problems" name="problem[]" <?php echo (isset($data['problem']) && is_array($data['problem']) && in_array("Medical Problems", $data['problem'])) ? 'checked' : ''; ?>>
                                    Medical Problems
                                </label>
                                <label for="checkbox-inline">
                                    <input type="checkbox" value="Social Problems" name="problem[]" <?php echo (isset($data['problem']) && is_array($data['problem']) && in_array("Social Problems", $data['problem'])) ? 'checked' : ''; ?>>
                                    Social Problems
                                </label>
                                <label for="checkbox-inline">
                                    <input type="checkbox" value="Legal Problems" name="problem[]" <?php echo (isset($data['problem']) && is_array($data['problem']) && in_array("Legal Problems", $data['problem'])) ? 'checked' : ''; ?>>
                                    Legal Problems
                                </label>
                                <label for="checkbox-inline">
                                    <input type="checkbox" value="Drug/Alcohol Problems" name="problem[]" <?php echo (isset($data['problem']) && is_array($data['problem']) && in_array("Drug/Alcohol Problems", $data['problem'])) ? 'checked' : ''; ?>>
                                    Drug/Alcohol Problems
                                </label>
                            </div>
                        </div>
                                </div>
                    <section class="pwd">
                        <h2></h2>

                        <div class="emp-medic-form-group">
                            <label for="emp-fam-abuse">Have you experienced any kind of abuse from the family
                                members?</label>
                            <select id="emp-fam-abuse" name="emp_fam_abuse">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_fam_abuse == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($emp_fam_abuse == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($emp_fam_abuse == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="fam-group">
                            <label for="emp-abuse">If yes, what type of abuse?</label>
                            <div class="fam-field">
                            <div class="fam-checkbox-container">
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Physical Abuse" name="emp_fam_abuse_type[]" <?php echo (isset($data['emp_fam_abuse_type']) && is_array($data['emp_fam_abuse_type']) && in_array("Physical Abuse", $data['emp_fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Physical Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Psychological/Emotional Abuse"
                                            name="emp_fam_abuse_type[]" <?php echo (isset($data['emp_fam_abuse_type']) && is_array($data['emp_fam_abuse_type']) && in_array("Psychological/Emotional Abuse", $data['emp_fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Psychological/Emotional Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Sexual Abuse" name="emp_fam_abuse_type[]" <?php echo (isset($data['emp_fam_abuse_type']) && is_array($data['emp_fam_abuse_type']) && in_array("Sexual Abuse", $data['emp_fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Sexual Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Verbal Abuse" name="emp_fam_abuse_type[]" <?php echo (isset($data['emp_fam_abuse_type']) && is_array($data['emp_fam_abuse_type']) && in_array("Verbal Abuse", $data['emp_fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Verbal Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Economic Abuse" name="emp_fam_abuse_type[]" <?php echo (isset($data['emp_fam_abuse_type']) && is_array($data['emp_fam_abuse_type']) && in_array("Economic Abuse", $data['emp_fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Economic Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Prefer not to say" name="emp_fam_abuse_type[]"
                                            <?php echo (isset($data['emp_fam_abuse_type']) && is_array($data['emp_fam_abuse_type']) && in_array("Prefer not to say", $data['emp_fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Prefer not to say
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Others" name="emp_fam_abuse_type[]" <?php echo (isset($data['emp_fam_abuse_type']) && is_array($data['emp_fam_abuse_type']) && in_array("Others", $data['emp_fam_abuse_type'])) ? 'checked' : ''; ?>>
                                        Others
                                    </label>
                                </div>
                            </div>

                        </div>
                    </section>

                    <div class="emp-medic-form-group">
                        <label for="emp-fam-other">If others, Please specify</label>
                        <input type="text" name="emp_fam_other" id="emp-fam-other"
                            value="<?php echo htmlspecialchars($emp_fam_others); ?>" />
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-fam-report">Did you report it to the authorities?</label>
                        <select id="emp-fam-report" name="emp_fam_report">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_fam_report == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_fam_report == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="Prefer not to say" <?php if ($emp_fam_report == 'Prefer not to say')
                                echo 'selected'; ?>>Prefer not to say</option>
                        </select>
                    </div>

                    </section>

                    <section class="emp-partner-abuse">
                        <h2></h2>

                        <div class="emp-medic-form-group">
                            <label for="emp-partner-abuse">Have you experienced any kind of abuse from your former
                                and/or current partner?</label>
                            <select id="emp-partner-abuse" name="emp_partner_abuse">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_partner_abuse == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($emp_partner_abuse == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($emp_partner_abuse == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="partner-group">
                            <label for="emp-partner-abuse-type">If yes, what type of abuse?</label>
                            <div class="partner-field">
                                <div class="partner-checkbox-container">
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Physical Abuse" name="emp_partner_abuse_type[]"
                                            <?php echo (isset($data['emp_partner_abuse_type']) && is_array($data['emp_partner_abuse_type']) && in_array("Physical Abuse", $data['emp_partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Physical Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Psychological/Emotional Abuse"
                                            name="emp_partner_abuse_type[]" <?php echo (isset($data['emp_partner_abuse_type']) && is_array($data['emp_partner_abuse_type']) && in_array("Psychological/Emotional Abuse", $data['emp_partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Psychological/Emotional Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Sexual Abuse" name="emp_partner_abuse_type[]"
                                            <?php echo (isset($data['emp_partner_abuse_type']) && is_array($data['emp_partner_abuse_type']) && in_array("Sexual Abuse", $data['emp_partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Sexual Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Verbal Abuse" name="emp_partner_abuse_type[]"
                                            <?php echo (isset($data['emp_partner_abuse_type']) && is_array($data['emp_partner_abuse_type']) && in_array("Verbal Abuse", $data['emp_partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Verbal Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Economic Abuse" name="emp_partner_abuse_type[]"
                                            <?php echo (isset($data['emp_partner_abuse_type']) && is_array($data['emp_partner_abuse_type']) && in_array("Economic Abuse", $data['emp_partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Economic Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Prefer not to say" name="emp_partner_abuse_type[]"
                                            <?php echo (isset($data['emp_partner_abuse_type']) && is_array($data['emp_partner_abuse_type']) && in_array("Prefer not to say", $data['emp_partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Prefer not to say
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Others" name="emp_partner_abuse_type[]" <?php echo (isset($data['emp_partner_abuse_type']) && is_array($data['emp_partner_abuse_type']) && in_array("Others", $data['emp_partner_abuse_type'])) ? 'checked' : ''; ?>>
                                        Others
                                    </label>
                                </div>
                            </div>
                        </div>


                        <div class="emp-medic-form-group">
                            <label for="emp-partner-other">If others, Please specify</label>
                            <input type="text" name="emp_partner_other" id="emp-partner-other"
                                value="<?php echo htmlspecialchars($emp_partner_other); ?>" />
                        </div>

                        <div class="emp-medic-form-group">
                            <label for="emp-partner-report">Did you report it to the authorities?</label>
                            <select id="emp-partner-report" name="emp_partner_report">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_partner_report == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($emp_partner_report == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($emp_partner_report == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>
                    </section>

                    <section class="emp-other-abuse">
                        <h2></h2>

                        <div class="emp-medic-form-group">
                            <label for="emp-other-people">Have you experienced any kind of abuse from other
                                people?</label>
                            <select id="emp-other-people" name="emp_people_abuse">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_people_abuse == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($emp_people_abuse == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($emp_people_abuse == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="people-group">
                            <label for="emp-other-abuse">If yes, what type of abuse?</label>
                            <div class="people-field">
                                <div class="people-checkbox-container">
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Physical Abuse" name="emp_people_abuse_type[]"
                                            <?php echo (isset($data['emp_people_abuse_type']) && is_array($data['emp_people_abuse_type']) && in_array("Physical Abuse", $data['emp_people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Physical Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Psychological/Emotional Abuse"
                                            name="emp_people_abuse_type[]" <?php echo (isset($data['emp_people_abuse_type']) && is_array($data['emp_people_abuse_type']) && in_array("Psychological/Emotional Abuse", $data['emp_people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Psychological/Emotional Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Sexual Abuse" name="emp_people_abuse_type[]" <?php echo (isset($data['emp_people_abuse_type']) && is_array($data['emp_people_abuse_type']) && in_array("Sexual Abuse", $data['emp_people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Sexual Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Verbal Abuse" name="emp_people_abuse_type[]" <?php echo (isset($data['emp_people_abuse_type']) && is_array($data['emp_people_abuse_type']) && in_array("Verbal Abuse", $data['emp_people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Verbal Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Economic Abuse" name="emp_people_abuse_type[]"
                                            <?php echo (isset($data['emp_people_abuse_type']) && is_array($data['emp_people_abuse_type']) && in_array("Economic Abuse", $data['emp_people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Economic Abuse
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Prefer not to say" name="emp_people_abuse_type[]"
                                            <?php echo (isset($data['emp_people_abuse_type']) && is_array($data['emp_people_abuse_type']) && in_array("Prefer not to say", $data['emp_people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Prefer not to say
                                    </label><br>
                                    <label for="checkbox-inline">
                                        <input type="checkbox" value="Others" name="emp_people_abuse_type[]" <?php echo (isset($data['emp_people_abuse_type']) && is_array($data['emp_people_abuse_type']) && in_array("Others", $data['emp_people_abuse_type'])) ? 'checked' : ''; ?>>
                                        Others
                                    </label>
                                </div>
                            </div>
                        </div>



                        <div class="emp-medic-form-group">
                            <label for="emp-people-other">If others, Please specify</label>
                            <input type="text" name="emp_people_other" id="emp-people-other"
                                value="<?php echo htmlspecialchars($emp_people_other); ?>" />
                        </div>

                        <div class="emp-medic-form-group">
                            <label for="emp-people-report">Did you report it to the authorities?</label>
                            <select id="emp-people-report" name="emp_people_report">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_people_report == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($emp_people_report == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($emp_people_report == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="emp-medic-form-group">
                            <label for="emp-trusted-person">Did you confide the abuse with any trusted person?</label>
                            <select id="emp-trusted-person" name="emp_trusted_person">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_confide == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($emp_confide == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($emp_confide == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>
                    </section>

                    <section class="emp-sex-info">
                        <h2></h2>

                        <div class="emp-medic-form-group">
                            <label for="emp-sex-active">Are you sexually active?</label>
                            <select id="emp-sex-active" name="emp_sex_active">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_sexually_active == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($emp_sexually_active == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($emp_sexually_active == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="emp-medic-form-group">
                            <label for="emp-HIV-AIDS">Have you ever been tested for HIV/AIDS?</label>
                            <select id="emp-HIV-AIDS" name="emp_HIV_AIDS">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_tested_hiv_aids == 'Yes')
                                    echo 'selected'; ?>>Yes
                                </option>
                                <option value="No" <?php if ($emp_tested_hiv_aids == 'No')
                                    echo 'selected'; ?>>No</option>
                                <option value="Prefer not to say" <?php if ($emp_tested_hiv_aids == 'Prefer not to say')
                                    echo 'selected'; ?>>Prefer not to say</option>
                            </select>
                        </div>

                        <div class="emp-medic-form-group">
                            <label for="emp-HIV-test">How many months ago was the most recent HIV test?</label>
                            <select id="emp-HIV-test" name="emp_HIV_test">
                                <option value="" selected disabled hidden></option>
                                <option value="N/A" <?php if ($emp_month_tested_hiv == 'N/A')
                                    echo 'selected'; ?>>
                                    N/A</option>
                                <option value="Less than 1 year ago" <?php if ($emp_month_tested_hiv == 'Less than 1 year ago')
                                    echo 'selected'; ?>>Less than 1 year ago</option>
                                <option value="1 year ago or more" <?php if ($emp_month_tested_hiv == '1 year ago or more')
                                    echo 'selected'; ?>>1 year ago or more</option>
                                <option value="Not Applicable" <?php if ($emp_month_tested_hiv == 'Not Applicable')
                                    echo 'selected'; ?>>Not Applicable</option>
                            </select>
                        </div>
                    </section>

                    <div class="emp-medic-form-group">
                        <label for="emp-result">Did you get the result?</label>
                        <select id="emp-result" name="emp_result">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_get_hiv_result == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_get_hiv_result == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="Not Applicable" <?php if ($emp_get_hiv_result == 'Not Applicable')
                                echo 'selected'; ?>>Not Applicable</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-test-loc">Where was the test done?</label>
                        <select id="emp-test-loc" name="emp_test_loc">
                            <option value="" selected disabled hidden></option>
                            <option value="N/A" <?php if ($emp_where_hiv_test == 'N/A')
                                echo 'selected'; ?>>N/A
                            </option>
                            <option value="Public Sector" <?php if ($emp_where_hiv_test == 'Public Sector')
                                echo 'selected'; ?>>Public Sector</option>
                            <option value="Private Sector" <?php if ($emp_where_hiv_test == 'Private Sector')
                                echo 'selected'; ?>>Private Sector</option>
                            <option value="Others" <?php if ($emp_where_hiv_test == 'Others')
                                echo 'selected'; ?>>Others
                            </option>
                            <option value="Not Applicable" <?php if ($emp_where_hiv_test == 'Not Applicable')
                                echo 'selected'; ?>>Not Applicable</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-other-loc">If others, Please specify</label>
                        <input type="text" name="emp_other_loc" id="emp-other-loc"
                            value="<?php echo htmlspecialchars($emp_hiv_others_specify); ?>" />
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-pregnant">Are you currently pregnant?</label>
                        <select id="emp-pregnant" name="emp_pregnant">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_pregnant == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_pregnant == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="Prefer not to say" <?php if ($emp_pregnant == 'Prefer not to say')
                                echo 'selected'; ?>>Prefer not to say</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-preg-month">If yes, how many months?</label>
                        <select id="emp-preg-month" name="emp_preg_month">
                            <option value="" selected disabled hidden></option>
                            <option value="N/A" <?php if ($emp_preg_months == 'N/A')
                                echo 'selected'; ?>>N/A
                            </option>
                            <option value="Less than a month" <?php if ($emp_preg_months == 'Less than a month')
                                echo 'selected'; ?>>Less than a month</option>
                            <option value="1-3 months" <?php if ($emp_preg_months == '1-3 months')
                                echo 'selected'; ?>>1-3
                                months</option>
                            <option value="4-6 months" <?php if ($emp_preg_months == '4-6 months')
                                echo 'selected'; ?>>4-6
                                months</option>
                            <option value="7-9 months" <?php if ($emp_preg_months == '7-9 months')
                                echo 'selected'; ?>>7-9
                                months</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-given-birth">Have you ever given birth?</label>
                        <select id="emp-given-birth" name="emp_given_birth">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_given_birth == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_given_birth == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-birth-times">If yes, how many times have you given birth?</label>
                        <select id="emp-birth-times" name="emp_birth_times">
                            <option value="" selected disabled hidden></option>
                            <option value="N/A" <?php if ($emp_time_given_birth == 'N/A')
                                echo 'selected'; ?>>N/A
                            </option>
                            <option value="Once" <?php if ($emp_time_given_birth == 'Once')
                                echo 'selected'; ?>>Once
                            </option>
                            <option value="Twice" <?php if ($emp_time_given_birth == 'Twice')
                                echo 'selected'; ?>>Twice
                            </option>
                            <option value="Thrice or more" <?php if ($emp_time_given_birth == 'Thrice or more')
                                echo 'selected'; ?>>Thrice or more</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-preg-loss">With pregnancy loss?</label>
                        <select id="emp-preg-loss" name="emp_preg_loss">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_pregnancy_loss == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_pregnancy_loss == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-impregnated">Have you ever impregnated anyone?</label>
                        <select id="emp-impregnated" name="emp_impregnated">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_impregnated == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_impregnated == 'No')
                                echo 'selected'; ?>>No</option>
                            <option value="Prefer not to say" <?php if ($emp_impregnated == 'Prefer not to say')
                                echo 'selected'; ?>>Prefer not to say</option>
                        </select>
                    </div>


                    <h3>Nutritional Information</h3>

                    <div class="emp-medic-form-group">
                        <label for="emp-food-security">In the last 12 months, did you or other adults in your household
                            ever cut the size of your meals or skip meals because there wasn't enough money for
                            food?</label>
                        <select id="emp-food-security" name="emp_food_security">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_cut_skip == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_cut_skip == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-eating-less">In the last 12 months, did you ever eat less than you felt you
                            should because there wasn't enough money for food?</label>
                        <select id="emp-eating-less" name="emp_eating_less">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_eat_less == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_eat_less == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-hunger">In the last 12 months, were you ever hungry but didn't eat because there
                            wasn't enough money for food?</label>
                        <select id="emp-hunger" name="emp_hunger">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_did_not_eat == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_did_not_eat == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-medic-form-group">
                        <label for="emp-weight-loss">In the last 12 months, did you lose weight because there wasn't
                            enough money for food?</label>
                        <select id="emp-weight-loss" name="emp_weight_loss">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_lose_weight == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_lose_weight == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <button type="button" class="submit-btn" onclick="empMedicConfirm()">Submit</button>

            </form>
        </div>
    </div>
    </div>

    
    

    


</body>

</html>