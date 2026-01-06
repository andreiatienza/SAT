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

// Check if SDG13 report should be locked when filtered by year
$isSDG13ReportLocked = isSDG13ReportLocked($campus, $selectedYear, $conn);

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
    <link rel="shortcut icon" href="../../../assets/images/sdg-icons/g13.png" type="image/x-icon">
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
            border: 2px solid #3e7e45;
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
            border-color: #3e7e45;
        }

        .filter-container select:focus {
            border-color: #3e7e45;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.2);
        }

        .filter-button {
            background-color: #3e7e45;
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
            background-color: #3e7e45;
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
            color: #3e7e45;
            width: auto;
            display: inline-block;
        }

        .editable-field:focus {
            outline: none;
            border-bottom: 2px solid #3e7e45;
        }

        .editable-field:hover {
            background-color: #3e7e45;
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

        /* NEW STYLES FOR CONSISTENT FONT RENDERING */
        .bullet-point-list {
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }
        
        .bullet-point-item {
            margin: 0 0 0.2em 0;
            padding: 0;
            display: flex;
            align-items: baseline;
        }
        
        .bullet-point {
            font-family: inherit;
            display: inline-block;
            width: 1.5em;
            text-align: center;
        }

        .label-text, .value-text {
            font-family: inherit;
        }
        
        .compact-cell {
            line-height: 1.2;
        }

        /* Hover effects for editable and locked fields */
        .editable-field:hover:not([disabled]):not([readonly]) {
            background-color: rgba(63, 126, 68, 0.4);
            color: white;
            cursor: pointer;
            border-radius: 5px;
        }

        .editable-field:focus:hover:not([disabled]):not([readonly]) {
            background-color: rgba(63, 126, 68, 0.4);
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
<?php include('sdg13_report_backend.php'); ?>

<body>
    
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
            <select name="campus" id="campusFilter" class="form-select" style="padding: 8px 12px; border: 2px solid #3f7e44; border-radius: 6px; font-size: 14px; color: #333; background-color: white; cursor: pointer; transition: all 0.3s ease; outline: none; min-width: 120px;" onchange="filterData()">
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
    
    <div id="report-content" <?php echo $isSDG13ReportLocked ? 'class="sdg13-report-locked"' : ''; ?>>
        <h1 style="background-color: #3e7e45; color: white;">SDG 13 Climate Action</h1>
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
                    <td>13.1 </td>
                    <td>Research on climate action </td>
                    <td><b>13.1.1 Research on climate action </b><br><br>
                        Total number of research on climate action: <span
                            class="sdg13-text"><?php echo $total_research_on_climate_action; ?></span><br><br>
                        <?php
                        // Check if the research array has data
                        if (!empty($sdg13_research)) {
                            foreach ($sdg13_research as $research_sdg13): ?>
                                Title of research: <input type="text" class="editable-field sdg13-text" data-table="tb_researches"
                                data-other-table="" data-field="title_of_research"
                                <?php if (!empty($research_sdg13['id'])): ?>data-row-id="<?php echo $research_sdg13['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg13['title']; ?>" value="<?php echo $research_sdg13['title']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>><br>
                                
                                Author: <input type="text" class="editable-field sdg13-text" data-table="tb_researches"
                                data-other-table="" data-field="author"
                                <?php if (!empty($research_sdg13['id'])): ?>data-row-id="<?php echo $research_sdg13['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg13['author']; ?>" value="<?php echo $research_sdg13['author']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>><br>
                                
                                Year of publication: <input type="text" class="editable-field sdg13-text" data-table="tb_researches"
                                data-other-table="" data-field="year_of_publication"
                                <?php if (!empty($research_sdg13['id'])): ?>data-row-id="<?php echo $research_sdg13['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg13['year']; ?>" value="<?php echo $research_sdg13['year']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>><br>
                                
                                Total number of citations: <input type="text" class="editable-field sdg13-text" data-table="tb_researches"
                                data-other-table="" data-field="total_citations"
                                <?php if (!empty($research_sdg13['id'])): ?>data-row-id="<?php echo $research_sdg13['id']; ?>"<?php endif; ?>
                                data-other-value="<?php echo $research_sdg13['citations']; ?>" value="<?php echo $research_sdg13['citations']; ?>"
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>><br><br>
                            <?php endforeach;
                        } else {
                            echo "<em>No research data found.</em>";
                        }
                        ?>
                    </td>
                    <td><span class="sdg13-text"><?php echo $total_climate_action_points; ?></span></td>
                </tr>

                <tr>
                    <td>13.2 </td>
                    <td>Low-carbon energy use</td>
                    <td><b>13.2.1 Low carbon energy tracking and usage</b><br><br>
                        Measure the amount of low carbon energy used across the university<br><br>
                        Total amount of energy generated from low carbon sources: <span class="sdg13-text"><?php echo $total_carb_sources; ?></span> (kWh)<br><br>
                        <div class="bullet-point-list">
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">January:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_jan" data-other-value="<?php echo $gen_jan; ?>" value="<?php echo $gen_jan; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">February:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_feb" data-other-value="<?php echo $gen_feb; ?>" value="<?php echo $gen_feb; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">March:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_mar" data-other-value="<?php echo $gen_mar; ?>" value="<?php echo $gen_mar; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">April:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_apr" data-other-value="<?php echo $gen_apr; ?>" value="<?php echo $gen_apr; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">May:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_may" data-other-value="<?php echo $gen_may; ?>" value="<?php echo $gen_may; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">June:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_jun" data-other-value="<?php echo $gen_jun; ?>" value="<?php echo $gen_jun; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">July:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_jul" data-other-value="<?php echo $gen_jul; ?>" value="<?php echo $gen_jul; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">August:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_aug" data-other-value="<?php echo $gen_aug; ?>" value="<?php echo $gen_aug; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">September:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_sep" data-other-value="<?php echo $gen_sep; ?>" value="<?php echo $gen_sep; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">October:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_oct" data-other-value="<?php echo $gen_oct; ?>" value="<?php echo $gen_oct; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">November:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_nov" data-other-value="<?php echo $gen_nov; ?>" value="<?php echo $gen_nov; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">December:</div>
                                <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="gen_dec" data-other-value="<?php echo $gen_dec; ?>" value="<?php echo $gen_dec; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            </div>
                        </div>

                        <br>

                        Total amount of low carbon energy utilized: <span class="sdg13-text"><?php echo $total_carb_utilized; ?></span> (kWh)<br><br>
                        <div class="bullet-point-list">
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">January:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_jan" data-other-value="<?php echo $uti_jan; ?>" value="<?php echo $uti_jan; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">February:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_feb" data-other-value="<?php echo $uti_feb; ?>" value="<?php echo $uti_feb; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">March:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_mar" data-other-value="<?php echo $uti_mar; ?>" value="<?php echo $uti_mar; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">April:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_apr" data-other-value="<?php echo $uti_apr; ?>" value="<?php echo $uti_apr; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">May:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_may" data-other-value="<?php echo $uti_may; ?>" value="<?php echo $uti_may; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">June:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_jun" data-other-value="<?php echo $uti_jun; ?>" value="<?php echo $uti_jun; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">July:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_jul" data-other-value="<?php echo $uti_jul; ?>" value="<?php echo $uti_jul; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">August:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_aug" data-other-value="<?php echo $uti_aug; ?>" value="<?php echo $uti_aug; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">September:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_sep" data-other-value="<?php echo $uti_sep; ?>" value="<?php echo $uti_sep; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">October:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_oct" data-other-value="<?php echo $uti_oct; ?>" value="<?php echo $uti_oct; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">November:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_nov" data-other-value="<?php echo $uti_nov; ?>" value="<?php echo $uti_nov; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                        <div class="bullet-point-item">
                            <div class="bullet-point">•</div>
                            <div class="label-text">December:</div>
                            <input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="uti_dec" data-other-value="<?php echo $uti_dec; ?>" value="<?php echo $uti_dec; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                        </div>
                    </div>
                        <br>

                        Total equivalent amount of consumption:<input type="number" class="editable-field sdg13-text" data-table="tb_low_carbon" data-field="total_consump" data-other-value="<?php echo $total_consump; ?>" value="<?php echo $total_consump; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>(in Php)<br><br>
                        <input type="number" step="0.01" class="editable-field sdg13-text" 
                        data-table="tb_low_carbon" 
                        data-field="precent_energy" 
                        data-other-value="<?php echo number_format($avg_percent_energy, 2); ?>"  
                        value="<?php echo number_format($avg_percent_energy, 2); ?>" 
                        data-year="<?php echo $selectedYear; ?>" 
                        data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>% of campus total energy used was from low carbon sources<br>
                    </td>
                    <td><span class="sdg13-text"><?php echo $second_points; ?></span></td>
                </tr>

                <tr>
                    <td>13.3 </td>
                    <td>Environmental education measures </td>
                    <td><b>13.3.1 Local education programme on climate</b><br><br>
                        Provide local education programmes or campaigns on climate change<br>
                        risks, impacts, mitigation, adaptation, impact reduction and early<br>
                        warning<br><br>
                        Total number of local education programme on climate change: <span class="sdg13-text"><?php echo $sdg13_ppa1_total_local_education_climate_change; ?></span><br><br>
                       <?php
                         if (!empty($sdg13_ppa1_details)) {
                        foreach ($sdg13_ppa1_details as $sdg13_ppa1): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg13_ppa1['title']; ?>" value="<?php echo $sdg13_ppa1['title']; ?>"
                                <?php if (!empty($sdg13_ppa1['id'])): ?>data-row-id="<?php echo $sdg13_ppa1['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.1" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg13_ppa1['description']; ?>" value="<?php echo $sdg13_ppa1['description']; ?>"
                                <?php if (!empty($sdg13_ppa1['id'])): ?>data-row-id="<?php echo $sdg13_ppa1['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.1" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg13_ppa1['cost']; ?>" value="<?php echo $sdg13_ppa1['cost']; ?>"
                                <?php if (!empty($sdg13_ppa1['id'])): ?>data-row-id="<?php echo $sdg13_ppa1['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.1" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                    Fund Source: <span class="sdg13-text"><?php echo $sdg13_ppa1['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                   <b>13.3.2 Climate Action Plan, shared</b><br><br>
                        Have a university Climate Action plan, shared with local government<br>
                        and local community groups<br><br>

                    <b>13.3.3 Co-operative planning for climate change disasters</b><br>
                        Participate in co-operative planning for climate change disasters, that<br>
                        may include the displacement of people both within a country and<br>
                        across borders, working with government<br><br>
                        Total number or partnerships/engagements with LGU in planning for<br>
                        climate change induced disasters: <span class="sdg13-text"><?php echo $sdg13_ppa2_total_partnerships; ?></span><br><br>
                        <?php
                         if (!empty($sdg13_ppa2_details)) {
                        foreach ($sdg13_ppa2_details as $sdg13_ppa2): ?>
                        Title of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg13_ppa2['title']; ?>" value="<?php echo $sdg13_ppa2['title']; ?>"
                                <?php if (!empty($sdg13_ppa2['id'])): ?>data-row-id="<?php echo $sdg13_ppa2['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.3" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg13_ppa2['description']; ?>" value="<?php echo $sdg13_ppa2['description']; ?>"
                                <?php if (!empty($sdg13_ppa2['id'])): ?>data-row-id="<?php echo $sdg13_ppa2['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.3" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg13_ppa2['cost']; ?>" value="<?php echo $sdg13_ppa2['cost']; ?>"
                                <?php if (!empty($sdg13_ppa2['id'])): ?>data-row-id="<?php echo $sdg13_ppa2['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.3" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                    Fund Source: <span class="sdg13-text"><?php echo $sdg13_ppa2['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    <b>13.3.4 Inform and support government</b><br>
                        Inform and support local or regional government in local climate<br>
                        change disaster or risk early warning and monitoring<br><br>
                        Total number of partnership/engagement with the LGU for risk warning<br>
                        and monitoring: <span class="sdg13-text"><?php echo $sdg13_ppa3_total_partnerships; ?></span><br><br>
                         <?php
                         if (!empty($sdg13_ppa3_details)) {
                        foreach ($sdg13_ppa3_details as $sdg13_ppa3): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg13_ppa3['title']; ?>" value="<?php echo $sdg13_ppa3['title']; ?>"
                                <?php if (!empty($sdg13_ppa3['id'])): ?>data-row-id="<?php echo $sdg13_ppa3['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.4" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg13_ppa3['description']; ?>" value="<?php echo $sdg13_ppa3['description']; ?>"
                                <?php if (!empty($sdg13_ppa3['id'])): ?>data-row-id="<?php echo $sdg13_ppa3['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.4" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg13_ppa3['cost']; ?>" value="<?php echo $sdg13_ppa3['cost']; ?>"
                                <?php if (!empty($sdg13_ppa3['id'])): ?>data-row-id="<?php echo $sdg13_ppa3['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.4" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                    Fund Source: <span class="sdg13-text"><?php echo $sdg13_ppa3['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    
                    <b>13.3.5 Environmental education collaborate with NGO</b><br>
                        Collaborate with NGOs on climate adaptation<br><br>
                        Total number of PPAs in environmental education implemented in<br>
                        partnership with NGO: <span class="sdg13-text"><?php echo $sdg13_ppa4_total_education_ngos; ?></span><br><br>
                          <?php
                         if (!empty($sdg13_ppa4_details)) {
                        foreach ($sdg13_ppa4_details as $sdg13_ppa4): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg13_ppa4['title']; ?>" value="<?php echo $sdg13_ppa4['title']; ?>"
                                <?php if (!empty($sdg13_ppa4['id'])): ?>data-row-id="<?php echo $sdg13_ppa4['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.5" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg13_ppa4['description']; ?>" value="<?php echo $sdg13_ppa4['description']; ?>"
                                <?php if (!empty($sdg13_ppa4['id'])): ?>data-row-id="<?php echo $sdg13_ppa4['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.5" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg13_ppa4['cost']; ?>" value="<?php echo $sdg13_ppa4['cost']; ?>"
                                <?php if (!empty($sdg13_ppa4['id'])): ?>data-row-id="<?php echo $sdg13_ppa4['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.3.5" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg13-text"><?php echo $sdg13_ppa4['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    </td>
                    <td><span class="sdg13-text"><?php echo $third_points; ?></span></td>
                </tr>

                <tr>
                    <td>13.4</td>
                    <td>Disaster risk reduction management</td>
                    <td><b>13.4.1 Programs relative to DRRM</b><br>
                        Have campus projects, programs and activities for DRRM<br><br>
                        Total number of PPAs for DRRM: <span class="sdg13-text"><?php echo $sdg13_ppa5_total_drrm; ?></span><br><br>
                          <?php
                         if (!empty($sdg13_ppa5_details)) {
                        foreach ($sdg13_ppa5_details as $sdg13_ppa5): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="title" data-other-value="<?php echo $sdg13_ppa5['title']; ?>" value="<?php echo $sdg13_ppa5['title']; ?>"
                                <?php if (!empty($sdg13_ppa5['id'])): ?>data-row-id="<?php echo $sdg13_ppa5['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.4.1" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $sdg13_ppa5['description']; ?>" value="<?php echo $sdg13_ppa5['description']; ?>"
                                <?php if (!empty($sdg13_ppa5['id'])): ?>data-row-id="<?php echo $sdg13_ppa5['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.4.1" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg13-text" data-table="tb_ppa_details"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg13_ppa5['cost']; ?>" value="<?php echo $sdg13_ppa5['cost']; ?>"
                                <?php if (!empty($sdg13_ppa5['id'])): ?>data-row-id="<?php echo $sdg13_ppa5['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13.4.1" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg13-text"><?php echo $sdg13_ppa5['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                        13.4.2 Available technology for DRRM<br>
                        This includes all the available technology (hardware and software) of<br>
                        the campus for DRRM<br><br>
                        Total number of available technology: <span class="sdg13-text"><?php echo $total_avail_techno; ?></span><br><br>
                       
                          <?php
                         if (!empty($avail_techno_details)) {
                        foreach ($avail_techno_details as $tech_dets): ?>
                            Name/Title of technology: <input type="text" class="editable-field sdg13-text" data-table="tb_avail_techno_content"
                                data-other-table="" data-field="title_techno" data-other-value="<?php echo $tech_dets['title']; ?>" value="<?php echo $tech_dets['title']; ?>"
                                <?php if (!empty($tech_dets['id'])): ?>data-row-id="<?php echo $tech_dets['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_avail_techno_content"
                                data-other-table="" data-field="short_description" data-other-value="<?php echo $tech_dets['description']; ?>" value="<?php echo $tech_dets['description']; ?>"
                                <?php if (!empty($tech_dets['id'])): ?>data-row-id="<?php echo $tech_dets['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg13-text" data-table="tb_avail_techno_content"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $tech_dets['cost']; ?>" value="<?php echo $tech_dets['cost']; ?>"
                                <?php if (!empty($tech_dets['id'])): ?>data-row-id="<?php echo $tech_dets['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg13-text"><?php echo $tech_dets['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 

                    </td>
                    <td><span class="sdg13-text"><?php echo $disaster_points; ?></span></td>
                </tr>

                <tr>
                    <td></td>
                    <td></td>
                    <td><b>13.4.3 Proportion of students living in disaster prone area</b><br><br>
                        Total number of students living in disaster prone area:<input type="number" class="editable-field sdg13-text" data-table="tb_disaster_prone_data" data-field="total_students" data-other-value="<?php echo $total_prone_disasters; ?>" value="<?php echo $total_prone_disasters; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>><br><br>
                         <input type="number" class="editable-field sdg13-text" data-table="tb_disaster_prone_data" data-field="percentage_in_disaster_prone" data-other-value="<?php echo $percentage_stud_disaster; ?>" value="<?php echo $percentage_stud_disaster; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>% of the total student population lives in disaster prone areas.<br><br>
                        <b>13.4.4 Proportion of employees living in disaster prone area</b><br><br>
                        Total number of employees living in disaster prone area:<input type="number" class="editable-field sdg13-text" data-table="tb_employee_disaster_prone_data" data-field="total_employees" data-other-value="<?php echo $total_emp_prone_disasters; ?>" value="<?php echo $total_emp_prone_disasters; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>><br><br>
                         <input type="number" class="editable-field sdg13-text" data-table="tb_employee_disaster_prone_data" data-field="percentage_in_disaster_prone" data-other-value="<?php echo $percentage_emp_disaster; ?>" value="<?php echo $percentage_emp_disaster; ?>" data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>% of the total employee population lives in disaster prone areas. <br>

                    </td>
                    <td><span class="sdg13-text"><?php echo $fourth_points; ?></span></td>
                </tr>

                <tr>
                    <td>13.5</td>
                    <td>5 Commitment to carbon neutral campus</td>
                    <td><b>13.5.1 Commitment to carbon neutral campus</b><br>
                        Have a target date by which it will become carbon neutral according to<br>
                        the Greenhouse Gas Protocols.<br><br>
                        In order to be a carbon neutral university, the university must identify<br>
                        its sources of emissions, set reduction targets, and implement<br>
                        measures to reduce its emissions.<br><br>
                        Does your campus have a commitment to be a carbon neutral<br>
                        campus? <span class="sdg13-text"><?php echo $ppa6_is_carbon_neutral; ?></span><br>
                        <div class="bullet-point-list">
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">Yes</div>
                            </div>
                            <div class="bullet-point-item">
                                <div class="bullet-point">•</div>
                                <div class="label-text">No</div>
                            </div>
                        </div>
                        <br>
                        Total number of PPAs implemented in accordance to the<br>
                        commitment: <span class="sdg13-text"><?php echo $ppa6_total_ppa; ?></span><br><br>
                          <?php
                         if (!empty($ppa6_details)) {
                        foreach ($ppa6_details as $sdg13_ppa6): ?>
                            Title of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_carbon_neutral_content"
                                data-other-table="" data-field="ppa_title" data-other-value="<?php echo $sdg13_ppa6['title']; ?>" value="<?php echo $sdg13_ppa6['title']; ?>"
                                <?php if (!empty($sdg13_ppa6['id'])): ?>data-row-id="<?php echo $sdg13_ppa6['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Short Description of the PPA: <input type="text" class="editable-field sdg13-text" data-table="tb_carbon_neutral_content"
                                data-other-table="" data-field="short_decsription" data-other-value="<?php echo $sdg13_ppa6['description']; ?>" value="<?php echo $sdg13_ppa6['description']; ?>"
                                <?php if (!empty($sdg13_ppa6['id'])): ?>data-row-id="<?php echo $sdg13_ppa6['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                             Total Cost: <input type="text" class="editable-field sdg13-text" data-table="tb_carbon_neutral_content"
                                data-other-table="" data-field="total_cost" data-other-value="<?php echo $sdg13_ppa6['cost']; ?>" value="<?php echo $sdg13_ppa6['cost']; ?>"
                                <?php if (!empty($sdg13_ppa6['id'])): ?>data-row-id="<?php echo $sdg13_ppa6['id']; ?>"<?php endif; ?>
                                data-year="<?php echo $selectedYear; ?>" data-sdg-id="13" <?php echo getSDG13ReportLockedAttributes($isSDG13ReportLocked); ?>>
                            <br>
                            Fund Source: <span class="sdg13-text"><?php echo $sdg13_ppa6['fund']; ?></span><br><br>
                    <?php endforeach;
                    } else {
                        echo "<em>No ppa data found.</em><br><br>";
                    }
                    ?> 
                    </td>
                    <td><span class="sdg13-text"><?php echo $last_points; ?></span></td>
                </tr>
            </tbody>
        </table>
    </div>

    <button type="button" onclick="downloadPDF()" class="sdg13-icon-btn"><i class="fas fa-download"></i></button>
    <button type="button" onclick="goBack()" class="sdg13-back-btn"><i class="fas fa-arrow-left"></i></button>


    <script>
        function downloadPDF() {
            if (!window.jspdf || !window.jspdf.jsPDF) {
                alert("Error: jsPDF library is not loaded!");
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
            const year = document.getElementById('year').value || new Date().getFullYear();
            const selectedCampusForHeader = (function(){
                const isCSD = '<?php echo $_SESSION['campus']; ?>' === 'CSD';
                const campusFilter = document.getElementById('campusFilter');
                return isCSD ? (campusFilter?.value || '') : '<?php echo $_SESSION['campus']; ?>';
            })();
            const headerText = `Sustainability @ ${selectedCampusForHeader} Campus (FY ${year})`;
            const subHeaderText = "SDG 13 Climate Action";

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

            const spans = clonedTable.querySelectorAll('span.sdg13-text');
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
                    0: { cellWidth: 10 },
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

                        // "SDG 13 Climate Action" with green background
                        const textWidth = doc.getTextWidth(subHeaderText);
                        const textHeight = 4;
                        const x = data.settings.margin.left;
                        const y = 24;

                        doc.setFillColor(76, 175, 80); // SDG 13 green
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
            doc.save(`SDG 13 Report (FY ${year}).pdf`);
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
                inp.disabled = isGroup || <?php echo $isSDG13ReportLocked ? 'true' : 'false'; ?>;
            });
        }
        if (campusSelect) campusSelect.addEventListener('change', toggleInputsForCampus);
        toggleInputsForCampus();
     })();

     // Save-on-edit for SDG13 inline fields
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
                if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Save failed', text: msg, confirmButtonColor: '#3F7E44' });
                return;
            }
            input.dataset.otherValue = value;
            if (window.Swal && Swal.fire) {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Saved', showConfirmButton: false, timer: 1000 });
            }
        } catch (err) {
            if (window.Swal && Swal.fire) Swal.fire({ icon: 'error', title: 'Network error', text: 'Please retry.', confirmButtonColor: '#3F7E44' });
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
    <?php if ($isSDG13ReportLocked): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: '🔒 SDG13 Report Locked',
                text: 'This SDG13 report is currently locked for the selected year and campus. Data cannot be modified.',
                icon: 'warning',
                confirmButtonText: 'OK',
                confirmButtonColor: '#3F7E44',
                allowOutsideClick: false
            });
        });
    </script>
    <?php endif; ?>
</body>

</html>