<?php
session_start();
require_once '../../../process/server/conn.php';
require_once '../../../process/helpers/user_type_helper.php';
require_once '../../../process/helpers/lock_helper.php';

if (!isset($_SESSION['sr_code']) || !isset($_SESSION['campus'])) {
    header('Location: ../../../not_authorized.php');
    exit();
}

// Get the selected campus from URL parameter, default to user's campus if not set
$campus = isset($_GET['campus']) ? $_GET['campus'] : ($_SESSION['campus'] ?? null);

// Get selected year from URL parameter
$selectedYear = isset($_GET['year']) ? $_GET['year'] : date("Y");

// Check if SDG4 report should be locked when filtered by year
$isSDG4ReportLocked = isSDG4ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g4.png" type="image/x-icon">
    
            <style>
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
            border: 2px solid #F44336;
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
            border-color: #F44336;
        }

        .filter-container select:focus {
            border-color: #F44336;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #F44336;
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
            background-color: #F44336;
            transform: translateY(-1px);
        }

        .filter-button:active {
            transform: translateY(0);
        }
        
         .editable-field {
            background: none;
            border: none;
            padding: 2px 5px;
            font-family: inherit;
            font-size: inherit;
            color: #F44336;
            width: auto;
            display: inline-block;
        }


        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #F44336;
        }

        .editable-field:hover {
            background-color: transparent;
            color: #F44336;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover {
            background-color: #F44336;
            color: white;
        }

        /* Prevent hover effects when inputs are locked */
        .editable-field[disabled]:hover,
        .editable-field[readonly]:hover {
            background-color: transparent !important;
            color: #F44336 !important;
            cursor: not-allowed !important;
        }

        .editable-field[disabled]:focus:hover,
        .editable-field[readonly]:focus:hover {
            background-color: transparent !important;
            color: #F44336 !important;
        }
        input[type="number"]::-webkit-outer-spin-button,
input[type="number"]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
        <?php echo getLockedInputCSS(); ?>
    </style>
</head>
<?php include('sdg4_report_backend.php'); ?>

<body>
    <div class="filter-container">
        <?php
        // Define campus arrays
        $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        
        // Only show campus dropdown for CSD and main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        
        if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #F44336; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
                    <?php if ($current_main === 'CSD'): ?>
                        <option value="CSD" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'CSD') echo 'selected'; ?>>All Campuses</option>
                        <optgroup label="Pablo Borbon Campuses">
                            <option value="PABLO_BORBON_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'PABLO_BORBON_CAMPUSES') echo 'selected'; ?>>All (Pablo Borbon Campuses)</option>
                            <?php foreach ($pablo_borbon_campuses as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                        <optgroup label="Alangilan Campuses">
                            <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                            <?php foreach ($alangilan_campuses as $campus): ?>
                                <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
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
                        <?php foreach ($pablo_borbon_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php elseif ($current_main === 'ALANGILAN'): ?>
                        <option value="ALANGILAN_CAMPUSES" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'ALANGILAN_CAMPUSES') echo 'selected'; ?>>All (Alangilan Campuses)</option>
                        <?php foreach ($alangilan_campuses as $campus): ?>
                            <option value="<?php echo $campus; ?>" <?php if(isset($_GET['campus']) && $_GET['campus'] == $campus) echo 'selected'; ?>><?php echo $campus; ?></option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
        <?php endif; ?>

        <label for="year" style="margin-left: 20px;">Filter by Year:</label>
        <select name="year" id="year" onchange="filterData()">
            <option value="">Select Year</option>
            <?php
            $currentYear = date("Y");
            for ($y = $currentYear; $y >= 2022; $y--) {
                $selected = (isset($_GET['year']) && $_GET['year'] == $y) ? 'selected' : '';
                echo "<option value=\"$y\" $selected>$y</option>";
            } ?>
        </select>
    </div>
    
    <div id="report-content" <?php echo $isSDG4ReportLocked ? 'class="sdg4-report-locked"' : ''; ?>>
        <h1 style="background-color: #F44336; color: white;">SDG 4 Quality Education</h1>
        <!-- Moved outside the container -->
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
                    <td>4.1</td>
                    <td>Research on early years
                        and lifelong learning
                        education</td>
                    <td><b>4.1.1 Research on early years and lifelong learning education</b><br><br>
                        Total number of research on early years and lifelong education:<span class="sdg4-text"> <?php echo $total_research_on_education; ?></span><br><br>

                    <?php
                    // Check if the research array has data
                    if (!empty($sdg4_research)) {
                        foreach ($sdg4_research as $research_sdg4): ?>
                            Title of research: <input type="text" class="editable-field sdg4-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg4['title']; ?>" value="<?php echo $research_sdg4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" data-row-id="<?php echo $research_sdg4['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br>
                                
                            Author: <input type="text" class="editable-field sdg4-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-other-value="<?php echo $research_sdg4['author']; ?>" value="<?php echo $research_sdg4['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" data-row-id="<?php echo $research_sdg4['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br>
                            
                            Year of publication: <input type="text" class="editable-field sdg4-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg4['year']; ?>" value="<?php echo $research_sdg4['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" data-row-id="<?php echo $research_sdg4['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br>
                            
                            Total number of citations: <input type="text" class="editable-field sdg4-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg4['citations']; ?>" value="<?php echo $research_sdg4['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" data-row-id="<?php echo $research_sdg4['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em><br><br>";
                    }
                    ?>

                    </td>
                    <td><span class="sdg4-text"><?php echo $total_research_education_pts; ?></span></td>
                </tr>

                <tr>
                    <td>4.2</td>
                    <td>Graduates </td>
                    <td><b> 4.2.1 Proportion of graduates with relevant qualifications in each
                            respective field</b><br><br>
                            
                        <?php
                            // Check if the research array has data
                            if (!empty($eligible_licensure_details)) {
                                foreach ($eligible_licensure_details as $elligible): ?>
                            Total number of graduates who are eligible for licensure
                            examination:<input type="text" class="editable-field sdg4-text" data-table="tb_eligible_grads_programs"
                                data-other-table="" data-field="total_grads"
                                data-other-value="<?php echo $elligible['total_grads']; ?>" value="<?php echo $elligible['total_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>(per program : <span class="sdg4-text"><?php echo $elligible['program']; ?></span> / male <input type="text" class="editable-field sdg4-text" data-table="tb_eligible_grads_programs"
                                data-other-table="" data-field="male_grads"
                                data-other-value="<?php echo $elligible['male_grads']; ?>" value="<?php echo $elligible['male_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>> / female<input type="text" class="editable-field sdg4-text" data-table="tb_eligible_grads_programs"
                                data-other-table="" data-field="female_grads"
                                data-other-value="<?php echo $elligible['female_grads']; ?>" value="<?php echo $elligible['female_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>)<br>
                            <?php endforeach;
                            } else {
                                echo "<strong><em>No available number of graduates who are eligible for licensure examination.</em><br><br></strong>";
                            }
                        ?>
                        
                        <br>
                    
                        <?php
                        // Check if the research array has data
                        if (!empty($take_grad_details)) {
                            foreach ($take_grad_details as $take_grad): ?>
                        Total number of graduates who took the licensure examination: <input type="text" class="editable-field sdg4-text" data-table="tb_take_grads_programs"
                                data-other-table="" data-field="total_grads"
                                data-other-value="<?php echo $take_grad['total_grads']; ?>" value="<?php echo $take_grad['total_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>> (per program <span class="sdg4-text"><?php echo $take_grad['program']; ?></span> / male <input type="text" class="editable-field sdg4-text" data-table="tb_take_grads_programs"
                                data-other-table="" data-field="male_grads"
                                data-other-value="<?php echo $take_grad['male_grads']; ?>" value="<?php echo $take_grad['male_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>> / female <input type="text" class="editable-field sdg4-text" data-table="tb_take_grads_programs"
                                data-other-table="" data-field="female_grads"
                                data-other-value="<?php echo $take_grad['female_grads']; ?>" value="<?php echo $take_grad['female_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>)<br>
                        <?php endforeach;
                        } else {
                            echo "<strong><em>No available number of graduates who take the licensure examination.</em><br><br></strong>";
                        }
                        ?>
                        
                        <br>
                        
                        
                        <?php
                        // Check if the research array has data
                        if (!empty($acquire_grads_details)) {
                            foreach ($acquire_grads_details as $acquire_grads): ?>
                        Total number of graduates who acquired license: <input type="text" class="editable-field sdg4-text" data-table="tb_acquire_grads_programs"
                                data-other-table="" data-field="total_grads"
                                data-other-value="<?php echo $acquire_grads['total_grads']; ?>" value="<?php echo $acquire_grads['total_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>> (per
                        program <span class="sdg4-text"><?php echo $acquire_grads['program']; ?></span> / male <input type="text" class="editable-field sdg4-text" data-table="tb_acquire_grads_programs"
                                data-other-table="" data-field="male_grads"
                                data-other-value="<?php echo $acquire_grads['male_grads']; ?>" value="<?php echo $acquire_grads['male_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>> / female <input type="text" class="editable-field sdg4-text" data-table="tb_acquire_grads_programs"
                                data-other-table="" data-field="female_grads"
                                data-other-value="<?php echo $acquire_grads['female_grads']; ?>" value="<?php echo $acquire_grads['female_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>)<br>
                        <?php endforeach;
                        } else {
                            echo "<strong><em>No available number of graduates who acquired license.</em><br><br></strong>";
                        }
                        ?>
                        
                        <br>
                    
                        <?php
                        // Check if the research array has data
                        if (!empty($failed_grads_details)) {
                            foreach ($failed_grads_details as $failed_grads): ?>
                        Total number of graduates who failed to pass the licensure examination: <input type="text" class="editable-field sdg4-text" 
                        data-table="tb_failed_grads_programs" data-other-table="" data-field="total_grads" data-other-value="<?php echo $failed_grads['total_grads']; ?>" value="<?php echo $failed_grads['total_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>> (per program <span class="sdg4-text"><?php echo $failed_grads['program']; ?></span> / male <input type="text" class="editable-field sdg4-text" data-table="tb_failed_grads_programs"
                                data-other-table="" data-field="male_grads"
                                data-other-value="<?php echo $failed_grads['male_grads']; ?>" value="<?php echo $failed_grads['male_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>> / female <input type="text" class="editable-field sdg4-text" data-table="tb_failed_grads_programs"
                                data-other-table="" data-field="female_grads"
                                data-other-value="<?php echo $failed_grads['female_grads']; ?>" value="<?php echo $failed_grads['female_grads']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>)<br>
                        <?php endforeach;
                        } else {
                            echo "<strong><em>No available number of graduates who failed to pass the licensure examination.</em><br><br></strong>";
                        }
                        ?>
                        
                        <br>

                        <input type="number" class="editable-field sdg4-text" data-table="tb_grad_pts" data-other-table="" data-field="percent_eligible" 
                        data-other-value="<?php echo $percent_eligible; ?>" value="<?php echo $percent_eligible; ?>" data-year="<?php echo $selectedYear; ?>" 
                        data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>% of the total number of graduates are eligible for licensure examination.<br><br>
                        
                        <input type="number" class="editable-field sdg4-text" data-table="tb_grad_pts" data-other-table="" data-field="percent_took_exam" 
                        data-other-value="<?php echo $percent_took_exam; ?>" value="<?php echo $percent_took_exam; ?>" data-year="<?php echo $selectedYear; ?>" 
                        data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>% of the total number of graduates who are eligible for licensure examination took the licensure examination.<br><br>
                        
                        <input type="number" class="editable-field sdg4-text" data-table="tb_grad_pts" data-other-table="" data-field="percent_acquire_exam" 
                        data-other-value="<?php echo $percent_acquire_exam; ?>" value="<?php echo $percent_acquire_exam; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>% of the graduates who took the licensure examination have successfully acquired their license.<br><br>
                        
                        <input type="number" class="editable-field sdg4-text" data-table="tb_grad_pts" data-other-table="" data-field="percent_failed_exam" 
                        data-other-value="<?php echo $percent_failed_exam; ?>" value="<?php echo $percent_failed_exam; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>% of graduates who took the licensure examination have failed to pass.<br><br>

                        <b>4.2.2 Proportion of graduates with teaching qualifications to teach at primary level</b><br><br>
                        Total number of LET passers: <input type="number" class="editable-field sdg4-text" data-table="tb_proportion_graduates_primary" data-other-table="" data-field="total_let_passers" data-other-value="<?php echo $total_let_passers; ?>" value="<?php echo $total_let_passers; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br>
                        
                        Total number of BSED LET passers: <input type="number" class="editable-field sdg4-text" data-table="tb_proportion_graduates_primary" 
                        data-other-table="" data-field="total_bsed_passers" data-other-value="<?php echo $total_bsed_passers; ?>" value="<?php echo $total_bsed_passers; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br>
                        
                        Total number of BEED LET passers: <input type="number" class="editable-field sdg4-text" data-table="tb_proportion_graduates_primary" 
                        data-other-table="" data-field="total_beed_passers" data-other-value="<?php echo $total_beed_passers; ?>" value="<?php echo $total_beed_passers; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br>
                        
                        Total number of BPED LET passers: <input type="number" class="editable-field sdg4-text" data-table="tb_proportion_graduates_primary" 
                        data-other-table="" data-field="total_bped_passers" data-other-value="<?php echo $total_bped_passers; ?>" value="<?php echo $total_bped_passers; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br>
                        
                        Total number of BTLED LET passers: <input type="number" class="editable-field sdg4-text" data-table="tb_proportion_graduates_primary" 
                        data-other-table="" data-field="total_btled_passers" data-other-value="<?php echo $total_btled_passers; ?>" value="<?php echo $total_btled_passers; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>><br><br>
                        
                        <input type="number" class="editable-field sdg4-text" data-table="tb_proportion_graduates_primary" data-other-table="" 
                        data-field="percent_grads_license" data-other-value="<?php echo $percent_grads_license; ?>" value="<?php echo $percent_grads_license; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="4" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>% of graduates who acquired a license have teaching
                        qualifications to teach at primary level.
                    </td>
                    <td><span class="sdg4-text"><?php echo $second_points; ?></span></td>
                    
                </tr>

                <tr>
                    <td>4.3</td>
                    <td>Lifelong Learning Measures</td>
                    <td><b>4.3.1 Public resources (lifelong learning)</b><br><br>
                        Total number of free access provided to the general public: <span
                            class="sdg4-text"><?php echo $total_sdg4_ppa1; ?></span><br><br>
                            
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg4_ppa1_details)) {
                        foreach ($sdg4_ppa1_details as $sdg4_ppa1): ?>
                    
                    
                            Title of the PPA:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg4_ppa1['title']; ?>" value="<?php echo $sdg4_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.1" data-row-id="<?php echo $sdg4_ppa1['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg4_ppa1['description']; ?>" value="<?php echo $sdg4_ppa1['description']; ?>" 
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.1" data-row-id="<?php echo $sdg4_ppa1['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg4_ppa1['cost']; ?>" value="<?php echo $sdg4_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.1" data-row-id="<?php echo $sdg4_ppa1['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source" data-other-value="<?php echo $sdg4_ppa1['fund']; ?>" value="<?php echo $sdg4_ppa1['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.1" data-row-id="<?php echo $sdg4_ppa1['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br><br>
                            
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?>

                        <b>4.3.2 Public events (lifelong learning)</b><br><br>
                        Total number of educational events hosted at the university that are
                        open to the general public: <span class="sdg4-text"><?php echo $total_sdg4_ppa2; ?></span><br><br>
                        
                            <?php
                            // Check if the research array has data
                            if (!empty($sdg4_ppa2_details)) {
                                foreach ($sdg4_ppa2_details as $sdg4_ppa2): ?>

                            Title of the PPA:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg4_ppa2['title']; ?>" value="<?php echo $sdg4_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.2" data-row-id="<?php echo $sdg4_ppa2['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg4_ppa2['description']; ?>" value="<?php echo $sdg4_ppa2['description']; ?>" 
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.2" data-row-id="<?php echo $sdg4_ppa2['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg4_ppa2['cost']; ?>" value="<?php echo $sdg4_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.2" data-row-id="<?php echo $sdg4_ppa2['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source" data-other-value="<?php echo $sdg4_ppa2['fund']; ?>" value="<?php echo $sdg4_ppa2['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.2" data-row-id="<?php echo $sdg4_ppa2['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br><br>
                            
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?>


                        <b>4.3.3 Vocational training events
                        </b><br><br>
                        Total number of vocational training events hosted at the university that
                        are open to the general public: <span
                            class="sdg4-text"><?php echo $total_sdg4_ppa3; ?></span><br><br>
                            
                            <?php
                            // Check if the research array has data
                            if (!empty($sdg4_ppa3_details)) {
                                foreach ($sdg4_ppa3_details as $sdg4_ppa3): ?>
                                
                    
                            Title of the PPA:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg4_ppa3['title']; ?>" value="<?php echo $sdg4_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.3" data-row-id="<?php echo $sdg4_ppa3['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg4_ppa3['description']; ?>" value="<?php echo $sdg4_ppa3['description']; ?>" 
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.3" data-row-id="<?php echo $sdg4_ppa3['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg4_ppa3['cost']; ?>" value="<?php echo $sdg4_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.3" data-row-id="<?php echo $sdg4_ppa3['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source" data-other-value="<?php echo $sdg4_ppa3['fund']; ?>" value="<?php echo $sdg4_ppa3['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.3" data-row-id="<?php echo $sdg4_ppa3['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br><br>
                            
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?>

                        <b>4.3.4 Education outreach activities beyond campus (extension
                            activities)
                        </b><br><br>
                        Total number of education outreach activities beyond
                        campus: <span class="sdg4-text"><?php echo $total_sdg4_ppa4; ?></span><br><br>
                        
                            <?php
                            // Check if the research array has data
                            if (!empty($sdg4_ppa4_details)) {
                                foreach ($sdg4_ppa4_details as $sdg4_ppa4): ?>
                         
                            Title of the PPA:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg4_ppa4['title']; ?>" value="<?php echo $sdg4_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.4" data-row-id="<?php echo $sdg4_ppa4['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Short Description of the PPA:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg4_ppa4['description']; ?>" value="<?php echo $sdg4_ppa4['description']; ?>" 
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.4" data-row-id="<?php echo $sdg4_ppa4['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Total Cost:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg4_ppa4['cost']; ?>" value="<?php echo $sdg4_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.4" data-row-id="<?php echo $sdg4_ppa4['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br>
                            Fund Source:
                            <input type="text" class="editable-field sdg4-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="fund_source" data-other-value="<?php echo $sdg4_ppa4['fund']; ?>" value="<?php echo $sdg4_ppa4['fund']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="4.3.4" data-row-id="<?php echo $sdg4_ppa4['id']; ?>" <?php echo getSDG4ReportLockedAttributes($isSDG4ReportLocked); ?>>
                            <br><br>
                            
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?>

                        <b>4.3.5 Lifelong learning access policy</b><br><br>
                        Total number of students who are 50 years old and above: <span
                            class="sdg4-text"><?php echo $total_old_student; ?></span><br><br>
                        <span class="sdg4-text"><?php echo $percent_old_stud ?></span> % of the
                        student population aged 50 years old and above.<br><br>
                        Total number of learning access policy: <span
                            class="sdg4-text"><?php echo $total_sdg4_ppa5; ?></span><br><br>
                        Total number of PPAs implemented in accordance to the policy: <span
                            class="sdg4-text"><?php echo $total_sdg4_policy; ?></span><br><br>
                            
                        <?php
                            // Check if the research array has data
                            if (!empty($sdg4_ppa5_details)) {
                                foreach ($sdg4_ppa5_details as $sdg4_ppa5): ?>
                            Title of the PPA: <span class="sdg4-text"><?php echo $sdg4_ppa5['title']; ?></span><br>
                            Short Description of the PPA: <span class="sdg4-text"><?php echo $sdg4_ppa5['description']; ?></span><br>
                            Total Cost: <span class="sdg4-text"><?php echo $sdg4_ppa5['cost']; ?></span><br>
                            Fund Source: <span class="sdg4-text"><?php echo $sdg4_ppa5['fund']; ?></span><br><br>
                            <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                            ?>

                    </td>
                    <td><span class="sdg4-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>4.4</td>
                    <td>Proportion of firstgeneration students</td>
                    <td><b>4.4.1 Proportion of first-generation students </b><br><br>
                        Total number of first-generation students: <span
                            class="sdg4-text"><?php echo $total_first_gen; ?></span><br><br>
                        Total number of first year students: <span
                            class="sdg4-text"><?php echo $total_first_stud; ?></span><br><br>
                        Total number of first-generation students in first year level: <span
                            class="sdg4-text"><?php echo $total_first_gen_first_year; ?></span><br><br>
                        <span class="sdg4-text"><?php echo $percent_first_gen; ?></span>% of the
                        student population are first-generation students.<br><br>
                        <span class="sdg4-text"><?php echo $percent_first_year_first_gen; ?></span>% of
                        first year students are first-generation students. <br><br>
                    </td>
                    <td><span class="sdg4-text"><?php echo $last_points; ?></td>
                </tr>
            </tbody>

        </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg4-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg4-back-btn"><i class="fas fa-arrow-left"></i></button>



    <script>
        function downloadPDF() {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                alert("Error: jsPDF library is not loaded!");
                return;
            }

            // Get filter values
            const year = document.getElementById('year').value;
            const isCSD = '<?php echo $_SESSION['campus']; ?>' === 'CSD';
            const campusFilter = document.getElementById('campusFilter');
            const campus = isCSD ? campusFilter?.value : '<?php echo $_SESSION['campus']; ?>';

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
            const subHeaderText = "SDG 4 Quality Education";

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

            const spans = clonedTable.querySelectorAll('span.sdg4-text');
            spans.forEach(span => {
                const value = span.textContent || '-';
                const textNode = document.createTextNode(value);
                span.parentNode.replaceChild(textNode, span);
            });

            // Handle bullet points with proper spacing
            const bulletPoints = clonedTable.querySelectorAll('td');
            bulletPoints.forEach(td => {
                const content = td.innerHTML;
                // Convert bullet points to proper format
                td.innerHTML = content
                    .replace(/●/g, '•') // Replace ● with •
                    .replace(/&emsp;•&emsp;/g, '<div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;')
                    .replace(/<br>\s*•/g, '<br><div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;');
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

                        // "SDG 4 Quality Education" with red background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(244, 67, 54); // SDG 4 red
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
            doc.save(`SDG 4 Report (FY ${year}).pdf`);
        }

        function goBack() {
            window.location.href = "report.php";
        }
        
        function filterData() {
            // Get selected values
            const year = document.getElementById('year').value;
            const campusFilter = document.getElementById('campusFilter');
            const campus = campusFilter ? campusFilter.value : null;
            
            // Get current URL
            let url = new URL(window.location.href);
            
            // Update or remove year parameter
            if (year) {
                url.searchParams.set('year', year);
            } else {
                url.searchParams.delete('year');
            }
            
            // Update or remove campus parameter only if campus select exists (CSD)
            if (campusFilter) {
                if (campus) {
                    url.searchParams.set('campus', campus);
                } else {
                    url.searchParams.delete('campus');
                }
            }
            
            // Add loading state to year select
            const yearSelect = document.getElementById('year');
            yearSelect.style.opacity = '0.7';
            yearSelect.style.cursor = 'wait';
            
            // Add loading state to campus select if it exists
            if (campusFilter) {
                campusFilter.style.opacity = '0.7';
                campusFilter.style.cursor = 'wait';
            }
            
            // Redirect with loading animation
            window.location.href = url.toString();
        }

        // Optional: Add animation when the page loads
        document.addEventListener('DOMContentLoaded', function() {
            const filterContainer = document.querySelector('.filter-container');
            filterContainer.style.opacity = '0';
            filterContainer.style.transform = 'translateY(-10px)';
            
            setTimeout(() => {
                filterContainer.style.transition = 'all 0.3s ease';
                filterContainer.style.opacity = '1';
                filterContainer.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    // Disable inputs when a campus group is selected (CSD or group options)
    (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG4ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
    })();

    // Save-on-edit for SDG4 inline fields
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
        const campusSelect = document.getElementById('campusFilter');
        const campus = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';

        if (!table || !field || !year || !sdgId) return;

        const formData = new FormData();
        formData.append('action', 'update_field');
        formData.append('table', table);
        formData.append('field', field);
        formData.append('otherTable', input.dataset.otherTable || '');
        formData.append('otherValue', otherValue);
        formData.append('value', value);
        formData.append('year', year);
        formData.append('sdg_id', sdgId);
        formData.append('campus', campus);
        if (input.dataset.rowId) formData.append('row_id', input.dataset.rowId);

        try {
            const res = await fetch('sdg_update_report_backend.php', { method: 'POST', body: formData });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) {
                const msg = data && data.error ? `Saving failed: ${data.error}` : 'Saving failed. Please try again.';
                if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Save failed', text: msg });
                return;
            }
            input.dataset.otherValue = value;
            if (window.Swal && Swal.fire) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Saved', showConfirmButton: false, timer: 1000 });
            }
        } catch (err) {
            if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Network error', text: 'Please retry.' });
        }
    });

    // Show SweetAlert2 modal if SDG4 report is locked
    <?php if ($isSDG4ReportLocked): ?>
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(() => {
            Swal.fire({
                title: '🔒 SDG4 Report Locked',
                text: 'This report data is locked for the selected year and cannot be edited. The data is read-only when filtered by year.',
                icon: 'info',
                confirmButtonText: 'OK',
                confirmButtonColor: '#F44336',
                background: '#fff'
            });
        }, 500);
    });
    <?php endif; ?>
    </script>

</body>

</html>