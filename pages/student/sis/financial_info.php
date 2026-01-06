<?php include '../../../process/sis/sis_retrieve_backend/stud_finan_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/sis_css/finan_info.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    

</head>

<div class="financard">
    <h2>Financial </h2>
    <p>Click below to fill out your student information. <br>Ensure all details are correct</p>
    <button onclick="finanopenPopup()">Open Form</button>
</div>

<body>

    <div class="finanpopup" id="finanpopupForm">
        <div class="finan-container">
            <span class="close" onclick="financlosePopup()">&times;</span>
            <div class="finan-form">

                <h3>Financial Information</h3>
                <form id="personal-form" action="" method="POST">
                    <div class="finan-form-group">
                        <label for="financial-info">Family’s Monthly Income</label>
                        <select id="financial-info" name="financial-info">
                            <option value="" selected disabled hidden></option>
                            <option value="Less than Php 10,957" <?php if ($monthly_income == 'Less than Php 10,957')
                                echo 'selected'; ?>>Less than Php 10,957</option>
                            <option value="Php 10,957 to less than Php 21,914" <?php if ($monthly_income == 'Php 10,957 to less than Php 21,914')
                                echo 'selected'; ?>>Php 10,957 to less than Php 21,914
                            </option>
                            <option value="Php 21,914 to less than Php 43,828" <?php if ($monthly_income == 'Php 21,914 to less than Php 43,828')
                                echo 'selected'; ?>>Php 21,914 to less than Php 43,828
                            </option>
                            <option value="Php 43,828 to less than Php 76,699" <?php if ($monthly_income == 'Php 43,828 to less than Php 76,699')
                                echo 'selected'; ?>>Php 43,828 to less than Php 76,699
                            </option>
                            <option value="Php 76,699 to less than Php 131,484" <?php if ($monthly_income == 'Php 76,699 to less than Php 131,484')
                            echo 'selected'; ?>>Php 76,699 to less than Php 131,484
                            </option>
                            <option value="Php 131,483 to less than Php 219,140" <?php if ($monthly_income == 'Php 131,483 to less than Php 219,140')
                            echo 'selected'; ?>>Php 131,483 to less than Php 219,140
                            </option>
                            <option value="Php 219,140 and above" <?php if ($monthly_income == 'Php 219,140 and above')
                            echo 'selected'; ?>>Php 219,140 and above</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="4Ps">Is your family a member of 4Ps?</label>
                        <select id="4Ps" name="4Ps">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($fourps_member == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($fourps_member == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="scholarship">Are you a recipient of any scholarship or financial assistance?</label>
                        <select id="scholarship" name="scholarship">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($schor_recep == 'Yes')
                                echo ' selected'; ?>>Yes</option>
                            <option value="No" <?php if ($schor_recep == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="scholar">If Yes, select fund type </label>
                        <select id="scholar" name="scholar">
                            <option value="" selected disabled hidden></option>
                            <option value="Private Funded" <?php if ($fund_type == 'Private Funded')
                                echo ' selected'; ?>>Private Funded</option>
                            <option value="Government Funded"<?php if ($fund_type == 'Government Funded')
                                echo ' selected'; ?>>Government Funded</option>
                            <option value="Both private and government"<?php if ($fund_type == 'Both private and government')
                                echo ' selected'; ?>>Both private and government</option>
                            <option value="Individual benefactor (e.g. relatives, family friend)"<?php if ($fund_type == 'Individual benefactor (e.g. relatives, family friend)')
                                echo ' selected'; ?>>Individual benefactor
                                (e.g. relatives, family friend)</option>
                            <option value="Others"<?php if ($fund_type == 'Others')
                                echo ' selected'; ?>>Others</option>
                            <option value="N/A" hidden<?php if ($fund_type == 'N/A')
                                echo ' selected'; ?>>N/A</option> <!-- Add N/A option -->
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="working-stud">Are you a working student?</label>
                        <select id="working-stud" name="working_stud">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes"<?php if ($working_student == 'Yes')
                                echo ' selected'; ?>>Yes</option>
                            <option value="No"<?php if ($working_student == 'No')
                                echo ' selected'; ?>>No</option>
                        </select>
                    </div>

                    <p>If yes, please list them below</p>

                    <fieldset class="working-list">
                        <legend>Listing</legend>

                        <div class="add-work-list">
                            <button type="button" id="add-row-work" onclick="addWorkRow()">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>

                            <table id="work-list-table">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Nature of Work</th>
                                        <th>Hours of Work per Week</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!empty($work_list)): ?>
                                        <?php foreach ($work_list as $work): ?>
                                            <tr>
                                                <td><input type="number" name="work_num[]"
                                                        value="<?php echo htmlspecialchars($work['work_num']); ?>"  readonly /></td>
                                                <td><input type="text" name="nature_work[]"
                                                        value="<?php echo htmlspecialchars($work['work_nature']); ?>" />
                                                </td>
                                                <td><input type="number" name="hour_week[]"
                                                        value="<?php echo htmlspecialchars($work['hours_per_week']); ?>" />
                                                </td>
                                                <td><div class="delete-btn"><button type="button" id="delete-work" onclick="deleteWorkList(this)">&times;</div></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr class="no-work">
                                            <td colspan="6">**No available information**</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                    </fieldset><br>


                    <div class="finan-form-group">
                        <label for="stud-assis">Are you currently working as a student assistant of the
                            University?</label>
                        <select id="stud-assis" name="stud-assis">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes"<?php if ($stud_assistant == 'Yes')
                                echo ' selected'; ?>>Yes</option>
                            <option value="No"<?php if ($stud_assistant == 'No')
                                echo ' selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="assis-work">If yes, how long have you been working as a student assistant?</label>
                        <select id="assis-work" name="assis-work">
                            <option value="" selected disabled hidden></option>
                            <option value="Less than one semester"<?php if ($long_working == 'Less than one semester')
                                echo 'selected'; ?>>Less than one semester</option>
                            <option value="1-2 semesters"<?php if ($long_working == '1-2 semesters')
                                echo 'selected'; ?>>1-2 semesters</option>
                            <option value="1 year and above"<?php if ($long_working == '1 year and above')
                                echo 'selected'; ?>>1 year and above</option>
                            <option value="N/A" <?php if ($long_working == 'N/A')
                                echo 'selected'; ?>>N/A</option> <!-- Add N/A option -->
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="hrs-work">How many hours per week do you work?</label>
                        <select id="hrs-work" name="hrs-work">
                            <option value="" selected disabled hidden></option>
                            <option value="Less than 10 hours"<?php if ($hours_per_week == 'Less than 10 hours')
                                echo ' selected'; ?>>Less than 10 hours</option>
                            <option value="10-20 hours"<?php if ($hours_per_week == '10-20 hours')
                                echo ' selected'; ?>>10-20 hours</option>
                            <option value="21-40 hours"<?php if ($hours_per_week == '21-40 hours')
                                echo ' selected'; ?>>21-40 hours</option>
                            <option value="Above 40 hours"<?php if ($hours_per_week == 'Above 40 hours')
                                echo ' selected'; ?>>Above 40 hours</option>
                            <option value="N/A" <?php if ($hours_per_week == 'N/A')
                                echo ' selected'; ?>>N/A</option>
                        </select>
                    </div>

                    <h3>Current Living Arrangement</h3>

                    <div class="finan-form-group">
                        <label for="living">What is your current living arrangement?</label>
                        <select id="living" name="living">
                            <option value="" selected disabled hidden></option>
                            <option value="Own House"<?php if ($living_arrangement == 'Own House')
                                echo ' selected'; ?>>Own House</option>
                            <option value="Living with Relatives"<?php if ($living_arrangement == 'Living with Relatives')
                                echo ' selected'; ?>>Living with Relatives</option>
                            <option value="Boarding House"<?php if ($living_arrangement == 'Boarding House')
                                echo ' selected'; ?>>Boarding House</option>
                            <option value="Apartment"<?php if ($living_arrangement == 'Apartment')
                                echo ' selected'; ?>>Apartment</option>
                            <option value="Dormitory"<?php if ($living_arrangement == 'Dormitory')
                                echo ' selected'; ?>>Dormitory</option>
                            <option value="Others"<?php if ($living_arrangement == 'Others')
                                echo ' selected'; ?>>Others</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="other">If other, please specify</label>
                        <input type="text" id="other"value="<?php echo htmlspecialchars($other_living); ?>" name="other"></input>

                    </div>

                    <div class="finan-form-group">
                        <label for="living-add">Address</label>
                        <input type="text" id="living-add"value="<?php echo htmlspecialchars($living_address); ?>" name="living-add">
                    </div>

                    <div class="finan-form-group">
                        <label for="tel-no">Telephone No.</label>
                        <input type="text" id="tel-no"value="<?php echo htmlspecialchars($living_tel); ?>" name="tel-no">
                    </div>

                    <div class="finan-form-group">
                        <label for="land-lady">Name of Land Lady/Lord </label>
                        <input type="text" id="land-lady"value="<?php echo htmlspecialchars($landlady_lord); ?>" name="land-lady">
                    </div>

                    <div class="finan-form-group">
                        <label for="materials">What kind of materials were used in the construction of the house?
                            (Please
                            choose one)
                        </label>
                        <select id="materials" name="materials">
                            <option value="" selected disabled hidden></option>
                            <option value="Strong materials (galvanized iron/aluminum, tile, concrete, brickstones)"
                            <?php if ($house_materials == 'Strong materials (galvanized iron/aluminum, tile, concrete, brickstones)')
                                echo ' selected'; ?> >
                                Strong materials (galvanized iron/aluminum, tile, concrete, brickstones)</option>
                            <option value="Mixed but predominantly strong materials" <?php if ($house_materials == 'Mixed but predominantly strong materials')
                                echo ' selected'; ?>>Mixed but predominantly strong
                                materials</option>
                            <option value="Light materials (cogon, nipa, bamboo, pawid, wood)" <?php if ($house_materials == 'Light materials (cogon, nipa, bamboo, pawid, wood)')
                                echo ' selected'; ?>>Light materials (cogon,
                                nipa, bamboo, pawid, wood)</option>
                            <option value="Mixed but predominantly light materials" <?php if ($house_materials == 'Mixed but predominantly light materials')
                                echo ' selected'; ?>>Mixed but predominantly light
                                materials</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="disaster">Do you live in an area that is prone to natural disasters such as
                            typhoons, earthquakes, floods, or landslides? </label>
                        <select id="disaster" name="disaster">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes"<?php if ($prone_disasters == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No"<?php if ($prone_disasters == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="travel">How do you go to school?</label>
                        <select id="travel" name="travel">
                            <option value="" selected disabled hidden></option>
                            <option value="Walk"<?php if ($going_school == 'Walk')
                                echo 'selected'; ?>>Walk</option>
                            <option value="Bicycle"<?php if ($going_school == 'Bicycle')
                                echo 'selected'; ?>>Bicycle</option>
                            <option value="Commute"<?php if ($going_school == 'Commute')
                                echo 'selected'; ?>>Commute</option>
                            <option value="Carpool w/ Relatives/Friends"<?php if ($going_school == 'Carpool w/ Relatives/Friends')
                                echo 'selected'; ?>>Carpool w/ Relatives/Friends</option>
                            <option value="Own car/motocycle/tricycle"<?php if ($going_school == 'Own car/motocycle/tricycle')
                                echo 'selected'; ?>>Own car/motocycle/tricycle</option>
                            <option value="Others"<?php if ($going_school == 'Others')
                                echo 'selected'; ?>>Others</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="transport">If other, please specify</label>
                        <input type="text" id="transport" value="<?php echo htmlspecialchars($transport); ?>" name="transport"></input>
                    </div>

                    <div class="finan-form-group">
                        <label for="fare">If you commute, how much is your total fare for the whole day?</label>
                        <select id="fare" name="fare">
                            <option value="" selected disabled hidden></option>
                            <option value="Not Applicable"<?php if ($commute_fare == 'Not Applicable')
                                echo 'selected'; ?>>Not Applicable</option>
                            <option value="Less than Php 50"<?php if ($commute_fare == 'Less than Php 50')
                                echo 'selected'; ?>>Less than Php 50</option>
                            <option value="Php 50 - Php 100"<?php if ($commute_fare == 'Php 50 - Php 100')
                                echo 'selected'; ?>>Php 50 - Php 100</option>
                            <option value="Php 101 - Php 500"<?php if ($commute_fare == 'Php 101 - Php 500')
                                echo 'selected'; ?>>Php 101 - Php 500</option>
                            <option value="Php 501 - above"<?php if ($commute_fare == 'Php 501 - above')
                                echo 'selected'; ?>>Php 501 - above</option>
                        </select>
                    </div>

                    <div class="finan-form-group">
                        <label for="gas">If you drive to school, how much is your total weekly gas expenses?</label>
                        <select id="gas" name="gas">
                            <option value="" selected disabled hidden></option>
                            <option value="Not Applicable"<?php if ($gas_expenses == 'Not Applicable')
                                echo 'selected'; ?>>Not Applicable</option>
                            <option value="Less than Php 500"<?php if ($gas_expenses == 'Less than Php 500')
                                echo 'selected'; ?>>Less than Php 500</option>
                            <option value="Php 500- Php 1,500"<?php if ($gas_expenses == 'Php 500- Php 1,500')
                                echo 'selected'; ?>>Php 500- Php 1,500</option>
                            <option value="Php 1,501 - Php 3,000"<?php if ($gas_expenses == 'Php 1,501 - Php 3,000')
                                echo 'selected'; ?>>Php 1,501 - Php 3,000</option>
                            <option value="Php 3,001 - 5,000"<?php if ($gas_expenses == 'Php 3,001 - 5,000')
                                echo 'selected'; ?>>Php 3,001 - 5,000</option>
                            <option value="Php 5,001 above"<?php if ($gas_expenses == 'Php 5,001 above')
                                echo 'selected'; ?>>Php 5,001 above</option>
                        </select>
                    </div>

                    <button type="button" class="finan-submit-btn" onclick="studFinanConfirm()">Submit</button>

                </form>

            </div>
        </div>
    </div>

    
    
    

    
    

</body>

</html>