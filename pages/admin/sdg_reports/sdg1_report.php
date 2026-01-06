<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
session_start();
require_once("../../../process/server/conn.php");
require_once("../../../process/helpers/user_type_helper.php");
require_once("../../../process/helpers/lock_helper.php");

if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus'])) {
	header('Location: ../../../not_authorized.php');
	exit();
}

// Get the selected campus from URL parameter, default to user's campus if not set
$campus = isset($_GET['campus']) ? $_GET['campus'] : ($_SESSION['campus'] ?? null);

// Get selected year from URL parameter
$selectedYear = isset($_GET['year']) ? $_GET['year'] : date("Y");

// Check if SDG1 report should be locked when filtered by year
$isSDG1ReportLocked = isSDG1ReportLocked($campus, $selectedYear, $conn);

// Define main campuses and sub-campuses (dynamic campus filter logic)
$main_campuses = getMainCampuses();
$current_main = $_SESSION['campus'];
if ($current_main === 'CSD') {
    $all_campuses = [];
    foreach ($main_campuses as $group) {
        $all_campuses = array_merge($all_campuses, $group);
    }
    $sub_campuses = array_unique($all_campuses);
    sort($sub_campuses);
} else {
    $sub_campuses = $main_campuses[$current_main] ?? [$current_main];
}

// include('sdg1_report_backend.php');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>For-CCsUpdated_Sustainability-Dashboard</title>
    <link rel="stylesheet" href="../../../styles/sdg_report.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g1.png" type="image/x-icon">

    <style>
        /* Existing styles */
        .filter-container {
            position: absolute;
            top: 2%;
            right: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            background-color: #fff;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .filter-container label {
            font-weight: 600;
            color: #444;
            font-size: 14px;
        }

        .filter-container select {
            padding: 8px 12px;
            border: 2px solid #E5233D;
            border-radius: 6px;
            font-size: 14px;
            color: #333;
            background-color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            outline: none;
            min-width: 120px;
        }

        .filter-container select:hover {
            border-color: #E5233D;
        }

        .filter-container select:focus {
            border-color: #E5233D;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #E5233D;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .filter-button:hover {
            background-color: #E5233D;
            transform: translateY(-1px);
        }

        .filter-button:active {
            transform: translateY(0);
        }

        /* Table text color styles */
        table {
            color: #000; /* Make all table text black by default */
        }
        
        /* Style for retrieved values with dollar signs */
        .sdg1-text {
            color: #E5233D; /* Keep the red color for retrieved values */
        }
        
        /* Make sure all other text in the table is black */
        table td, table th {
            color: #000;
        }

        /* Media print styles */
        @media print {
            body {
                font-family: Arial, sans-serif;
                color: #000;
                background: #fff;
            }

            .filter-container,
            button,
            .sdg1-icon-btn,
            .sdg1-back-btn {
                display: none !important;
            }

            #report-content {
                margin: 0;
                padding: 20px;
                width: 100%;
                box-shadow: none;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 20px;
            }

            table th,
            table td {
                border: 1px solid #000;
                padding: 8px;
                text-align: left;
            }

            /* Ensure SDG1 color is maintained in print */
            .sdg1-text, 
            input.editable-field,
            .php-value,
            td span.sdg1-text,
            td input[type="number"].editable-field,
            td input[type="text"].editable-field {
                color: #E5233D !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            h1 {
                text-align: center;
                font-size: 24px;
                margin-bottom: 20px;
            }

            h1 span {
                background-color: #E5233D !important;
                color: white !important;
                padding: 5px;
                display: inline;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
        }
        
            .editable-field {
            background: none;
            border: none;
            padding: 2px 5px;
            font-family: inherit;
            font-size: inherit;
            color: #E5233D;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #E5233D;
        }

        .editable-field:hover {
            background-color: #E5233D;
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover {
            background-color: #E5233D;
            color: white;
        }

        /* Prevent hover effects when inputs are locked */
        .editable-field[disabled]:hover,
        .editable-field[readonly]:hover {
            background-color: transparent !important;
            color: #E5233D !important;
            cursor: not-allowed !important;
        }

        .editable-field[disabled]:focus:hover,
        .editable-field[readonly]:focus:hover {
            background-color: transparent !important;
            color: #E5233D !important;
        }

        /* Hide arrows in WebKit browsers (Chrome, Safari, Edge) */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        /* Custom Alert Modal Styles */
        .custom-alert {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .alert-content {
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            text-align: center;
            max-width: 400px;
            width: 90%;
            animation: alertSlideIn 0.3s ease-out;
        }

        .alert-icon {
            font-size: 48px;
            color: #E5233D;
            margin-bottom: 20px;
        }

        .alert-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 10px;
        }

        .alert-message {
            font-size: 16px;
            color: #666;
            margin-bottom: 25px;
            line-height: 1.5;
        }

        .alert-button {
            background-color: #E5233D;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .alert-button:hover {
            background-color: #c41e33;
            transform: translateY(-2px);
        }

        @keyframes alertSlideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        <?php echo getLockedInputCSS(); ?>
    </style>
</head>

<?php include('sdg1_report_backend.php')?>


<body>
    <!-- Add this before the filter container -->
    <div class="custom-alert" id="customAlert">
        <div class="alert-content">
            <div class="alert-icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h2 class="alert-title">Required Information</h2>
            <p class="alert-message" id="alertMessage"></p>
            <button class="alert-button" onclick="closeAlert()">OK</button>
        </div>
    </div>

    <div class="filter-container">
        <?php
        // Standardized campus groups for dropdown
        $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];

        // Show campus dropdown for CSD and selected main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        if ($showCampusDropdown): ?>
            <label for="campusFilter" style="margin-right: 20px;">Campus:</label>
            <select id="campusFilter" class="form-select" onchange="filterData()">
                <?php if ($current_main === 'CSD'): ?>
                    <option value="CSD" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'CSD') echo 'selected'; ?>>All Campuses</option>
                    <optgroup label="Pablo Borbon Campuses">
                        <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                        <?php foreach ($pablo_borbon_campuses as $camp): ?>
                            <option value="<?php echo $camp; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $camp) echo 'selected'; ?>><?php echo $camp; ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Alangilan Campuses">
                        <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach ($alangilan_campuses as $camp): ?>
                            <option value="<?php echo $camp; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $camp) echo 'selected'; ?>><?php echo $camp; ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Other Constituent Campuses">
                        <option value="ABOITIZ-LIMA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ABOITIZ-LIMA') echo 'selected'; ?>>ABOITIZ-LIMA</option>
                        <option value="LIPA" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'LIPA') echo 'selected'; ?>>LIPA</option>
                        <option value="JPLPC-MALVAR" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'JPLPC-MALVAR') echo 'selected'; ?>>JPLPC-MALVAR</option>
                        <option value="ARASOF-NASUGBU" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ARASOF-NASUGBU') echo 'selected'; ?>>ARASOF-NASUGBU</option>
                    </optgroup>
                <?php elseif ($current_main === 'PABLO BORBON'): ?>
                    <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                    <?php foreach ($pablo_borbon_campuses as $camp): ?>
                        <option value="<?php echo $camp; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $camp) echo 'selected'; ?>><?php echo $camp; ?></option>
                    <?php endforeach; ?>
                <?php elseif ($current_main === 'ALANGILAN'): ?>
                    <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                    <?php foreach ($alangilan_campuses as $camp): ?>
                        <option value="<?php echo $camp; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $camp) echo 'selected'; ?>><?php echo $camp; ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
        <?php endif; ?>

        <label for="yearFilter" style="margin-left: 20px;">Filter by Year:</label>
        <select id="yearFilter" onchange="filterData()">
            <option value="">Select Year</option>
            <?php
            $currentYear = date("Y");
            for ($y = $currentYear; $y >= 2022; $y--) {
                $selected = (isset($_GET['year']) && $_GET['year'] == $y) ? 'selected' : '';
                echo "<option value=\"$y\" $selected>$y</option>";
            } ?>
        </select>
    </div>
    
    <div id="report-content" <?php echo $isSDG1ReportLocked ? 'class="sdg1-report-locked"' : ''; ?>>
        
        <h1>
            <span style="background-color: #E5233D; color: white; padding: 5px;">SDG 1 No Poverty</span>
        </h1> <!-- Moved outside the container -->

        <table class="display nowrap">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Indicators</th>
                    <th>Content</th>
                    <th>TP</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1.1</td>
                    <td>Research on poverty</td>
                    <td>
                        <b>1.1.1 Research on poverty</b><br><br>
                        Total number of published research on poverty:
                        <span class="sdg1-text">
                            <span class="php-value"><?php echo $total_research_on_poverty; ?></span>
                        </span><br>
                        
                        Total number of published research co-authored with low or lower-middle income countries:
                        <span class="sdg1-text">
                            <span class="php-value"><?php echo $total_research_coauthored_with_lmic; ?></span>
                        </span>
                        <br><br>

                        <?php
                        // Check if the research array has data
                        if (!empty($sdg1_research)) {
                            foreach ($sdg1_research as $research_sdg1): ?>
                                Title of research: <input type="text" class="editable-field sdg1-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                <?php if (!empty($research_sdg1['id'])): ?>data-row-id="<?php echo $research_sdg1['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg1['title']; ?>" value="<?php echo $research_sdg1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg1-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                <?php if (!empty($research_sdg1['id'])): ?>data-row-id="<?php echo $research_sdg1['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg1['author']; ?>" value="<?php echo $research_sdg1['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Year of publication: <input type="number" class="editable-field sdg1-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                <?php if (!empty($research_sdg1['id'])): ?>data-row-id="<?php echo $research_sdg1['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg1['year']; ?>" value="<?php echo $research_sdg1['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="number" class="editable-field sdg1-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                <?php if (!empty($research_sdg1['id'])): ?>data-row-id="<?php echo $research_sdg1['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg1['citations']; ?>" value="<?php echo $research_sdg1['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo
                                ("<em>No research data found.</em><br><br>");
                        }
                        ?>

                        <!--List of research: <a-->
                        <!--    href="../../../components/forms/printing_form/printing_form_sdg1/form_sdg1_1.1.1.php">See Research-->
                        <!--    List</a><br><br>-->

                    </td>
                    <td><span class="sdg1-text"><?php echo $total_research_poverty_pts; ?></span></td>
                </tr>

                <tr>
                    <td>1.2</td>
                    <td>Financial aid to low-income students</td>
                    <td>
                        <b>1.2.1 Tuition assistance</b><br><br>
                        <b>Student overall population (male/female):</b><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;First Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($overall_first_year); ?></span></div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Second Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($overall_second_year); ?></span></div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Third Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($overall_third_year); ?></span></div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Fourth Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($overall_fourth_year); ?></span></div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Fifth Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($overall_fifth_year); ?></span></div><br><br>

                        <b>Proportion of students who received tuition assistance:</b><br><br>

                        Total number of students who received tuition assistance: <span
                            class="sdg1-text"><?php echo htmlspecialchars($stud_received_tuition_ass); ?></span> (male
                        <span class="sdg1-text"><?php echo htmlspecialchars($stud_received_tuition_ass_male); ?></span>
                        / female
                        <span
                            class="sdg1-text"><?php echo htmlspecialchars($stud_received_tuition_ass_female); ?></span>)
                        <br><br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($private_funded_scholarship); ?></span> %
                        of campus students' population received private-funded scholarship<br><br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($government_funded_scholarship); ?></span> %
                        of
                        campus students' population received government-funded scholarship<br><br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($both_scholarships); ?></span> % of
                        campus students' population received both private and government-funded scholarships<br><br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($other_scholarships); ?></span> % of
                        campus students' population received other available scholarship<br><br>

                        <b>Students from low-income families:</b><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;First Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_first_low_income_students); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($first_low_income_students_male); ?></span>
                        / female <span
                            class="sdg1-text"><?php echo htmlspecialchars($first_low_income_students_female); ?></span>)</div><br>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Second Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_second_low_income_students); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($second_low_income_students_male); ?></span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($second_low_income_students_female); ?></span>)</div><br>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Third Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_third_low_income_students); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($third_low_income_students_male); ?></span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($third_low_income_students_female); ?></span>)</div><br>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Fourth Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_fourth_low_income_students); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($fourth_low_income_students_male); ?></span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($fourth_low_income_students_female); ?></span>)</div><br>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Fifth Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_fifth_low_income_students); ?>
                        </span>
                        (male <span class="sdg1-text"><?php echo htmlspecialchars($fifth_low_income_students_male); ?>
                        </span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($fifth_low_income_students_female); ?></span>)</div><br><br>


                        <b>Students whose family is a member of 4Ps:</b><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;First Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_first_mem_4ps_students); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($first_mem_4ps_students_male); ?></span>
                        / female <span
                            class="sdg1-text"><?php echo htmlspecialchars($first_mem_4ps_students_female); ?></span>)</div><br>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Second Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_second_mem_4ps_students); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($second_mem_4ps_students_male); ?></span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($second_mem_4ps_students_female); ?></span>)</div><br>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Third Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_third_mem_4ps_students); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($third_mem_4ps_students_male); ?></span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($third_mem_4ps_students_female); ?></span>)</div><br>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Fourth Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_fourth_mem_4ps_students); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($fourth_mem_4ps_students_male); ?></span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($fourth_mem_4ps_students_female); ?></span>)</div><br>

                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Fifth Year: <span
                            class="sdg1-text"><?php echo htmlspecialchars($tot_fifth_mem_4ps_students); ?>
                        </span>
                        (male <span class="sdg1-text"><?php echo htmlspecialchars($fifth_mem_4ps_students_male); ?>
                        </span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($fifth_mem_4ps_students_female); ?></span>)</div><br><br>



                        <b>Proportion of students from low-income families that received
                            tuition assistance(male/female)</b><br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($low_income_private_scholarship); ?>
                        </span>%
                        of campus low
                        income students' population received private-funded scholarship<br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($low_income_government_scholarship); ?>
                        </span> % of
                        campus
                        low income students' population received
                        government-funded scholarship<br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($low_income_both_scholarships); ?> </span>%
                        of
                        campus low
                        income students' population received both
                        private and government-funded scholarships<br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($low_income_other_scholarships); ?> </span>%
                        of
                        campus low
                        income students' population received other
                        available scholarship<br><br>

                        <b>1.2.2 Vouchers for study related expenses:</b><br><br>
                        <em>Vouchers for Books:</em><br>
                        Total number of students who received vouchers for books: <input type="number" class="editable-field sdg1-text" data-table="tb_vouchers_study_expenses"
                    data-other-table="" data-field="student_book_vouchers" data-other-value="<?php echo $total_book_voucher_students; ?>" value="<?php echo $total_book_voucher_students; ?>"
                            data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                            
                        Total amount provided: <input type="number" class="editable-field sdg1-text" data-table="tb_vouchers_study_expenses"
                        data-other-table="" data-field="total_amount_provided_books" data-other-value="<?php echo $total_amount_voucher_students; ?>" value="<?php echo $total_amount_voucher_students; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>

                        <em>Vouchers for Computers:</em><br>
                        Total number of students who received vouchers for computers: <input type="number" class="editable-field sdg1-text" data-table="tb_vouchers_study_expenses" data-other-table="" data-field="student_computer_vouchers" data-other-value="<?php echo $total_computer_voucher_students; ?>" value="<?php echo $total_computer_voucher_students; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                        
                        Total amount provided: <input type="number" class="editable-field sdg1-text" data-table="tb_vouchers_study_expenses" data-other-table="" 
                        data-field="total_amount_provided_computers" data-other-value="<?php echo $total_amount_voucher_computer; ?>" value="<?php echo $total_amount_voucher_computer; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>

                        <em>Vouchers for School supplies:</em><br>
                        Total number of students who received vouchers for school
                        supplies: <input type="number" class="editable-field sdg1-text" data-table="tb_vouchers_study_expenses" data-other-table="" 
                        data-field="student_school_supplies_vouchers" data-other-value="<?php echo $total_school_supply_voucher_students; ?>" value="<?php echo $total_school_supply_voucher_students; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total amount provided: <input type="number" class="editable-field sdg1-text" data-table="tb_vouchers_study_expenses" data-other-table="" data-field="total_amount_provided_supplies" data-other-value="<?php echo $total_amount_voucher_school_supply; ?>" value="<?php echo $total_amount_voucher_school_supply; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>

                        <input type="number" class="editable-field sdg1-text" data-table="tb_vouchers_study_expenses" data-other-table="" 
                        data-field="student_vouchers_study_expenses" data-other-value="<?php echo $total_recieved_voucher; ?>" value="<?php echo $total_recieved_voucher; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>>% of the student population receives vouchers for study related
                        expenses.<br><br>

                        <b>1.2.3 Other low-income support for students</b><br><br>

                        Total number of other low income support for students: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_sdg1_ppa1); ?></span><br><br>

                        <?php
                        // Check if the research array has data
                        if (!empty($sdg1_ppa1_details)) {
                            foreach ($sdg1_ppa1_details as $sdg1_ppa1): ?>
                            
                                Title of the PPA: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg1_ppa1['title']; ?>" value="<?php echo $sdg1_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.2.3" <?php if (!empty($sdg1_ppa1['id'])): ?>data-row-id="<?php echo $sdg1_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Short Description of the PPA: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg1_ppa1['description']; ?>" value="<?php echo $sdg1_ppa1['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.2.3" <?php if (!empty($sdg1_ppa1['id'])): ?>data-row-id="<?php echo $sdg1_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg1_ppa1['cost']; ?>" value="<?php echo $sdg1_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.2.3" <?php if (!empty($sdg1_ppa1['id'])): ?>data-row-id="<?php echo $sdg1_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Fund Source: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg1_ppa1['fund']; ?>" value="<?php echo $sdg1_ppa1['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.2.3" <?php if (!empty($sdg1_ppa1['id'])): ?>data-row-id="<?php echo $sdg1_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo
                                ("<em>No ppa data found.</em><br><br>");
                        }
                        ?> 


                    </td>
                    <td><span class="sdg1-text"><?php echo $second_points; ?></span></td>
                </tr>
                <tr>
                    <td>1.3</td>
                    <td>University anti-poverty programmes</td>
                    <td>
                        <b>1.3.1 Admission target of low-income students</b><br>
                        Targets to admit students who fall into the low-income household
                        group.<br><br>

                        Campus target for admission of low-income students <span
                            class="sdg1-text"><?php echo htmlspecialchars($campus_admission_low_income_studs); ?></span>
                        (%)
                        <br><br>

                        Total number of admitted students in the Bachelor of Public Administration: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_bpa); ?></span> <br>
                        Total number of admitted students in the Bachelor of Science in Business Administration majoring
                        in
                        Human Resource Management: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_hrm); ?></span> <br>
                        Total number of admitted students in the Bachelor of Science Business Administration Major in
                        Marketing Resource Management: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_mrm); ?></span> <br>
                        Total number of admitted students in the Bachelor of Science Business Administration Major in
                        Operations Management: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_baop); ?></span> <br>
                        Total number of admitted students in the Bachelor of Science in Management Accounting: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_bsma); ?></span> <br>
                        Total number of admitted students in the Bachelor of Science in Psychology: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_bsp); ?></span> <br>

                        Total number of admitted students in the Bachelor of Arts in Communication: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_bac); ?></span> <br>

                        Total number of admitted students in the Bachelor of Science in Industrial Engineering: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_bsei); ?></span> <br>

                        Total number of admitted students in the Bachelor of Industrial Technology - Electrical
                        Technology:
                        <span class="sdg1-text"><?php echo htmlspecialchars($total_bit_et); ?></span> <br>

                        Total number of admitted students in the Bachelor of Industrial Technology - Electronics
                        Technology:
                        <span class="sdg1-text"><?php echo htmlspecialchars($total_bit_est); ?></span> <br>

                        Total number of admitted students in the Bachelor of Industrial Technology - Instrumental and
                        Control Technology: <span class="sdg1-text"><?php echo htmlspecialchars($total_bit_ict); ?>
                        </span><br>

                        Total number of admitted students in the Bachelor of Industrial Technology - Computer
                        Technology:
                        <span class="sdg1-text"><?php echo htmlspecialchars($total_bit_ct); ?></span> <br>

                        Total number of admitted students in the Bachelor of Science in Computer Science: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_bscs); ?></span> <br>

                        Total number of admitted students in the Bachelor of Science in Information Technology: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_bsit); ?></span> <br>

                        Total number of admitted students in the Bachelor of Secondary Education Major in English: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_bsee); ?></span> <br>

                        Total number of admitted students in the Bachelor of Secondary Education Major in Mathematics:
                        <span class="sdg1-text"><?php echo htmlspecialchars($total_bsem); ?></span> <br>

                        Total number of admitted students in the Bachelor of Secondary Education Major in Sciences:
                        <span class="sdg1-text"><?php echo htmlspecialchars($total_bses); ?></span> <br>


                        <span class="sdg1-text"><?php echo htmlspecialchars($campus_percent_low); ?></span> % of
                        admitted
                        students are from low-income families.<br><br>

                        <b>1.3.2 Graduation/completion targets of low-income students</b><br>
                        Graduation/completion targets for students who fall into the low-income household group.<br><br>

                        Campus target for graduation of low-income students (%): <span
                            class="sdg1-text"><?php echo htmlspecialchars($grad_low_stud); ?></span><br><br>

                        Total number of graduates from Bachelor of Public Administration: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bsa; ?>" value="<?php echo $total_addmiss_prog_bsa; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Science in Business Administration majoring in
                        Human Resource Management: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" 
                        data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bsba_hrm; ?>" value="<?php echo $total_addmiss_prog_bsba_hrm; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Science Business Administration Major in
                        Marketing Resource Management: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" 
                        data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bsba_mrm; ?>" value="<?php echo $total_addmiss_prog_bsba_mrm; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Science Business Administration Major in
                        Operations Management: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" 
                        data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bsba_om; ?>" value="<?php echo $total_addmiss_prog_bsba_om; ?>"
                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>


                        Total number of graduates from Bachelor of Science in Management Accounting: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bsma; ?>" value="<?php echo $total_addmiss_prog_bsma; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Science in Psychology: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bsp; ?>" value="<?php echo $total_addmiss_prog_bsp; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Arts in Communication: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bac; ?>" value="<?php echo $total_addmiss_prog_bac; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Science in Industrial Engineering: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bsie; ?>" value="<?php echo $total_addmiss_prog_bsie; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                            
                        Total number of graduates from Bachelor of Industrial Technology - Electrical Technology: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bit_et; ?>" value="<?php echo $total_addmiss_prog_bit_et; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Industrial Technology - Electronics Technology: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_grad_bit_elec; ?>" value="<?php echo $total_grad_bit_elec; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                        
                        Total number of graduates from Bachelor of Industrial Technology - Instrumental and Control Technology: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_addmiss_prog_bit_ict; ?>" value="<?php echo $total_addmiss_prog_bit_ict; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Industrial Technology - Computer Technology: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_grad_bit_comp; ?>" value="<?php echo $total_grad_bit_comp; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Science in Computer Science: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_grad_bs_cs; ?>" value="<?php echo $total_grad_bs_cs; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>


                        Total number of graduates from Bachelor of Science in Information Technology: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_grad_bs_it; ?>" value="<?php echo $total_grad_bs_it; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Secondary Education Major in English: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_grad_bsed_eng; ?>" value="<?php echo $total_grad_bsed_eng; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Secondary Education Major in Mathematics: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_grad_bsed_math; ?>" value="<?php echo $total_grad_bsed_math; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of graduates from Bachelor of Secondary Education Major in Sciences: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_program" data-other-table="" data-field="total_graduates" data-other-value="<?php echo $total_grad_bsed_sci; ?>" value="<?php echo $total_grad_bsed_sci; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>

                        Total number of low-income graduates: <input type="number" class="editable-field sdg1-text" data-table="tb_admission_target_stud" data-other-table="" data-field="total_low_income_stud" data-other-value="<?php echo $total_low_income_stud; ?>" value="<?php echo $total_low_income_stud; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>

                        <span class="sdg1-text"><?php echo htmlspecialchars(number_format((float)$percent_low_income_graduates, 2)); ?></span> % of
                        graduated students are from low-income families.<br><br><br>

                        <b>1.3.3 Low-income student support (provided and directed by the institution)</b><br>
                        Provide support (e.g. food, housing, transportation, legal services) for
                        students from low-income families to enable them to complete university<br><br>

                        Statistics (male/female)<br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total number of low-income students that cut size of meals due
                        to poverty: <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_cut_meals); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_cut_meals_male); ?></span>
                        /female <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_cut_meals_female); ?></span>)</div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total number of low-income students that eat less due to
                        poverty: <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_eat_less); ?></span>
                        (male <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_eat_less_male); ?></span>
                        /
                        female <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_eat_less_female); ?></span>
                        )</div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total number of low-income students that stays in boarding
                        house/dormitory: <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_boarding_house); ?></span>
                        ( male <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_boarding_house_male); ?></span>
                        / female <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_boarding_house_female); ?></span>
                        )</div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total number of low-income students who spends Php 101 and
                        above in commuting: <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_commuting); ?></span> (
                        male
                        <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_commuting_male); ?></span>
                        / female
                        <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_commuting_female); ?></span>
                        )</div><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total number of low-income students that are in need of legal
                        assistance: <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_legal_ass); ?></span>
                        (male
                        <span class="sdg1-text"><?php echo htmlspecialchars($low_income_students_legal_male); ?></span>
                        / female
                        <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_income_students_legal_female); ?></span>)</div><br><br>

                        Total number of PPAs that supports low-income students: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_sdg1_ppa2); ?></span><br><br>


                        <?php
                        // Check if the research array has data
                        if (!empty($sdg1_ppa2_details)) {
                            foreach ($sdg1_ppa2_details as $sdg1_ppa2): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details_stud_support"
                                data-other-table="" data-field="ppa_title"
                                data-other-value="<?php echo $sdg1_ppa2['title']; ?>" value="<?php echo $sdg1_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php if (!empty($sdg1_ppa2['id'])): ?>data-row-id="<?php echo $sdg1_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Short Description of the PPA: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details_stud_support"
                                data-other-table="" data-field="ppa_desc"
                                data-other-value="<?php echo $sdg1_ppa2['description']; ?>" 
                                value="<?php echo $sdg1_ppa2['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php if (!empty($sdg1_ppa2['id'])): ?>data-row-id="<?php echo $sdg1_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Total Cost: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details_stud_support"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg1_ppa2['cost']; ?>" value="<?php echo $sdg1_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php if (!empty($sdg1_ppa2['id'])): ?>data-row-id="<?php echo $sdg1_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                                Fund Source: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details_stud_support"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg1_ppa2['fund']; ?>" value="<?php echo $sdg1_ppa2['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php if (!empty($sdg1_ppa2['id'])): ?>data-row-id="<?php echo $sdg1_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo
                                ("<em>No ppa data found.</em><br><br>");
                        }
                        ?> 


                        <b>1.3.4 Student Employment</b><br>
                        Have measures to track student employment to support their financial needs.<br><br>
                        Total number of working students (male/female):
                        <span class="sdg1-text"><?php echo htmlspecialchars($total_working_stud); ?></span> <br><br>

                        Total number of working students from low-income families: <span
                            class="sdg1-text"><?php echo $low_income_working; ?></span> (m/f)
                            
                        <br><span class="sdg1-text"><?php echo htmlspecialchars($percent_low_income_working); ?></span>
                        % of working students are from low income families.<br><br>

                        Total number of student assistants in the campus: <span class="sdg1-text"><?php echo $total_stud_assist; ?></span> (m/f)
                        
                        <br>Total amount of student paid to SAs: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_amount_stiped); ?></span><br><br>

                        Total number of student assistants from low-income families: <span
                            class="sdg1-text"><?php echo htmlspecialchars($low_stud_assist); ?></span> 
                        (m/f)
                        <br> <span class="sdg1-text"><?php echo htmlspecialchars($percent_low_stud_assist); ?></span> 
                        % of student assistants are from low-income families.<br><br>

                        <b>1.3.5 Student support from low-income countries</b><br>
                        Total number of foreign students: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_foreign_stud); ?></span> ( male <span
                            class="sdg1-text"><?php echo htmlspecialchars($foreign_male); ?></span> / female
                        <span class="sdg1-text"><?php echo htmlspecialchars($foreign_female); ?></span> )<br>
                        Total number of foreign students from low-income<br>
                        countries: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_foreign_stud_low); ?></span>
                        ( male <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_foreign_low_male); ?></span>
                        / female <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_foreign_low_female); ?></span>
                        )<br>
                        Total number of foreign students from low-income countries that<br>
                        received financial support from the campus: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_foreign_low_scholar); ?></span> ( male
                        <span class="sdg1-text"><?php echo htmlspecialchars($total_foreign_finance_male); ?></span>
                        /
                        female <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_foreign_finance_female); ?></span>
                        )<br><br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($percent_study); ?></span> % of
                        foreign students studying at the campus are from low-income countries.<br>
                        <span class="sdg1-text"><?php echo htmlspecialchars($percent_finance); ?></span>%
                        foreign students from low-income countries received financial
                        support from the campus.<br><br>
                        Total amount of grants provided to foreign students from low-income countries: <span
                            class="sdg1-text"><?php echo htmlspecialchars($total_grants); ?></span><br>
                        List of scholarships provided: <span
                            class="sdg1-text"><?php echo htmlspecialchars($list_scholarship); ?></span><br>

                    </td>
                    <td><span class="sdg1-text"><?php echo $third_points; ?></td>
                </tr>

                <td>1.4</td>
                <td> Community anti-poverty programmes <br><br>(Extension Activities)</td>

                <td><b>1.4.1 Local Start-Up Assistance</b><br>
                    Provide assistance in the local community supporting the start-up offinancially and socially
                    sustainable businesses through relevant 
                    education or resources (e.g. mentorship programmes, training workshops, access to university
                    facilities) <br> <br>
                    Total number of assistance provided to local start-up: <span
                        class="sdg1-text"><?php echo htmlspecialchars($total_sdg1_ppa3); ?></span><br> <br>

                    <?php
                    // Check if the research array has data
                    if (!empty($sdg1_ppa3_details)) {
                        foreach ($sdg1_ppa3_details as $sdg1_ppa3): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg1_ppa3['title']; ?>" value="<?php echo $sdg1_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.4.1" <?php if (!empty($sdg1_ppa3['id'])): ?>data-row-id="<?php echo $sdg1_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                            Short Description of the PPA: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg1_ppa3['description']; ?>" value="<?php echo $sdg1_ppa3['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.4.1" <?php if (!empty($sdg1_ppa3['id'])): ?>data-row-id="<?php echo $sdg1_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg1_ppa3['cost']; ?>" value="<?php echo $sdg1_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.4.1" <?php if (!empty($sdg1_ppa3['id'])): ?>data-row-id="<?php echo $sdg1_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                            
                            Fund Source: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg1_ppa3['fund']; ?>" value="<?php echo $sdg1_ppa3['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.4.1" <?php if (!empty($sdg1_ppa3['id'])): ?>data-row-id="<?php echo $sdg1_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>
                        <?php endforeach;
                    } else {
                        echo
                            ("<em>No ppa data found.</em><br><br>");
                    }
                    ?>

                    <b>1.4.2 Local Start-up Financial Assistance</b><br>
                    Provide financial assistance to the local community supporting the start-up of financially and socially sustainable businesses.<br><br>
                    
                    Total number of start-ups provided with financial assistance: <input type="number" class="editable-field sdg1-text" data-table="tb_local_startup_financial" data-other-table="" data-field="total_startups" data-other-value="<?php echo $total_local_startup_assistance; ?>" value="<?php echo $total_local_startup_assistance; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                        
                    Total amount provided: <input type="number" class="editable-field sdg1-text" data-table="tb_local_startup_financial" 
                    data-other-table="" data-field="total_amount" data-other-value="<?php echo $total_financial_assistance; ?>" 
                    value="<?php echo $total_financial_assistance; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                        
                    Fund source: <input type="text" class="editable-field sdg1-text" data-table="tb_local_startup_financial" 
                    data-other-table="" data-field="fund_source" data-other-value="<?php echo $fund_source; ?>" 
                    value="<?php echo $fund_source; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                    
                    List of start-up assisted financially: <input type="text" class="editable-field sdg1-text" data-table="tb_local_startup_financial" 
                    data-other-table="" data-field="list_startups" data-other-value="<?php echo $list_startups; ?>" 
                    value="<?php echo $list_startups; ?>"data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>

                    <b>1.4.3 Programmes for services access (extension services)</b><br>
                    Organize training or programmes to improve access to basic services
                    for all (e.g. health- nutrition, child mortality; standard of living- cooking
                    fuel, sanitation, drinking water, electricity, housing, assets)<br><br>
                    Total number of PPAs implemented to improve community access to
                    basic services: <span
                        class="sdg1-text"><?php echo htmlspecialchars($total_sdg1_ppa4); ?></span><br><br>

                    <?php
                    // Check if the research array has data
                    if (!empty($sdg1_ppa4_details)) {
                        foreach ($sdg1_ppa4_details as $sdg1_ppa4): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title"
                                data-other-value="<?php echo $sdg1_ppa4['title']; ?>" value="<?php echo $sdg1_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.4.3" data-row-id="<?php echo !empty($sdg1_ppa4['id']) ? $sdg1_ppa4['id'] : ''; ?>" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                            
                            Short Description of the PPA: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description"
                                data-other-value="<?php echo $sdg1_ppa4['description']; ?>" value="<?php echo $sdg1_ppa4['description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.4.3" data-row-id="<?php echo !empty($sdg1_ppa4['id']) ? $sdg1_ppa4['id'] : ''; ?>" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                                
                            Total Cost: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost"
                                data-other-value="<?php echo $sdg1_ppa4['cost']; ?>" value="<?php echo $sdg1_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.4.3" data-row-id="<?php echo !empty($sdg1_ppa4['id']) ? $sdg1_ppa4['id'] : ''; ?>" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                            
                            Fund Source: <input type="text" class="editable-field sdg1-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source"
                                data-other-value="<?php echo $sdg1_ppa4['fund']; ?>" value="<?php echo $sdg1_ppa4['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="1.4.3" data-row-id="<?php echo !empty($sdg1_ppa4['id']) ? $sdg1_ppa4['id'] : ''; ?>" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?>

                </td>
                <td><span class="sdg1-text"><?php echo $fourth_points; ?></td>
                </tr>
                <tr>
                    <td>
                        1.5
                    </td>
                    <td>Policy addressing poverty</td>
                    <td> <b>1.5.1 Participation in policy addressing poverty</b><br>
                        Participate in policy making at local, regional, national and/or global
                        level to implement programmes and policies to end poverty in all its
                        dimensions.<br><br>
                        Number of participation in policy making: <input type="number" class="editable-field sdg1-text" data-table="tb_participation_policy" 
                        data-other-table="" data-field="number_participation" data-other-value="<?php echo $total_participation; ?>" 
                        value="<?php echo $total_participation; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="1" <?php echo getSDG1ReportLockedAttributes($isSDG1ReportLocked); ?>><br>
                        
                        Level of participation: <span
                            class="sdg1-text"><?php echo htmlspecialchars($level_participation); ?></span><br>
                    </td>
                    <td><span class="sdg1-text"><?php echo $last_points; ?></span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg1-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg1-back-btn"><i class="fas fa-arrow-left"></i></button>


    <script>
        // Add these functions at the beginning of your script section
        function showAlert(message) {
            const alert = document.getElementById('customAlert');
            const alertMessage = document.getElementById('alertMessage');
            alertMessage.textContent = message;
            alert.style.display = 'flex';
        }

        function closeAlert() {
            const alert = document.getElementById('customAlert');
            alert.style.display = 'none';
        }

        // Update the downloadPDF function
        function downloadPDF() {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                alert("Error: jsPDF library is not loaded!");
                return;
            }

            // Get filter values
            const year = document.getElementById('yearFilter').value;
            const isCSD = '<?php echo $_SESSION['campus']; ?>' === 'CSD';
            const campusSelect = document.getElementById('campusFilter');
            const campus = isCSD ? campusSelect?.value : '<?php echo $_SESSION['campus']; ?>';

            // Validate filters
            if (!year) {
                alert("Please select a year before downloading the report.");
                return;
            }

            if (isCSD && !campus) {
                alert("Please select a campus before downloading the report.");
                return;
            }

            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({
                orientation: "landscape",
                unit: "mm",
                format: [215.9, 355.6] // Legal size paper
            });

            // Set the default font to Helvetica
            doc.setFont("helvetica");

            // Header text
            const selectedCampus = campus;
            const headerText = `Sustainability @ ${selectedCampus} Campus (FY ${year})`;
            const subHeaderText = "SDG 1 No Poverty";

            // Extract Table Data
            const table = document.querySelector("table.display");
            if (!table) {
                alert("Error: Table not found!");
                return;
            }

            // Clone the table to avoid modifying the original
            const clonedTable = table.cloneNode(true);

            // Replace dynamic PHP values in the table
            const inputs = clonedTable.querySelectorAll('input.editable-field');
            inputs.forEach(input => {
                const value = input.value || '-';
                const textNode = document.createTextNode(value);
                input.parentNode.replaceChild(textNode, input);
            });

            const spans = clonedTable.querySelectorAll('span.sdg9-text');
            spans.forEach(span => {
                const value = span.textContent || '-';
                const textNode = document.createTextNode(value);
                span.parentNode.replaceChild(textNode, span);
            });

            // Handle bullet points with proper spacing
            const bulletPoints = clonedTable.querySelectorAll('td');
            bulletPoints.forEach(td => {
                const content = td.innerHTML;
                // Convert &emsp;•&emsp; to div with padding-left style
                td.innerHTML = content.replace(/&emsp;•&emsp;/g, '<div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;');
            });

            // Table Configuration
            let isFirstPage = true;
            doc.autoTable({
                html: clonedTable,
                startY: 30,
                theme: 'grid',
                styles: {
                    font: "helvetica",
                    fontSize: 8,
                    textColor: [0, 0, 0],
                    lineColor: [0, 0, 0],
                    lineWidth: 0.1,
                    cellPadding: 2,
                    overflow: 'linebreak'
                },
                headStyles: {
                    font: "helvetica",
                    fillColor: [255, 255, 255],
                    textColor: [0, 0, 0],
                    fontStyle: 'bold',
                    fontSize: 8,
                    halign: 'center' // Center-align header text
                },
                columnStyles: {
                    0: { cellWidth: 8.5 },
                    1: { cellWidth: 50 } // Adjust the width of the "Indicator" column (index 1)
                },
                margin: { top: 25 },
                didDrawPage: (data) => {
                    // Add header text
                    doc.setFontSize(10);
                    doc.setTextColor(0);

                    if (isFirstPage) {
                        // Main header on first page
                        doc.text(headerText, data.settings.margin.left, 20);

                        // "SDG 9 Industry, Innovation and Infrastructure" with orange background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(229, 35, 59); // SDG 9 orange
                        doc.rect(x, y - textHeight + 1, textWidth, textHeight, 'F');

                        doc.setTextColor(255, 255, 255); // White text
                        doc.text(subHeaderText, x, y);

                        isFirstPage = false;
                    } else {
                        doc.text(headerText, data.settings.margin.left, 23.5);
                    }
                }
            });

            // Save the PDF with dynamic file name
            doc.save(`SDG 1 Report (FY ${year}).pdf`);
        }

        function goBack() {
            window.location.href = "report.php";
        }

        function filterData() {
            // Get selected values
            const year = document.getElementById('yearFilter').value;
            const campusSelect = document.getElementById('campusFilter');
            const campus = campusSelect ? campusSelect.value : null;
            
            // Get current URL
            let url = new URL(window.location.href);
            
            // Update or remove year parameter
            if (year) {
                url.searchParams.set('year', year);
            } else {
                url.searchParams.delete('year');
            }
            
            // Update or remove campus parameter only if campus select exists (CSD)
            if (campusSelect) {
                if (campus) {
                    url.searchParams.set('campus', campus);
                } else {
                    url.searchParams.delete('campus');
                }
            }
            
            // Add loading state to year select
            const yearSelect = document.getElementById('yearFilter');
            yearSelect.style.opacity = '0.7';
            yearSelect.style.cursor = 'wait';
            
            // Add loading state to campus select if it exists
            if (campusSelect) {
                campusSelect.style.opacity = '0.7';
                campusSelect.style.cursor = 'wait';
            }
            
            // Redirect with loading animation
            window.location.href = url.toString();
        }

        // Optional: Add animation when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            const filterContainer = document.querySelector('.filter-container');
            filterContainer.style.opacity = '0';
            filterContainer.style.transform = 'translateY(-10px)';
			
			// Disable inputs when a campus group is selected (CSD or group options)
			const campusSelect = document.getElementById('campusFilter');
			function toggleInputsForCampus() {
				const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
				const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
				document.querySelectorAll('input.editable-field').forEach(inp => {
					inp.disabled = isGroup || <?php echo $isSDG1ReportLocked ? 'true' : 'false'; ?>;
				});
			}
			if (campusSelect) {
				campusSelect.addEventListener('change', toggleInputsForCampus);
			}
			toggleInputsForCampus();
			
            setTimeout(() => {
                filterContainer.style.transition = 'all 0.3s ease';
                filterContainer.style.opacity = '1';
                filterContainer.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
    
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
		<script src="/backend/sdg_update_report_JavaScript"></script>
	<script>
	// Save-on-edit for inline fields
	document.addEventListener('change', async function(e) {
		const input = e.target;
		if (!input || !input.classList || !input.classList.contains('editable-field')) return;
		if (input.disabled || input.readOnly) return;

		const table = input.dataset.table || '';
		const field = input.dataset.field || '';
		const otherValue = input.dataset.otherValue || '';
		const year = input.dataset.year || '';
		const sdgId = input.dataset.sdgId || '';
		const value = input.value ?? '';

		if (!table || !field || !year || !sdgId) {
			console.warn('Missing dataset for update', { table, field, year, sdgId });
			return;
		}

		const formData = new FormData();
		formData.append('action', 'update_field');
		formData.append('table', table);
		formData.append('field', field);
		formData.append('otherTable', input.dataset.otherTable || '');
		formData.append('otherValue', otherValue);
		formData.append('value', value);
		formData.append('year', year);
		formData.append('sdg_id', sdgId);
		if (input.dataset.rowId) {
			formData.append('row_id', input.dataset.rowId);
		}
		// Include currently selected campus (CSD can switch campuses)
		const campusSelect = document.getElementById('campusFilter');
		const campus = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
		formData.append('campus', campus);

		try {
			const res = await fetch('sdg_update_report_backend.php', {
				method: 'POST',
				body: formData
			});
			const data = await res.json().catch(() => ({}));
			if (!res.ok || data.success === false) {
				console.error('Update failed', data);
				const msg = data && data.error ? `Saving failed: ${data.error}` : 'Saving failed. Please try again.';
				showAlert(msg);
				return;
			}
			// Success: update the otherValue baseline so subsequent edits compare against the latest
			input.dataset.otherValue = value;
			if (window.Swal && Swal.fire) {
				Swal.fire({
					toast: true,
					position: 'top-end',
					icon: 'success',
					title: 'Saved',
					showConfirmButton: false,
					timer: 1000
				});
			}
		} catch (err) {
			console.error('Update error', err);
			showAlert('Network error while saving.');
		}
	});
	</script>
    <script>  // Add this script at the end of your page
    <?php if ($isSDG1ReportLocked): ?>
        document.querySelectorAll('input').forEach(input => {
            input.disabled = true;
        });
    <?php endif; ?>
    
    // Show SweetAlert2 modal if SDG1 report is locked
    <?php if ($isSDG1ReportLocked): ?>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            Swal.fire({
                title: '🔒 SDG1 Report Locked',
                text: 'This report data is locked for the selected year and cannot be edited. The data is read-only when filtered by year.',
                icon: 'info',
                confirmButtonText: 'OK',
                confirmButtonColor: '#E5233D',
                background: '#fff',
            });
        }, 500);
    });
    <?php endif; ?>
    </script>

</body>

</html>