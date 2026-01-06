<?php include '../../../process/sis/sis_retrieve_backend/stud_access_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/sis_css/access_info.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    
</head>

<body>

    <div class="access-card">
        <h2>Acessibility and Other</h2>
        <p>Click below to fill out your student information. <br>Ensure all details are correct</p>
        <button onclick="accessopenPopup()">Open Form</button>
    </div>

    <div class="accessPopUp" id="accessPopUpForm">
        <div class="access-container">
            <span class="close" onclick="accessclosePopup()">&times;</span>
            <div class="access-form">
                <h3>Accessibility Information</h3>
                <form method="POST">
                    <div class="access-form-group">
                        <label for="internet-access">Do you have access to the internet?</label>
                        <select id="internet-access" name="internet_access">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($access_net == 'Yes')
                                echo ' selected'; ?>>Yes</option>
                            <option value="No" <?php if ($access_net == 'No')
                                echo ' selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="access-form-group">
                        <label for="wifi-access">If Yes, check all that apply:</label>
                        <div class="wifi">
                            <label>
                                <input type="checkbox" name="wifi_type[]" value="At home" <?php echo (isset($data['wifi_type']) && is_array($data['wifi_type']) && in_array("At home", $data['wifi_type'])) ? 'checked' : ''; ?>>
                                At home
                            </label>&nbsp;
                            <label>
                                <input type="checkbox" name="wifi_type[]" value="In the school" <?php echo (isset($data['wifi_type']) && is_array($data['wifi_type']) && in_array("In the school", $data['wifi_type'])) ? 'checked' : ''; ?>>
                                In the school
                            </label>
                        </div>
                    </div>

                    <div class="access-form-group">
                        <label for="type-gadets">What gadgets/device do you have (Check all that apply)</label>
                        <div class="gadget">
                        <label>
                            <input type="checkbox" name="gadget_type[]" value="Smartphone" 
                            <?php echo (isset($data['gadget_type']) && is_array($data['gadget_type']) && in_array("Smartphone", $data['gadget_type'])) ? 'checked' : ''; ?>> Smartphone
                        </label>&nbsp;
                        <label>
                            <input type="checkbox" name="gadget_type[]" value="Desktop" 
                            <?php echo (isset($data['gadget_type']) && is_array($data['gadget_type']) && in_array("Desktop", $data['gadget_type'])) ? 'checked' : ''; ?>> Desktop
                        </label>&nbsp;
                        <label>
                            <input type="checkbox" name="gadget_type[]" value="Laptop" 
                            <?php echo (isset($data['gadget_type']) && is_array($data['gadget_type']) && in_array("Laptop", $data['gadget_type'])) ? 'checked' : ''; ?>> Laptop
                        </label>&nbsp;
                        <label>
                            <input type="checkbox" name="gadget_type[]" value="Tablet Computer" 
                            <?php echo (isset($data['gadget_type']) && is_array($data['gadget_type']) && in_array("Tablet Computer", $data['gadget_type'])) ? 'checked' : ''; ?>> Tablet Computer
                        </label><br>
                        <label>
                            <input type="checkbox" name="gadget_type[]" value="Others" id="gadget-others" 
                            <?php echo (isset($data['gadget_type']) && is_array($data['gadget_type']) && in_array("Others", $data['gadget_type'])) ? 'checked' : ''; ?>> Others
                        </label>&nbsp;
                        <label>
                            <input type="checkbox" name="gadget_type[]" value="I have No available gadgets" 
                            <?php echo (isset($data['gadget_type']) && is_array($data['gadget_type']) && in_array("I have No available gadgets", $data['gadget_type'])) ? 'checked' : ''; ?>> I have No available gadgets
                        </label>
                        </div>
                    </div>

                    <div class="access-form-group">
                        <label for="other-gadgets">If others, Please specify</label>
                        <input type="text" value="<?php echo htmlspecialchars($other_gadgets); ?>" name="other_gadgets"
                            id="other-gadgets">
                    </div>

                    <div class="access-form-group">
                        <label for="internet-access">How do you access the internet? (Check all that apply) </label><br>
                        <div class="internet">
                        <label>
                            <input type="checkbox" name="net_access[]" value="Wifi at home/school" 
                            <?php echo (isset($data['net_access']) && is_array($data['net_access']) && in_array("Wifi at home/school", $data['net_access'])) ? 'checked' : ''; ?>>
                            Wifi at home/school
                        </label>&nbsp;
                        <label>
                            <input type="checkbox" name="net_access[]" value="Data" 
                            <?php echo (isset($data['net_access']) && is_array($data['net_access']) && in_array("Data", $data['net_access'])) ? 'checked' : ''; ?>>
                            Data
                        </label>&nbsp;
                        <label>
                            <input type="checkbox" name="net_access[]" value="Others" 
                            <?php echo (isset($data['net_access']) && is_array($data['net_access']) && in_array("Others", $data['net_access'])) ? 'checked' : ''; ?>>
                            Others
                        </label>
                        </div>
                    </div>

                    <div class="access-form-group">
                        <label for="other-net">If others, Please specify</label>
                        <input type="text" value="<?php echo htmlspecialchars($other_access_net); ?>" name="other_net"
                            id="other-net"></input>
                    </div>

                    <div class="access-form-group">
                        <label for="electricity-access">Do your household have access to electricity?</label>
                        <select id="electricity-access" name="electricity_access">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($access_electricity == 'Yes')
                                echo ' selected'; ?>>Yes</option>
                            <option value="No" <?php if ($access_electricity == 'No')
                                echo ' selected'; ?>>No</option>
                        </select>
                    </div>


                    <h3>Other Information</h3>
                    <div class="access-form-group">
                        <label for="land-area">Do you have land area available at home for gardening?</label>
                        <select id="land-area" name="land_area">
                            <option value="" selected disabled hidden></option>>
                            <option value="Yes" <?php if ($land_for_gardening == 'Yes')
                                echo ' selected'; ?>>Yes</option>
                            <option value="No" <?php if ($land_for_gardening == 'No')
                                echo ' selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="access-form-group land-area-info">
                        <label for="land-area-size">If Yes, please identify the total land area in square
                            meters:</label>
                        <select id="land-area-size" name="land_area_size">
                            <option value="" selected disabled hidden></option>
                            <option value="Less than 5 sqm" <?php if ($land_square_meters == 'Less than 5 sqm')
                                echo 'selected'; ?>>Less than 5 sqm</option>
                            <option value="5-10 sqm" <?php if ($land_square_meters == '5-10 sqm')
                                echo 'selected'; ?>>5-10
                                sqm</option>
                            <option value="11-20 sqm" <?php if ($land_square_meters == '11-20 sqm')
                                echo 'selected'; ?>>
                                11-20 sqm</option>
                            <option value="21-50 sqm" <?php if ($land_square_meters == '21-50 sqm')
                                echo 'selected'; ?>>
                                21-50 sqm</option>
                            <option value="51-100 sqm" <?php if ($land_square_meters == '51-100 sqm')
                                echo 'selected'; ?>>
                                51-100 sqm</option>
                            <option value="Above 100 sqm" <?php if ($land_square_meters == 'Above 100 sqm')
                                echo 'selected'; ?>>Above 100 sqm</option>
                            <option value="N/A" <?php if ($land_square_meters == 'N/A')
                                echo 'selected'; ?>>N/A</option>
                        </select>
                    </div>

                    <div class="access-form-group">
                        <label for="vertical-space">If None, is there any space at your home for vertical
                            gardening?</label>
                        <select id="vertical-space" name="vertical_space">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($space_vertical_gardenig == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($space_vertical_gardenig == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="access-form-group">
                        <label for="legal-assistance">Are you in need of any legal assistance?</label>
                        <select id="legal-assistance" name="legal_assistance">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($need_legal_assist == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($need_legal_assist == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="access-form-group legal-assistance-info">
                        <label for="type-assistance">If Yes, please identify what type of legal
                            assistance:</label>
                        <input type="text" id="type-assistance"
                            value="<?php echo htmlspecialchars($type_legal_assist); ?>" name="type_assistance"></input>
                    </div>

                    <fieldset class="organization">
                        <legend>Student Organizations</legend>
                        <div class="access-form-group">
                            <label for="internal-org">Are you a member of any recognized student organization at
                                BatStateU</label>
                            <select id="internal-org" name="internal_org">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($org_in_bsu == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($org_in_bsu == 'No')
                                    echo 'selected'; ?>>No</option>
                            </select>
                        </div>

                        <div class="add-organization">
                            <button type="button" id="add-organization-btn" onclick="addOrgRow()">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>
                        <table id="organization-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Organization</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($organization)): ?>
                                    <?php foreach ($organization as $internal): ?>
                                        <tr>
                                            <td><input type="number" min="0" name="org_number[]" readonly
                                                    value="<?php echo htmlspecialchars($internal['inside_org_list']); ?>" />
                                            </td>
                                            <td><input type="text" name="org_name[]"
                                                    value="<?php echo htmlspecialchars($internal['inside_org_name']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-org-btn"
                                                        onclick="deleteWorkList(this)">&times;</button></div>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-org">
                                        <td colspan="6">No available information.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset><br>

                    <fieldset class="organization">
                        <legend>Student Organizations</legend>
                        <div class="access-form-group">
                            <label for="external-org">Are you a member of any organization outside BatStateU?</label>
                            <select id="external-org" name="external_org">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($org_out_bsu == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($org_out_bsu == 'No')
                                    echo 'selected'; ?>>No</option>
                            </select>
                        </div>

                        <div class="add-outside-org">
                            <button type="button" id="add-outside-org-btn" onclick="addOutOrgRow() ">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>
                        <table id="outside-org-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Name of Organization</th>
                                    <th>Years of Membership</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($out_org)): ?>
                                    <?php foreach ($out_org as $external): ?>
                                        <tr>
                                            <td><input type="number" min="0" name="org_outside_num[]" readonly
                                                    value="<?php echo htmlspecialchars($external['out_org_list']); ?>" /></td>
                                            <td><input type="text" name="org_outside_name[]"
                                                    value="<?php echo htmlspecialchars($external['out_org_name']); ?>" /></td>
                                            <td><input type="number" name="org_outside_year[]"
                                                    value="<?php echo htmlspecialchars($external['out_org_year']); ?>" /></td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-outside-org-btn"
                                                        onclick="deleteOutsideOrg(this)">&times;</div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-outside-org">
                                        <td colspan="6">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset>

                    <h3>Contact Information</h3>
                    <fieldset class="emergeny-contact">
                        <legend>Contact details in case of emergency</legend>
                        <div class="access-form-group">
                            <label for="contact-person">Person</label>
                            <input type="text" id="contact-person"
                                value="<?php echo htmlspecialchars($contact_person); ?>" name="contact_person"></input>
                        </div>

                        <div class="access-form-group">
                            <label for="contact-relation">Relation</label>
                            <input type="text" id="contact-relation"
                                value="<?php echo htmlspecialchars($contact_relation); ?>"
                                name="contact_relation"></input>
                        </div>

                        <div class="access-form-group">
                            <label for="contact-number">Number</label>
                            <input type="text" id="contact-number"
                                value="<?php echo htmlspecialchars($contact_number); ?>" name="contact_number"></input>
                        </div>

                        <div class="access-form-group">
                            <label for="contact-address">Address</label>
                            <input type="text" id="contact-address"
                                value="<?php echo htmlspecialchars($contact_address); ?>"
                                name="contact_address"></input>
                        </div>

                    </fieldset>

                    <br>

                    <button type="button" class="access-submit-btn" onclick="studAccessConfirm()">Submit</button>
                </form>

            </div>
        </div>

    </div>

    
    
    

    



</body>

</html>