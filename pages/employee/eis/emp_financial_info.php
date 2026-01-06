<?php include '../../../process/eis/eis_retrieve_backend/emp_finan_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/eis_css/emp_finan.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    



</head>

<div class="empfinancard">
    <h2>Employment and Financial</h2>
    <p>Click below to fill out your employee information. <br>Ensure all details are correct</p>
    <button onclick="finanopenPopup()">Open Form</button>
</div>

<body>

    <div class="emp-finanpopup" id="empfinanpopupForm">
        <div class="emp-finan-container">
            <span class="close" onclick="financlosePopup()">&times;</span>
            <div class="emp-finan-form">

                <h3>Employment Information</h3>

                <form id="empFinanForm" action="" method="POST">
                    <div class="emp-finan-form-group">
                        <label for="emp-campus">Campus</label>
                        <select id="emp-campus" name="emp_campus">
                            <option value="" selected disabled hidden></option>
                            <option value="ALANGILAN" <?php if ($emp_campus == 'ALANGILAN')
                                echo 'selected'; ?>>ALANGILAN
                            </option>
                            <option value="BALAYAN" <?php if ($emp_campus == 'BALAYAN')
                                echo 'selected'; ?>>BALAYAN
                            </option>
                            <option value="CENTRAL" <?php if ($emp_campus == 'CENTRAL')
                                echo 'selected'; ?>>CENTRAL
                            </option>
                            <option value="LEMERY" <?php if ($emp_campus == 'LEMERY')
                                echo 'selected'; ?>>LEMERY</option>
                            <option value="LIPA" <?php if ($emp_campus == 'LIPA')
                                echo 'selected'; ?>>LIPA</option>
                            <option value="LOBO" <?php if ($emp_campus == 'LOBO')
                                echo 'selected'; ?>>LOBO</option>
                            <option value="MABINI" <?php if ($emp_campus == 'MABINI')
                                echo 'selected'; ?>>MABINI</option>
                            <option value="MALVAR" <?php if ($emp_campus == 'MALVAR')
                                echo 'selected'; ?>>MALVAR</option>
                            <option value="NASUGBU" <?php if ($emp_campus == 'NASUGBU')
                                echo 'selected'; ?>>NASUGBU
                            </option>
                            <option value="PABLO BORBON" <?php if ($emp_campus == 'PABLO BORBON')
                                echo 'selected'; ?>>
                                PABLO BORBON</option>
                            <option value="ROSARIO" <?php if ($emp_campus == 'ROSARIO')
                                echo 'selected'; ?>>ROSARIO
                            </option>
                            <option value="SAN JUAN" <?php if ($emp_campus == 'SAN JUAN')
                                echo 'selected'; ?>>SAN JUAN
                            </option>
                        </select>
                    </div>


                    <div class="emp-finan-form-group">
                        <label for="emp-status-employment">Status of Employment</label>
                        <select id="emp-status-employment" name="emp_status_employment">
                            <option value="" selected disabled hidden></option>
                                <option value="Permanent" <?php if ($emp_status_employ == 'Permanent')
                                echo 'selected'; ?>>
                                Permanent</option>
                                <option value="Temporary" <?php if ($emp_status_employ == 'Temporary')
                                echo 'selected'; ?>>Temporary</option>
                                <option value="Casual" <?php if ($emp_status_employ == 'Casual')
                                echo 'selected'; ?>>Casual</option>
                                <option value="Job Order" <?php if ($emp_status_employ == 'Job Order')
                                echo 'selected'; ?>>Job Order</option>
                                <option value="Contract of Service" <?php if ($emp_status_employ == 'Contract of Service')
                                echo 'selected'; ?>>Contract of Service</option>
                                <option value="Others" <?php if ($emp_status_employ == 'Others')
                                echo 'selected'; ?>>Others
                            </option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="emp-status-other">If other, please specify</label>
                        <input type="text" id="emp-status-other" name="emp_status_other"
                            value="<?php echo htmlspecialchars($emp_status_spec); ?>"></input>
                    </div>

                    <fieldset class="emp-teaching-load">
                        <legend>Teaching Employment</legend>
                        <div class="emp-finan-form-group">
                            <label for="emp-teaching-not-applicable">Not applicable</label>
                            <input type="checkbox" class="emp-not-app" name="emp_teaching_not_applicable"
                                id="emp-teaching-not-applicable" onclick="toggleTeachLoad()">
                        </div>

                        <div class="emp-finan-form-group">
                            <label for="emp-faculty-rank">Faculty Rank</label>
                            <select id="emp-faculty-rank" name="emp_faculty_rank">
                                <option value="" selected disabled hidden></option>
                                <option value ="Lecturer 1" <?php if ($emp_faculty_rank === 'Lecturer 1')
                                    echo 'selected'; ?>>Lecturer 1</option>
                                <option value ="Lecturer 2" <?php if ($emp_faculty_rank === 'Lecturer 2')
                                    echo 'selected'; ?>>Lecturer 2</option>
                                <option value ="Lecturer 3" <?php if ($emp_faculty_rank === 'Lecturer 3')
                                    echo 'selected'; ?>>Lecturer 3</option>
                                <option value ="Lecturer 4" <?php if ($emp_faculty_rank === 'Lecturer 4')
                                    echo 'selected'; ?>>Lecturer 4</option>
                                <option value ="Lecturer 5" <?php if ($emp_faculty_rank === 'Lecturer 5')
                                    echo 'selected'; ?>>Lecturer 5</option>
                                <option value ="Lecturer 6" <?php if ($emp_faculty_rank === 'Lecturer 6')
                                    echo 'selected'; ?>>Lecturer 6</option>
                                <option value ="Lecturer 7" <?php if ($emp_faculty_rank === 'Lecturer 7')
                                    echo 'selected'; ?>>Lecturer 7</option>
                                <option value ="Senior Lecturer 1" <?php if ($emp_faculty_rank === 'Senior Lecturer 1')
                                    echo 'selected'; ?>>Senior Lecturer 1</option> 
                                <option value ="Senior Lecturer 2" <?php if ($emp_faculty_rank === 'Senior Lecturer 2')
                                    echo 'selected'; ?>>Senior Lecturer 2</option>
                                <option value ="Senior Lecturer 3" <?php if ($emp_faculty_rank === 'Senior Lecturer 3')
                                    echo 'selected'; ?>>Senior Lecturer 3</option>
                                <option value ="Senior Lecturer 4" <?php if ($emp_faculty_rank === 'Senior Lecturer 4')
                                    echo 'selected'; ?>>Senior Lecturer 4</option>
                                <option value ="Senior Lecturer 5" <?php if ($emp_faculty_rank === 'Senior Lecturer 5')
                                    echo 'selected'; ?>>Senior Lecturer 5</option>
                                <option value ="Professioral Lecturer 1" <?php if ($emp_faculty_rank === 'Professioral Lecturer 1')
                                    echo 'selected'; ?>>Professioral Lecturer 1</option>
                                <option value ="Professioral Lecturer 2" <?php if ($emp_faculty_rank === 'Professioral Lecturer 2')
                                    echo 'selected'; ?>>Professioral Lecturer 2</option>
                                <option value ="Professioral Lecturer 3" <?php if ($emp_faculty_rank === 'Professioral Lecturer 3')
                                    echo 'selected'; ?>>Professioral Lecturer 3</option>
                                <option value ="Professioral Lecturer 4" <?php if ($emp_faculty_rank === 'Professioral Lecturer 4')
                                    echo 'selected'; ?>>Professioral Lecturer 4</option>
                                <option value ="Professioral Lecturer 5" <?php if ($emp_faculty_rank === 'Professioral Lecturer 5')
                                    echo 'selected'; ?>>Professioral Lecturer 5</option>
                                <option value ="Professioral Lecturer 6" <?php if ($emp_faculty_rank === 'Professioral Lecturer 6')
                                    echo 'selected'; ?>>Professioral Lecturer 6</option>
                                <option value="Instructor I" <?php if ($emp_faculty_rank === 'Instructor I')
                                    echo 'selected'; ?>>Instructor I</option>
                                <option value="Instructor II" <?php if ($emp_faculty_rank === 'Instructor II')
                                    echo 'selected'; ?>>Instructor II</option>
                                <option value="Instructor III" <?php if ($emp_faculty_rank === 'Instructor III')
                                    echo 'selected'; ?>>Instructor III</option>
                                <option value="Assistant Professor I" <?php if ($emp_faculty_rank === 'Assistant Professor I')
                                    echo 'selected'; ?>>Assistant Professor I</option>
                                <option value="Assistant Professor II" <?php if ($emp_faculty_rank === 'Assistant Professor II')
                                    echo 'selected'; ?>>Assistant Professor II</option>
                                <option value="Assistant Professor III" <?php if ($emp_faculty_rank === 'Assistant Professor III')
                                    echo 'selected'; ?>>Assistant Professor III</option>
                                <option value="Assistant Professor IV" <?php if ($emp_faculty_rank === 'Assistant Professor IV')
                                    echo 'selected'; ?>>Assistant Professor IV</option>
                                <option value="Associate Professor I" <?php if ($emp_faculty_rank === 'Associate Professor I')
                                    echo 'selected'; ?>>Associate Professor I</option>
                                <option value="Associate Professor II" <?php if ($emp_faculty_rank === 'Associate Professor II')
                                    echo 'selected'; ?>>Associate Professor II</option>
                                <option value="Associate Professor III" <?php if ($emp_faculty_rank === 'Associate Professor III')
                                    echo 'selected'; ?>>Associate Professor III</option>
                                <option value="Associate Professor IV" <?php if ($emp_faculty_rank === 'Associate Professor IV')
                                    echo 'selected'; ?>>Associate Professor IV</option>
                                <option value="Associate Professor V" <?php if ($emp_faculty_rank === 'Associate Professor V')
                                    echo 'selected'; ?>>Associate Professor V</option>
                                <option value="Professor I" <?php if ($emp_faculty_rank === 'Professor I')
                                    echo 'selected'; ?>>Professor I</option>
                                <option value="Professor II" <?php if ($emp_faculty_rank === 'Professor II')
                                    echo 'selected'; ?>>Professor II</option>
                                <option value="Professor III" <?php if ($emp_faculty_rank === 'Professor III')
                                    echo 'selected'; ?>>Professor III</option>
                                <option value="Professor IV" <?php if ($emp_faculty_rank === 'Professor IV')
                                    echo 'selected'; ?>>Professor IV</option>
                                <option value="Professor V" <?php if ($emp_faculty_rank === 'Professor V')
                                    echo 'selected'; ?>>Professor V</option>
                                <option value="Professor VI" <?php if ($emp_faculty_rank === 'Professor VI')
                                    echo 'selected'; ?>>Professor VI</option>
                                <option value="N/A" hidden<?php if ($emp_faculty_rank === 'N/A')
                                    echo 'selected'; ?>>N/A
                                </option>
                            </select>
                        </div>

                        <fieldset class="emp-teaching-load">
                            <legend>Teaching Load</legend>
                            <div class="add-teach-load">
                                <button type="button" id="add-teach-btn" onclick="addTeachLoadRow()">
                                    <i class="fa-regular fa-plus"></i> Add..
                                </button>
                            </div><br>
                            <table id="teach-load-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>College/s</th>
                                        <th>Level of Program</th>
                                        <th>No. of Teaching Load Units</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($teach_load)): ?>
                                        <?php foreach ($teach_load as $teaching_load): ?>
                                            <tr>
                                                <td><input type="number" min="0" name="emp_load_number[]"
                                                        value="<?php echo htmlspecialchars($teaching_load['emp_load_no']); ?>"
                                                        readonly />
                                                </td>
                                                <td><input type="text" name="emp_load_college[]"
                                                        value="<?php echo htmlspecialchars($teaching_load['emp_load_colleges']); ?>" />
                                                </td>
                                                <td><input type="text" name="emp_load_level[]"
                                                        value="<?php echo htmlspecialchars($teaching_load['emp_load_lvl']); ?>" />
                                                </td>
                                                <td><input type="number" name="emp_load_units[]"
                                                        value="<?php echo htmlspecialchars($teaching_load['emp_load_units']); ?>" />
                                                </td>
                                                <td>
                                                    <div class="delete-btn"><button type="button" id="emp-del-teach-load"
                                                            onclick="delNonTeachRow(this)">&times;</button></div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr class="no-teach-load">
                                            <td colspan="6">**No available information**</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </fieldset><br>


                        <div class="emp-finan-form-group">
                            <label for="subjects-all-apply">Subjects: (select all that apply)</label>

                            <label for="checkbox-inline">
                                <input type="checkbox" value="STEM" name="subjects[]" <?php echo (isset($data['subjects']) && is_array($data['subjects']) && in_array("STEM", $data['subjects'])) ? 'checked' : ''; ?>>
                                Science, Technology, Engineering, and Mathematics (STEM)
                            </label>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Medicine" name="subjects[]" <?php echo (isset($data['subjects']) && is_array($data['subjects']) && in_array("Medicine", $data['subjects'])) ? 'checked' : ''; ?>>
                                Medicine
                            </label>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Arts and Humanities/Social Science" name="subjects[]"
                                    <?php echo (isset($data['subjects']) && is_array($data['subjects']) && in_array("Arts and Humanities/Social Science", $data['subjects'])) ? 'checked' : ''; ?>>
                                Arts and Humanities/Social Science
                            </label>
                        </div>

                    </fieldset>
                    <br>

                    <fieldset class="emp-teaching-load">
                        <legend>Non-Teaching Employment</legend>

                        <div class="emp-finan-form-group">
                            <label for="emp-non-teaching-not-applicable">Not applicable</label>
                            <input type="checkbox" class="emp-non-not-app" name="emp_non_teaching_not_applicable"
                                id="emp-non-teaching-not-applicable" onclick="toggleNonTeaching()">
                            <br><br>
                        </div>

                        <fieldset class="non-emp-position">
                            <legend>Position</legend>
                            <div class="add-non-teach">
                                <button type="button" id="add-non-teach-btn" onclick="addNonTeachRow()">
                                    <i class="fa-regular fa-plus"></i> Add..
                                </button>
                            </div><br>
                            <table id="non-teach-load-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Campus</th>
                                        <th>Office</th>
                                        <th>Position</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($position)): ?>
                                        <?php foreach ($position as $positions): ?>

                                            <tr>
                                                <td><input type="number" min="0" name="position_number[]"
                                                        value="<?php echo htmlspecialchars($positions['position_no']); ?>" />
                                                </td>
                                                <td><input type="text" name="position_campus[]"
                                                        value="<?php echo htmlspecialchars($positions['position_campus']); ?>" />
                                                </td>
                                                <td><input type="text" name="position_office[]"
                                                        value="<?php echo htmlspecialchars($positions['position_office']); ?>" />
                                                </td>
                                                <td><input type="text" name="position_position[]"
                                                        value="<?php echo htmlspecialchars($positions['position_position']); ?>" />
                                                </td>
                                                <td>
                                                    <div class="delete-btn"><button type="button" id="emp-del-non-teach"
                                                            onclick="delDesignationRow(this)">&times;</button></div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr class="no-position">
                                            <td colspan="6">**No available information**</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </fieldset>

                        <br>

                        <fieldset class="non-emp-designation">
                            <legend>Designations</legend>
                            <div class="add-designation">
                                <button type="button" id="add-designation-btn" onclick="addDesignationRow()">
                                    <i class="fa-regular fa-plus"></i> Add..
                                </button>
                            </div><br>
                            <table id="designation-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Campus</th>
                                        <th>Office</th>
                                        <th>Designation</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($designation)): ?>
                                        <?php foreach ($designation as $designations): ?>

                                            <tr>
                                                <td><input type="number" min="0" name="desig_number[]"
                                                        value="<?php echo htmlspecialchars($designations['designation_no']); ?>" />
                                                </td>
                                                <td><input type="text" name="desig_campus[]"
                                                        value="<?php echo htmlspecialchars($designations['designation_campus']); ?>" />
                                                </td>
                                                <td><input type="text" name="desig_office[]"
                                                        value="<?php echo htmlspecialchars($designations['designation_office']); ?>" />
                                                </td>
                                                <td><input type="text" name="desig_position[]"
                                                        value="<?php echo htmlspecialchars($designations['designation_designations']); ?>" />
                                                </td>
                                                <td>
                                                    <div class="delete-btn"><button type="button" id="emp-desig-delete"
                                                            onclick="delDesignationRow(this)">&times;</button></div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr class="no-designation">
                                            <td colspan="6">**No available information**</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </fieldset>

                        <br>
                    </fieldset>
                    <br>

                    <fieldset class="non-emp-work-exp">
                        <legend>Work Experience</legend>
                        <div class="add-work-experience">
                            <button type="button" id="add-work-expe-btn" onclick="addWorkExpe()">
                                <i class="fa-regular fa-plus"></i> Add..
                            </button>
                        </div><br>
                        <table id="work-experience-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Inclusive Details</th>
                                    <th>Position Title</th>
                                    <th>Department /Agency /Office/Company</th>
                                    <th>Monthly Salary</th>
                                    <th>Salary /Job /Pay</th>
                                    <th>Status of Appointment</th>
                                    <th>Gov't Service</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($work_expe)): ?>
                                    <?php foreach ($work_expe as $work_experience): ?>
                                        <tr>
                                            <td><input type="number" min="0" name="non_emp_work_load_number[]"
                                                    value="<?php echo htmlspecialchars($work_experience['work_expe_num']); ?>"
                                                    readonly />
                                            </td>
                                            <td><input type="text" name="non_emp_inclu_det[]"
                                                    value="<?php echo htmlspecialchars($work_experience['work_expe_details']); ?>" />
                                            </td>
                                            <td><input type="text" name="non_emp_pos_title[]"
                                                    value="<?php echo htmlspecialchars($work_experience['work_expe_position']); ?>" />
                                            </td>
                                            <td><input type="text" name="non_emp_dept[]"
                                                    value="<?php echo htmlspecialchars($work_experience['work_expe_daoc']); ?>" />
                                            </td>
                                            <td><input type="number" min="0" name="non_emp_montly_sal[]"
                                                    value="<?php echo htmlspecialchars($work_experience['work_expe_salary']); ?>" />
                                            </td>
                                            <td><input type="number" min="0" name="non_emp_job_sal[]"
                                                    value="<?php echo htmlspecialchars($work_experience['work_expe_pay']); ?>" />
                                            </td>
                                            <td><input type="text" name="non_emp_stats_app[]"
                                                    value="<?php echo htmlspecialchars($work_experience['work_expe_status']); ?>" />
                                            </td>
                                            <td>
                                                <select name="non_emp_goverment[]">
                                                    <option value="" hidden></option>
                                                    <option value="Yes" <?php echo ($work_experience['work_expe_gov_service'] === 'Yes') ? 'selected' : ''; ?>>
                                                        Yes
                                                    </option>
                                                    <option value="No" <?php echo ($work_experience['work_expe_gov_service'] === 'No') ? 'selected' : ''; ?>>
                                                        No
                                                    </option>
                                                </select>
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="emp-del-work-expe"
                                                        onclick="delWorlExpe(this)">&times;</button></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-work-expe">
                                        <td colspan="9">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset>

                    <h3>Financial Information</h3>

                    <div class="emp-finan-form-group">
                        <label for="emp-financial-info">Family's Monthly Income</label>
                        <select id="emp-financial-info" name="emp_financial_info">
                            <option value="" selected disabled hidden></option>
                            <option value="Less than Php 10,957" <?php if ($emp_monthly_income == 'Less than Php 10,957')
                                echo 'selected'; ?>>
                                Less than Php 10,957
                            </option>
                            <option value="Php 10,957 to less than Php 21,914" <?php if ($emp_monthly_income == 'Php 10,957 to less than Php 21,914')
                                echo 'selected'; ?>>
                                Php 10,957 to less than Php 21,914
                            </option>
                            <option value="Php 21,914 to less than Php 43,828" <?php if ($emp_monthly_income == 'Php 21,914 to less than Php 43,828')
                                echo 'selected'; ?>>
                                Php 21,914 to less than Php 43,828
                            </option>
                            <option value="Php 43,828 to less than Php 76,699" <?php if ($emp_monthly_income == 'Php 43,828 to less than Php 76,699')
                                echo 'selected'; ?>>
                                Php 43,828 to less than Php 76,699
                            </option>
                            <option value="Php 76,699 to less than Php 131,484" <?php if ($emp_monthly_income == 'Php 76,699 to less than Php 131,484')
                                echo 'selected'; ?>>
                                Php 76,699 to less than Php 131,484
                            </option>
                            <option value="Php 131,483 to less than Php 219,140" <?php if ($emp_monthly_income == 'Php 131,483 to less than Php 219,140')
                                echo 'selected'; ?>>
                                Php 131,483 to less than Php 219,140
                            </option>
                            <option value="Php 219,140 and above" <?php if ($emp_monthly_income == 'Php 219,140 and above')
                                echo 'selected'; ?>>
                                Php 219,140 and above
                            </option>
                        </select>
                    </div>


                    <div class="emp-finan-form-group">
                        <label for="emp-4Ps">Is your family a member of 4Ps?</label>
                        <select id="emp-4Ps" name="emp_4Ps">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_fourps_member == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_fourps_member == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="emp-scholarship">Are you a recipient of any scholarship or financial
                            assistance?</label>
                        <select id="emp-scholarship" name="emp_scholarship">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_schor_recep == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_schor_recep == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="emp-scholar">If Yes, select fund type</label>
                        <select id="emp-scholar" name="emp_scholar">
                            <option value="" selected disabled hidden></option>
                            <option value="Private Funded" <?php if ($emp_fund_type == 'Private Funded')
                                echo 'selected'; ?>>Private Funded</option>
                            <option value="Government Funded" <?php if ($emp_fund_type == 'Government Funded')
                                echo 'selected'; ?>>Government Funded</option>
                            <option value="Both private and government" <?php if ($emp_fund_type == 'Both private and government')
                                echo 'selected'; ?>>Both private and government</option>
                            <option value="Individual benefactor (e.g. relatives, family friend)" <?php if ($emp_fund_type == 'Individual benefactor (e.g. relatives, family friend)')
                                echo 'selected'; ?>>
                                Individualbenefactor(e.g. relatives, family friend)</option>
                            <option value="Others" <?php if ($emp_fund_type == 'Others')
                                echo 'selected'; ?>>Others
                            </option>
                            <option value="N/A" hidden <?php if ($emp_fund_type == 'N/A')
                                echo 'selected'; ?>>N/A
                            </option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="emp-working-stud">Are you currently employed elsewhere, in addition to your
                            current
                            employment at our university?</label>
                        <select id="emp-working-stud" name="emp_working_stud">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_other_employed == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_other_employed == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <p>If yes, please list them below</p>

                    <fieldset class="emp-out-list">
                        <legend>Employment outside</legend>
                        <div class="add-emp-outside">
                            <button type="button" id="add-emp-outside-btn" onclick="addEmpOutside()">
                                <i class="fa-regular fa-plus"></i> Add..
                            </button>
                        </div><br>
                        <table id="emp-out-list-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Name of Company/Institution</th>
                                    <th>Hours of work per week</th>
                                    <th>Months of service</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($emp_outside)): ?>
                                    <?php foreach ($emp_outside as $employ_outside): ?>

                                        <tr>
                                            <td><input type="text" name="emp_out_num[]"
                                                    value="<?php echo htmlspecialchars($employ_outside['outside_no']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_out_name[]"
                                                    value="<?php echo htmlspecialchars($employ_outside['outside_company']); ?>" />
                                            </td>
                                            <td><input type="number" name="emp_out_hrs[]"
                                                    value="<?php echo htmlspecialchars($employ_outside['outside_hrs_work']); ?>" />
                                            </td>
                                            <td><input type="number" name="emp_out_months[]"
                                                    value="<?php echo htmlspecialchars($employ_outside['outside_months_service']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="emp-outside-del"
                                                        onclick="delEmpOutise(this)">&times;</button></div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-other-work">
                                        <td colspan="5">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>

                    </fieldset><br>

                    <h3>Current Living Arrangement</h3>

                    <div class="emp-finan-form-group">
                        <label for="living">What is your current living arrangement?</label>
                        <select id="living" name="living">
                            <option value="" selected disabled hidden></option>
                            <option value="Own House" <?php if ($emp_living_arrangement == 'Own House')
                                echo 'selected'; ?>>Own House</option>
                            <option value="Living with Relatives" <?php if ($emp_living_arrangement == 'Living with Relatives')
                                echo 'selected'; ?>>Living with Relatives</option>
                            <option value="Boarding House" <?php if ($emp_living_arrangement == 'Boarding House')
                                echo 'selected'; ?>>Boarding House</option>
                            <option value="Apartment" <?php if ($emp_living_arrangement == 'Apartment')
                                echo 'selected'; ?>>Apartment</option>
                            <option value="Dormitory" <?php if ($emp_living_arrangement == 'Dormitory')
                                echo 'selected'; ?>>Dormitory</option>
                            <option value="Others" <?php if ($emp_living_arrangement == 'Others')
                                echo 'selected'; ?>>
                                Others</option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="other">If other, please specify</label>
                        <input type="text" id="other" value="<?php echo htmlspecialchars($emp_other_living); ?>"
                            name="other"></input>

                    </div>

                    <div class="emp-finan-form-group">
                        <label for="living-add">Address</label>
                        <input type="text" id="living-add" value="<?php echo htmlspecialchars($emp_living_address); ?>"
                            name="living-add"></input>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="tel-no">Telephone No.</label>
                        <input type="text" id="tel-no" value="<?php echo htmlspecialchars($emp_living_tel); ?>"
                            name="tel-no"></input>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="land-lady">Name of Land Lady/Lord </label>
                        <input type="text" id="land-lady" value="<?php echo htmlspecialchars($emp_landlady_lord); ?>"
                            name="land-lady"></input>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="materials">What kind of materials were used in the construction of the house?
                            (Please choose one)
                        </label>
                        <select id="materials" name="materials">
                            <option value="" selected disabled hidden></option>
                            <option value="Strong materials (galvanized iron/aluminum, tile, concrete, brickstones)"
                                <?php if ($emp_house_materials == 'Strong materials (galvanized iron/aluminum, tile, concrete, brickstones)')
                                    echo 'selected'; ?>>
                                Strong materials (galvanized iron/aluminum, tile, concrete, brickstones)</option>

                            <option value="Mixed but predominantly strong materials" <?php if ($emp_house_materials == 'Mixed but predominantly strong materials')
                                echo 'selected'; ?>>
                                Mixed but predominantly strong materials</option>

                            <option value="Light materials (cogon, nipa, bamboo, pawid, wood)" <?php if ($emp_house_materials == 'Light materials (cogon,nipa, bamboo, pawid, wood)')
                                echo 'selected'; ?>>Light materials (cogon,nipa, bamboo, pawid, wood)</option>

                            <option value="Mixed but predominantly light materials" <?php if ($emp_house_materials == 'Mixed but predominantly light materials')
                                echo 'selected'; ?>>
                                Mixed but predominantly light materials</option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="disaster">Do you live in an area that is prone to natural disasters such as
                            typhoons, earthquakes, floods, or landslides? </label>
                        <select id="disaster" name="disaster">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_prone_disasters == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_prone_disasters == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="travel">How do you go to school?</label>
                        <select id="travel" name="travel">
                            <option value="" selected disabled hidden></option>
                            <option value="Walk" <?php if ($emp_going_school == 'Walk')
                                echo 'selected'; ?>>Walk
                            </option>
                            <option value="Bicycle" <?php if ($emp_going_school == 'Bicycle')
                                echo 'selected'; ?>>
                                Bicycle</option>
                            <option value="Commute" <?php if ($emp_going_school == 'Commute')
                                echo 'selected'; ?>>
                                Commute</option>
                            <option value="Carpool w/ Relatives/Friends" <?php if ($emp_going_school == 'Carpool w/ Relatives/Friends')
                                echo 'selected'; ?>>Carpool w/ Relatives/Friends</option>
                            <option value="Own car/motocycle/tricycle" <?php if ($emp_going_school == 'Own car/motocycle/tricycle')
                                echo 'selected'; ?>>Own car/motocycle/tricycle</option>
                            <option value="Others" <?php if ($emp_going_school == 'Others')
                                echo 'selected'; ?>>Others
                            </option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="transport">If other, please specify</label>
                        <input type="text" id="transport" value="<?php echo htmlspecialchars($emp_transport); ?>"
                            name="transport"></input>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="fare">If you commute, how much is your total fare for the whole day?</label>
                        <select id="fare" name="fare">
                            <option value="" selected disabled hidden></option>
                            <option value="Not Applicable" <?php if ($emp_commute_fare == 'Not Applicable')
                                echo 'selected'; ?>>Not Applicable</option>
                            <option value="Less than Php 50" <?php if ($emp_commute_fare == 'Less than Php 50')
                                echo 'selected'; ?>>Less than Php 50</option>
                            <option value="Php 50 - Php 100" <?php if ($emp_commute_fare == 'Less than Php 50')
                                echo 'selected'; ?>>Php 50 - Php 100</option>
                            <option value="Php 101 - Php 500" <?php if ($emp_commute_fare == 'Php 101 - Php 500')
                                echo 'selected'; ?>>Php 101 - Php 500</option>
                            <option value="Php 501 - above" <?php if ($emp_commute_fare == 'Php 501 - above')
                                echo 'selected'; ?>>Php 501 - above</option>
                        </select>
                    </div>

                    <div class="emp-finan-form-group">
                        <label for="gas">If you drive to school, how much is your total weekly gas expenses?</label>
                        <select id="gas" name="gas">
                            <option value="" selected disabled hidden></option>
                            <option value="Not Applicable" <?php if ($emp_gas_expenses == 'Not Applicable')
                                echo 'selected'; ?>>Not Applicable</option>
                            <option value="Less than Php 500" <?php if ($emp_gas_expenses == 'Less than Php 500')
                                echo 'selected'; ?>>Less than Php 500</option>
                            <option value="Php 500- Php 1,500" <?php if ($emp_gas_expenses == 'Php 500- Php 1,500')
                                echo 'selected'; ?>>Php 500- Php 1,500</option>
                            <option value="Php 1,501 - Php 3,000" <?php if ($emp_gas_expenses == 'Php 1,501 - Php 3,000')
                                echo 'selected'; ?>>Php 1,501 - Php 3,000</option>
                            <option value="Php 3,001 - 5,000" <?php if ($emp_gas_expenses == 'Php 3,001 - 5,000')
                                echo 'selected'; ?>>Php 3,001 - 5,000</option>
                            <option value="Php 5,001 above" <?php if ($emp_gas_expenses == 'Php 5,001 above')
                                echo 'selected'; ?>>Php 5,001 above</option>
                        </select>
                    </div>

                    <button type="submit" class="submit-btn">Submit</button>
                    <!-- <button type="submit" class="submit-btn">Submit</button> -->

                </form>

            </div>
        </div>
    </div>

    
    
    

    


</body>

</html>