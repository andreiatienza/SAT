<?php include '../../../process/sis/sis_retrieve_backend/stud_educ_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Studen Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/sis_css/educ_info.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    
</head>

<body>
    <div class="educcard">
        <h2 class="title-card">Education</h2>
        <p>Click below to fill out your student information. <br>Ensure all details are correct</p>
        <button onclick="educopenPopup()">Open Form</button>
    </div>

    <div class="educpopup" id="educpopupForm">
        <div class="educ-container">
            <span class="close" onclick="educclosePopup()">&times;</span>
            <div class="educ-form">
                <h3>Educational Information</h3>
                <form id="educ-form" method="POST">
                    <div class="educ-form-group">
                        <label for="first-member-family">Are you the first member in your immediate family to attend
                            university at
                            any level?</label>
                        <select id="first-member-family" name="first_member_family">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($first_attend_univ == 'Yes')
                                echo ' selected'; ?>>Yes</option>
                            <option value="No" <?php if ($first_attend_univ == 'No')
                                echo ' selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="educ-form-group">
                        <label for="internship">Are you currently undergoing your internship/OJT program?</label>
                        <select id="internship" name="internship">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($currently_ojt == 'Yes')
                                echo ' selected'; ?>>Yes</option>
                            <option value="No" <?php if ($currently_ojt == 'No')
                                echo ' selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="educ-form-group">
                        <label for="intern">If yes, please specify:</label>
                        <select id="intern" name="intern_value">
                            <option value="" selected disabled hidden></option>
                            <option value="Both Inside and Outside" <?php if ($ojt_specify == 'Both Inside and Outside')
                                echo ' selected'; ?>>Both Inside and Outside </option>
                            <option value="Inside BatStateU" <?php if ($ojt_specify == 'Inside BatStateU')
                                echo ' selected'; ?>>Inside BatStateU</option>
                            <option value="Outside BatStateU" <?php if ($ojt_specify == 'Outside BatStateU')
                                echo ' selected'; ?>>Outside BatStateU</option>
                            <option value="N/A" <?php if ($ojt_specify == 'N/A')
                                echo ' selected'; ?>>N/A</option>
                        </select>
                    </div>

                    <fieldset class="educ-work">
                        <legend>Listing</legend>
                        <div class="add-work-list">
                            <button type="button" id="add-work-btn" onclick="addRow()">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>

                        <div class="work_list">
                            <table id="work-experience-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Name of Company/Institution</th>
                                        <th>Hours of Work per Week</th>
                                        <th>Compensation</th>
                                        <th>Months of Service</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($ojt)): ?>
                                        <?php foreach ($ojt as $ojt_list): ?>
                                            <tr>
                                                <td><input type="number" name="company_num[]"
                                                        value="<?php echo htmlspecialchars($ojt_list['company_num']); ?>"readonly /></td>
                                                <td><input type="text" name="company_name[]"
                                                        value="<?php echo htmlspecialchars($ojt_list['company_institutions']); ?>" />
                                                </td>
                                                <td><input type="number" min="0" name="hours_work[]"
                                                        value="<?php echo htmlspecialchars($ojt_list['hours_per_week']); ?>" />
                                                </td>
                                                <td><select name="compensation[]">
                                                        <option value="" hidden></option>
                                                        <option value="Paid" <?php echo ($ojt_list['compensation'] === 'Paid') ? 'selected' : ''; ?>>Paid</option>
                                                        <option value="Unpaid" <?php echo ($ojt_list['compensation'] === 'Unpaid') ? 'selected' : ''; ?>>Unpaid</option>
                                                    </select></td>
                                                <td><input type="number" min="0" name="months_service[]"
                                                        value="<?php echo htmlspecialchars($ojt_list['months_service']); ?>" />
                                                </td>
                                                <td>
                                                    <div class="delete-btn"><button type="button" id="del-child"
                                                            onclick="deleteChlid(this)">&times;</div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr class="no-ojt">
                                            <td colspan="6">**No available information**</td>
                                        </tr>
                                    <?php endif; ?>

                                </tbody>
                            </table>
                        </div>
                    </fieldset><br>

                    <fieldset class="educ-elem">
                        <legend>Elementary</legend>

                        <div class="educ-form-group">
                            <label for="elem-school">School</label>
                            <input type="text" id="elem-school" value="<?php echo htmlspecialchars($elem_school); ?>"
                                name="elem_school" required>
                        </div>

                        <div class="educ-form-group">
                            <label for="elem-year-grad">Year Graduated</label>
                            <input type="text" id="elem-year-grad"
                                value="<?php echo htmlspecialchars($elem_yr_grad); ?>" name="elem_year_grad">
                        </div>

                        <div class="educ-form-group">
                            <label for="elem-award">Honors/Awards Received</label>
                            <input type="text" id="elem-award" value="<?php echo htmlspecialchars($elem_awards); ?>"
                                name="elem_award">
                        </div>
                    </fieldset><br>

                    <fieldset class="educ-junior">
                        <legend>Junior High School</legend>
                        <div class="educ-form-group">
                            <label for="junior-school">School</label>
                            <input type="text" id="junior-school" value="<?php echo htmlspecialchars($hs_school); ?>"
                                name="junior_school">
                        </div>

                        <div class="educ-form-group">
                            <label for="junior-year-grad">Year Graduated</label>
                            <input type="text" id="junior-year-grad"
                                value="<?php echo htmlspecialchars($hs_year_grad); ?>" name="junior_year_grad">
                        </div>

                        <div class="educ-form-group">
                            <label for="junior-award">Honors/Awards Received</label>
                            <input type="text" id="junior-award" value="<?php echo htmlspecialchars($hs_awards); ?>"
                                name="junior_award">
                        </div>
                    </fieldset><br>

                    <fieldset class="educ-senior">
                        <legend>Senior High School</legend>
                        <label for="not-senior"> Not Applicable</label>
                        <input type="checkbox" class="not-senior" id="not-senior" name="not_senior">
                        <br><br>
                        <div class="educ-form-group">
                            <label for="senior-school">School</label>
                            <input type="text" id="senior-school" value="<?php echo htmlspecialchars($shs_school); ?>"
                                name="senior_school">
                        </div>

                        <div class="educ-form-group">
                            <label for="senior-year-grad">Year Graduated</label>
                            <input type="text" id="senior-year-grad"
                                value="<?php echo htmlspecialchars($shs_yr_grad); ?>" name="senior_year_grad">
                        </div>

                        <div class="educ-form-group">
                            <label for="senior-award">Honors/Awards Received</label>
                            <input type="text" id="senior-award" value="<?php echo htmlspecialchars($shs_awards); ?>"
                                name="senior_award">
                        </div>
                    </fieldset><br>

                    <fieldset class="educ-vocational">
                        <legend>Vocational/Trade Course</legend>
                        <label for="not-vocational"> Not Applicable</label>
                        <input class="not-vocational" id="not-vocational" type="checkbox" name="not_vocational">
                        <br><br>
                        <div class="educ-form-group">
                            <label for="vocational-school">School</label>
                            <input type="text" id="vocational-school"
                                value="<?php echo htmlspecialchars($voc_trade_school); ?>" name="vocational_school">
                        </div>

                        <div class="educ-form-group">
                            <label for="vocational-year-grad">Year Graduated</label>
                            <input type="text" id="vocational-year-grad"
                                value="<?php echo htmlspecialchars($vt_yr_grad); ?>" name="vocational_year_grad">
                        </div>

                        <div class="educ-form-group">
                            <label for="vocational-award">Honors/Awards Received</label>
                            <input type="text" id="vocational-award" value="<?php echo htmlspecialchars($vt_awards); ?>"
                                name="vocational_award">
                        </div>
                    </fieldset><br>

                    <fieldset class="educ-college">
                        <legend>College</legend>
                        <label for="not-college"> Not Applicable</label>
                        <input class="not-college" id="not-college" type="checkbox" name="not_college">
                        <br><br>

                        <div class="educ-form-group">
                            <label for="college-school">School</label>
                            <input type="text" id="college-school" value="<?php echo htmlspecialchars($coll_school); ?>"
                                name="college_school">
                        </div>

                        <div class="educ-form-group">
                            <label for="college-year-grad">Year Graduated</label>
                            <input type="text" id="college-year-grad"
                                value="<?php echo htmlspecialchars($coll_yr_grad); ?>" name="college_year_grad">
                        </div>

                        <div class="educ-form-group">
                            <label for="college-award">Honors/Awards Received</label>
                            <input type="text" id="college-award" value="<?php echo htmlspecialchars($coll_awards); ?>"
                                name="college_award">
                        </div>
                    </fieldset><br>

                    <fieldset class="educ-graduate">
                        <legend>Graduate Studies</legend>
                        <label for="not-graduate"> Not Applicable</label>
                        <input class="not-graduate" id="not-graduate" type="checkbox" name="not_graduate">
                        <br><br>

                        <div class="educ-form-group">
                            <label for="graduate-school">School</label>
                            <input type="text" id="graduate-school"
                                value="<?php echo htmlspecialchars($grad_stud_school); ?>" name="graduate_school">
                        </div>

                        <div class="educ-form-group">
                            <label for="graduate-year-grad">Year Graduated</label>
                            <input type="text" id="graduate-year-grad"
                                value="<?php echo htmlspecialchars($gs_yr_grad); ?>" name="graduate_year_grad">
                        </div>

                        <div class="educ-form-group">
                            <label for="graduate-award">Honors/Awards Received</label>
                            <input type="text" id="graduate-award" value="<?php echo htmlspecialchars($gs_awards); ?>"
                                name="graduate_award">
                        </div>
                    </fieldset><br>


                    <fieldset class="educ-post-grad">
                        <legend>Post Graduate Studies</legend>
                        <label for="not-post-grad">Not Applicable</label>
                        <input class="not-post-grad" id="not-post-grad" type="checkbox" name="not_post_grad">
                        <br><br>

                        <div class="educ-form-group">
                            <label for="post-grad-school">School</label>
                            <input type="text" id="post-grad-school"
                                value="<?php echo htmlspecialchars($post_grad_school); ?>" name="post_grad_school">
                        </div>

                        <div class="educ-form-group">
                            <label for="post-year-grad">Year Graduated</label>
                            <input type="text" id="post-year-grad" value="<?php echo htmlspecialchars($pg_yr_grad); ?>"
                                name="post_year_grad">
                        </div>

                        <div class="educ-form-group">
                            <label for="post-award">Honors/Awards Received</label>
                            <input type="text" id="post-award" value="<?php echo htmlspecialchars($pg_awards); ?>"
                                name="post_award">
                        </div>
                    </fieldset><br>

                    <button type="button" class="educ-submit-btn" onclick="studEducConfirm()">Submit</button>
                </form>

            </div>
        </div>
    </div>

    
    
    

    



</body>

</html>