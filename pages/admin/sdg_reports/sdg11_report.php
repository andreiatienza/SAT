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

// Check if SDG11 report is locked for the selected campus and year
$isSDG11ReportLocked = isSDG11ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g11.png" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <?php echo getLockedInputCSS(); ?>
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
            border: 2px solid #f49c2c;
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
            border-color: #f49c2c;
        }

        .filter-container select:focus {
            border-color: #f49c2c;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #f49c2c;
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
            background-color: #f49c2c;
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
            color: #f49c2c;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #f49c2c;
        }

        .editable-field:hover {
            background-color: #f49c2c;
            color: white;
            cursor: pointer;
            border-radius: 5px;

        }

        /* Hide arrows in WebKit browsers (Chrome, Safari, Edge) */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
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

        /* Hover effects for editable and locked fields */
        .editable-field:hover:not([disabled]):not([readonly]) {
            background-color: rgba(253, 152, 0, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(253, 152, 0, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        [disabled]:hover, [readonly]:hover {
            background-color: #f8f9fa !important;
            color: inherit !important;
            cursor: not-allowed !important;
            opacity: 0.6 !important;
        }
        </style>
</head>
<?php include 'sdg11_report_backend.php'; ?>

<body>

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
        // Define campus arrays to mirror table filter
        $pablo_borbon_campuses = ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'];
        $alangilan_campuses = ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'];
        // Show campus dropdown for CSD and selected main campuses with sub-campuses
        $showCampusDropdown = ($current_main === 'CSD' || in_array($current_main, ['PABLO BORBON', 'ALANGILAN']));
        if ($showCampusDropdown): ?>
            <div class="campus-filter">
                <label for="campusFilter" style="font-weight:600; margin-right:20px; color: #444; font-size: 14px;">Campus:</label>
                <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #FD9D24; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
                            <option value="MALVAR" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'MALVAR') echo 'selected'; ?>>MALVAR</option>
                            <option value="NASUGBU" <?php if(isset($_GET['campus']) && $_GET['campus'] == 'NASUGBU') echo 'selected'; ?>>NASUGBU</option>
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

    <div id="report-content" <?php if ($isSDG11ReportLocked): ?>class="sdg11-report-locked"<?php endif; ?>>
        <h1 style="background-color: #f49c2c; color: white;">SDG 11 Sustainable Cities and Communities</h1>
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
                    <td>11.1</td>
                    <td> Research on sustainable cities and communities</td>
                    <td><b>11.1.1 Research on sustainable cities and communities</b><br><br>
                        Total number of research on sustainable cities and communities: <span
                            class="sdg11-text"><?php echo $total_research_on_clean_water; ?></span><br><br>
                        <?php
                            // Check if the research array has data
                            if (! empty($sdg11_research)) {
                            foreach ($sdg11_research as $research_sdg11): ?>
                                Title of research: <input type="text" class="editable-field sdg11-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                data-other-value="<?php echo $research_sdg11['title']; ?>" value="<?php echo $research_sdg11['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($research_sdg11['id'])): ?>data-row-id="<?php echo $research_sdg11['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg11-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                data-other-value="<?php echo $research_sdg11['author']; ?>" value="<?php echo $research_sdg11['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($research_sdg11['id'])): ?>data-row-id="<?php echo $research_sdg11['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                                
                                Year of publication: <input type="text" class="editable-field sdg11-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                data-other-value="<?php echo $research_sdg11['year']; ?>" value="<?php echo $research_sdg11['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($research_sdg11['id'])): ?>data-row-id="<?php echo $research_sdg11['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="text" class="editable-field sdg11-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                data-other-value="<?php echo $research_sdg11['citations']; ?>" value="<?php echo $research_sdg11['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($research_sdg11['id'])): ?>data-row-id="<?php echo $research_sdg11['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br><br>
                                
                            <?php endforeach;
                                } else {
                                    echo "<em>No research data found.</em><br><br>";
                                }
                            ?>

                    </td>
                    <td><span class="sdg11-text"><?php echo $first_points; ?></span></td>
                </tr>

                <tr>
                    <td>11.2</td>
                    <td> Campus land use </td>
                    <td><b>11.2.1 Campus land use</b><br><br>
                        Land use for existing buildings, facilities, other infrastructure within the<br>
                        jurisdiction of the campus including spaces, open and recreational<br>
                        spaces (in sqm)<br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total campus land area: <span class="sdg11-text"><?php echo $campus_land_area; ?></span></div><br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total campus building area: <span class="sdg11-text"><?php echo $building_area; ?></span></div><br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total area in campus covered in forest vegetation: <span class="sdg11-text"><?php echo $forest_area; ?></span></div><br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total area in campus covered in planted vegetation (green spaces): <span class="sdg11-text"><?php echo $green_spaces; ?></span></div><br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total ground parking area: <span class="sdg11-text"><?php echo $parking_area; ?></span></div><br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Total number of pedestrian paths on campus: <span class="sdg11-text"><?php echo $pedestrian_paths; ?></span></div><br><br>
                        <div style="padding-left: 40px">•&nbsp;&nbsp;&nbsp;Campus setting: <span class="sdg11-text"><?php echo $campus_setting; ?></span> (rural/suburban/city center/high-rise building area)</div><br><br>

                    </td>
                    <td></td>
                </tr>

                <tr>
                    <td>11.3</td>
                    <td>Support of arts and heritage</td>
                    <td><b>11.3.1 Public access to buildings</b><br><br>
                        Provide public access to buildings and/or monuments or natural<br>
                        heritage landscapes of cultural significance.<br><br>
                        Total number of buildings and/or monuments or natural heritage<br>
                        landscapes of cultural significance in the campus:<input type="number" class="editable-field sdg11-text" data-table="tb_pub_access_building" data-field="total_build_monument" data-other-value="<?php echo $total_build_monument; ?>" value="<?php echo $total_build_monument; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br><br>
                        Total number of visitors/guests that visit:<input type="number" class="editable-field sdg11-text" data-table="tb_pub_access_building" data-field="total_visitor" data-other-value="<?php echo $total_visitor; ?>" value="<?php echo $total_visitor; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                        <!-- (male<input type="number" class="editable-field sdg11-text" data-table="tb_pub_access_building" data-field="visitor_male" data-other-value="<?php echo $visitor_male; ?>" value="<?php echo $visitor_male; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/ female<input type="number" class="editable-field sdg11-text" data-table="tb_pub_access_building" data-field="visitor_female" data-other-value="<?php echo $visitor_female; ?>" value="<?php echo $visitor_female; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br> -->

                        <br><br>

                        <b>11.3.2 Public access to libraries</b><br><br>
                        Provide public access to libraries including books and publications<br>
                        Total number of internal stakeholders visiting the campus library (per<br>
                        month): <span class="sdg11-text" id="internalTotalSpan"><?php echo (int)$male_internal + (int)$female_internal; ?></span>
                        (male<input type="number" class="editable-field sdg11-text" data-table="tb_public_lib" data-field="male_internal" data-other-value="<?php echo $male_internal; ?>" value="<?php echo $male_internal; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/
                        female<input type="number" class="editable-field sdg11-text" data-table="tb_public_lib" data-field="female_internal" data-other-value="<?php echo $female_internal; ?>" value="<?php echo $female_internal; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br><br>

                        Total number of visitors/guests visiting the campus library (per<br>
                        month): <span class="sdg11-text" id="guestsTotalSpan"><?php echo (int)$male_guests + (int)$female_guests; ?></span>
                        (identify the purpose of visitation) (male<input type="number" class="editable-field sdg11-text" data-table="tb_public_lib" data-field="male_guests" data-other-value="<?php echo $male_guests; ?>" value="<?php echo $male_guests; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/female<input type="number" class="editable-field sdg11-text" data-table="tb_public_lib" data-field="female_guests" data-other-value="<?php echo $female_guests; ?>" value="<?php echo $female_guests; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br><br>

                        Total number of books/publications borrowed by internal stakeholders<br>
                        (per month):<input type="number" class="editable-field sdg11-text" data-table="tb_public_lib" data-field="borrowed_by_internal" data-other-value="<?php echo $borrowed_by_internal; ?>" value="<?php echo $borrowed_by_internal; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br><br>
                        Total number of books/publications borrowed by guests (per month):<input type="number" class="editable-field sdg11-text" data-table="tb_public_lib" data-field="borrowed_by_guests" data-other-value="<?php echo $borrowed_by_guests; ?>" value="<?php echo $borrowed_by_guests; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>

                    <br><br>

                        <b>11.3.3 Public access to museums </b><br><br>
                        Provide public access to museums, exhibition spaces or galleries, or<br>
                        works of art and artifacts.<br><br>
                        Total number of internal stakeholders visiting the campus museum (per<br>
                        year): <span class="sdg11-text" id="museumInternalSpan"><?php echo (int)$meseum_int_male + (int)$meseum_int_female; ?></span>(male<input type="number" class="editable-field sdg11-text" data-table="tb_access_museum" data-field="int_male" data-other-value="<?php echo $meseum_int_male; ?>" value="<?php echo $meseum_int_male; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/ female<input type="number" class="editable-field sdg11-text" data-table="tb_access_museum" data-field="int_female" data-other-value="<?php echo $meseum_int_female; ?>" value="<?php echo $meseum_int_female; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br><br>
                        Total number of visitors/guests visiting the campus museum (per<br>
                        year): <span class="sdg11-text" id="museumGuestsSpan"><?php echo (int)$meseum_male_guest + (int)$meseum_female_guest; ?></span>(male<input type="number" class="editable-field sdg11-text" data-table="tb_access_museum" data-field="male_guest" data-other-value="<?php echo $meseum_male_guest; ?>" value="<?php echo $meseum_male_guest; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/ female<input type="number" class="editable-field sdg11-text" data-table="tb_access_museum" data-field="female_guest" data-other-value="<?php echo $meseum_female_guest; ?>" value="<?php echo $meseum_female_guest; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br>

                        <br><br>

                    <b>11.3.4 Public access to green spaces</b><br><br>
                        Provide free public access to open spaces and green spaces<br><br>
                        Total number of school activities held at campus open/green spaces:<input type="number" class="editable-field sdg11-text" data-table="tb_museum_data" data-field="total_activities" data-other-value="<?php echo $total_activities; ?>" value="<?php echo $total_activities; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        List of school activities:<input type="text" class="editable-field sdg11-text" data-table="tb_museum_data" data-field="activities_list" data-other-value="<?php echo $activities_list; ?>" value="<?php echo $activities_list; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        List of Participants:<input type="text" class="editable-field sdg11-text" data-table="tb_museum_data" data-field="activities_participants" data-other-value="<?php echo $activities_participants; ?>" value="<?php echo $activities_participants; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br><br>
                        Total number of events open to general public held at campus open/green spaces:<input type="number" class="editable-field sdg11-text" data-table="tb_museum_data" data-field="total_public_events" data-other-value="<?php echo $total_public_events; ?>" value="<?php echo $total_public_events; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        List of events:<input type="text" class="editable-field sdg11-text" data-table="tb_museum_data" data-field="public_events_list" data-other-value="<?php echo $public_events_list; ?>" value="<?php echo $public_events_list; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        List of Participants:<input type="text" class="editable-field sdg11-text" data-table="tb_museum_data" data-field="public_events_participants" data-other-value="<?php echo $public_events_participants; ?>" value="<?php echo $public_events_participants; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>

                        <br><br>

                        <b>11.3.5 Arts and heritage contribution </b><br><br>
                        Contribute to local arts, in terms of number of annual performances of<br>
                        campus choir, theater groups, orchestras etc. either ad-hoc or as part<br>
                        of ongoing programme<br><br>
                        Total number of performances:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_performances" data-other-value="<?php echo $total_performances; ?>" value="<?php echo $total_performances; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        Total number of performers:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_performers" data-other-value="<?php echo $total_performers; ?>" value="<?php echo $total_performers; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                        <!-- (male<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="male_performers" data-other-value="<?php echo $male_performers; ?>" value="<?php echo $male_performers; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/ -->
                        <!-- female<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="female_performers" data-other-value="<?php echo $female_performers; ?>" value="<?php echo $female_performers; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br><br> -->
                        Total number of campus choir performances (with list of events)<input type="text" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="choir_events_lists" data-other-value="<?php echo $choir_events_lists; ?>" value="<?php echo $choir_events_lists; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        Internal:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_internal_choir" data-other-value="<?php echo $total_internal_choir; ?>" value="<?php echo $total_internal_choir; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        External:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_external_choir" data-other-value="<?php echo $total_external_choir; ?>" value="<?php echo $total_external_choir; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?><br><br>

                        Total number of campus theater groups performances<input type="text" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="theater_events_lists" data-other-value="<?php echo $theater_events_lists; ?>" value="<?php echo $theater_events_lists; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        (with list of events)<br>
                        Internal:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_internal_theater" data-other-value="<?php echo $total_internal_theater; ?>" value="<?php echo $total_internal_theater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        External:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_external_theater" data-other-value="<?php echo $total_external_theater; ?>" value="<?php echo $total_external_theater; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?><br><br>

                        Total number of campus dance group performances (with list of events)<input type="text" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="dance_events_lists" data-other-value="<?php echo $dance_events_lists; ?>" value="<?php echo $dance_events_lists; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        Internal:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_internal_dance" data-other-value="<?php echo $total_internal_dance; ?>" value="<?php echo $total_internal_dance; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?><br>
                        External:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_external_dance" data-other-value="<?php echo $total_external_dance; ?>" value="<?php echo $total_external_dance; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?><br><br>

                        Total number of campus band group performances (with list of events)
                        <input type="text" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="band_events_lists" data-other-value="<?php echo $band_events_lists; ?>" value="<?php echo $band_events_lists; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        Internal:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_internal_band" data-other-value="<?php echo $total_internal_band; ?>" value="<?php echo $total_internal_band; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?><br>
                        External:<input type="number" class="editable-field sdg11-text" data-table="tb_arts_heritage_con" data-field="total_external_band" data-other-value="<?php echo $total_external_band; ?>" value="<?php echo $total_external_band; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?><br><br>

                        Total number of donated paintings and sculptures to community museums:<input type="number" class="editable-field sdg11-text" data-table="tb_donated_paint_sculp" data-field="donated_paint_scupt" data-other-value="<?php echo $donated_paint_scupt; ?>" value="<?php echo $donated_paint_scupt; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        Total amount value of donated paintings and sculptures:<input type="number" class="editable-field sdg11-text" data-table="tb_donated_paint_sculp" data-field="amount_donated_paint_sculp" data-other-value="<?php echo $amount_donated_paint_sculp; ?>" value="<?php echo $amount_donated_paint_sculp; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>

                        <br><br>

                        <b>11.3.6 Record and preserve cultural heritage</b><br><br>
                        Deliver projects to record and preserve intangible cultural heritage<br>
                        such as local folklore, traditions, language, and knowledge. This can<br>
                        include the heritage of displaced communities.<br><br>
                        Total number of projects intended to preserve cultural heritage: <span class="sdg11-text"><?php echo $total_proj_culture; ?></span><br><br>

                    <?php
                        // Check if the research array has data
                        if (! empty($sdg11_ppa1_details)) {
                        foreach ($sdg11_ppa1_details as $sdg11_ppa1): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_cultural_heri_content"
                                data-other-table="" data-field="project_title" data-other-value="<?php echo $sdg11_ppa1['title']; ?>" value="<?php echo $sdg11_ppa1['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa1['id'])): ?>data-row-id="<?php echo $sdg11_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                        <br>
                        Short Description of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_cultural_heri_content"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg11_ppa1['short_description']; ?>" value="<?php echo $sdg11_ppa1['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa1['id'])): ?>data-row-id="<?php echo $sdg11_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                        <br>
                        Total Cost: <input type="text" class="editable-field sdg11-text" data-table="tb_cultural_heri_content"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg11_ppa1['cost']; ?>" value="<?php echo $sdg11_ppa1['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa1['id'])): ?>data-row-id="<?php echo $sdg11_ppa1['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                        <br>
                        Fund Source: <span class="sdg11-text"><?php echo $sdg11_ppa1['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                        <br><br>

                        <b>11.3.7 Other campus' support for arts and heritage </b><br><br>
                        Provide additional support to promote arts and heritage<br><br>
                        Total number of other support for arts and heritage: <span class="sdg11-text"><?php echo $total_support_arts_heritage; ?></span><br><br>

                    <?php
                        // Check if the research array has data
                        if (! empty($sdg11_ppa2_details)) {
                        foreach ($sdg11_ppa2_details as $sdg11_ppa2): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg11_ppa2['title']; ?>" value="<?php echo $sdg11_ppa2['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.3.7" <?php if (!empty($sdg11_ppa2['id'])): ?>data-row-id="<?php echo $sdg11_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg11_ppa2['short_description']; ?>" value="<?php echo $sdg11_ppa2['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.3.7" <?php if (!empty($sdg11_ppa2['id'])): ?>data-row-id="<?php echo $sdg11_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg11_ppa2['cost']; ?>" value="<?php echo $sdg11_ppa2['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.3.7" <?php if (!empty($sdg11_ppa2['id'])): ?>data-row-id="<?php echo $sdg11_ppa2['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                        Fund Source: <span class="sdg11-text"><?php echo $sdg11_ppa2['fund']; ?></span><br><br>
                        <?php endforeach;
                            } else {
                                echo "<em>No ppa data found.</em><br><br>";
                            }
                        ?>

                    </td>
                    <td><span class="sdg11-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>11.4 </td>
                    <td>Expenditure on arts and heritage </td>
                    <td><b>11.4.1 Arts and heritage expenditure</b><br><br>
                        Total campus expenditure on arts and heritage:<input type="number" class="editable-field sdg11-text" data-table="tb_budget_expenditure" data-field="total_expenditure" data-other-value="<?php echo $meseum_total_expenditure; ?>" value="<?php echo $meseum_total_expenditure; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>(per annum)<br>
                        <input type="number" class="editable-field sdg11-text" data-table="tb_budget_expenditure" data-field="budget_utilized_percentage" data-other-value="<?php echo $budget_utilized_percentage; ?>" value="<?php echo $budget_utilized_percentage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>% of the total allocated budget for arts and heritage was utilized.<br>
                        <input type="number" class="editable-field sdg11-text" data-table="tb_budget_expenditure" data-field="expenditure_allotted_percentage" data-other-value="<?php echo $expenditure_allotted_percentage; ?>" value="<?php echo $expenditure_allotted_percentage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>% of total campus expenditure was allotted to arts and heritage.<br>
                    </td>
                    <td><span class="sdg11-text"><?php echo $fourth_points; ?></span></td>
                </tr>

                <tr>
                    <td>11.5</td>
                    <td>Sustainable practices</td>
                    <td><b>11.5.1 Sustainable practices targets </b><br><br>
                        Measure and set targets for more sustainable commuting <br><br>
                        <b>11.5.1.1 Student commuting practices </b><br><br>

                        Total number of students who walk to school: <span class="sdg11-text"><?php echo $stud_walk_to_work; ?></span>
                        (male <span class="sdg11-text"><?php echo $stud_walk_male; ?></span> / female <span class="sdg11-text"><?php echo $stud_walk_female; ?></span>)<br>
                        Total number of students who use bicycle: <span class="sdg11-text"><?php echo $stud_bicycle_total; ?></span>
                        (male <span class="sdg11-text"><?php echo $stud_bicycle_male; ?></span> / female <span class="sdg11-text"><?php echo $stud_bicycle_female; ?></span>)<br>
                        Total number of students who commute: <span class="sdg11-text"><?php echo $stud_commute_total; ?></span>
                        (male <span class="sdg11-text"><?php echo $stud_commute_male; ?></span> / female <span class="sdg11-text"><?php echo $stud_commute_female; ?></span>)<br>
                        Total number of students who use their own vehicle: <span class="sdg11-text"><?php echo $stud_own_vehicle_total; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $stud_own_vehicle_male; ?></span> / female <span class="sdg11-text"><?php echo $stud_own_vehicle_female; ?></span>)<br>
                        Total number of students who carpools: <span class="sdg11-text"><?php echo $stud_carpool_total; ?></span>
                        (male <span class="sdg11-text"><?php echo $stud_carpool_male; ?></span> / female <span class="sdg11-text"><?php echo $stud_carpool_female; ?></span>)<br><br>
                        <span class="sdg11-text"><?php echo $stud_walk_percentage; ?></span>% of total student population walks to school<br>
                        <span class="sdg11-text"><?php echo $stud_bicycle_percentage; ?></span>% of total student population use bicycle to go to school<br>
                        <span class="sdg11-text"><?php echo $stud_commute_percentage; ?></span>% of total student population commute to school<br>
                        <span class="sdg11-text"><?php echo $stud_own_vehicle_percentage; ?></span>% of total student population use their own vehicle to go to<br>
                        school<br>
                        <span class="sdg11-text"><?php echo $stud_carpool_percentage; ?></span>% of the total student population carpools with<br>
                        relatives/friends to go to school. <br>

                        <br><br>

                        <b>11.5.1.2 Employee commuting practices</b>

                        Total number of employees who walk to school: <span class="sdg11-text"><?php echo $walk_to_work; ?></span>
                        (male <span class="sdg11-text"><?php echo $walk_male; ?></span> / female <span class="sdg11-text"><?php echo $walk_female; ?></span>)<br>
                        Total number of employees who use bicycle: <span class="sdg11-text"><?php echo $bicycle_total; ?></span>
                        (male <span class="sdg11-text"><?php echo $bicycle_male; ?></span> / female <span class="sdg11-text"><?php echo $bicycle_female; ?></span>)<br>
                        Total number of employees who commute: <span class="sdg11-text"><?php echo $commute_total; ?></span>
                        (male <span class="sdg11-text"><?php echo $commute_male; ?></span> / female <span class="sdg11-text"><?php echo $commute_female; ?></span>)<br>
                        Total number of employees who use their own vehicle: <span class="sdg11-text"><?php echo $own_vehicle_total; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $own_vehicle_male; ?></span> / female <span class="sdg11-text"><?php echo $own_vehicle_female; ?></span>)<br>
                        Total number of employees who carpools: <span class="sdg11-text"><?php echo $carpool_total; ?></span>
                        (male <span class="sdg11-text"><?php echo $carpool_male; ?></span> / female <span class="sdg11-text"><?php echo $carpool_female; ?></span>)<br><br>
                        <span class="sdg11-text"><?php echo $walk_percentage; ?></span>% of total employee population walks to school<br>
                        <span class="sdg11-text"><?php echo $bicycle_percentage; ?></span>% of total employee population use bicycle to go to school<br>
                        <span class="sdg11-text"><?php echo $commute_percentage; ?></span>% of total employee population commute to school<br>
                        <span class="sdg11-text"><?php echo $own_vehicle_percentage; ?></span>% of total employee population use their own vehicle to go to<br>
                        school<br>
                        <span class="sdg11-text"><?php echo $carpool_percentage; ?></span>% of the total employee population carpools with<br>
                        relatives/friends to go to school. <br>

                        <br><br>

                        <b>11.5.1.3 Campus population commuting practices</b><br><br>
                        <span class="sdg11-text"><?php echo $percent_campus_walk; ?></span>% of total campus population walks to school<br>
                        <span class="sdg11-text"><?php echo $percent_campus_bike; ?></span>% of total campus population use bicycle to go to school<br>
                        <span class="sdg11-text"><?php echo $percent_campus_commute; ?></span>% of total campus population commute to school<br>
                        <span class="sdg11-text"><?php echo $percent_campus_vehicle; ?></span>% of total campus population use their own vehicle to go to school<br>
                        <span class="sdg11-text"><?php echo $percent_campus_carpool; ?></span>% of total campus population carpools with relatives/friends to go to school<br>

                        <br><br>

                    <b>11.5.2 Promote sustainable commuting </b><br><br>
                        Undertake actions to promote more sustainable commuting<br><br>
                        Total number of PPAs that promotes sustainable commuting: <span class="sdg11-text"><?php echo $total_ppas_promote_sustainable_commuting; ?></span><br><br>

                            <?php
                                // Check if the research array has data
                                if (! empty($sdg11_ppa3_details)) {
                                foreach ($sdg11_ppa3_details as $sdg11_ppa3): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg11_ppa3['title']; ?>" value="<?php echo $sdg11_ppa3['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.5.2" <?php if (!empty($sdg11_ppa3['id'])): ?>data-row-id="<?php echo $sdg11_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg11_ppa3['short_description']; ?>" value="<?php echo $sdg11_ppa3['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.5.2" <?php if (!empty($sdg11_ppa3['id'])): ?>data-row-id="<?php echo $sdg11_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg11_ppa3['cost']; ?>" value="<?php echo $sdg11_ppa3['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.5.2" <?php if (!empty($sdg11_ppa3['id'])): ?>data-row-id="<?php echo $sdg11_ppa3['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg11-text"><?php echo $sdg11_ppa3['fund']; ?></span><br><br>
                                <?php endforeach;
                                    } else {
                                        echo "<em>No ppa data found.</em><br><br>";
                                    }
                                ?>

                        <br><br>

                    <b>11.5.3 Allow remote working</b><br><br>
                        Promote or allow telecommuting or remote working for employees as a<br>
                        matter of policy or standard practice, or offer a condensed working<br>
                        week to reduce employee commuting.<br><br>

                        Total number of PPAs that allow remote working:  <span class="sdg11-text"><?php echo $total_ppas_allow_remote_working; ?></span><br><br>

                            <?php
                                // Check if the research array has data
                                if (! empty($sdg11_ppa4_details)) {
                                foreach ($sdg11_ppa4_details as $sdg11_ppa4): ?>
                                 Title of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg11_ppa4['title']; ?>" value="<?php echo $sdg11_ppa4['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.5.3" <?php if (!empty($sdg11_ppa4['id'])): ?>data-row-id="<?php echo $sdg11_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg11_ppa4['short_description']; ?>" value="<?php echo $sdg11_ppa4['short_description']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.5.3" <?php if (!empty($sdg11_ppa4['id'])): ?>data-row-id="<?php echo $sdg11_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg11_ppa4['cost']; ?>" value="<?php echo $sdg11_ppa4['cost']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11.5.3" <?php if (!empty($sdg11_ppa4['id'])): ?>data-row-id="<?php echo $sdg11_ppa4['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                            <br>
                                Fund Source: <span class="sdg11-text"><?php echo $sdg11_ppa4['fund']; ?></span><br><br>
                                <?php endforeach;
                                    } else {
                                        echo "<em>No ppa data found.</em><br><br>";
                                    }
                                ?>

                        <br><br>

                    <b>11.5.4 Proportion of employees that practice remote working</b><br><br>
                        Measure and set targets for remote working practices of employees<br><br>
                        Total number of employees that practice flexible work<br>
                        arrangements: <span class="sdg11-text" id="flexibleTotalSpan"><?php echo (int)$male_flexible_employees + (int)$female_flexible_employees; ?></span>
                        (male<input type="number" class="editable-field sdg11-text" data-table="tb_employee_work_arrangements" data-field="male_flexible_employees" data-other-value="<?php echo $male_flexible_employees; ?>" value="<?php echo $male_flexible_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/ female<input type="number" class="editable-field sdg11-text" data-table="tb_employee_work_arrangements" data-field="female_flexible_employees" data-other-value="<?php echo $female_flexible_employees; ?>" value="<?php echo $female_flexible_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br><br>
                        Total number or employees that work remotely: <span class="sdg11-text" id="remoteTotalSpan"><?php echo (int)$male_remote_employees + (int)$female_remote_employees; ?></span>
                        (male<input type="number" class="editable-field sdg11-text" data-table="tb_employee_work_arrangements" data-field="male_remote_employees" data-other-value="<?php echo $male_remote_employees; ?>" value="<?php echo $male_remote_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/ female<input type="number" class="editable-field sdg11-text" data-table="tb_employee_work_arrangements" data-field="female_remote_employees" data-other-value="<?php echo $female_remote_employees; ?>" value="<?php echo $female_remote_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br><br>
                        Total number of employees that practice condensed working
                        week: <span class="sdg11-text" id="condensedTotalSpan"><?php echo (int)$male_condensed_week_employees + (int)$female_condensed_week_employees; ?></span>
                        (male<input type="number" class="editable-field sdg11-text" data-table="tb_employee_work_arrangements" data-field="male_condensed_week_employees" data-other-value="<?php echo $male_condensed_week_employees; ?>" value="<?php echo $male_condensed_week_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>/female<input type="number" class="editable-field sdg11-text" data-table="tb_employee_work_arrangements" data-field="female_condensed_week_employees" data-other-value="<?php echo $female_condensed_week_employees; ?>" value="<?php echo $female_condensed_week_employees; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>)<br><br>
                        <input type="number" class="editable-field sdg11-text" data-table="tb_employee_work_arrangements" data-field="sustainable_work_percentage" data-other-value="<?php echo $sustainable_work_percentage; ?>" value="<?php echo $sustainable_work_percentage; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>% of the employee population practice sustainable working arrangements.<br>

                   <br><br>

                   <b>11.5.5 Affordable housing for employees</b><br><br>
                        Provide affordable housing for employees<br><br>
                        Total number of employees who live in their own house: <span class="sdg11-text"><?php echo $total_emp_own_house; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_emp_own_house; ?></span> / female <span class="sdg11-text"><?php echo $female_emp_own_house; ?></span>)<br>
                        Total number of employee who are living with their relatives: <span class="sdg11-text"><?php echo $total_emp_living_relatives; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_emp_living_relatives; ?></span> / female <span class="sdg11-text"><?php echo $female_emp_living_relatives; ?></span>)<br>
                        Total number of employee who stays at the boarding house: <span class="sdg11-text"><?php echo $total_emp_board_house; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_emp_board_house; ?></span> / female <span class="sdg11-text"><?php echo $female_emp_board_house; ?></span>)<br>
                        Total number of employee who rents apartment: <span class="sdg11-text"><?php echo $total_emp_apartment; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_emp_apartment; ?></span> / female <span class="sdg11-text"><?php echo $female_emp_apartment; ?></span>)<br>
                        Total number of employee who stays at the dormitory: <span class="sdg11-text"><?php echo $total_emp_Dormitory; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_emp_dormitory; ?></span> / female <span class="sdg11-text"><?php echo $female_emp_dormitory; ?></span> )<br><br>
                        <span class="sdg11-text"><?php echo $percent_emp_own_house; ?></span>% of the employee population live in their own house.<br>
                        <span class="sdg11-text"><?php echo $percent_emp_living_relatives; ?></span>% of the employee population are living with their relatives.<br>
                        <span class="sdg11-text"><?php echo $percent_emp_boarding; ?></span>% of the employee population stays at the boarding house.<br>
                        <span class="sdg11-text"><?php echo $percent_emp_apartment; ?></span>% of the employee population rent in the apartment.<br>
                        <span class="sdg11-text"><?php echo $percent_emp_dormitory; ?></span>% of the employee population stays at the dormitory.<br><br>

                        Total number of PPAs for affordable housing for employees: <span class="sdg11-text"><?php echo $total_ppa5; ?></span><br>
                        Total number of employees provided with housing: <span class="sdg11-text"><?php echo $total_housing; ?></span>
                        (male <span class="sdg11-text"><?php echo $housing_male; ?></span> / female <span class="sdg11-text"><?php echo $housing_female; ?></span>)<br><br>

                            <?php
                                // Check if the research array has data
                                if (! empty($sdg11_ppa5_details)) {
                                foreach ($sdg11_ppa5_details as $sdg11_ppa5): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_housing_content"
                                data-other-table="" data-field="title_ppa" data-other-value="<?php echo $sdg11_ppa5['title']; ?>" value="<?php echo $sdg11_ppa5['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa5['id'])): ?>data-row-id="<?php echo $sdg11_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_housing_content"
                                        data-other-table="" data-field="description" data-other-value="<?php echo $sdg11_ppa5['short_description']; ?>" value="<?php echo $sdg11_ppa5['short_description']; ?>"
                                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa5['id'])): ?>data-row-id="<?php echo $sdg11_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Total Cost: <input type="text" class="editable-field sdg11-text" data-table="tb_housing_content"
                                        data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg11_ppa5['cost']; ?>" value="<?php echo $sdg11_ppa5['cost']; ?>"
                                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa5['id'])): ?>data-row-id="<?php echo $sdg11_ppa5['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Fund Source: <span class="sdg11-text"><?php echo $sdg11_ppa5['fund']; ?></span><br><br>
                                <?php endforeach;
                                    } else {
                                        echo "<em>No ppa data found.</em><br><br>";
                                    }
                                ?>

                            <br><br>


                           <b>11.5.6 Affordable housing for students</b><br><br>
                        Provide affordable housing for students<br><br>
                        Total number of students who live in their own house: <span class="sdg11-text"><?php echo $total_stud_own_house; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_stud_own_house; ?></span> / female <span class="sdg11-text"><?php echo $female_stud_own_house; ?></span>)<br>
                        Total number of students who are living with their relatives: <span class="sdg11-text"><?php echo $total_stud_living_relatives; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_stud_living_relatives; ?></span> / female <span class="sdg11-text"><?php echo $female_stud_living_relatives; ?></span>)<br>
                        Total number of students who stays at the boarding house: <span class="sdg11-text"><?php echo $total_stud_board_house; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_stud_board_house; ?></span> / female <span class="sdg11-text"><?php echo $female_stud_board_house; ?></span>)<br>
                        Total number of students who rents apartment: <span class="sdg11-text"><?php echo $total_stud_apartment; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_stud_apartment; ?></span> / female <span class="sdg11-text"><?php echo $female_stud_apartment; ?></span>)<br>
                        Total number of students who stays at the dormitory: <span class="sdg11-text"><?php echo $total_stud_Dormitory; ?></span><br>
                        (male <span class="sdg11-text"><?php echo $male_stud_dormitory; ?></span> / female <span class="sdg11-text"><?php echo $female_stud_dormitory; ?></span> )<br><br>
                        <span class="sdg11-text"><?php echo $percent_stud_own_house; ?></span>% of the student population live in their own house.<br>
                        <span class="sdg11-text"><?php echo $percent_stud_living_relatives; ?></span>% of the student population are living with their relatives.<br>
                        <span class="sdg11-text"><?php echo $percent_stud_boarding; ?></span>% of the student population stays at the boarding house.<br>
                        <span class="sdg11-text"><?php echo $percent_stud_apartment; ?></span>% of the student population rent in the apartment.<br>
                        <span class="sdg11-text"><?php echo $percent_stud_dormitory; ?></span>% of the student population stays at the dormitory.<br><br>

                        Total number of PPAs for affordable housing for students: <span class="sdg11-text"><?php echo $total_ppa6; ?></span><br>
                        Total number of students provided with housing: <span class="sdg11-text"><?php echo $stud_total_housing; ?></span>
                        (male <span class="sdg11-text"><?php echo $stud_housing_male; ?></span> / female <span class="sdg11-text"><?php echo $stud_housing_female; ?></span>)<br><br>

                            <?php
                                // Check if the research array has data
                                if (! empty($sdg11_ppa6_details)) {
                                foreach ($sdg11_ppa6_details as $sdg11_ppa6): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_stud_house_content"
                                data-other-table="" data-field="title_ppa" data-other-value="<?php echo $sdg11_ppa6['title']; ?>" value="<?php echo $sdg11_ppa6['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa6['id'])): ?>data-row-id="<?php echo $sdg11_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_stud_house_content"
                                        data-other-table="" data-field="description" data-other-value="<?php echo $sdg11_ppa6['short_description']; ?>" value="<?php echo $sdg11_ppa6['short_description']; ?>"
                                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa6['id'])): ?>data-row-id="<?php echo $sdg11_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Total Cost: <input type="text" class="editable-field sdg11-text" data-table="tb_stud_house_content"
                                        data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg11_ppa6['cost']; ?>" value="<?php echo $sdg11_ppa6['cost']; ?>"
                                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa6['id'])): ?>data-row-id="<?php echo $sdg11_ppa6['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Fund Source: <span class="sdg11-text"><?php echo $sdg11_ppa6['fund']; ?></span><br><br>
                                <?php endforeach;
                                    } else {
                                        echo "<em>No ppa data found.</em><br><br>";
                                    }
                                ?>

                            <br><br>

                    <b>11.5.7 Pedestrian priority on campus </b><br>
                        Prioritize pedestrian access on campus.<br><br>
                        Total number of pedestrian access in campus: <span class="sdg11-text"><?php echo $total_pedestrian_access; ?></span><br>
                        Total number of PPAs prioritizing pedestrian access in the
                        campus: <span class="sdg11-text"><?php echo $total_ppas_pedestrian; ?></span><br><br>

                            <?php
                                // Check if the research array has data
                                if (! empty($sdg11_ppa7_details)) {
                                foreach ($sdg11_ppa7_details as $sdg11_ppa7): ?>
                                Title of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_pedestrian_priority"
                                data-other-table="" data-field="title_ppa" data-other-value="<?php echo $sdg11_ppa7['title']; ?>" value="<?php echo $sdg11_ppa7['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa7['id'])): ?>data-row-id="<?php echo $sdg11_ppa7['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Short Description of the PPA: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_pedestrian_priority"
                                        data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg11_ppa7['short_description']; ?>" value="<?php echo $sdg11_ppa7['short_description']; ?>"
                                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa7['id'])): ?>data-row-id="<?php echo $sdg11_ppa7['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Total Cost: <input type="text" class="editable-field sdg11-text" data-table="tb_ppa_pedestrian_priority"
                                        data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg11_ppa7['cost']; ?>" value="<?php echo $sdg11_ppa7['cost']; ?>"
                                        data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php if (!empty($sdg11_ppa7['id'])): ?>data-row-id="<?php echo $sdg11_ppa7['id']; ?>"<?php endif; ?> <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>>
                                <br>
                                Fund Source: <span class="sdg11-text"><?php echo $sdg11_ppa7['fund']; ?></span><br><br>
                                <?php endforeach;
                                    } else {
                                        echo "<em>No ppa data found.</em><br><br>";
                                    }
                                ?>

                            <br><br>


                        <b>11.5.8 Local authority collaboration regarding planning and<br>
                            development</b><br><br>
                        Work with local authorities to address planning issues and<br>
                        development, including ensuring that local residents are able to access<br>
                        affordable housing<br><br>
                        Total number of collaborations with local authority for the affordable
                        housing for employees and students:<input type="number" class="editable-field sdg11-text" data-table="tb_authority_collab" data-field="collab_count" data-other-value="<?php echo $collab_count; ?>" value="<?php echo $collab_count; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br><br>

                    <br><br>

                    <b>11.5.9 Planning development-new build standards</b><br>
                        Build new buildings to sustainable standards. This could be policies<br>
                        and practices that the campus chose to adhere to, or from evidence of<br>
                        prior development.<br><br>
                        Total number of policies and/or plans in adhering to sustainable
                        standards of new builds:<input type="number" class="editable-field sdg11-text" data-table="tb_new_standards" data-field="total_policy" data-other-value="<?php echo $total_policy; ?>" value="<?php echo $total_policy; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br><br>
                        Total number of campus practices for sustainable standards of new builds:<input type="number" class="editable-field sdg11-text" data-table="tb_new_standards" data-field="total_campus_prac" data-other-value="<?php echo $total_campus_prac; ?>" value="<?php echo $total_campus_prac; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>

                    <br><br>

                   <b>11.5.10 Build on brownfield sites</b><br>
                        Build on brownfield sites, where possible. This could be policies and<br>
                        practices that the campus chose to adhere to, or from evidence of prior<br>
                        development.<br><br>
                        Total number of policies and/or plans in building infrastructure on
                        brownfield sites:<input type="number" class="editable-field sdg11-text" data-table="tb_brownfield" data-field="total_policy" data-other-value="<?php echo $brwn_field_policy; ?>" value="<?php echo $brwn_field_policy; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br><br>
                        Total number of campus infrastructure built on brownfield sites:<input type="number" class="editable-field sdg11-text" data-table="tb_brownfield" data-field="campus_infrastruct" data-other-value="<?php echo $campus_infrastruct; ?>" value="<?php echo $campus_infrastruct; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        Total Cost:<input type="text" class="editable-field sdg11-text" data-table="tb_brownfield" data-field="total_cost" data-other-value="<?php echo $brwn_field_cost; ?>" value="<?php echo $brwn_field_cost; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="11" <?php echo getSDG11ReportLockedAttributes($isSDG11ReportLocked); ?>><br>
                        Fund Source: <span class="sdg11-text"><?php echo $brwn_field_source; ?></span><br>

                    </td>
                    <td><span class="sdg11-text"><?php echo $fifth_points;?></span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg11-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg11-back-btn"><i class="fas fa-arrow-left"></i></button>

    <script>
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
        
        function downloadPDF() {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                alert("Error: jsPDF library is not loaded!");
                return;
            }
            
            // Get filter values
            const year = document.getElementById('year').value;
            const campus = document.getElementById('campusFilter')?.value;
            const isCSD = '<?php echo $_SESSION['campus']; ?>' === 'CSD';

            // Validate filters
            if (!year) {
                showAlert("Please select a year before downloading the report.");
                return;
            }

            if (isCSD && !campus) {
                showAlert("Please select a campus before downloading the report.");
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
            const selectedCampus = campus || '<?php echo $_SESSION['campus']; ?>';
            const headerText = `Sustainability @ ${selectedCampus} Campus (FY ${year})`;
            const subHeaderText = "SDG 11 Sustainable Cities and Communities";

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

            const spans = clonedTable.querySelectorAll('span.sdg11-text');
            spans.forEach(span => {
                const value = span.textContent || '-';
                const textNode = document.createTextNode(value);
                span.parentNode.replaceChild(textNode, span);
            });

            // Handle bullet points with proper spacing
            const bulletPoints = clonedTable.querySelectorAll('.bullet-point-item');
            bulletPoints.forEach(item => {
                // Ensure each bullet point item has a line break after it
                if (!item.querySelector('br')) {
                    item.appendChild(document.createElement('br'));
                }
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
                    0: { cellWidth: 11 },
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

                        // "SDG 11 Sustainable Cities and Communities" with yellow background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(255, 215, 0); // SDG 11 yellow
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
            doc.save(`SDG 11 Report (FY ${year}).pdf`);
        }

       function goBack() {
            window.location.href = "report.php";
        }

        function filterData() {
            // Get selected year
            const year = document.getElementById('year').value;
            
            // Get current URL
            let url = new URL(window.location.href);
            
            // Update or remove year parameter
            if (year) {
                url.searchParams.set('year', year);
            } else {
                url.searchParams.delete('year');
            }
            
            // Only handle campus parameter if user is in CSD session
            const isCSD = '<?php echo $_SESSION['campus']; ?>' === 'CSD';
            if (isCSD) {
                const campus = document.getElementById('campusFilter').value;
                if (campus) {
                    url.searchParams.set('campus', campus);
                } else {
                    url.searchParams.delete('campus');
                }
            }
            
            // Add loading state to selects
            const yearSelect = document.getElementById('year');
            yearSelect.style.opacity = '0.7';
            yearSelect.style.cursor = 'wait';
            
            if (isCSD) {
                const campusSelect = document.getElementById('campusFilter');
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

            setTimeout(() => {
                filterContainer.style.transition = 'all 0.3s ease';
                filterContainer.style.opacity = '1';
                filterContainer.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
           <script src="/backend/sdg_update_report_JavaScript"></script>
     <script src="/backend/sdg_update_report_JavaScript"></script>
     <script>
     // Disable inputs when a campus group is selected (CSD or group options)
     (function() {
        const campusSelect = document.getElementById('campusFilter');
        function toggleInputsForCampus() {
            const campusVal = campusSelect ? campusSelect.value : '<?php echo $_SESSION['campus']; ?>';
            const isGroup = (campusVal === 'CSD' || campusVal === 'PABLO_BORBON_CAMPUSES' || campusVal === 'ALANGILAN_CAMPUSES');
            document.querySelectorAll('input.editable-field').forEach(inp => {
                inp.disabled = isGroup || <?php echo $isSDG11ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
     })();

     // Save-on-edit for SDG11 inline fields and recompute totals for library section
     document.addEventListener('change', async function(e) {
        const input = e.target;
        if (!input || !input.classList) return;
        const isEditable = input.classList.contains('editable-field');
        if (!isEditable) return;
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
                if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Save failed', text: msg, confirmButtonColor: '#FD9800' });
                return;
            }
            input.dataset.otherValue = value;
            // If a library male/female field changed, recompute and display totals
            const internalSpan = document.getElementById('internalTotalSpan');
            const guestsSpan = document.getElementById('guestsTotalSpan');
            const museumInternalSpan = document.getElementById('museumInternalSpan');
            const museumGuestsSpan = document.getElementById('museumGuestsSpan');
            const flexibleTotalSpan = document.getElementById('flexibleTotalSpan');
            const remoteTotalSpan = document.getElementById('remoteTotalSpan');
            const condensedTotalSpan = document.getElementById('condensedTotalSpan');
            if (internalSpan || guestsSpan || museumInternalSpan || museumGuestsSpan || flexibleTotalSpan || remoteTotalSpan || condensedTotalSpan) {
                const maleInternal = parseFloat((document.querySelector('input[data-field="male_internal"]')?.value || '0')) || 0;
                const femaleInternal = parseFloat((document.querySelector('input[data-field="female_internal"]')?.value || '0')) || 0;
                const maleGuests = parseFloat((document.querySelector('input[data-field="male_guests"]')?.value || '0')) || 0;
                const femaleGuests = parseFloat((document.querySelector('input[data-field="female_guests"]')?.value || '0')) || 0;
                const maleMuseumInternal = parseFloat((document.querySelector('input[data-field="int_male"]')?.value || '0')) || 0;
                const femaleMuseumInternal = parseFloat((document.querySelector('input[data-field="int_female"]')?.value || '0')) || 0;
                const maleMuseumGuests = parseFloat((document.querySelector('input[data-field="male_guest"]')?.value || '0')) || 0;
                const femaleMuseumGuests = parseFloat((document.querySelector('input[data-field="female_guest"]')?.value || '0')) || 0;
                const maleFlexible = parseFloat((document.querySelector('input[data-field="male_flexible_employees"]')?.value || '0')) || 0;
                const femaleFlexible = parseFloat((document.querySelector('input[data-field="female_flexible_employees"]')?.value || '0')) || 0;
                const maleRemote = parseFloat((document.querySelector('input[data-field="male_remote_employees"]')?.value || '0')) || 0;
                const femaleRemote = parseFloat((document.querySelector('input[data-field="female_remote_employees"]')?.value || '0')) || 0;
                const maleCondensed = parseFloat((document.querySelector('input[data-field="male_condensed_week_employees"]')?.value || '0')) || 0;
                const femaleCondensed = parseFloat((document.querySelector('input[data-field="female_condensed_week_employees"]')?.value || '0')) || 0;
                if (internalSpan) internalSpan.textContent = String(maleInternal + femaleInternal);
                if (guestsSpan) guestsSpan.textContent = String(maleGuests + femaleGuests);
                if (museumInternalSpan) museumInternalSpan.textContent = String(maleMuseumInternal + femaleMuseumInternal);
                if (museumGuestsSpan) museumGuestsSpan.textContent = String(maleMuseumGuests + femaleMuseumGuests);
                if (flexibleTotalSpan) flexibleTotalSpan.textContent = String(maleFlexible + femaleFlexible);
                if (remoteTotalSpan) remoteTotalSpan.textContent = String(maleRemote + femaleRemote);
                if (condensedTotalSpan) condensedTotalSpan.textContent = String(maleCondensed + femaleCondensed);
            }
            if (window.Swal && Swal.fire) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Saved', showConfirmButton: false, timer: 1000 });
            }
        } catch (err) {
            if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Network error', text: 'Please retry.', confirmButtonColor: '#FD9800' });
        }
     });
     </script>
        <script>  // Add this script at the end of your page
    <?php if ($campus === 'CSD') : ?>
        document.querySelectorAll('input').forEach(input => {
        input.disabled = true;
      });
    <?php endif; ?>
    </script>

    <!-- SweetAlert2 Modal for Lock Notification -->
    <?php if ($isSDG11ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '🔒 SDG11 Report Locked',
                text: 'This SDG11 report is currently locked for the selected year and campus. Data cannot be modified.',
                icon: 'warning',
                confirmButtonText: 'OK',
                confirmButtonColor: '#FD9800',
                allowOutsideClick: false
            });
        });
    </script>
    <?php endif; ?>
</body>

</html>