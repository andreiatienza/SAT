<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../server/conn.php';

// Assume you have a way to identify the logged-in user, e.g., their email stored in the session
$loggedInUsersrcode = $_SESSION['emp_card'] ?? null; // Use the null coalescing operator to check if it's set

if ($loggedInUsersrcode) {
    // Step 1: Fetch the faculty_ID from tb_faculty table using a prepared statement
    $sql_fetch_id = "SELECT faculty_ID FROM tb_faculty WHERE emp_card = ?";
    $stmt = $conn->prepare($sql_fetch_id);

    if ($stmt) {
        // Bind parameters and execute
        $stmt->bind_param("s", $loggedInUsersrcode);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $faculty_ID = $row['faculty_ID']; // Get the faculty_ID // unique identifier for the user
            $firstname = $_POST['emp_first_name'];
            $middlename = $_POST['emp_middle_name'];
            $lastname = $_POST['emp_last_name'];
            $srcode = $_POST['emp_sr_code'];
            $program = $_POST['emp_program'];
            $birthdate = $_POST['emp_date_of_birth'];
            $birthplace = $_POST['emp_place_birth'];

            $sex = $_POST['emp_sex'];
            $civilstats = $_POST['emp_civil_status'];
            $citizenship = $_POST['emp_citizenship'];

            $religion = $_POST['emp_religion'];
            $telephone = $_POST['emp_telephone'];
            $mobile = $_POST['emp_mobile'];
            $email = $_POST['emp_email'];
            $perprovince = $_POST['emp_per_province'];
            $percity = $_POST['emp_per_city'];

            $perbrgy = $_POST['emp_per_brgy'];
            $perhome = $_POST['emp_per_home'];
            $preprovince = $_POST['emp_pre_province'];
            $precity = $_POST['emp_pre_city'];
            $prebrgy = $_POST['emp_pre_brgy'];
            $prehome = $_POST['emp_pre_home'];
            $lgbtq = $_POST['emp_lgbtqia_member'];
            $handwriting = $_POST['emp_hand_dominance'];
            $contact_person = $_POST['emp_person_name'];
            $contact_relation = $_POST['emp_person_relation'];
            $contact_tel = $_POST['emp_person_telno'];
            $contact_mobile = $_POST['emp_person_mobile'];
            $contact_address = $_POST['emp_personal_address'];
            // other fields...

            $dualcitizen = $_POST['emp_dual_citizen'] ?? "No"; // Default to 'no' if not set
            $countryone = $_POST['emp_country_one'] ?? "N/A"; // Default to 'N/A'
            $countrytwo = $_POST['emp_country_two'] ?? "N/A"; // Default to 'N/A'

            if ($dualcitizen === "No") {
                // If dual citizenship is 'no', ensure country fields are set to 'N/A'
                $countryone = "N/A";
                $countrytwo = "N/A";
            }

            //Setting N/A if GSIS is Not Applicable
            $no_gsis = isset($_POST['emp_gsis_na']) ? true : false;
            if ($no_gsis) {
                $gsisno = "N/A";
            } else {
                $gsisno = $_POST['emp_gsis_id'];
            }
            //Setting N/A if SSS is Not Applicable
            $no_sss = isset($_POST['emp_sss_na']) ? true : false;
            if ($no_sss) {
                $sssno = "N/A";
            } else {
                $sssno = $_POST['emp_sss_id'];
            }

            //Setting N/A if Pagibig is Not Applicable
            $no_pagibig = isset($_POST['emp_pagibig_na']) ? true : false;
            if ($no_pagibig) {
                $pagibigno = "N/A";
            } else {
                $pagibigno = $_POST['emp_pagibig_id'];
            }

            //Setting N/A if PhilHealth is Not Applicable
            $no_philhealth = isset($_POST['emp_philhealth_na']) ? true : false;
            if ($no_philhealth) {
                $philhealth = "N/A";
            } else {
                $philhealth = $_POST['emp_philhealth_id'];
            }

            $indigenousmember = $_POST['emp_indigenous_group'] ?? "No";
            $indigenoustribe = $_POST['emp_indigenous'] ?? "N/A";

            if ($indigenousmember === "No") {
                // If dual citizenship is 'no', ensure country fields are set to 'N/A'
                $indigenoustribe = "N/A";
            }

            $internallydisplaced = $_POST['emp_displaced_person'] ?? "No";
            $displaceddetails = $_POST['emp_displaced'] ?? "N/A";

            if ($internallydisplaced === "No") {
                // If dual citizenship is 'no', ensure country fields are set to 'N/A'
                $displaceddetails = "N/A";
            }

            $refugee = $_POST['emp_refugee'] ?? "No";
            $refugeetype = $_POST['emp_type_refugee'] ?? "N/A";
            $refugeecountry = $_POST['emp_country_refugee'] ?? "N/A";

            if ($refugee === "No") {
                // If dual citizenship is 'no', ensure country fields are set to 'N/A'
                $refugeetype = "N/A";
                $refugeecountry = "N/A";
            }

            $foreignstud = $_POST['emp_foreign_student'] ?? "No";
            $foreigncountry = $_POST['emp_country_stud'] ?? "N/A";

            if ($foreignstud === "No") {
                // If dual citizenship is 'no', ensure country fields are set to 'N/A'
                $foreigncountry = "N/A";
            }

            $soloparentid = $_POST['emp_solo_parent_id'] ?? "No";
            $parentidno = $_POST['emp_id_no'] ?? "N/A";

            if ($soloparentid === "No") {
                $parentidno = "N/A";
            }

            // Add logic for the "Not Applicable" checkbox for spouse-related fields
            $no_spouse = isset($_POST['emp_no_spouse']) ? true : false;

            if ($no_spouse) {
                $spousename = "N/A";
                $spousebirthday = "N/A";
                $spousecontactno = "N/A";
                $spousehigheduc = "N/A";
                $spouseworknature = "N/A";
                $spouseemploymentlocation = "N/A";
                $spousemarital = "N/A";
            } else {
                $spousename = $_POST['emp_spouse_name'];
                $spousebirthday = $_POST['emp_spouse_birth'];
                $spousecontactno = $_POST['emp_spouse_no'];
                $spousehigheduc = $_POST['emp_spouse_educ'];
                $spouseworknature = $_POST['emp_spouse_work'];
                $spouseemploymentlocation = $_POST['emp_spouse_emp'];
                $spousemarital = $_POST['emp_spouse_marital'];
            }

            $soloparent = $_POST['emp_solo_parent'];

            $soloparentid = $_POST['emp_solo_parent_id'] ?? "No";
            $parentidno = $_POST['emp_id_no'] ?? "N/A";

            if ($soloparentid === "No") {
                $parentidno = "N/A";
            }

            // Check if "No Father" checkbox is checked
            $no_father = isset($_POST['emp_no_father']) ? true : false;

            if ($no_father) {
                // If "No Father" is checked, set all father-related fields to "N/A"
                $fathername = "N/A";
                $fatherage = "N/A";
                $fatherliving = "N/A";
                $fathermobileno = "N/A";
                $fatherhigheduc = "N/A";
                $fatherworknature = "N/A";
                $fathercompanybusinessname = "N/A";
                $fatherofficeno = "N/A";
                $fatherlocemploybusiness = "N/A";
                $fatherofwcountry = "N/A";
            } else {
                // If "No Father" is not checked, retrieve the submitted data
                $fathername = $_POST['emp_fathers_name'] ?? "N/A";
                $fatherage = $_POST['emp_fathers_age'] ?? "N/A";
                $fatherliving = $_POST['emp_fathers_living'] ?? "N/A"; // Use hidden input
                $fathermobileno = $_POST['emp_fathers_mobile_number'] ?? "N/A";
                // Capture father's educational attainment from dropdown
                $fatherhigheduc = $_POST['emp_fathers_educational_attainment'] ?? "N/A";
                $fatherworknature = $_POST['emp_fathers_nature_of_work'] ?? "N/A";
                $fathercompanybusinessname = $_POST['emp_fathers_name_of_company_business'] ?? "N/A";
                $fatherofficeno = $_POST['emp_fathers_office_number'] ?? "N/A";
                $fatherlocemploybusiness = $_POST['emp_fathers_location_of_employment_business'] ?? "N/A";
                $fatherofwcountry = $_POST['emp_fathers_country'] ?? "N/A";
            }

            $no_mother = isset($_POST['emp_no_mother']) ? true : false;

            if ($no_mother) {
                $mothername = "N/A";
                $motherage = "N/A";
                $motherliving = "N/A";
                $mothermobileno = "N/A";
                $motherhigheduc = "N/A";
                $motherworknature = "N/A";
                $mothercompanybusiness = "N/A";
                $motherofficeno = "N/A";
                $motherlocemploybusiness = "N/A";
                $motherofwcountry = "N/A";
                $parentsmaritalstatus = "N/A";
            } else {
                // Ensure that values are not null; fallback to "N/A" if they are empty
                $mothername = $_POST['emp_mothers_name'] ?? "N/A";
                $motherage = $_POST['emp_mothers_age'] ?? "N/A";
                $motherliving = $_POST['emp_mother_living'] ?? "N/A";
                $mothermobileno = $_POST['emp_mothers_mobile_number'] ?? "N/A";
                $motherhigheduc = $_POST['emp_mothers_educational_attainment'] ?? "N/A";
                $motherworknature = $_POST['emp_mothers_nature_of_work'] ?? "N/A";
                $mothercompanybusiness = $_POST['emp_mothers_name_of_company_business'] ?? "N/A";
                $motherlocemploybusiness = $_POST['emp_mothers_location_of_employment_business'] ?? "N/A";
                $motherofficeno = $_POST['emp_mothers_office_number'] ?? "N/A";
                $motherofwcountry = $_POST['emp_mothers_country'] ?? "N/A";
                $parentsmaritalstatus = $_POST['emp_parent_marital_status'] ?? "N/A";
            }

            // Assuming faculty_ID is fetched from the database, use that variable:
            $sql_check = "SELECT * FROM tb_emp_personal WHERE faculty_ID  = ?";
            $stmt = $conn->prepare($sql_check);
            $stmt->bind_param("s", $faculty_ID);  // Use $faculty_ID
            $stmt->execute();

            $result = $stmt->get_result();

            // Check if the record exists or not
            if ($result->num_rows > 0) {
                $sql_update = "UPDATE tb_emp_personal SET emp_first_name = ?, emp_middle_name = ?, emp_last_name = ?, emp_sr_code = ?, emp_program = ?, emp_birthdate = ?,
    emp_birth_place = ?, emp_sex = ?, emp_civil_stats = ?, emp_citizenship = ?, emp_dual_citizen = ?, emp_country_one = ?, emp_country_two = ?, emp_religion = ?,
    emp_telephone = ?, emp_mobile = ?, emp_email = ?, emp_gsis = ?, emp_sss = ?, emp_pagibig = ?, emp_philhealth = ?, emp_per_prov = ?, emp_per_city = ?,
    emp_per_brgy = ?, emp_per_home = ?, emp_pre_prov = ?, emp_pre_city = ?, emp_pre_brgy = ?, emp_pre_home = ?, emp_lgbtq = ?, emp_hand_writing = ?, emp_indigenous_member = ?,
    emp_indigenous_tribe = ?, emp_internally_displaced = ?, emp_displaced_details = ?, emp_refugee = ?, emp_refugee_type = ?, emp_refugee_country = ?, emp_foreign_student = ?,
    emp_foreign_country = ?, emp_spouse_name = ?, emp_spouse_birthday = ?, emp_spouse_contact_no = ?, emp_spouse_high_educ_attainment = ?, emp_spouse_work_nature = ?,
    emp_spouse_employment_location = ?, emp_spouse_marital = ?, emp_solo_parent = ?, emp_solo_parent_id = ?, emp_parent_id_no = ?, emp_father_name = ?, emp_father_age = ?,
    emp_father_living = ?, emp_father_mobile_no = ?, emp_father_high_educ_attainment = ?, emp_father_work_nature = ?, emp_father_company_business_name = ?, emp_father_office_no = ?,
    emp_father_loc_employ_business = ?, emp_father_ofw_country = ?, emp_mother_name = ?, emp_mother_age = ?, emp_mother_living = ?, emp_mother_mobile_no = ?,
emp_mother_high_educ_attainment = ?, emp_mother_work_nature = ?, emp_mother_company_business = ?,
emp_mother_office_no = ?, emp_mother_loc_employ_business = ?, emp_mother_ofw_country = ?, emp_parents_marital_status = ?,
    emp_contact_person = ?, emp_contact_relation = ?, emp_contact_tel = ?, emp_contact_mobile = ?, emp_contact_add = ?
    WHERE faculty_ID = ?";

                $stmt = $conn->prepare($sql_update);
                $stmt->bind_param(
                    "sssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssss",
                    $firstname,
                    $middlename,
                    $lastname,
                    $srcode,
                    $program,
                    $birthdate,
                    $birthplace,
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
                    $gsisno,
                    $sssno,
                    $pagibigno,
                    $philhealth,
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
                    $spousename,
                    $spousebirthday,
                    $spousecontactno,
                    $spousehigheduc,
                    $spouseworknature,
                    $spouseemploymentlocation,
                    $spousemarital,
                    $soloparent,
                    $soloparentid,
                    $parentidno,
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
                    $contact_person,
                    $contact_relation,
                    $contact_tel,
                    $contact_mobile,
                    $contact_address,
                    $faculty_ID
                );
                if ($stmt->execute()) {
                    echo "Data updated successfully.";
                } else {
                    echo "Error updating data: " . $stmt->error;
                }
            } else {
                $sql_insert = "INSERT INTO tb_emp_personal (faculty_ID, emp_first_name, emp_middle_name, emp_last_name, emp_sr_code, emp_program, emp_birthdate,
    emp_birth_place, emp_sex, emp_civil_stats, emp_citizenship, emp_dual_citizen, emp_country_one, emp_country_two, emp_religion,
    emp_telephone, emp_mobile, emp_email, emp_gsis, emp_sss, emp_pagibig, emp_philhealth, emp_per_prov, emp_per_city,
    emp_per_brgy, emp_per_home, emp_pre_prov, emp_pre_city, emp_pre_brgy, emp_pre_home, emp_lgbtq, emp_hand_writing, emp_indigenous_member,
    emp_indigenous_tribe, emp_internally_displaced, emp_displaced_details, emp_refugee, emp_refugee_type, emp_refugee_country, emp_foreign_student,
    emp_foreign_country, emp_spouse_name, emp_spouse_birthday, emp_spouse_contact_no, emp_spouse_high_educ_attainment, emp_spouse_work_nature,
    emp_spouse_employment_location, emp_spouse_marital, emp_solo_parent, emp_solo_parent_id, emp_parent_id_no, emp_father_name, emp_father_age, emp_father_living,
    emp_father_mobile_no, emp_father_high_educ_attainment, emp_father_work_nature, emp_father_company_business_name, emp_father_office_no, emp_father_loc_employ_business,
    emp_father_ofw_country, emp_mother_name, emp_mother_age, emp_mother_living, emp_mother_mobile_no,
emp_mother_high_educ_attainment, emp_mother_work_nature, emp_mother_company_business,
emp_mother_office_no, emp_mother_loc_employ_business, emp_mother_ofw_country, emp_parents_marital_status, emp_contact_person, emp_contact_relation, emp_contact_tel, emp_contact_mobile, emp_contact_add) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $conn->prepare($sql_insert);
                $stmt->bind_param(
                    "sssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssssss",
                    $faculty_ID,
                    $firstname,
                    $middlename,
                    $lastname,
                    $srcode,
                    $program,
                    $birthdate,
                    $birthplace,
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
                    $gsisno,
                    $sssno,
                    $pagibigno,
                    $philhealth,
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
                    $spousename,
                    $spousebirthday,
                    $spousecontactno,
                    $spousehigheduc,
                    $spouseworknature,
                    $spouseemploymentlocation,
                    $spousemarital,
                    $soloparent,
                    $soloparentid,
                    $parentidno,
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
                    $contact_person,
                    $contact_relation,
                    $contact_tel,
                    $contact_mobile,
                    $contact_address
                );
                if ($stmt->execute()) {
                    echo "Data inserted successfully.";
                } else {
                    echo "Error inserting data: " . $stmt->error;
                }
            }
        } else {
            echo "No faculty member found with the specified card number.";
        }
        // Close statement
        $stmt->close();
    } else {
        echo "Error preparing the SQL statement.";
    }
} else {
    echo "Session error: Faculty card number not found.";
}

// Close connection
$conn->close();

