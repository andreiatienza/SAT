<?php include '../../../process/eis/eis_retrieve_backend/emp_access_retrieve.php' ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Information Sheet</title>
    <link rel="stylesheet" href="../../../styles/eis_css/emp_access.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    
    
</head>

<body>

    <div class="emp-access-card">
        <h2>Acessibility and Other</h2>
        <p>Click below to fill out your employee information. <br>Ensure all details are correct</p>
        <button onclick="OpenPopUpAccess()">Open Form</button>
    </div>


    <div class="emp-access-popup" id="emp-access-form-popup">
        <div class="emp-access-container">
            <span class="close" onclick="ClosePopUpAccess()">&times;</span>
            <div class="emp-access-form">
                <h3>Accessibility Information</h3>
                <form action="../../../process/eis/emp_access.php" method="POST">
                    <div class="emp-access-form-group">
                        <label for="emp-internet-access">Do you have access to the internet?</label>
                        <select id="emp-internet-access" name="emp_internet_access">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_access_net == 'Yes')
                                echo 'selected'; ?>>Yes</option>
                            <option value="No" <?php if ($emp_access_net == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-access-form-group">
                        <label for="emp-wifi-access">If Yes, check all that apply:</label>
                        <div class="wifi">
                            <label for="checkbox-inline">
                                <input type="checkbox" value="At home" name="emp_wifi_type[]" <?php echo (isset($data['emp_wifi_type']) && is_array($data['emp_wifi_type']) && in_array("At home", $data['emp_wifi_type'])) ? 'checked' : ''; ?>>
                                At home
                            </label>&nbsp;
                            <label for="checkbox-inline">
                                <input type="checkbox" value="In the school" name="emp_wifi_type[]" <?php echo (isset($data['emp_wifi_type']) && is_array($data['emp_wifi_type']) && in_array("In the school", $data['emp_wifi_type'])) ? 'checked' : ''; ?>>
                                In the school
                            </label>
                        </div>
                    </div>

                    <div class="emp-access-form-group">
                        <label for="emp-type-gadgets">What gadgets/device do you have (Check all that apply)</label>
                        <div class="gadget">
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Smartphone" name="emp_gadget_type[]" <?php echo (isset($data['emp_gadget_type']) && is_array($data['emp_gadget_type']) && in_array("Smartphone", $data['emp_gadget_type'])) ? 'checked' : ''; ?>>
                                Smartphone
                            </label>&nbsp;
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Desktop" name="emp_gadget_type[]" <?php echo (isset($data['emp_gadget_type']) && is_array($data['emp_gadget_type']) && in_array("Desktop", $data['emp_gadget_type'])) ? 'checked' : ''; ?>>
                                Desktop
                            </label>&nbsp;
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Laptop" name="emp_gadget_type[]" <?php echo (isset($data['emp_gadget_type']) && is_array($data['emp_gadget_type']) && in_array("Laptop", $data['emp_gadget_type'])) ? 'checked' : ''; ?>>
                                Laptop
                            </label>&nbsp;
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Tablet Computer" name="emp_gadget_type[]" <?php echo (isset($data['emp_gadget_type']) && is_array($data['emp_gadget_type']) && in_array("Tablet Computer", $data['emp_gadget_type'])) ? 'checked' : ''; ?>>
                                Tablet Computer
                            </label><br>
                            <label for="checkbox-inline">
                                <input type="checkbox" value="Others" name="emp_gadget_type[]" <?php echo (isset($data['emp_gadget_type']) && is_array($data['emp_gadget_type']) && in_array("Others", $data['emp_gadget_type'])) ? 'checked' : ''; ?>>
                                Others
                            </label>&nbsp;
                            <label for="checkbox-inline">
                                <input type="checkbox" value="I have No available gadgets" name="emp_gadget_type[]"
                                    <?php echo (isset($data['emp_gadget_type']) && is_array($data['emp_gadget_type']) && in_array("I have No available gadgets", $data['emp_gadget_type'])) ? 'checked' : ''; ?>>
                                I have No available gadgets
                            </label>
                        </div>
                    </div>

                    <div class="emp-access-form-group">
                        <label for="emp-other-gadgets">If others, Please specify</label>
                        <input type="text" name="emp_other_gadgets"
                            value="<?php echo htmlspecialchars($emp_other_gadgets); ?>" id="emp-other-gadgets"></input>
                    </div>

                    <div class="emp-access-form-group">
                        <label for="emp-internet-access-method">How do you access the internet? (Check all that
                            apply)</label>
                        <div class="internet">
                            <label for="checkbox-inline">
                                <input type="checkbox" name="emp_net_access[]" value="Wifi at home/school" <?php echo (isset($data['emp_net_access']) && is_array($data['emp_net_access']) && in_array("Wifi at home/school", $data['emp_net_access'])) ? 'checked' : ''; ?>>
                                Wifi at home/school
                            </label>&nbsp;
                            <label for="checkbox-inline">
                                <input type="checkbox" name="emp_net_access[]" value="Data" <?php echo (isset($data['emp_net_access']) && is_array($data['emp_net_access']) && in_array("Data", $data['emp_net_access'])) ? 'checked' : ''; ?>>
                                Data
                            </label>&nbsp;
                            <label for="checkbox-inline">
                                <input type="checkbox" name="emp_net_access[]" value="Others" <?php echo (isset($data['emp_net_access']) && is_array($data['emp_net_access']) && in_array("Others", $data['emp_net_access'])) ? 'checked' : ''; ?>>
                                Others
                            </label>
                        </div>
                    </div>

                    <div class="emp-access-form-group">
                        <label for="emp-other-net">If others, Please specify</label>
                        <input type="text" name="emp_other_net"
                            value="<?php echo htmlspecialchars($emp_other_access_net); ?>" id="emp-other-net"></input>
                    </div>

                    <div class="emp-access-form-group">
                        <label for="emp-electricity-access">Do your household have access to electricity?</label>
                        <select id="emp-electricity-access" name="emp_electricity_access">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_access_electricity == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_access_electricity == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <h3>Other Information</h3>
                    <div class="emp-access-form-group">
                        <label for="emp-land-area">Do you have land area available at home for gardening?</label>
                        <select id="emp-land-area" name="emp_land_area">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_land_for_gardening == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_land_for_gardening == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-access-form-group emp-land-area-info">
                        <label for="emp-land-area-size">If Yes, please identify the total land area in square
                            meters:</label>
                        <select id="emp-land-area-size" name="emp_land_area_size">
                            <option value="" selected disabled hidden></option>
                            <option value="Less than 5 sqm" <?php if ($emp_land_square_meters == 'Less than 5 sqm')
                                echo 'selected'; ?>>Less than 5 sqm</option>
                            <option value="5-10 sqm" <?php if ($emp_land_square_meters == '5-10 sqm')
                                echo 'selected'; ?>>
                                5-10 sqm</option>
                            <option value="11-20 sqm" <?php if ($emp_land_square_meters == '11-20 sqm')
                                echo 'selected'; ?>>11-20 sqm</option>
                            <option value="21-50 sqm" <?php if ($emp_land_square_meters == '21-50 sqm')
                                echo 'selected'; ?>>21-50 sqm</option>
                            <option value="51-100 sqm" <?php if ($emp_land_square_meters == '51-100 sqm')
                                echo 'selected'; ?>>51-100 sqm</option>
                            <option value="Above 100 sqm" <?php if ($emp_land_square_meters == 'Above 100 sqm')
                                echo 'selected'; ?>>Above 100 sqm</option>
                            <option value="N/A" <?php if ($emp_land_square_meters == 'N/A')
                                echo 'selected'; ?>>N/A
                            </option>
                        </select>
                    </div>

                    <div class="emp-access-form-group">
                        <label for="emp-vertical-space">If None, is there any space at your home for vertical
                            gardening?</label>
                        <select id="emp-vertical-space" name="emp_vertical_space">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_space_vertical_gardenig == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_space_vertical_gardenig == 'No')
                                echo 'selected'; ?>>No
                            </option>
                        </select>
                    </div>

                    <div class="emp-access-form-group">
                        <label for="emp-legal-assistance">Are you in need of any legal assistance?</label>
                        <select id="emp-legal-assistance" name="emp_legal_assistance">
                            <option value="" selected disabled hidden></option>
                            <option value="Yes" <?php if ($emp_need_legal_assist == 'Yes')
                                echo 'selected'; ?>>Yes
                            </option>
                            <option value="No" <?php if ($emp_need_legal_assist == 'No')
                                echo 'selected'; ?>>No</option>
                        </select>
                    </div>

                    <div class="emp-access-form-group emp-legal-assistance-info">
                        <label for="emp-type-assistance">If Yes, please identify what type of legal assistance:</label>
                        <input type="text" id="emp-type-assistance" name="emp_type_assistance"
                            value="<?php echo htmlspecialchars($emp_type_legal_assist); ?>"></input>
                    </div>

                    <fieldset class="organization">
                        <legend>Employee Organizations</legend>
                        <div class="emp-access-form-group">
                            <label for="emp-internal-org">Are you a member of any recognized organization at
                                BatStateU?</label>
                            <select id="emp-internal-org" name="emp_internal_org">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_org_in_bsu == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($emp_org_in_bsu == 'No')
                                    echo 'selected'; ?>>No</option>
                            </select>
                        </div>

                        <div class="emp-add-org-inside">
                            <button type="button" id="emp-add-org-btn" onclick="addInsideOrg()">
                                <i class="fa-regular fa-plus"></i>Add..</button>
                        </div><br>
                        <table id="emp-organization-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Organization</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($organization)): ?>
                                    <?php foreach ($organization as $inside_org): ?>
                                        <tr>
                                            <td><input type="number" min="0" name="emp_org_number[]" readonly
                                                    value="<?php echo htmlspecialchars($inside_org['emp_inside_org_list']); ?>" />
                                            </td>
                                            <td><input type="text" name="emp_org_name[]"
                                                    value="<?php echo htmlspecialchars($inside_org['emp_inside_org_name']); ?>" />
                                            </td>
                                            <td>
                                                <div class="delete-btn"><button type="button" id="del-org-btn"
                                                        onclick="deleteOrgList(this)">&times;</div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-internal">
                                        <td colspan="6">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset><br>

                    <fieldset class="organization">
                        <legend>Employee Organizations</legend>
                        <div class="emp-access-form-group">
                            <label for="emp-external-org">Are you a member of any organization outside
                                BatStateU?</label>
                            <select id="emp-external-org" name="emp_external_org">
                                <option value="" selected disabled hidden></option>
                                <option value="Yes" <?php if ($emp_org_out_bsu == 'Yes')
                                    echo 'selected'; ?>>Yes</option>
                                <option value="No" <?php if ($emp_org_out_bsu == 'No')
                                    echo 'selected'; ?>>No</option>
                            </select>
                        </div>

                        <div class="emp-add-out-org">
                            <button type="button" id="emp-add-out-org-btn" onclick="addOutOrg()">
                                <i class="fa-regular fa-plus"></i>Add..
                            </button>
                        </div><br>
                        <table id="emp-out-org-table">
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
                                    <?php foreach ($out_org as $outside_org): ?>
                                        <td><input type="number" min="0" name="emp_out_org_num[]"
                                                value="<?php echo htmlspecialchars($outside_org['emp_outside_org_list']); ?>"
                                                readonly /></td>
                                        <td><input type="text" name="emp_out_org_name[]"
                                                value="<?php echo htmlspecialchars($outside_org['emp_outside_org_name']); ?>" />
                                        </td>
                                        <td><input type="number" min="0" name="emp_out_org_year[]"
                                                value="<?php echo htmlspecialchars($outside_org['emp_outside_org_year']); ?>" />
                                        </td>
                                        <td>
                                            <div class="delete-btn"><button type="button" id="del-out-org-btn"
                                                    onclick="deleteOutOrg(this)">&times;</button></div>
                                        </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr class="no-out-org">
                                        <td colspan="6">**No available information**</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </fieldset><br>

                    <button type="button" class="submit-btn" onclick="empAccessConfirm()">Submit</button>
                </form>

            </div>
        </div>

    </div>

    
    

    


</body>

</html>