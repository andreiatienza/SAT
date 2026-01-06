<?php
session_start();
include '../server/conn.php';

// Assume you have a way to identify the logged-in user, e.g., their email stored in the session
$loggedInUsersrcode = $_SESSION['sr_code'];

// Step 1: Fetch the stud_ID from tb_student table
$sql_fetch_id = "SELECT stud_ID FROM tb_student WHERE sr_code = ?";
$stmt = $conn->prepare($sql_fetch_id);
$stmt->bind_param("s", $loggedInUsersrcode);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $stud_ID = $row['stud_ID'];

    // Get form data
    $firstname = $_POST['first_name'];
    $middlename = $_POST['middle_name'];
    $lastname = $_POST['last_name'];
    $srcode = $_POST['sr-code'];
    $program = $_POST['program'];
    $yearlevel = $_POST['year-level'];
    $birthdate = $_POST['date-of-birth'];
    $sex = $_POST['sex'];
    $civilstats = $_POST['civil-status'];
    $citizenship = $_POST['citizenship'];
    $religion = $_POST['religion'];
    $telephone = $_POST['telephone'];
    $mobile = $_POST['mobile'];
    $email = $_POST['email'];
    $perprovince = $_POST['per-province'];
    $percity = $_POST['per-city'];
    $perbrgy = $_POST['per-brgy'];
    $perhome = $_POST['per-home'];
    $preprovince = $_POST['pre-province'];
    $precity = $_POST['pre-city'];
    $prebrgy = $_POST['pre-brgy'];
    $prehome = $_POST['pre-home'];
    $lgbtq = $_POST['lgbtqia-member'];
    $handwriting = $_POST['hand-dominance'];
    $soloparent = $_POST['solo-parent'];


    $dualcitizen = $_POST['dual-citizen'] ?? "No"; // Default to 'no' if not set

    // Set country fields based on dual citizenship status
    $countryone = ($dualcitizen === "No") ? "N/A" : ($_POST['country-one'] ?? "N/A");
    $countrytwo = ($dualcitizen === "No") ? "N/A" : ($_POST['country-two'] ?? "N/A");


    // Indigenous Group Membership
    $indigenousmember = $_POST['indigenous-group'] ?? "No";
    $indigenoustribe = ($indigenousmember === "No") ? "N/A" : ($_POST['indigenous'] ?? "N/A");

    // Internally Displaced Person
    $internallydisplaced = $_POST['displaced-person'] ?? "No";
    $displaceddetails = ($internallydisplaced === "No") ? "N/A" : ($_POST['displaced'] ?? "N/A");

    // Refugee Status
    $refugee = $_POST['refugee'] ?? "No";
    $refugeetype = ($refugee === "No") ? "N/A" : ($_POST['type-refugee'] ?? "N/A");
    $refugeecountry = ($refugee === "No") ? "N/A" : ($_POST['country-refugee'] ?? "N/A");

    // Foreign Student Status
    $foreignstud = $_POST['foreign-student'] ?? "No";
    $foreigncountry = ($foreignstud === "No") ? "N/A" : ($_POST['country-stud'] ?? "N/A");

    // Solo Parent ID
    $soloparentid = $_POST['solo-parent-id'] ?? "No";
    $parentidno = ($soloparentid === "No") ? "N/A" : ($_POST['id-no'] ?? "N/A");


    $spouse_status = isset($_POST['no_spouse']) ? 'Yes' : 'No';

    // Add logic for the "Not Applicable" checkbox for spouse-related fields
    $no_spouse = isset($_POST['no_spouse']);

    // Use a ternary operator to set fields based on the checkbox
    $spousename = $no_spouse ? "N/A" : ($_POST['spouse_name'] ?? "N/A");
    $spousebirthday = $no_spouse ? "N/A" : ($_POST['spouse_birth'] ?? "N/A");
    $spousecontactno = $no_spouse ? "N/A" : ($_POST['spouse_no'] ?? "N/A");
    $spousehigheduc = $no_spouse ? "N/A" : ($_POST['spouse_educ'] ?? "N/A");
    $spouseworknature = $no_spouse ? "N/A" : ($_POST['spouse_work'] ?? "N/A");
    $spouseemploymentlocation = $no_spouse ? "N/A" : ($_POST['spouse_emp'] ?? "N/A");

    $no_child = isset($_POST['no_child']) ? 'Yes' : 'No';
    $father_not = isset($_POST['no_father']) ? 'Yes' : 'No';

    // Check if "No Father" checkbox is checked
    $no_father = isset($_POST['no_father']);

    // Use a ternary operator to set fields based on the checkbox
    $fathername = $no_father ? "N/A" : ($_POST['fathers_name'] ?? "N/A");
    $fatherage = $no_father ? "N/A" : ($_POST['fathers_age'] ?? "N/A");
    $fatherliving = $no_father ? "N/A" : ($_POST['fathers_living'] ?? "N/A");
    $fathermobileno = $no_father ? "N/A" : ($_POST['fathers_mobile_number'] ?? "N/A");
    $fatherhigheduc = $no_father ? "N/A" : ($_POST['fathers_educational_attainment'] ?? "N/A");
    $fatherworknature = $no_father ? "N/A" : ($_POST['fathers_nature_of_work'] ?? "N/A");
    $fathercompanybusinessname = $no_father ? "N/A" : ($_POST['fathers_name_of_company_business'] ?? "N/A");
    $fatherofficeno = $no_father ? "N/A" : ($_POST['fathers_office_number'] ?? "N/A");
    $fatherlocemploybusiness = $no_father ? "N/A" : ($_POST['fathers_location_of_employment_business'] ?? "N/A");
    $fatherofwcountry = $no_father ? "N/A" : ($_POST['fathers_country'] ?? "N/A");

    $mother_not = isset($_POST['no_mother']) ? 'Yes' : 'No';

    // Check if "Not Applicable" for mother is checked
    $no_mother = isset($_POST['no_mother']);

    // Use a ternary operator to set fields based on the checkbox
    $mothername = $no_mother ? "N/A" : ($_POST['mothers_name'] ?? "N/A");
    $motherage = $no_mother ? "N/A" : ($_POST['mothers_age'] ?? "N/A");
    $motherliving = $no_mother ? "N/A" : ($_POST['mother_living'] ?? "N/A");
    $mothermobileno = $no_mother ? "N/A" : ($_POST['mothers_mobile_number'] ?? "N/A");
    $motherhigheduc = $no_mother ? "N/A" : ($_POST['mothers_educational_attainment'] ?? "N/A");
    $motherworknature = $no_mother ? "N/A" : ($_POST['mothers_nature_of_work'] ?? "N/A");
    $mothercompanybusiness = $no_mother ? "N/A" : ($_POST['mothers_name_of_company_business'] ?? "N/A");
    $motherlocemploybusiness = $no_mother ? "N/A" : ($_POST['mothers_location_of_employment_business'] ?? "N/A");
    $motherofficeno = $no_mother ? "N/A" : ($_POST['mothers_office_number'] ?? "N/A");
    $motherofwcountry = $no_mother ? "N/A" : ($_POST['mothers_country'] ?? "N/A");
    $parentsmaritalstatus = $no_mother ? "N/A" : ($_POST['parent_marital_status'] ?? "N/A");


    $no_guardian = isset($_POST['no_guardian']) ? 'Yes' : 'No';

    // Check if "Not Applicable" for guardian is checked
    $guardianNotApplicable = isset($_POST['no_guardian']);

    // Use a ternary operator to set fields based on the checkbox
    $guardianname = $guardianNotApplicable ? "N/A" : ($_POST['guardian_name'] ?? "N/A");
    $guardianhomeaddress = $guardianNotApplicable ? "N/A" : ($_POST['guardian_home_address'] ?? "N/A");
    $guardianphoneno = $guardianNotApplicable ? "N/A" : ($_POST['guardian_home_phone_number'] ?? "N/A");
    $guardianmobileno = $guardianNotApplicable ? "N/A" : ($_POST['guardian_mobile_number'] ?? "N/A");
    $guardianrelationship = $guardianNotApplicable ? "N/A" : ($_POST['guardian_relationship'] ?? "N/A");

    $only_only = isset($_POST['only_child']) ? 'Yes' : 'No';

    // Step 2: Check if a record already exists in tb_stud_education for this stud_ID
    $sql_check = "SELECT personal_id FROM tb_stud_personal WHERE stud_ID = ?";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("i", $stud_ID);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $sql_update = "UPDATE tb_stud_personal SET
    first_name = ?, middle_name = ?, last_name = ?, sr_code = ?, program = ?, year = ?, birthdate = ?, sex = ?, civil_stats = ?,
    citizenship = ?, dual_citizen = ?, country_one = ?, country_two = ?, religion = ?, telephone = ?,
    mobile = ?, email = ?, per_prov = ?, per_city = ?, per_brgy = ?, per_home = ?, pre_prov = ?, pre_city = ?,
    pre_brgy = ?, pre_home = ?, lgbtq = ?, hand_writing = ?, indigenous_member = ?, indigenous_tribe = ?,
    internally_displaced = ?, displaced_details = ?, refugee = ?, refugee_type = ?, refugee_country = ?,
    foreign_student = ?, foreign_country = ?, no_spouse = ?, spouse_name = ?, spouse_birthday = ?, spouse_contact_no = ?,
    spouse_high_educ_attainment = ?, spouse_work_nature = ?, spouse_employment_location = ?, no_child = ?, solo_parent = ?,
    solo_parent_id = ?, parent_id_no = ?, no_father = ?, father_name = ?, father_age = ?, father_living = ?,
    father_mobile_no = ?, father_high_educ_attainment = ?, father_work_nature = ?,
    father_company_business_name = ?, father_office_no = ?, father_loc_employ_business = ?,
    father_ofw_country = ?, no_mother = ?, mother_name = ?, mother_age = ?, mother_living = ?, mother_mobile_no = ?,
    mother_high_educ_attainment = ?, mother_work_nature = ?, mother_company_business = ?,
    mother_office_no = ?, mother_loc_employ_business = ?, mother_ofw_country = ?, parents_marital_status = ?, no_guardian = ?,
    guardian_name = ?, guardian_home_address = ?, guardian_phone_no = ?, guardian_mobile_no = ?, guardian_relationship = ?, only_child = ?
WHERE stud_ID = ?";
        $stmt = $conn->prepare($sql_update);
        $stmt->bind_param(
            "sssssssssssssssssssssssssssssssssssssssssssssssssissssssssssissssssssssssssssi",
            $firstname,
            $middlename,
            $lastname,
            $srcode,
            $program,
            $yearlevel,
            $birthdate,
            $sex,
            $civilstats,
            $citizenship,
            $dualcitizen,
            $countryone,
            $countrytwo,
            $religion,
            $telephone,
            $mobile,
            $email,
            $perprovince,
            $percity,
            $perbrgy,
            $perhome,
            $preprovince,
            $precity,
            $prebrgy,
            $prehome,
            $lgbtq,
            $handwriting,
            $indigenousmember,
            $indigenoustribe,
            $internallydisplaced,
            $displaceddetails,
            $refugee,
            $refugeetype,
            $refugeecountry,
            $foreignstud,
            $foreigncountry,
            $spouse_status,
            $spousename,
            $spousebirthday,
            $spousecontactno,
            $spousehigheduc,
            $spouseworknature,
            $spouseemploymentlocation,
            $no_child,
            $soloparent,
            $soloparentid,
            $parentidno,
            $father_not,
            $fathername,
            $fatherage,
            $fatherliving,
            $fathermobileno,
            $fatherhigheduc,
            $fatherworknature,
            $fathercompanybusinessname,
            $fatherofficeno,
            $fatherlocemploybusiness,
            $fatherofwcountry,
            $mother_not,
            $mothername,
            $motherage,
            $motherliving,
            $mothermobileno,
            $motherhigheduc,
            $motherworknature,
            $mothercompanybusiness,
            $motherofficeno,
            $motherlocemploybusiness,
            $motherofwcountry,
            $parentsmaritalstatus,
            $no_guardian,
            $guardianname,
            $guardianhomeaddress,
            $guardianphoneno,
            $guardianmobileno,
            $guardianrelationship,
            $only_only,
            $stud_ID
        );
        $stmt->execute();

        // Update the last inserted ID to the personal_id fetched
        $personal_id = $result->fetch_assoc()['personal_id'];
        echo "Record updated successfully for education ID: $personal_id.<br>";
    } else {
        $sql_insert = "INSERT INTO tb_stud_personal (stud_ID, first_name, middle_name, last_name, sr_code, program, year, birthdate, sex, civil_stats,
    citizenship, dual_citizen, country_one, country_two, religion, telephone, mobile, email, per_prov, per_city, 
    per_brgy, per_home, pre_prov, pre_city, pre_brgy, pre_home, lgbtq, hand_writing, indigenous_member, indigenous_tribe, 
    internally_displaced, displaced_details, refugee, refugee_type, refugee_country, foreign_student, foreign_country, no_spouse, spouse_name, spouse_birthday, 
    spouse_contact_no, spouse_high_educ_attainment, spouse_work_nature, spouse_employment_location, no_child, solo_parent, solo_parent_id, parent_id_no, no_father, father_name, 
    father_age, father_living, father_mobile_no, father_high_educ_attainment, father_work_nature, father_company_business_name, father_office_no, father_loc_employ_business, father_ofw_country, no_mother,
    mother_name, mother_age, mother_living, mother_mobile_no, mother_high_educ_attainment, mother_work_nature, mother_company_business, mother_office_no, mother_loc_employ_business, mother_ofw_country, 
    
    parents_marital_status, no_guardian, guardian_name, guardian_home_address, guardian_phone_no, guardian_mobile_no, guardian_relationship, only_child) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,?, ?, ?, ?, ?, ?, ?, ? )";
        $stmt = $conn->prepare($sql_insert);
        $stmt->bind_param(
            "isssssssssssssssssssssssssssssssssssssssssssssssssissssssssssissssssssssssssss",
            $stud_ID,
            $firstname,
            $middlename,
            $lastname,
            $srcode,
            $program,
            $yearlevel,
            $birthdate,
            $sex,
            $civilstats,
            $citizenship,
            $dualcitizen,
            $countryone,
            $countrytwo,
            $religion,
            $telephone,
            $mobile,
            $email,
            $perprovince,
            $percity,
            $perbrgy,
            $perhome,
            $preprovince,
            $precity,
            $prebrgy,
            $prehome,
            $lgbtq,
            $handwriting,
            $indigenousmember,
            $indigenoustribe,
            $internallydisplaced,
            $displaceddetails,
            $refugee,
            $refugeetype,
            $refugeecountry,
            $foreignstud,
            $foreigncountry,
            $spouse_status,
            $spousename,
            $spousebirthday,
            $spousecontactno,
            $spousehigheduc,
            $spouseworknature,
            $spouseemploymentlocation,
            $no_child,
            $soloparent,
            $soloparentid,
            $parentidno,
            $father_not,
            $fathername,
            $fatherage,
            $fatherliving,
            $fathermobileno,
            $fatherhigheduc,
            $fatherworknature,
            $fathercompanybusinessname,
            $fatherofficeno,
            $fatherlocemploybusiness,
            $fatherofwcountry,
            $mother_not,
            $mothername,
            $motherage,
            $motherliving,
            $mothermobileno,
            $motherhigheduc,
            $motherworknature,
            $mothercompanybusiness,
            $motherofficeno,
            $motherlocemploybusiness,
            $motherofwcountry,
            $parentsmaritalstatus,
            $no_guardian,
            $guardianname,
            $guardianhomeaddress,
            $guardianphoneno,
            $guardianmobileno,
            $guardianrelationship,
            $only_only
        );
        $stmt->execute();

        // Get the last inserted id
        $personal_id = $conn->insert_id;
        echo "New record inserted successfully for education ID: $personal_id.<br>";
    }

   // Insert/update tb_stud_child entries
if (isset($_POST['child_num'])) {
    $child_num = $_POST['child_num'];
    $child_names = $_POST['child_name'];
    $child_dobs = $_POST['child_dob'];
    $child_ages = $_POST['child_age'];
    $child_schools = $_POST['child_school'];
    $child_educations = $_POST['child_education'];

    // Fetch existing records for this personal_id
    $existing_records = [];
    $sql_select = "SELECT child_num FROM tb_stud_child WHERE personal_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $personal_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['child_num'];
    }

    $sql_update_child = "UPDATE tb_stud_child
                         SET child_name = ?, child_birthday = ?, child_age = ?, child_school_company = ?, child_high_educ_attainment = ?
                         WHERE personal_id = ? AND child_num = ?";
    $stmt_update = $conn->prepare($sql_update_child);

    $sql_insert_child = "INSERT INTO tb_stud_child (personal_id, child_num, child_name, child_birthday, child_age, child_school_company, child_high_educ_attainment)
                         VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert_child);

    for ($i = 0; $i < count($child_num); $i++) {
        if (in_array($child_num[$i], $existing_records)) {
            // Update existing record
            $stmt_update->bind_param("ssissii", $child_names[$i], $child_dobs[$i], $child_ages[$i], $child_schools[$i], $child_educations[$i], $personal_id, $child_num[$i]);
            $stmt_update->execute();

            // Remove the updated record from the existing records list
            $existing_records = array_diff($existing_records, [$child_num[$i]]);
        } else {
            // Insert new record
            $stmt_insert->bind_param("iississ", $personal_id, $child_num[$i], $child_names[$i], $child_dobs[$i], $child_ages[$i], $child_schools[$i], $child_educations[$i]);
            $stmt_insert->execute();
        }
    }

    // Delete any remaining records in the existing records list
    if (count($existing_records) > 0) {
        $sql_delete_child = "DELETE FROM tb_stud_child WHERE personal_id = ? AND child_num = ?";
        $stmt_delete = $conn->prepare($sql_delete_child);

        foreach ($existing_records as $child_name_to_delete) {
            $stmt_delete->bind_param("ii", $personal_id, $child_name_to_delete);
            $stmt_delete->execute();
        }
    }
} else {
    // If no child records are provided, delete all existing records
    $sql_select = "SELECT child_num FROM tb_stud_child WHERE personal_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $personal_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    $existing_records = [];
    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['child_num'];
    }

    if (count($existing_records) > 0) {
        $sql_delete_child = "DELETE FROM tb_stud_child WHERE personal_id = ? AND child_num = ?";
        $stmt_delete = $conn->prepare($sql_delete_child);

        foreach ($existing_records as $child_name_to_delete) {
            $stmt_delete->bind_param("ii", $personal_id, $child_name_to_delete);
            $stmt_delete->execute();
        }
    }
}


    // Insert/update tb_stud_siblings entries
if (isset($_POST['siblings_num'])) {
    $siblings_num = $_POST['siblings_num'];
    $siblings_names = $_POST['siblings_name'];
    $siblings_dobs = $_POST['siblings_dob'];
    $siblings_ages = $_POST['siblings_age'];
    $siblings_schools = $_POST['siblings_school'];
    $siblings_educations = $_POST['siblings_education'];

    // Fetch existing records for this personal_id
    $existing_records = [];
    $sql_select = "SELECT siblings_num FROM tb_stud_siblings WHERE personal_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $personal_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['siblings_num'];
    }

    $sql_update_sibling = "UPDATE tb_stud_siblings
                           SET siblings_name = ?, siblings_birthday = ?, siblings_age = ?, siblings_school_company = ?, siblings_high_educ_attainment = ?
                           WHERE personal_id = ? AND siblings_num = ?";
    $stmt_update = $conn->prepare($sql_update_sibling);

    $sql_insert_sibling = "INSERT INTO tb_stud_siblings (personal_id, siblings_num, siblings_name, siblings_birthday, siblings_age, siblings_school_company, siblings_high_educ_attainment)
                           VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert_sibling);

    for ($i = 0; $i < count($siblings_num); $i++) {
        if (in_array($siblings_num[$i], $existing_records)) {
            // Update existing record
            $stmt_update->bind_param("ssissii", $siblings_names[$i],$siblings_dobs[$i], $siblings_ages[$i], $siblings_schools[$i], $siblings_educations[$i], $personal_id, $siblings_num[$i]);
            $stmt_update->execute();

            // Remove the updated record from the existing records list
            $existing_records = array_diff($existing_records, [$siblings_num[$i]]);
        } else {
            // Insert new record
            $stmt_insert->bind_param("iississ", $personal_id, $siblings_num[$i], $siblings_names[$i], $siblings_dobs[$i], $siblings_ages[$i], $siblings_schools[$i], $siblings_educations[$i]);
            $stmt_insert->execute();
        }
    }

    // Delete any remaining records in the existing records list
    if (count($existing_records) > 0) {
        $sql_delete_sibling = "DELETE FROM tb_stud_siblings WHERE personal_id = ? AND siblings_num = ?";
        $stmt_delete = $conn->prepare($sql_delete_sibling);

        foreach ($existing_records as $sibling_name_to_delete) {
            $stmt_delete->bind_param("ii", $personal_id, $sibling_name_to_delete);
            $stmt_delete->execute();
        }
    }
} else {
    // If no sibling records are provided, delete all existing records
    $sql_select = "SELECT siblings_num FROM tb_stud_siblings WHERE personal_id = ?";
    $stmt_select = $conn->prepare($sql_select);
    $stmt_select->bind_param("i", $personal_id);
    $stmt_select->execute();
    $result = $stmt_select->get_result();

    $existing_records = [];
    while ($row = $result->fetch_assoc()) {
        $existing_records[] = $row['siblings_num'];
    }

    if (count($existing_records) > 0) {
        $sql_delete_sibling = "DELETE FROM tb_stud_siblings WHERE personal_id = ? AND siblings_num = ?";
        $stmt_delete = $conn->prepare($sql_delete_sibling);

        foreach ($existing_records as $sibling_name_to_delete) {
            $stmt_delete->bind_param("ii", $personal_id, $sibling_name_to_delete);
            $stmt_delete->execute();
        }
    }
}


    echo "Data saved successfully.<br>";
} else {
    echo "No student found with the specified email.<br>";
}

// Close connection
$conn->close();