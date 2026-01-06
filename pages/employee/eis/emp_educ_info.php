<?php include '../../../process/eis/eis_retrieve_backend/emp_educ_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/eis_css/emp_educ.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    

</head>

<body>
    <div class="empeduccard">
        <h2>Education</h2>
        <p>Click below to fill out your employee information. <br>Ensure all details are correct</p>
        <button onclick="educopenPopup()">Open Form</button>
    </div>



    <div class="empeducpopup" id="empeducpopupForm">
        <div class="emp-educ-container">
            <span class="close" onclick="educclosePopup()">&times;</span>
            <div class="emp-educ-form">
                <h3>Educational Information</h3>
                <form id="educ-form" method="POST">

                    <div class="emp-educ-form-group">
                        <label for="emp-educational-attainment">Highest Educational Attainment:</label>
                        <select id="emp-educational-attainment" name="emp_educational_attainment">
                            <option value="" selected disabled hidden></option>
                            <option value="Not Applicable" <?php if ($emp_high_education == 'Not Applicable')
                                echo ' selected'; ?>>Not Applicable</option>
                            <option value="Pre-elementary Graduate" <?php if ($emp_high_education == 'Pre-elementary Graduate')
                                echo ' selected'; ?>>Pre-elementary Graduate</option>
                            <option value="Elementary Graduate" <?php if ($emp_high_education == 'Elementary Graduate')
                                echo ' selected'; ?>>Elementary Graduate</option>
                            <option value="Junior High School Graduate" <?php if ($emp_high_education == 'Junior High School Graduate')
                                echo ' selected'; ?>>Junior High School Graduate</option>
                            <option value="Senior High School Graduate" <?php if ($emp_high_education == 'Senior High School Graduate')
                                echo ' selected'; ?>>Senior High School Graduate</option>
                            <option value="Trade / Vocational Course Graduate" <?php if ($emp_high_education == 'Trade / Vocational Course Graduate')
                                echo ' selected'; ?>>Trade / Vocational Course Graduate
                            </option>
                            <option value="College Undergraduate" <?php if ($emp_high_education == 'College Undergraduate')
                                echo ' selected'; ?>>College Undergraduate</option>
                            <option value="College Graduate" <?php if ($emp_high_education == 'College Graduate')
                                echo ' selected'; ?>>College Graduate</option>
                            <option value="With MA/MS Units" <?php if ($emp_high_education == 'With MA/MS Units')
                                echo ' selected'; ?>>With MA/MS Units</option>
                            <option value="Master’s Degree" <?php if ($emp_high_education == 'Master’s Degree')
                                echo ' selected'; ?>>Master’s Degree</option>
                            <option value="With Doctorate Units" <?php if ($emp_high_education == 'With Doctorate Units')
                                echo ' selected'; ?>>With Doctorate Units</option>
                            <option value="Doctorate" <?php if ($emp_high_education == 'Doctorate')
                                echo ' selected'; ?>>
                                Doctorate</option>
                            <option value="Post Doctorate" <?php if ($emp_high_education == 'Post Doctorate')
                                echo ' selected'; ?>>Post Doctorate</option>
                        </select>
                    </div>

                    <fieldset class="emp-educ-elem">
                        <legend>Elementary</legend>
                        <div class="emp-educ-form-group">
                            <label for="emp-elem-school">School</label>
                            <input type="text" id="emp-elem-school" name="emp_elem_school"
                                value="<?php echo htmlspecialchars($emp_elem_school); ?>" />
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-elem-year-grad">Year Graduated</label>
                            <input type="text" id="emp-elem-year-grad" name="emp_elem_year_grad"
                                value="<?php echo htmlspecialchars($emp_elem_yr_grad); ?>" />
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-elem-award">Honors/Awards Received</label>
                            <input type="text" id="emp-elem-award" name="emp_elem_award"
                                value="<?php echo htmlspecialchars($emp_elem_awards); ?>" />
                        </div>
                    </fieldset><br>

                    <fieldset class="emp-educ-junior">
                        <legend>Junior High School</legend>
                        <div class="emp-educ-form-group">
                            <label for="emp-junior-school">School</label>
                            <input type="text" id="emp-junior-school" name="emp_junior_school"
                                value="<?php echo htmlspecialchars($emp_hs_school); ?>" />
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-junior-year-grad">Year Graduated</label>
                            <input type="text" id="emp-junior-year-grad" name="emp_junior_year_grad"
                                value="<?php echo htmlspecialchars($emp_hs_year_grad); ?>" />
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-junior-award">Honors/Awards Received</label>
                            <input type="text" id="emp-junior-award" name="emp_junior_award"
                                value="<?php echo htmlspecialchars($emp_hs_awards); ?>" />
                        </div>
                    </fieldset><br>

                    <fieldset class="emp-educ-senior">
                        <legend>Senior High School</legend>
                        <div class="emp-educ-form-group">
                            <label for="emp-not_senior">Not Applicable</label>
                            <input class="not_senior" id="emp-not-senior" type="checkbox" name="emp_notApplicableSHS">
                            <br><br>
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-senior-school">School</label>
                            <input type="text" id="emp-senior-school" name="emp_senior_school"
                                value="<?php echo htmlspecialchars($emp_shs_school); ?>" />
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-senior-year-grad">Year Graduated</label>
                            <input type="text" id="emp-senior-year-grad" name="emp_senior_year_grad"
                                value="<?php echo htmlspecialchars($emp_shs_yr_grad); ?>" />
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-senior-award">Honors/Awards Received</label>
                            <input type="text" id="emp-senior-award" name="emp_senior_award"
                                value="<?php echo htmlspecialchars($emp_shs_awards); ?>" />
                        </div>
                    </fieldset><br>

                    <fieldset class="emp-educ-vocational">
                        <legend>Vocational/Trade Course</legend>

                        <div class="emp-educ-form-group">
                            <label for="emp-not_vocational">Not Applicable</label>
                            <input class="not_vocational" id="emp-not-vocational" type="checkbox"
                                name="emp_notApplicableVoctra">
                            <br><br>
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-vocational-school">School</label>
                            <input type="text" id="emp-vocational-school" name="emp_vocational_school"
                                value="<?php echo htmlspecialchars($emp_voc_trade_school); ?>" />
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-vocational-year-grad">Year Graduated</label>
                            <input type="text" id="emp-vocational-year-grad" name="emp_vocational_year_grad"
                                value="<?php echo htmlspecialchars($emp_vt_yr_grad); ?>" />
                        </div>

                        <div class="emp-educ-form-group">
                            <label for="emp-vocational-award">Honors/Awards Received</label>
                            <input type="text" id="emp-vocational-award" name="emp_vocational_award"
                                value="<?php echo htmlspecialchars($emp_vt_awards); ?>" />
                        </div>
                    </fieldset><br>

                    <fieldset class="emp-educ-college">
                        <legend>College</legend>

                        <div class="emp-educ-form-group">
                            <label for="emp-not_college">Not Applicable</label>
                            <input class="not_college" id="emp-not-college" type="checkbox"
                                name="emp_notApplicableCollege">
                            <br><br>
                        </div>

                        <table id="college-table">
                            <div class="add-college">
                                <button type="button" id="add-college-btn" onclick="addCollegeRow()">
                                    <i class="fa-regular fa-plus"></i> Add..
                                </button>
                            </div>
                            <br>
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>School</th>
                                    <th>Degree</th>
                                    <th>Year</th>
                                    <th>Honor/Awards</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($colleges)): ?>
                                    <?php foreach ($colleges as $college): ?>
                                        <tr>
                                            <td><input type="number" name="emp_college_num[]"
                                                    value="<?php echo htmlspecialchars($college['emp_college_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="emp_college_school[]"
                                                    value="<?php echo htmlspecialchars($college['emp_college_school']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_college_degree[]"
                                                    value="<?php echo htmlspecialchars($college['emp_college_degree']); ?>" />
                                            </td>
                                            <td><input type="number" name="emp_college_year[]"
                                                    value="<?php echo htmlspecialchars($college['emp_college_years']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_college_awards[]"
                                                    value="<?php echo htmlspecialchars($college['emp_college_awards']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"> <button type="button" id="emp-del-college"
                                                        onclick="deleteCollegeRow(this)">&times;</button></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-college">
                                        <td colspan="6">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset><br>

                    <fieldset class="emp-educ-graduate">
                        <legend>Graduate Studies</legend>

                        <div class="emp-educ-form-group">
                            <label for="emp-not_graduate">Not Applicable</label>
                            <input class="not_graduate" id="emp-not-graduate" type="checkbox"
                                name="emp_notApplicableGradstud">
                            <br><br>
                        </div>

                        <table id="grad-table">
                            <div class="add-graduate">
                                <button type="button" id="add-graduate-btn" onclick="addGraduateRow()">
                                    <i class="fa-regular fa-plus"></i> Add..
                                </button>
                            </div>
                            <br>
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>School</th>
                                    <th>Degree</th>
                                    <th>Year</th>
                                    <th>Honor/Awards</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($grad_stud)): ?>
                                    <?php foreach ($grad_stud as $graduate): ?>
                                        <tr>
                                            <td><input type="number" name="emp_grad_num[]"
                                                    value="<?php echo htmlspecialchars($graduate['emp_grad_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="emp_grad_school[]"
                                                    value="<?php echo htmlspecialchars($graduate['emp_grad_school']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_grad_degree[]"
                                                    value="<?php echo htmlspecialchars($graduate['emp_grad_degree']); ?>" />
                                            </td>
                                            <td><input type="number" name="emp_grad_year[]"
                                                    value="<?php echo htmlspecialchars($graduate['emp_grad_years']); ?>" /></td>
                                            <td><input type="text" name="emp_grad_awards[]"
                                                    value="<?php echo htmlspecialchars($graduate['emp_grad_awards']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="emp-del-grad"
                                                        onclick="deleteGradRow(this)">&times;</button></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-grad">
                                        <td colspan="6">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset><br>


                    <fieldset class="emp-educ-post-grad">
                        <legend>Post Graduate Studies</legend>

                        <div class="emp-educ-form-group">
                            <label for="emp-not-post-grad">Not Applicable</label>
                            <input class="not-post-grad" id="emp-not-post-grad" type="checkbox"
                                name="emp_notApplicablePostGrad">
                            <br>
                        </div>

                        <table id="post-grad-table">
                            <div class="add-post-grad">
                                <button type="button" id="add-post-grad-btn" onclick="addPostGradRow()">
                                    <i class="fa-regular fa-plus"></i> Add..
                                </button>
                            </div><br>

                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>School</th>
                                    <th>Degree</th>
                                    <th>Year</th>
                                    <th>Honor/Awards</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($post_grads)): ?>
                                    <?php foreach ($post_grads as $post_grad): ?>
                                        <tr>
                                            <td><input type="number" name="emp_post_grad_num[]"
                                                    value="<?php echo htmlspecialchars($post_grad['emp_post_num']); ?>"
                                                    readonly /></td>
                                            <td><input type="text" name="emp_post_grad_school[]"
                                                    value="<?php echo htmlspecialchars($post_grad['emp_post_school']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_post_grad_degree[]"
                                                    value="<?php echo htmlspecialchars($post_grad['emp_post_degree']); ?>" />
                                            </td>
                                            <td><input type="number" name="emp_post_grad_year[]"
                                                    value="<?php echo htmlspecialchars($post_grad['emp_post_years']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_post_grad_awards[]"
                                                    value="<?php echo htmlspecialchars($post_grad['emp_post_awards']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="emp-del-post-grad"
                                                        onclick="deleteRow(this)">&times;</button></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-post-grad">
                                        <td colspan="6">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                    </fieldset><br>

                    <div class="emp-educ-form-group">
                        <label for="emp-undergrad-license">Does your undergraduate program have licensure
                            exam?</label>
                        <select id="emp-undergrad-license" name="emp_undergrad_license">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_license_exam == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_license_exam == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-educ-form-group">
                        <label for="emp-acquired-license">If yes, have you acquired your license?</label>
                        <select id="emp-acquired-license" name="emp_acquired_license">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_accquire_license == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_accquire_license == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-educ-form-group">
                        <label for="emp-license-id">If yes, provide license ID No.</label>
                        <input type="text" id="emp-license-id" name="emp_license_id"
                            value="<?php echo htmlspecialchars($emp_license_id); ?>" />
                    </div>
                    <div class="emp-educ-form-group">
                        <label for="emp-civil-service">Do you have civil service eligibility?</label>
                        <select id="emp-civil-service" name="emp_civil_service">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_civil_service == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_civil_service == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-educ-form-group">
                        <label for="emp-level-eligibility">If yes, what level of eligibility</label>
                        <input type="text" id="emp-level-eligibility" name="emp_level_eligibility"
                            value="<?php echo htmlspecialchars($emp_eligibility); ?>" />
                    </div>



                    <button type="button" class="emp-educ-submit" onclick="empEducConfirm()">Submit</button>
                </form>

            </div>
        </div>
    </div>


    
    
    


    

    
</body>

</html>