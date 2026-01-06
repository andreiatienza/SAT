<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error_log.txt');

session_start();

$main_campuses = [
    'ALANGILAN' => ['ALANGILAN', 'LOBO', 'MABINI', 'BALAYAN'],
    'PABLO BORBON' => ['PABLO BORBON', 'LEMERY', 'ROSARIO', 'SAN JUAN'],
    'LIPA' => ['LIPA'],
    'JPLPC-MALVAR' => ['JPLPC-MALVAR'],
    'ARASOF-NASUGBU' => ['ARASOF-NASUGBU'],
    'ABOITIZ-LIMA' => ['ABOITIZ-LIMA'],
];
$current_main = $_SESSION['campus'];
$sub_campuses = $main_campuses[$current_main] ?? [$current_main];

if (!isset($_SESSION['sr_code']) && isset($_SESSION['campus'])) {
    header('Location: ../../not_authorized.php');
    exit();
}

require __DIR__ . '/../../process/server/conn.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin SDG Dashboard</title>
    <link rel="shortcut icon" href="../../assets/images/sat/sat-logo.png" type="image/x-icon">
    <link rel="stylesheet" href="../../styles/admin-graphs.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">
</head>

<body>
    <div class="container-fluid">
        <div class="row flex-nowrap">
            <?php include '../../components/sidebar/sidebar.php'; ?>
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <?php
                require_once '../../process/server/conn.php';
                // require_once '../../includes/points_include.php';
                ?>
                <style>
                    body {
                        font-family: Poppins, Sans-Serif;
                    }

                    .sdg-graph-container {
                        display: flex;
                        justify-content: space-between;
                        gap: 10px;
                        margin-top: 20px;
                    }

                    .graph-bar {
                        height: 30px;
                        background-color: #4caf50;
                        border-radius: 5px;
                    }

                    .spinner {
                        position: absolute;
                        top: 50%;
                        left: 50%;
                        transform: translate(-50%, -50%);
                        z-index: 10;
                    }

                    .spinner-border {
                        width: 3rem;
                        height: 3rem;
                        border: 0.3em solid #4caf50;
                        border-right-color: transparent;
                        border-radius: 50%;
                        animation: spinner 0.75s linear infinite;
                    }

                    @keyframes spinner {
                        to {
                            transform: rotate(360deg);
                        }
                    }

                    .filter-container {
                        display: flex;
                        gap: 10px;
                        align-items: center;
                    }

                    .campus-filter,
                    .year-filter {
                        min-width: 150px;
                    }

                    .form-select:disabled {
                        background-color: #e9ecef;
                        cursor: not-allowed;
                    }
                </style>

                <div class="sdg-container-rank" style="position: relative;">
                    <div class="sdg-header-rank">
                        <h5 class="sdg-title">SDG Ranking Scores</h5>
                        <div class="filters">
                            <div class="filter-container">
                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    <div class="campus-filter">
                                        <select id="campusFilter" class="form-select">
                                            <option value="CSD">All Campuses</option>
                                            <option value="ABOITIZ-LIMA">ABOITIZ-LIMA</option>
                                            <option value="ALANGILAN">ALANGILAN</option>
                                            <option value="ALANGILAN_CAMPUSES">All (Alangilan Campuses)</option>
                                            <option value="PABLO BORBON">PABLO BORBON</option>
                                            <option value="PABLO_BORBON_CAMPUSES">All (Pablo Borbon Campuses)</option>
                                            <option value="LIPA">LIPA</option>
                                            <option value="JPLPC-MALVAR">JPLPC-MALVAR</option>
                                            <option value="ARASOF-NASUGBU">ARASOF-NASUGBU</option>
                                            <option value="LOBO">LOBO</option>
                                            <option value="MABINI">MABINI</option>
                                            <option value="BALAYAN">BALAYAN</option>
                                            <option value="LEMERY">LEMERY</option>
                                            <option value="ROSARIO">ROSARIO</option>
                                            <option value="SAN JUAN">SAN JUAN</option>
                                        </select>
                                    </div>
                                <?php elseif ($_SESSION['campus'] === 'PABLO BORBON'): ?>
                                    <div class="campus-filter">
                                        <select id="campusFilter" class="form-select">
                                            <option value="PABLO_BORBON_CAMPUSES" selected>All (Pablo Borbon Campuses)</option>
                                            <option value="PABLO BORBON">PABLO BORBON</option>
                                            <option value="LEMERY">LEMERY</option>
                                            <option value="ROSARIO">ROSARIO</option>
                                            <option value="SAN JUAN">SAN JUAN</option>
                                        </select>
                                    </div>
                                <?php elseif ($_SESSION['campus'] === 'ALANGILAN'): ?>
                                    <div class="campus-filter">
                                        <select id="campusFilter" class="form-select">
                                            <option value="ALANGILAN_CAMPUSES" selected>All (Alangilan Campuses)</option>
                                            <option value="ALANGILAN">ALANGILAN</option>
                                            <option value="LOBO">LOBO</option>
                                            <option value="MABINI">MABINI</option>
                                            <option value="BALAYAN">BALAYAN</option>
                                        </select>
                                    </div>

                                <?php endif; ?>
                                <div class="year-filter">
                                    <select id="yearFilter" class="form-select">
                                        <option value="" selected disabled>Select Year</option>
                                        <?php
                                            $startYear = 2022;
                                            $currentYear = date('Y');
                                            for ($year = $startYear; $year <= $currentYear; $year++) {
                                                echo "<option value=\"$year\">$year</option>";
                                            }
                                        ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="sdg-rank-graph-body">
                        <div class="sdg-rank-graph-body-scroll">
                            <div class="sdg-rank-wrapper">
                                <div id="sdgChart"></div>
                                <div id="spinner" class="spinner" style="display: none;">
                                    <div class="spinner-border" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                <script>
                    function loadChart(year = '', campus = '') {
                        if (campus === '') {
                            campus = '<?php echo $_SESSION['campus']; ?>';
                        }

                        // Show spinner
                        document.getElementById('spinner').style.display = 'block';

                        // First, fetch available years for the selected campus
                        if (!year) {
                            const yearFilter = document.getElementById('yearFilter');
                            yearFilter.innerHTML = '<option value="" selected disabled>Loading years...</option>';
                            yearFilter.disabled = true;
                        }

                        // after data fetched:
                        yearFilter.disabled = false;

                        const url = `../../process/fetch/get_sdgs_data.php?year=${year}&campus=${campus}`;
                        fetch(url)
                            .then(response => {
                                if (!response.ok) throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                return response.json();
                            })
                            .then(data => {
                                const chartContainer = document.getElementById('sdgChart');
                                chartContainer.innerHTML = '';
                                document.getElementById('spinner').style.display = 'none'; // Hide spinner

                                if (data.error) {
                                    chartContainer.innerHTML = `<div class="alert alert-danger">Error: ${data.error}</div>`;
                                    return;
                                }

                                if (data.notice) {
                                    chartContainer.innerHTML = `<div class="alert alert-info">${data.notice}</div>`;
                                    return;
                                }

                                // Update year filter options
                                if (data.years && data.years.length > 0) {
                                    const yearFilter = document.getElementById('yearFilter');
                                    yearFilter.innerHTML = '<option value="" selected disabled>Select Year</option>';
                                    data.years.forEach(yr => {
                                        const option = document.createElement('option');
                                        option.value = yr;
                                        option.textContent = yr;
                                        yearFilter.appendChild(option);
                                    });
                                    yearFilter.disabled = false;

                                    if (year) {
                                        yearFilter.value = year;
                                    } else if (data.selectedYear) {
                                        yearFilter.value = data.selectedYear;
                                    }
                                }

                                const plotDiv = document.createElement('div');
                                plotDiv.id = 'plotlyChart';
                                chartContainer.appendChild(plotDiv);

                                // Adjust points for aggregated campus groups
                                const isAllGroup = campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES';
                                const divisor = isAllGroup ? 4 : 1;

                                if (data.campusData && Array.isArray(data.campusData)) {
                                    const adjustedCampusPoints = data.campusData.map(d => d.points / divisor);
                                    const trace = {
                                        x: data.campusData.map(d => d.campus),
                                        y: adjustedCampusPoints,
                                        type: 'bar',
                                        marker: {
                                            color: '#4C9F38'
                                        },
                                        text: adjustedCampusPoints.map(p => `${Number(p).toFixed(2)} pts`),
                                        textposition: 'outside'
                                    };

                                    Plotly.newPlot('plotlyChart', [trace], {
                                        title: `Campus Points (${data.selectedYear || 'N/A'})`,
                                        xaxis: {
                                            title: 'Campuses',
                                            tickangle: -45
                                        },
                                        yaxis: {
                                            title: 'Points'
                                        },
                                        margin: {
                                            t: 40,
                                            b: 100
                                        },
                                        responsive: true
                                    }, {
                                        displaylogo: false,
                                        displayModeBar: false
                                    });
                                } else if (data.sdgData && Array.isArray(data.sdgData)) {
                                    const sdgColors = [
                                        "#E5233D", "#DDA63A", "#4C9F38", "#C5192D", "#FF3A21",
                                        "#26BDE2", "#FCC30B", "#A21942", "#FD6925", "#DD1367",
                                        "#FD9D24", "#BF8B2E", "#3F7E44", "#0A97D9", "#56C02B",
                                        "#00689D", "#19486A"
                                    ];

                                    const barColors = data.sdgData.map(item => {
                                        const sdgNum = parseInt(item.indicator_name.replace(/\D/g, '')) - 1;
                                        return sdgNum >= 0 && sdgNum < sdgColors.length ? sdgColors[sdgNum] : '#d3d3d3';
                                    });

                                    const adjustedSdgPoints = data.sdgData.map(d => d.points / divisor);
                                    const trace = {
                                        x: data.sdgData.map(d => d.indicator_name),
                                        y: adjustedSdgPoints,
                                        type: 'bar',
                                        marker: {
                                            color: barColors
                                        },
                                        text: adjustedSdgPoints.map(p => `${Number(p).toFixed(2)} pts`),
                                        textposition: 'outside'
                                    };

                                    Plotly.newPlot('plotlyChart', [trace], {
                                        title: `SDG Ranking Scores (${data.selectedYear || 'N/A'})`,
                                        xaxis: {
                                            title: 'Sustainable Development Goals',
                                            tickangle: -45
                                        },
                                        yaxis: {
                                            title: 'Points',
                                            range: [0, Math.max(...adjustedSdgPoints) + 10]
                                        },
                                        margin: {
                                            t: 40,
                                            b: 100,
                                            l: 50,
                                            r: 30
                                        },
                                        bargap: 0.3,
                                        responsive: true
                                    }, {
                                        displaylogo: false,
                                        displayModeBar: false
                                    });
                                } else {
                                    chartContainer.innerHTML = `<div class="alert alert-info">No data available for the selected criteria.</div>`;
                                }
                            })
                            .catch(error => {
                                document.getElementById('spinner').style.display = 'none'; // Hide spinner on error
                                document.getElementById('sdgChart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;

                                // Reset and enable year filter on error
                                const yearFilter = document.getElementById('yearFilter');
                                yearFilter.innerHTML = '<option value="" selected disabled>Select Year</option>';
                                yearFilter.disabled = false;
                            });
                    }

                    // Add event listeners
                    document.addEventListener('DOMContentLoaded', function() {
                        const currentCampus = '<?php echo $_SESSION['campus']; ?>';

                        <?php if ($_SESSION['campus'] === 'CSD'): ?>
                            // For CSD users, load years when campus changes
                            document.getElementById('campusFilter').addEventListener('change', function() {
                                const campus = this.value;
                                const yearFilter = document.getElementById('yearFilter');
                                yearFilter.value = '';
                                yearFilter.disabled = false;
                                loadChart('', campus); // Load data without year to get available years
                            });

                            // Year filter event
                            document.getElementById('yearFilter').addEventListener('change', function() {
                                if (this.value) {
                                    const campusFilter = document.getElementById('campusFilter');
                                    const campus = campusFilter ? campusFilter.value : 'CSD';
                                    loadChart(this.value, campus);
                                }
                            });

                            // Initial load for CSD
                            loadChart('', 'CSD');
                        <?php elseif (in_array($_SESSION['campus'], ['ALANGILAN', 'PABLO BORBON'])): ?>
                            // For main campuses with sub-campuses
                            const campusFilter = document.getElementById('campusFilter');
                            if (campusFilter) {
                                campusFilter.addEventListener('change', function() {
                                    const campus = this.value;
                                    const yearFilter = document.getElementById('yearFilter');
                                    yearFilter.value = '';
                                    yearFilter.disabled = false;
                                    loadChart('', campus);
                                });
                            }

                            // Year filter event
                            document.getElementById('yearFilter').addEventListener('change', function() {
                                if (this.value) {
                                    const campusFilter = document.getElementById('campusFilter');
                                    const campus = campusFilter ? campusFilter.value : currentCampus;
                                    loadChart(this.value, campus);
                                }
                            });

                            // Initial load for main campuses with sub-campuses
                            loadChart('', currentCampus);
                        <?php else: ?>
                            // For campuses without sub-campuses (LIPA, JPLPC-MALVAR, ARASOF-NASUGBU, and sub-campuses)
                            loadChart('', currentCampus);

                            // Year filter event
                            document.getElementById('yearFilter').addEventListener('change', function() {
                                if (this.value) {
                                    loadChart(this.value, currentCampus);
                                }
                            });
                        <?php endif; ?>
                    });
                </script>

                <div class="sdg-container1">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg1">1</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#E5243B"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 kjJsMN">
                                        <path
                                            d="M431.4 164.72c0-9.64 7.82-17.45 17.45-17.45 9.62 0 17.41 7.81 17.41 17.45 0 9.63-7.8 17.44-17.41 17.44-9.64 0-17.45-7.81-17.45-17.44M469.2 188.88c11.83 1.07 21.11 11.02 21.11 23.16v48.33c0 3.72-3.03 6.76-6.76 6.76-3.75 0-6.76-3.04-6.76-6.76v-41.51c0-1.55-.45-3.67-3.29-3.67-1.97 0-2.38 2.09-2.45 3.42v124.43c0 5.34-4.34 9.71-9.71 9.71-5.37 0-9.73-4.36-9.73-9.71v-71.7c-.03-.79-.29-2.85-2.75-2.85h-.01c-2.48 0-2.78 2.05-2.81 2.85v71.7c0 5.34-4.32 9.71-9.7 9.71a9.71 9.71 0 01-9.72-9.71V218.61c-.06-1.33-.49-3.42-2.44-3.42-2.86 0-3.29 2.11-3.29 3.67v41.51c0 3.72-3.03 6.76-6.76 6.76s-6.75-3.04-6.75-6.76v-48.33c0-12.14 9.28-22.09 21.13-23.16.38-.05.81-.11 1.27-.11h38.11c.48.01.89.06 1.31.11M327.71 173.88c0-9.12-7.38-16.53-16.5-16.53-9.12 0-16.52 7.41-16.52 16.53 0 9.12 7.4 16.51 16.52 16.51s16.5-7.39 16.5-16.51M277.94 211.28l-13.73 44.68s-2.44 8.2 4.51 10.24c6.91 2.05 9.01-5.95 9.01-5.95l11.07-37.29s.6-2.87 2.76-2.25c2.16.61 1.35 3.68 1.35 3.68l-19.26 69.89h17.91v50.05c0 4.73 3.86 8.59 8.61 8.59s8.59-3.85 8.59-8.59v-50.05H313.65v50.05c0 4.73 3.83 8.59 8.59 8.59 4.77 0 8.62-3.85 8.62-8.59v-50.05h17.91l-19.25-69.89s-.81-3.07 1.34-3.68c2.16-.63 2.76 2.25 2.76 2.25l11.06 37.29s2.1 8 9.01 5.95c6.97-2.04 4.51-10.24 4.51-10.24l-13.73-44.68s-4.9-12.92-15.76-12.92H293.72c-10.87.01-15.78 12.92-15.78 12.92M228.82 173.88c0-9.12-7.38-16.53-16.51-16.53-9.13 0-16.51 7.41-16.51 16.53 0 9.12 7.38 16.51 16.51 16.51 9.12 0 16.51-7.39 16.51-16.51M179.04 211.28l-13.72 44.68s-2.46 8.2 4.5 10.24c6.91 2.05 9.01-5.95 9.01-5.95l11.07-37.29s.6-2.87 2.76-2.25c2.16.61 1.34 3.68 1.34 3.68l-19.26 69.89h17.91v50.05c0 4.73 3.87 8.59 8.61 8.59 4.76 0 8.6-3.85 8.6-8.59v-50.05h4.88v50.05c0 4.73 3.83 8.59 8.6 8.59s8.6-3.85 8.6-8.59v-50.05h17.91l-19.24-69.89s-.82-3.07 1.33-3.68c2.16-.63 2.76 2.25 2.76 2.25l11.05 37.29s2.11 8 9.01 5.95c6.96-2.04 4.5-10.24 4.5-10.24l-13.73-44.68s-4.89-12.92-15.76-12.92h-34.99c-10.81.01-15.74 12.92-15.74 12.92M383.16 266.29c7.6 0 13.74-6.15 13.74-13.75s-6.14-13.74-13.74-13.74c-7.6 0-13.75 6.14-13.75 13.74 0 7.6 6.15 13.75 13.75 13.75M350.21 308.99c-.67 1.61-1.22 5.02 2 6.5 3.79 1.74 5.89-1.92 5.89-1.92l7.47-23.82s1.29-1.59 1.29.05v56.09h.04c0 3.9 3.13 7.05 7.05 7.05 3.9 0 7.04-3.15 7.04-7.05v-22.14s-.4-3.13 2.12-3.13 2.13 3.13 2.13 3.13v22.14c0 3.9 3.17 7.05 7.07 7.05 3.89 0 7.06-3.15 7.06-7.05V289.8c0-1.64.87-.47.87-.47l5.85 16.31s2.55 7.29 3.33 7.61c2.64 1.11 5.7-.15 6.81-2.82.73-1.73.45-3.6-.56-5.01l.05-.05c-.17-.53-8.75-21.58-9.76-24.53-3.1-9.05-8.74-8.97-14.18-9.12-5.43-.13-8.68 0-8.68 0s-3.47-.15-10.65.07c-7.16.22-9.42 3.89-17.32 24.21-1.13 2.93-4.95 12.4-5 12.97l.08.02zM81.36 164.72c0-9.64-7.82-17.45-17.45-17.45-9.62 0-17.41 7.81-17.41 17.45 0 9.63 7.79 17.44 17.41 17.44 9.62 0 17.45-7.81 17.45-17.44M43.55 188.88c-11.82 1.07-21.11 11.02-21.11 23.16v48.33c0 3.72 3.03 6.76 6.77 6.76s6.76-3.04 6.76-6.76v-41.51c0-1.55.45-3.67 3.29-3.67 1.96 0 2.37 2.09 2.46 3.42v124.43c0 5.34 4.32 9.71 9.71 9.71 5.37 0 9.71-4.36 9.71-9.71v-71.7c.04-.79.3-2.85 2.77-2.85h.01c2.48 0 2.78 2.05 2.8 2.85v71.7c0 5.34 4.33 9.71 9.71 9.71 5.38 0 9.71-4.36 9.71-9.71V218.61c.06-1.33.5-3.42 2.45-3.42 2.86 0 3.29 2.11 3.29 3.67v41.51c0 3.72 3.03 6.76 6.76 6.76s6.76-3.04 6.76-6.76v-48.33c0-12.14-9.28-22.09-21.13-23.16-.39-.05-.81-.11-1.28-.11H44.88c-.5.01-.92.06-1.33.11">
                                        </path>
                                        <path
                                            d="M12.86 352.03c-.15 0-.32-.01-.48-.04-1.39-.26-2.3-1.6-2.03-2.99l15.48-82.07a2.54 2.54 0 012.99-2.03c1.39.26 2.3 1.6 2.03 2.99l-15.48 82.07a2.558 2.558 0 01-2.51 2.07M113.67 259.09c-.9-1.41-2.46-2.35-4.24-2.35-2.76 0-5.01 2.25-5.01 5 0 .79.49 2.19.49 2.19l13.86 25.08s.84 1.72.84 3.3v53.84h.03c0 3.76 3.03 6.78 6.78 6.78 3.74 0 6.75-3.02 6.75-6.78V324.9s-.38-3.01 2.05-3.01c2.42 0 2.04 3.01 2.04 3.01v21.25c0 3.76 3.04 6.78 6.78 6.78s6.78-3.02 6.78-6.78v-53.84c0-1.58.84-3.3.84-3.3l12.81-23.15s1.57-3.33 1.57-4.12c0-2.75-2.24-5-5.01-5-1.81 0-3.37.94-4.24 2.35l-.06-.03c-.4.35-6.81 11.77-8.93 13.88-2.24 2.26-4.24 2.01-4.24 2.01H126.9s-2.02.25-4.25-2.01c-2.14-2.12-8.53-13.54-8.94-13.88l-.04.03z">
                                        </path>
                                        <path
                                            d="M135.21 266.29c7.6 0 13.74-6.15 13.74-13.75s-6.14-13.74-13.74-13.74c-7.59 0-13.74 6.14-13.74 13.74.01 7.6 6.15 13.75 13.74 13.75M135.24 285.58l15.53 11.33 7.38 27.18h-45.84l7.39-27.18z">
                                        </path>
                                    </svg>
                                </div>
                                <p>NO POVERTY</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points1">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG1 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg1_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                // Fetch and display both total points and chart data for the latest year and default campus
                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG1Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG years:", error));

                                    // Add event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG1Data(selectedYear, selectedCampus);
                                    });

                                    const campusFilter = document.getElementById('campusFilter');
                                    if (campusFilter) {
                                        campusFilter.addEventListener('change', function() {
                                            const selectedCampus = this.value;
                                            const yearFilter = document.getElementById('yearFilter');
                                            const selectedYear = yearFilter ? yearFilter.value : '';
                                            fetchSDG1Data(selectedYear, selectedCampus);
                                        });
                                    }

                                    // Function to fetch and display SDG1 data
                                    function fetchSDG1Data(year, campus) {
                                        const url = `../../process/retrieve/sdg1_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG1 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                // Update total points (apply divisor for all-campus groups)
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points1').innerText = Number(adjusted).toFixed(2);
                                                }

                                                // Render the chart with the data
                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG1Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG data:", error));
                                    }

                                    // Function to render the SDG1 chart
                                    function renderSDG1Chart(chartData, year, campus) {
                                        // Make sure we have a chart container
                                        const chartContainer = document.getElementById('sdg1Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        // Extract data for the chart
                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        // Define colors for SDG1 (red)
                                        const barColor = "#E5233D"; // SDG1 color

                                        // Create the chart using Plotly
                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 1: No Poverty (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // if (typeof Plotly !== 'undefined') {
                                        //     Plotly.newPlot('sdg1Chart', [trace], layout, config);
                                        // } else {
                                        //     console.error('Plotly is not defined. Make sure it is included in your HTML.');
                                        // }
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg1Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg1Modal" tabindex="-1" aria-labelledby="sdg1ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #E5233D; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg1ModalLabel">SDG 1: Sub-indicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg1BarChart"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <!-- JavaScript for SDG1 Modal with Synchronized Filter -->
                            <script>
                                function loadSDG1SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg1_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg1BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg1BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg1BarChartInstance) {
                                                window.sdg1BarChartInstance.destroy();
                                            }

                                            window.sdg1BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#E5233D',
                                                        borderColor: '#6B8E23',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#E24C2C',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#E24C2C',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#E24C2C',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 1 data:", error);
                                            document.getElementById('sdg1BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg1Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG1SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg1Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg1Modal').classList.contains('show')) {
                                                loadSDG1SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg1Modal').classList.contains('show')) {
                                                loadSDG1SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart1"></canvas>
                        </div>
                        <div id="sdg1Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 1 chart with filtering
                            function loadSDG1Chart(year = '', campus = '') {
                                // Get current campus from session if not explicitly passed
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg1_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching SDG1 data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Response status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Received data:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg1Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Populate year filter
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the selected year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>';
                                        }

                                        // Handle case when no data
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                            const adjusted = data.sdgData.map(item => item.points / divisor);
                                            indicatorNames = data.sdgData.map((item, idx) => `${item.indicator_name} (${Number(adjusted[idx]).toFixed(2)} pts)`);
                                            points = adjusted;
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available'];
                                            points = [null]; // Prevents Plotly error
                                        }

                                        // Prepare chart trace
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: data.sdgData && data.sdgData.length > 0 ? 'rgb(229, 36, 59)' : '#d3d3d3'
                                            }
                                        };

                                        // Layout configuration
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 1 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering SDG1 chart with Plotly.');
                                        Plotly.newPlot('sdg1Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg1Chart').innerHTML =
                                            `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize SDG1 chart and attach filter event listeners
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document ready. Initializing SDG1 chart.');

                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current session campus:', currentCampus);

                                // Load initial chart
                                loadSDG1Chart('', currentCampus);

                                // Year filter listener
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    const selectedYear = this.value;
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                console.log(`Year changed to: ${selectedYear}`);
                                loadSDG1Chart(selectedYear, campus);
                                });

                                <?php if (in_array($_SESSION['campus'], ['CSD', 'ALANGILAN', 'PABLO BORBON'])): ?>
                                    // Campus filter listener (CSD and main campuses with sub-campuses only)
                                    const campusFilter = document.getElementById('campusFilter');
                                    if (campusFilter) {
                                        campusFilter.addEventListener('change', function() {
                                            const selectedCampus = this.value;
                                            const year = document.getElementById('yearFilter').value;
                                            console.log(`Campus changed to: ${selectedCampus}`);
                                            loadSDG1Chart(year, selectedCampus);
                                        });
                                    }
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container2">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg2">2</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#DDA63A"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 iwFJfA">
                                        <path
                                            d="M172.91 435.88v12.52c-.01.09-.05.19-.05.28 0 .11.04.21.05.3.13 3.1 2.66 5.57 5.78 5.63.04 0 .07.03.11.03.05 0 .1-.03.14-.03h146.88c.04 0 .08.03.13.03s.08-.03.13-.03c3.21-.05 5.77-2.67 5.8-5.88 0-.01.02-.02.02-.05 0 0-.02-.02-.02-.04v-14.17c82.68-27.11 144.62-94.11 158.24-175.78.04-.17.05-.33.08-.49.05-.28.08-.54.08-.82 0-3.27-2.64-5.93-5.93-5.93H16.23c-3.31 0-5.96 2.66-5.96 5.93l.31 2.68c14.3 82.43 77.94 149.82 162.33 175.82M331.73 51.66c-1.94 2.74-47.16 67.86 1.01 120.5 22.09 24.17 20.17 45.48 13.86 59.89h30.9c6.26-21.26 3.67-47.93-21.41-75.34-35.49-38.79.45-91.24.99-92.04 4.23-5.98 1.96-13.69-5.01-17.29-7.01-3.58-16.09-1.67-20.34 4.28M253.48 232.05h30.9c6.25-21.27 3.65-47.92-21.43-75.33-35.5-38.81.42-91.22.99-92.08 4.21-5.95 1.98-13.66-5.03-17.27-6.98-3.56-16.08-1.67-20.31 4.28-1.94 2.74-47.21 67.86 1 120.51 22.09 24.17 20.18 45.5 13.88 59.89M145.46 51.66c-1.96 2.74-47.18 67.86.99 120.5 22.1 24.18 20.19 45.5 13.89 59.89h30.89c6.25-21.25 3.67-47.93-21.43-75.34-35.5-38.79.44-91.24 1.01-92.07 4.2-5.95 1.95-13.67-5.05-17.27-6.97-3.59-16.06-1.66-20.3 4.29">
                                        </path>
                                    </svg>
                                </div>
                                <p>ZERO HUNGER</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points2">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG2 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg2_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                // Fetch and display both total points and chart data for the latest year and default campus
                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG2Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG2 years:", error));

                                    // Add event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG2Data(selectedYear, selectedCampus);
                                    });

                                    const campusFilter = document.getElementById('campusFilter');
                                    if (campusFilter) {
                                        campusFilter.addEventListener('change', function() {
                                            const selectedCampus = this.value;
                                            const yearFilter = document.getElementById('yearFilter');
                                            const selectedYear = yearFilter ? yearFilter.value : '';
                                            fetchSDG2Data(selectedYear, selectedCampus);
                                        });
                                    }

                                    // Function to fetch and display SDG2 data
                                    function fetchSDG2Data(year, campus) {
                                        const url = `../../process/retrieve/sdg2_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG2 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                // Update total points (apply divisor for all-campus groups)
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points2').innerText = Number(adjusted).toFixed(2);
                                                }

                                                // Render the chart with the data
                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG2Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG2 data:", error));
                                    }

                                    // Function to render the SDG2 chart
                                    function renderSDG2Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg2Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#DDA63A"; // SDG2 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 2: Zero Hunger (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg2Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg2Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg2Modal" tabindex="-1" aria-labelledby="sdg2ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #FFB300; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg2ModalLabel">SDG 2: Sub-indicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg2BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG2SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg2_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg2BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg2BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg2BarChartInstance) {
                                                window.sdg2BarChartInstance.destroy();
                                            }

                                            window.sdg2BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#DDA63A',
                                                        borderColor: '#6B8E23',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#DDA63A',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#DDA63A',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#DDA63A',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 2 data:", error);
                                            document.getElementById('sdg2BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg2Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG2SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg2Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg2Modal').classList.contains('show')) {
                                                loadSDG2SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg2Modal').classList.contains('show')) {
                                                loadSDG2SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                        </div>
                        <div id="sdg2Chart"></div>
                        <script>
                            // Function to load and display the SDG 2 chart with filtering
                            function loadSDG2Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg2_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg2Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                            const adjusted = data.sdgData.map(item => item.points / divisor);
                                            indicatorNames = data.sdgData.map((item, idx) => `${item.indicator_name} (${Number(adjusted[idx]).toFixed(2)} pts)`);
                                            points = adjusted;
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(221, 166, 58)'
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 2 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg2Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg2Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG2 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG2Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG2Chart(this.value, campus);
                                });

                                <?php if (in_array($_SESSION['campus'], ['CSD', 'ALANGILAN', 'PABLO BORBON'])): ?>
                                    // Add event listener to the campus filter
                                    const campusFilter = document.getElementById('campusFilter');
                                    if (campusFilter) {
                                        campusFilter.addEventListener('change', function() {
                                            console.log(`Campus filter changed to: ${this.value}`);
                                            const year = document.getElementById('yearFilter').value;
                                            loadSDG2Chart(year, this.value);
                                        });
                                    }
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container3">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg3">3</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#4C9F38"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 hFUElW">
                                        <path
                                            d="M489.64 260.24c0-20.14-12.92-36.47-32.5-36.47-9.79 0-21.59 10.72-28 17.31-6.41-6.6-17.44-17.33-27.23-17.33-19.58 0-33.3 16.33-33.3 36.48 0 10.07 3.97 19.19 10.39 25.79l50.18 50.28 50.11-50.22-.04-.04c6.42-6.6 10.39-15.73 10.39-25.8">
                                        </path>
                                        <path
                                            d="M275.99 418.37c-.17 0-.34-.01-.51-.01a8.216 8.216 0 01-7.61-6.84l-25.49-148.45-38.61 71.59a8.273 8.273 0 01-8.7 4.2 8.272 8.272 0 01-6.72-6.94l-16.39-114.57-29.99 67.37a8.25 8.25 0 01-7.53 4.89H17.88a8.241 8.241 0 010-16.48h111.21l39.46-88.61a8.232 8.232 0 018.66-4.81c3.64.51 6.5 3.36 7.02 7l16.9 118.14 38.07-70.6a8.236 8.236 0 018.59-4.22c3.47.57 6.2 3.27 6.79 6.73l23.6 137.49 86.03-285.78a8.244 8.244 0 017.24-5.84c3.4-.25 6.6 1.58 8.07 4.64l45.27 93.84c1.98 4.1.26 9.02-3.84 11-4.09 1.98-9.02.26-11-3.84l-36.07-74.76-90.02 299.01c-1.03 3.49-4.25 5.85-7.87 5.85">
                                        </path>
                                    </svg>
                                </div>
                                <p>GOOD HEALTH AND WELLBEING</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points3">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG3 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg3_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                // Fetch and display both total points and chart data for the latest year and default campus
                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG3Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG3 years:", error));

                                    // Add event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG3Data(selectedYear, selectedCampus);
                                    });

                                    const campusFilter = document.getElementById('campusFilter');
                                    if (campusFilter) {
                                        campusFilter.addEventListener('change', function() {
                                            const selectedCampus = this.value;
                                            const yearFilter = document.getElementById('yearFilter');
                                            const selectedYear = yearFilter ? yearFilter.value : '';
                                            fetchSDG3Data(selectedYear, selectedCampus);
                                        });
                                    }

                                    // Function to fetch and display SDG3 data
                                    function fetchSDG3Data(year, campus) {
                                        const url = `../../process/retrieve/sdg3_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG3 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                // Update total points (apply divisor for all-campus groups)
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points3').innerText = Number(adjusted).toFixed(2);
                                                }

                                                // Render the chart with the data
                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG3Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG3 data:", error));
                                    }

                                    // Function to render the SDG3 chart
                                    function renderSDG3Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg3Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#4C9F38"; // SDG3 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 3: Good Health and Well-being (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg3Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg3Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg3Modal" tabindex="-1" aria-labelledby="sdg3ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #4CAF50; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg3ModalLabel">SDG 3: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg3BarChart" width="400" height="200"></canvas>
                                            </div>
                                            <script>
                                                function loadSDG3SubIndicatorsChart() {
                                                    const yearFilter = document.getElementById('yearFilter');
                                                    const campusFilter = document.getElementById('campusFilter');

                                                    const year = yearFilter ? yearFilter.value : '';
                                                    const campus = campusFilter ? campusFilter.value : '';

                                                    // Build URL with both year and campus parameters if available
                                                    let url = '../../pages/admin/sdg3_subindicators.php';
                                                    const params = [];

                                                    if (year) {
                                                        params.push(`year=${year}`);
                                                    }

                                                    if (campus) {
                                                        params.push(`campus=${campus}`);
                                                    }

                                                    if (params.length > 0) {
                                                        url += '?' + params.join('&');
                                                    }

                                                    fetch(url)
                                                        .then(response => {
                                                            if (!response.ok) {
                                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                                            }
                                                            return response.json();
                                                        })
                                                        .then(data => {
                                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                                document.getElementById('sdg3BarChart').parentNode.innerHTML =
                                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                                return;
                                                            }

                                                            const labels = data.sdgData.map(item => item.indicator_name);
                                                            const points = data.sdgData.map(item => item.points);
                                                            const ctx = document.getElementById('sdg3BarChart').getContext('2d');

                                                            // Destroy existing chart before creating a new one
                                                            if (window.sdg3BarChartInstance) {
                                                                window.sdg3BarChartInstance.destroy();
                                                            }

                                                            window.sdg3BarChartInstance = new Chart(ctx, {
                                                                type: 'bar',
                                                                data: {
                                                                    labels: labels,
                                                                    datasets: [{
                                                                        label: 'Total Points for Sub-Indicators',
                                                                        data: points,
                                                                        backgroundColor: '#4C9F38',
                                                                        borderColor: '#6B8E23',
                                                                        borderWidth: 1
                                                                    }]
                                                                },
                                                                options: {
                                                                    indexAxis: 'y',
                                                                    responsive: true,
                                                                    maintainAspectRatio: false,
                                                                    scales: {
                                                                        x: {
                                                                            beginAtZero: true,
                                                                            max: 115,
                                                                            grid: {
                                                                                color: '#e0e0e0'
                                                                            },
                                                                            ticks: {
                                                                                color: '#4C9F38',
                                                                                font: {
                                                                                    weight: 500
                                                                                }
                                                                            }
                                                                        },
                                                                        y: {
                                                                            grid: {
                                                                                display: false
                                                                            },
                                                                            ticks: {
                                                                                color: '#4C9F38',
                                                                                font: {
                                                                                    weight: 500
                                                                                }
                                                                            }
                                                                        }
                                                                    },
                                                                    plugins: {
                                                                        legend: {
                                                                            display: false
                                                                        },
                                                                        tooltip: {
                                                                            backgroundColor: '#4C9F38',
                                                                            titleColor: 'white',
                                                                            bodyColor: 'white',
                                                                            padding: 10,
                                                                            cornerRadius: 4,
                                                                            titleFont: {
                                                                                weight: 600
                                                                            }
                                                                        }
                                                                    }
                                                                }
                                                            });
                                                        })
                                                        .catch(error => {
                                                            console.error("Error fetching SDG 3 data:", error);
                                                            document.getElementById('sdg3BarChart').parentNode.innerHTML =
                                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                                        });
                                                }

                                                // Ensure chart loads when modal opens
                                                document.getElementById('sdg3Modal').addEventListener('shown.bs.modal', function() {
                                                    loadSDG3SubIndicatorsChart();
                                                    this.removeAttribute('aria-hidden');
                                                });

                                                // Reset modal attributes when closed
                                                document.getElementById('sdg3Modal').addEventListener('hidden.bs.modal', function() {
                                                    this.setAttribute('aria-hidden', 'true');
                                                });

                                                // Reload chart when the year or campus filter changes (if modal is open)
                                                document.addEventListener('DOMContentLoaded', function() {
                                                    const masterYearFilter = document.getElementById('yearFilter');
                                                    if (masterYearFilter) {
                                                        masterYearFilter.addEventListener('change', function() {
                                                            if (document.getElementById('sdg3Modal').classList.contains('show')) {
                                                                loadSDG3SubIndicatorsChart();
                                                            }
                                                        });
                                                    }

                                                    const masterCampusFilter = document.getElementById('campusFilter');
                                                    if (masterCampusFilter) {
                                                        masterCampusFilter.addEventListener('change', function() {
                                                            if (document.getElementById('sdg3Modal').classList.contains('show')) {
                                                                loadSDG3SubIndicatorsChart();
                                                            }
                                                        });
                                                    }
                                                });
                                            </script>
                                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart3"></canvas>
                        </div>
                        <div id="sdg3Chart"></div>
                        <script>
                            // Function to load and display the SDG 3 chart with filtering
                            function loadSDG3Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg3_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg3Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                            const adjusted = data.sdgData.map(item => item.points / divisor);
                                            indicatorNames = data.sdgData.map((item, idx) => `${item.indicator_name} (${Number(adjusted[idx]).toFixed(2)} pts)`);
                                            points = adjusted;
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(61, 166, 54)' // Light green color for SDG 3
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 3 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg3Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg3Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG3 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG3Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG3Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG3Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                        <!-- indicators graph -->
                    </div>
                </div>
                <br>
                <div class="sdg-container4">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg4">4</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#C5192D"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 chKiPJ">
                                        <path
                                            d="M196.63 168.76L42.53 79.79v287.83l154.1 46.5zM213.58 169.35v244.87l155.1-46.63V79.8zM489.64 72.5c0-10.08-8.16-18.24-18.21-18.24-10.09 0-18.24 8.16-18.24 18.24v19.65h36.45V72.5zM457.71 362.52h-4.53l18.24 63.73 18.22-63.73h-4.53 4.53V106.43h-36.47v256.09z">
                                        </path>
                                        <path
                                            d="M401.77 92.15L385.25 79.1v296.34l-171.22 55.32h-17.4L26.16 383.14V79.1L9.64 92.15v302.58l186.21 51.55h18.96l171.79-54.55 15.17-4.46z">
                                        </path>
                                    </svg>
                                </div>
                                <p>QUALITY EDUCATION</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points4">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG4 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg4_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                // Fetch and display both total points and chart data for the latest year and default campus
                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG4Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG4 years:", error));

                                    // Add event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG4Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG4Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG4 data
                                    function fetchSDG4Data(year, campus) {
                                        const url = `../../process/retrieve/sdg4_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG4 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                // Update total points (apply divisor for all-campus groups)
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points4').innerText = Number(adjusted).toFixed(2);
                                                }

                                                // Render the chart with the data
                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG4Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG4 data:", error));
                                    }

                                    // Function to render the SDG4 chart
                                    function renderSDG4Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg4Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#C5192D"; // SDG4 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 4: Quality Education (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg4Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg4Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg4Modal" tabindex="-1" aria-labelledby="sdg4ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #c41b2d; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg4ModalLabel">SDG 4: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg4BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG4SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg4_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg4BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg4BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg4BarChartInstance) {
                                                window.sdg4BarChartInstance.destroy();
                                            }

                                            window.sdg4BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#C5192D', // SDG 4 color
                                                        borderColor: '#a71326',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#C5192D',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#C5192D',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#C5192D',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 4 data:", error);
                                            document.getElementById('sdg4BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg4Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG4SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg4Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg4Modal').classList.contains('show')) {
                                                loadSDG4SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg4Modal').classList.contains('show')) {
                                                loadSDG4SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart4"></canvas>
                        </div>
                        <div id="sdg4Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 4 chart with filtering
                            function loadSDG4Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg4_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg4Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(196, 27, 45)' // Yellow color for SDG 4
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 4 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg4Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg4Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG4 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG4Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG4Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG4Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container5">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg5">5</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#FF3A21"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 dohqyO">
                                        <path
                                            d="M439.07 8.27H326.99c-.76 0-1.42.63-1.42 1.43v37.25c0 .8.66 1.43 1.42 1.43h44.63l-49.56 49.57c-24.96-19.6-56.36-31.35-90.5-31.35-80.93 0-146.8 65.85-146.8 146.8 0 74.53 55.84 136.2 127.86 145.54v42.92H168.4c-.82 0-1.44.63-1.44 1.41v39.93c0 .79.62 1.42 1.44 1.42h44.22v42.24c0 .79.63 1.43 1.42 1.43h39.9c.8 0 1.45-.64 1.45-1.43V444.6h44.2c.79 0 1.43-.63 1.43-1.42v-39.93c0-.78-.64-1.41-1.43-1.41h-44.2v-43.62c69.65-11.42 122.97-72 122.97-144.83 0-31.42-9.94-60.53-26.81-84.43L400.4 80.1v41.68c0 .8.66 1.43 1.45 1.43h37.24c.8 0 1.46-.63 1.46-1.43V9.7c-.02-.8-.68-1.43-1.48-1.43M231.56 321.44c-59.59 0-108.04-48.48-108.04-108.05 0-59.59 48.46-108.05 108.04-108.05 59.59 0 108.05 48.47 108.05 108.05s-48.46 108.05-108.05 108.05">
                                        </path>
                                        <path
                                            d="M297.56 169.04H166.5c-.78 0-1.42.59-1.42 1.27v31.73c0 .74.64 1.3 1.42 1.3h131.06c.82 0 1.45-.56 1.45-1.3v-31.73c0-.69-.63-1.27-1.45-1.27M297.56 225.69H166.5c-.78 0-1.42.6-1.42 1.32v31.73c0 .71.64 1.28 1.42 1.28h131.06c.82 0 1.45-.58 1.45-1.28v-31.73c0-.72-.63-1.32-1.45-1.32">
                                        </path>
                                    </svg>
                                </div>
                                <p>GENDER EQUALITY</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points5">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG5 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg5_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG5Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG5 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG5Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG5Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG5 data
                                    function fetchSDG5Data(year, campus) {
                                        const url = `../../process/retrieve/sdg5_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG5 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points5').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG5Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG5 data:", error));
                                    }

                                    // Function to render the SDG5 chart
                                    function renderSDG5Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg5Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#FF3A21"; // SDG5 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 5: Gender Equality (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg5Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg5Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg5Modal" tabindex="-1" aria-labelledby="sdg5ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #FF3A21; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg5ModalLabel">SDG 5: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg5BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG5SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg5_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg5BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg5BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg5BarChartInstance) {
                                                window.sdg5BarChartInstance.destroy();
                                            }

                                            window.sdg5BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#FF3A21', // SDG 5 color
                                                        borderColor: '#cc301b',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#FF3A21',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#FF3A21',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#FF3A21',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 5 data:", error);
                                            document.getElementById('sdg5BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg5Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG5SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg5Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg5Modal').classList.contains('show')) {
                                                loadSDG5SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg5Modal').classList.contains('show')) {
                                                loadSDG5SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart5"></canvas>
                        </div>
                        <div id="sdg5Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 5 chart with filtering
                            function loadSDG5Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg5_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg5Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(255, 58, 33)' // Red-Orange color for SDG 5
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 5 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg5Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg5Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG5 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG5Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG5Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG5Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container6">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg6">6</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#26BDE2"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 ieToHZ">
                                        <path
                                            d="M423.3 11.61c-.8-.86-1.87-1.35-3.09-1.35H79.03c-1.18 0-2.27.49-3.08 1.35-.75.96-1.04 2.13-.85 3.23l57.32 346.7c.31 1.92 2 3.33 3.94 3.33h70.36l4.81 56.47-29.6.04 68.89 68.89 69.06-69.05-29.6.04 4.8-56.38h71.6c1.97 0 3.62-1.41 3.91-3.4L424.2 14.84c.18-1.18-.17-2.32-.9-3.23M291.43 289.17s-15.5 15.92-40.71 14.21c-25.28 1.72-40.76-14.21-40.76-14.21-25.55-25.53-16.43-57.31-7.54-73.72 5.49-10.29 44.76-69.27 48.15-74.28v-.4s.06.08.15.19l.13-.19v.4c3.3 5.02 42.62 63.99 48.13 74.28 8.9 16.41 18 48.19-7.55 73.72M399.67 84.56c-9.25-4.07-20.97-2.61-32.22 1.95-42.34 17.17-71.15 23.34-115.68 9.39-28.04-8.77-54.28-27.16-85.29-15.96-20.59 7.4-39.76 14.46-63.03 14.28l-13.44-68.9h319.31l-9.65 59.24z">
                                        </path>
                                    </svg>
                                </div>
                                <p>CLEAN WATER AND SANITATION</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points6">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG6 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg6_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG6Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG6 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG6Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG6Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG6 data
                                    function fetchSDG6Data(year, campus) {
                                        const url = `../../process/retrieve/sdg6_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG6 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points6').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG6Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG6 data:", error));
                                    }

                                    // Function to render the SDG6 chart
                                    function renderSDG6Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg6Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#26BDE2"; // SDG6 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 6: Clean Water and Sanitation (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg6Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg6Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg6Modal" tabindex="-1" aria-labelledby="sdg6ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #00BFFF; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg6ModalLabel">SDG 6: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg6BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG6SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg6_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg6BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg6BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg6BarChartInstance) {
                                                window.sdg6BarChartInstance.destroy();
                                            }

                                            window.sdg6BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#26BDE2', // SDG 6 color
                                                        borderColor: '#1b95b0',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#26BDE2',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#26BDE2',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#26BDE2',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 6 data:", error);
                                            document.getElementById('sdg6BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg6Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG6SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg6Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg6Modal').classList.contains('show')) {
                                                loadSDG6SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg6Modal').classList.contains('show')) {
                                                loadSDG6SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart6"></canvas>
                        </div>
                        <div id="sdg6Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 6 chart with filtering
                            function loadSDG6Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg6_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg6Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(0, 159, 227)' // Light blue color for SDG 6
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 6 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg6Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg6Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG6 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG6Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG6Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG6Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container7">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg7">7</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#FCC30B"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 jTDnaE">
                                        <path
                                            d="M249.62 113.55c-76.15 0-137.89 61.75-137.89 137.9 0 76.19 61.74 137.92 137.89 137.92 76.15 0 137.89-61.73 137.89-137.92-.01-76.15-61.74-137.9-137.89-137.9m-10.22 54.48c0-4.59 4.61-9.64 10.27-9.64 5.65 0 10.21 5.06 10.21 9.64v47.35c0 4.57-4.56 9.58-10.21 9.58-5.67 0-10.27-5.01-10.27-9.58v-47.35zm10.24 154.09c-39.61 0-71.73-32.1-71.73-71.73 0-32.19 21.2-59.43 50.41-68.5v26.7c-15.2 7.76-25.63 23.54-25.63 41.79 0 25.94 21.02 46.96 46.96 46.96s46.96-21.02 46.96-46.96c0-18.3-10.48-34.11-25.76-41.86v-26.67c29.26 9.04 50.54 36.3 50.54 68.54-.02 39.63-32.14 71.73-71.75 71.73M91.31 250.25c0-6.25-5.53-11.32-10.6-11.32H20.32c-5.09 0-10.68 5.07-10.68 11.32 0 6.27 5.58 11.36 10.68 11.36h60.39c5.07 0 10.6-5.09 10.6-11.36M489.64 250.25c0-6.25-5.53-11.32-10.6-11.32h-60.39c-5.08 0-10.68 5.07-10.68 11.32 0 6.27 5.59 11.36 10.68 11.36h60.39c5.07 0 10.6-5.09 10.6-11.36M249.67 91.94c6.24 0 11.32-5.53 11.32-10.6V20.95c0-5.09-5.07-10.68-11.32-10.68-6.26 0-11.36 5.58-11.36 10.68v60.39c0 5.07 5.1 10.6 11.36 10.6M249.67 490.26c6.24 0 11.32-5.53 11.32-10.6v-60.38c0-5.08-5.07-10.69-11.32-10.69-6.26 0-11.36 5.6-11.36 10.69v60.38c0 5.07 5.1 10.6 11.36 10.6M112.23 171.61c3.11-5.43.82-12.57-3.57-15.08l-52.41-30c-4.42-2.53-11.78-.91-14.89 4.51-3.11 5.44-.79 12.64 3.63 15.17l52.41 30c4.39 2.51 11.73.84 14.83-4.6M457.95 369.46c3.1-5.42.81-12.57-3.57-15.08l-52.41-30c-4.42-2.53-11.79-.91-14.89 4.52-3.11 5.43-.79 12.64 3.62 15.16l52.41 30c4.4 2.52 11.73.85 14.84-4.6M328.31 112.87c5.43 3.1 12.56.81 15.08-3.57l29.99-52.41c2.54-4.43.92-11.79-4.51-14.9-5.43-3.12-12.64-.78-15.17 3.63l-29.99 52.41c-2.52 4.39-.85 11.73 4.6 14.84M130.45 458.58c5.42 3.1 12.57.81 15.08-3.57l29.99-52.41c2.53-4.42.91-11.79-4.51-14.9-5.43-3.11-12.64-.78-15.17 3.63l-29.99 52.41c-2.52 4.38-.84 11.73 4.6 14.84M170.73 113c5.42-3.12 7.05-10.45 4.53-14.82l-30.11-52.36c-2.55-4.42-9.71-6.74-15.14-3.61-5.44 3.12-7.06 10.5-4.51 14.92l30.1 52.35c2.54 4.37 9.69 6.65 15.13 3.52M369.3 458.31c5.42-3.12 7.05-10.45 4.53-14.82l-30.1-52.36c-2.55-4.42-9.72-6.74-15.15-3.61-5.44 3.12-7.06 10.5-4.51 14.92l30.1 52.36c2.52 4.37 9.69 6.64 15.13 3.51M386.92 171.36c3.11 5.42 10.44 7.04 14.82 4.53l52.35-30.11c4.42-2.54 6.75-9.72 3.62-15.14-3.13-5.43-10.49-7.06-14.92-4.52l-52.35 30.11c-4.39 2.51-6.65 9.7-3.52 15.13M41.61 369.93c3.11 5.42 10.44 7.04 14.82 4.52l52.35-30.11c4.42-2.53 6.75-9.71 3.61-15.13-3.11-5.44-10.5-7.06-14.91-4.52l-52.35 30.1c-4.38 2.53-6.65 9.7-3.52 15.14">
                                        </path>
                                    </svg>
                                </div>
                                <p>AFFORDABLE AND CLEAN ENERGY</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points7">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG7 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg7_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG7Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG7 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG7Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG7Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG7 data
                                    function fetchSDG7Data(year, campus) {
                                        const url = `../../process/retrieve/sdg7_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG7 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points7').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG7Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG7 data:", error));
                                    }

                                    // Function to render the SDG7 chart
                                    function renderSDG7Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg7Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#FCC30B"; // SDG7 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 7: Affordable and Clean Energy (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg7Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <script>

                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg7Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg7Modal" tabindex="-1" aria-labelledby="sdg7ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #FBC02D; color: black;">
                                            <h1 class="modal-title fs-5" id="sdg7ModalLabel">SDG 7: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-black"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg7BarChart" width="400" height="200"></canvas>
                                            </div>
                                            <script>
                                                function loadSDG7SubIndicatorsChart() {
                                                    const yearFilter = document.getElementById('yearFilter');
                                                    const campusFilter = document.getElementById('campusFilter');

                                                    const year = yearFilter ? yearFilter.value : '';
                                                    const campus = campusFilter ? campusFilter.value : '';

                                                    // Build URL with both year and campus parameters if available
                                                    let url = '../../pages/admin/sdg7_subindicators.php';
                                                    const params = [];

                                                    if (year) {
                                                        params.push(`year=${year}`);
                                                    }

                                                    if (campus) {
                                                        params.push(`campus=${campus}`);
                                                    }

                                                    if (params.length > 0) {
                                                        url += '?' + params.join('&');
                                                    }

                                                    fetch(url)
                                                        .then(response => {
                                                            if (!response.ok) {
                                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                                            }
                                                            return response.json();
                                                        })
                                                        .then(data => {
                                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                                document.getElementById('sdg7BarChart').parentNode.innerHTML =
                                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                                return;
                                                            }

                                                            const labels = data.sdgData.map(item => item.indicator_name);
                                                            const points = data.sdgData.map(item => item.points);
                                                            const ctx = document.getElementById('sdg7BarChart').getContext('2d');

                                                            // Destroy existing chart before creating a new one
                                                            if (window.sdg7BarChartInstance) {
                                                                window.sdg7BarChartInstance.destroy();
                                                            }

                                                            window.sdg7BarChartInstance = new Chart(ctx, {
                                                                type: 'bar',
                                                                data: {
                                                                    labels: labels,
                                                                    datasets: [{
                                                                        label: 'Total Points for Sub-Indicators',
                                                                        data: points,
                                                                        backgroundColor: '#FCC30B', // SDG 7 color (yellow)
                                                                        borderColor: '#e6b800',
                                                                        borderWidth: 1
                                                                    }]
                                                                },
                                                                options: {
                                                                    indexAxis: 'y',
                                                                    responsive: true,
                                                                    maintainAspectRatio: false,
                                                                    scales: {
                                                                        x: {
                                                                            beginAtZero: true,
                                                                            max: 115,
                                                                            grid: {
                                                                                color: '#e0e0e0'
                                                                            },
                                                                            ticks: {
                                                                                color: '#FCC30B',
                                                                                font: {
                                                                                    weight: 500
                                                                                }
                                                                            }
                                                                        },
                                                                        y: {
                                                                            grid: {
                                                                                display: false
                                                                            },
                                                                            ticks: {
                                                                                color: '#FCC30B',
                                                                                font: {
                                                                                    weight: 500
                                                                                }
                                                                            }
                                                                        }
                                                                    },
                                                                    plugins: {
                                                                        legend: {
                                                                            display: false
                                                                        },
                                                                        tooltip: {
                                                                            backgroundColor: '#FCC30B',
                                                                            titleColor: 'black',
                                                                            bodyColor: 'black',
                                                                            padding: 10,
                                                                            cornerRadius: 4,
                                                                            titleFont: {
                                                                                weight: 600
                                                                            }
                                                                        }
                                                                    }
                                                                }
                                                            });
                                                        })
                                                        .catch(error => {
                                                            console.error("Error fetching SDG 7 data:", error);
                                                            document.getElementById('sdg7BarChart').parentNode.innerHTML =
                                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                                        });
                                                }

                                                // Ensure chart loads when modal opens
                                                document.getElementById('sdg7Modal').addEventListener('shown.bs.modal', function() {
                                                    loadSDG7SubIndicatorsChart();
                                                    this.removeAttribute('aria-hidden');
                                                });

                                                // Reset modal attributes when closed
                                                document.getElementById('sdg7Modal').addEventListener('hidden.bs.modal', function() {
                                                    this.setAttribute('aria-hidden', 'true');
                                                });

                                                // Reload chart when the year or campus filter changes (if modal is open)
                                                document.addEventListener('DOMContentLoaded', function() {
                                                    const masterYearFilter = document.getElementById('yearFilter');
                                                    if (masterYearFilter) {
                                                        masterYearFilter.addEventListener('change', function() {
                                                            if (document.getElementById('sdg7Modal').classList.contains('show')) {
                                                                loadSDG7SubIndicatorsChart();
                                                            }
                                                        });
                                                    }

                                                    const masterCampusFilter = document.getElementById('campusFilter');
                                                    if (masterCampusFilter) {
                                                        masterCampusFilter.addEventListener('change', function() {
                                                            if (document.getElementById('sdg7Modal').classList.contains('show')) {
                                                                loadSDG7SubIndicatorsChart();
                                                            }
                                                        });
                                                    }
                                                });
                                            </script>
                                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart7"></canvas>
                        </div>
                        <div id="sdg7Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 7 chart with filtering
                            function loadSDG7Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg7_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg7Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(255, 196, 37)' // Yellow color for SDG 7
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 7 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg7Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg7Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG7 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG7Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG7Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG7Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container8">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg8">8</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#A21942"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 etsDFY">
                                        <path
                                            d="M433.02 123.86l-95.98 91.31c-3.63 3.61-5.49 6.26-5.49 13.71v255.93c0 3 2.46 5.46 5.49 5.46h99.15c3.02 0 5.46-2.46 5.46-5.46V126.16c-.01-3.02-2.37-8.53-8.63-2.3M156.49 242.83l-96 91.3c-3.61 3.61-5.47 6.25-5.47 13.71v136.97c0 2.99 2.46 5.45 5.47 5.45h99.16c3.03 0 5.47-2.46 5.47-5.45V245.12c-.01-3.02-2.4-8.55-8.63-2.29">
                                        </path>
                                        <path
                                            d="M476.65 13.13c.04-.73-.22-1.51-.82-2.08-.51-.49-1.15-.72-1.77-.78l-.53.04-.79.04-73.5 16.59-1.33.13c-.53.11-1.03.37-1.44.75a2.825 2.825 0 000 3.96l.83.83 16.79 16.79-166.54 166.53L170.63 139c-.87-.87-2.25-.87-3.14 0l-20.86 20.88c-.02 0-.02.02-.02.02L23.29 283.2a2.24 2.24 0 000 3.13l20.9 20.89c.85.86 2.24.86 3.11 0l121.77-121.75 55.83 55.83c.05.09.08.17.17.27l20.87 20.85c.87.87 2.26.87 3.14 0L438.11 73.4l17.63 17.61a2.746 2.746 0 003.91 0c.51-.51.77-1.14.8-1.8l.02-.24 16.14-75.03.04-.81z">
                                        </path>
                                        <path
                                            d="M295.3 258.85l-46.45 46.82c-.87.74-2.17.71-2.99-.11l-42.07-42.9c-7.7-7.66-9.36-1.45-9.36 1.57v220.55c0 3 2.42 5.47 5.43 5.47h99.19c2.99 0 5.45-2.47 5.45-5.47v-224.2c-.01-3.02-2.39-8.55-9.2-1.73">
                                        </path>
                                    </svg>
                                </div>
                                <p>DECENT WORK AND ECONOMIC GROWTH</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points8">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG8 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg8_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG8Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG8 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG8Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG8Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG8 data
                                    function fetchSDG8Data(year, campus) {
                                        const url = `../../process/retrieve/sdg8_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG8 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points8').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG8Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG8 data:", error));
                                    }

                                    // Function to render the SDG8 chart
                                    function renderSDG8Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg8Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#A21942"; // SDG8 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 8: Decent Work and Economic Growth (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg8Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg8Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg8Modal" tabindex="-1" aria-labelledby="sdg8ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #A21A43; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg8ModalLabel">SDG 8: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg8BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG8SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg8_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg8BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg8BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg8BarChartInstance) {
                                                window.sdg8BarChartInstance.destroy();
                                            }

                                            window.sdg8BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#A21942', // SDG 8 color
                                                        borderColor: '#7a1633',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#A21942',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#A21942',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#A21942',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 8 data:", error);
                                            document.getElementById('sdg8BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg8Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG8SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg8Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg8Modal').classList.contains('show')) {
                                                loadSDG8SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg8Modal').classList.contains('show')) {
                                                loadSDG8SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart8"></canvas>
                        </div>
                        <div id="sdg8Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 8 chart with filtering
                            function loadSDG8Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg8_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg8Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(162, 25, 66)' // Burgundy color for SDG 8
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 8 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg8Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg8Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG8 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG8Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG8Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG8Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container9">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg9">9</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#FD6925"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 fKwtPl">
                                        <path
                                            d="M483.47 276.91l-111.24-64.2V84.28c0-2.72-1.44-5.22-3.79-6.58L253.43 11.3a7.618 7.618 0 00-7.59 0L130.83 77.7a7.588 7.588 0 00-3.79 6.58v128.43l-111.22 64.2a7.584 7.584 0 00-3.79 6.57v132.83c0 2.71 1.44 5.21 3.79 6.58l115.01 66.38c1.18.67 2.49 1.02 3.8 1.02 1.3 0 2.61-.34 3.79-1.02l111.22-64.2 111.22 64.2c1.17.67 2.48 1.02 3.78 1.02 1.32 0 2.62-.34 3.8-1.02l115.03-66.38a7.6 7.6 0 003.79-6.58V283.47c.01-2.7-1.44-5.2-3.79-6.56M242.05 403.16L149.8 349.9l92.26-53.28v106.54zm107.42-186.07l-92.24 53.25V163.82l92.24 53.27zm-107.42 53.25l-92.25-53.25 92.25-53.28v106.53zm22.77 13.14l99.82-57.63 99.86 57.62-99.86 57.66-99.82-57.65zm92.25-79.53l-92.25-53.28 92.25-53.25v106.53zm-122.61-53.28l-92.25 53.28V97.42l92.25 53.25zM127.03 469.56l-99.84-57.63V296.62l99.84 57.66v115.28zm15.18 0V363.04l92.25 53.27-92.25 53.25zm329.89-57.63l-99.86 57.63V354.28l99.86-57.66v115.31z">
                                        </path>
                                    </svg>
                                </div>
                                <p>INDUSTRY, INNOVATION AND INFRASTRUCTURE</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points9">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG9 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg9_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG9Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG9 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG9Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG9Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG9 data
                                    function fetchSDG9Data(year, campus) {
                                        const url = `../../process/retrieve/sdg9_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG9 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points9').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG9Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG9 data:", error));
                                    }

                                    // Function to render the SDG9 chart
                                    function renderSDG9Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg9Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#F36D25"; // SDG9 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 9: Industry, Innovation and Infrastructure (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg9Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg9Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg9Modal" tabindex="-1" aria-labelledby="sdg9ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #FF6F20; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg9ModalLabel">SDG 9: Sub-Indicators</h1>
                                            <button type="button" class="btn-close btn-close-black"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg9BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG9SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg9_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg9BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg9BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg9BarChartInstance) {
                                                window.sdg9BarChartInstance.destroy();
                                            }

                                            window.sdg9BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#FF6923', // SDG 9 color (orange)
                                                        borderColor: '#e65c1e',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#FF6923',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#FF6923',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#FF6923',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 9 data:", error);
                                            document.getElementById('sdg9BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg9Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG9SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg9Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg9Modal').classList.contains('show')) {
                                                loadSDG9SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg9Modal').classList.contains('show')) {
                                                loadSDG9SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart9"></canvas>
                        </div>
                        <div id="sdg9Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 9 chart with filtering
                            function loadSDG9Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg9_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg9Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(252, 109, 30)' // Orange color for SDG 9
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 9 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg9Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg9Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG9 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG9Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG9Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG9Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container10">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg10">10</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#DD1367"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 chtiNa">
                                        <path
                                            d="M334.21 276.87H165.06c-1.02 0-1.84.92-1.84 2.05v50.83c0 1.15.82 2.07 1.84 2.07H334.2c1.04 0 1.86-.91 1.86-2.07v-50.83c0-1.12-.82-2.05-1.85-2.05zM334.21 168.71H165.06c-1.02 0-1.84.92-1.84 2.05v50.84c0 1.15.82 2.06 1.84 2.06H334.2c1.04 0 1.86-.91 1.86-2.06v-50.84c0-1.13-.82-2.05-1.85-2.05zM168.45 94.26h162.38c1.25 0 1.88-1.51.99-2.39l-81.19-81.19c-.55-.55-1.43-.55-1.98 0l-81.19 81.19c-.88.88-.26 2.39.99 2.39zM489.23 249.28l-81.19-81.19c-.88-.88-2.4-.26-2.4.99v162.38c0 1.25 1.52 1.87 2.4.99l81.19-81.19c.55-.55.55-1.43 0-1.98zM330.84 406.27H168.45c-1.25 0-1.87 1.51-.99 2.4l81.19 81.19c.55.55 1.43.55 1.98 0l81.19-81.19c.89-.89.26-2.4-.98-2.4zM91.24 168.09l-81.19 81.19c-.55.55-.55 1.43 0 1.98l81.19 81.19c.88.88 2.4.26 2.4-.99V169.08c0-1.25-1.51-1.88-2.4-.99z">
                                        </path>
                                    </svg>
                                </div>
                                <p>REDUCED INEQUALITIES</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points10">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG10 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg10_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG10Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG10 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG10Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG10Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG10 data
                                    function fetchSDG10Data(year, campus) {
                                        const url = `../../process/retrieve/sdg10_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG10 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points10').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG10Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG10 data:", error));
                                    }

                                    // Function to render the SDG10 chart
                                    function renderSDG10Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg10Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#DD1367"; // SDG10 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 10: Reduced Inequalities (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg10Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg10Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg10Modal" tabindex="-1" aria-labelledby="sdg10ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #DC1668; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg10ModalLabel">SDG 10: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg10BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG10SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg10_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg10BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg10BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg10BarChartInstance) {
                                                window.sdg10BarChartInstance.destroy();
                                            }

                                            window.sdg10BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#DD1367', // SDG 10 color (magenta)
                                                        borderColor: '#b01055',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#DD1367',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#DD1367',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#DD1367',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 10 data:", error);
                                            document.getElementById('sdg10BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg10Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG10SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg10Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg10Modal').classList.contains('show')) {
                                                loadSDG10SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg10Modal').classList.contains('show')) {
                                                loadSDG10SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart10"></canvas>
                        </div>
                        <div id="sdg10Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 10 chart with filtering
                            function loadSDG10Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg10_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg10Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(221, 19, 103)' // Magenta color for SDG 10
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 10 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg10Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg10Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG10 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG10Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG10Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG10Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container11">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg11">11</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#FD9D24"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 ivnVSy">
                                        <path
                                            d="M12.79 330.29h106.34a2.62 2.62 0 002.61-2.62c0-.67-.27-1.26-.68-1.73l-.15-.15L68 257.34l-.51-.57c-.48-.52-1.16-.85-1.92-.85-.66 0-1.24.27-1.72.67l-.32.37-.5.55-51.62 67.74-.8.96c-.28.42-.45.92-.45 1.46a2.644 2.644 0 002.63 2.62M118.81 339.94H12.26c-1.44 0-2.61 1.17-2.61 2.61v83.38a2.62 2.62 0 002.61 2.62h34.3v-52.46a2.6 2.6 0 012.61-2.61H81c1.44 0 2.61 1.16 2.61 2.61v52.46h35.21a2.62 2.62 0 002.61-2.62v-83.38c-.02-1.44-1.19-2.61-2.62-2.61M487.06 318.11H381.6c-1.43 0-2.58 1.11-2.58 2.51V427.1c0 1.38 1.15 2.51 2.58 2.51h105.46c1.43 0 2.58-1.13 2.58-2.51V320.62c0-1.4-1.15-2.51-2.58-2.51m-57.71 69.52c0 1.39-1.15 2.52-2.57 2.52h-31.51c-1.43 0-2.59-1.13-2.59-2.52v-19.14c0-1.4 1.16-2.51 2.59-2.51h31.51c1.42 0 2.57 1.11 2.57 2.51v19.14zm0-35.39c0 1.39-1.15 2.51-2.57 2.51h-31.51c-1.43 0-2.59-1.13-2.59-2.51v-19.16c0-1.39 1.16-2.51 2.59-2.51h31.51c1.42 0 2.57 1.12 2.57 2.51v19.16zm48.16 35.39c0 1.39-1.15 2.52-2.59 2.52h-31.49c-1.44 0-2.58-1.13-2.58-2.52v-19.14c0-1.4 1.15-2.51 2.58-2.51h31.49c1.44 0 2.59 1.11 2.59 2.51v19.14zm0-35.39c0 1.39-1.15 2.51-2.59 2.51h-31.49c-1.44 0-2.58-1.13-2.58-2.51v-19.16c0-1.39 1.15-2.51 2.58-2.51h31.49c1.44 0 2.59 1.12 2.59 2.51v19.16zM241.91 70.93h-103.2c-1.39 0-2.53 1.13-2.53 2.53v352.71a2.53 2.53 0 002.53 2.52h103.2c1.38 0 2.54-1.13 2.54-2.52V73.46c0-1.41-1.16-2.53-2.54-2.53m-61.39 317.58c0 .74-.61 1.35-1.35 1.35h-23.63c-.75 0-1.36-.61-1.36-1.35v-26.34c0-.75.61-1.34 1.36-1.34h23.63c.74 0 1.35.6 1.35 1.34v26.34zm0-60.48c0 .76-.61 1.36-1.35 1.36h-23.63c-.75 0-1.36-.6-1.36-1.36V301.7c0-.77.61-1.36 1.36-1.36h23.63c.74 0 1.35.59 1.35 1.36v26.33zm0-60.47c0 .75-.61 1.36-1.35 1.36h-23.63c-.75 0-1.36-.61-1.36-1.36v-26.34c0-.75.61-1.36 1.36-1.36h23.63c.74 0 1.35.61 1.35 1.36v26.34zm0-60.48c0 .75-.61 1.35-1.35 1.35h-23.63c-.75 0-1.36-.6-1.36-1.35v-26.35c0-.75.61-1.34 1.36-1.34h23.63c.74 0 1.35.59 1.35 1.34v26.35zm0-60.47c0 .74-.61 1.35-1.35 1.35h-23.63c-.75 0-1.36-.61-1.36-1.35v-26.34c0-.75.61-1.36 1.36-1.36h23.63c.74 0 1.35.6 1.35 1.36v26.34zm46.34 241.9c0 .74-.61 1.35-1.36 1.35h-23.62c-.75 0-1.36-.61-1.36-1.35v-26.34c0-.75.6-1.34 1.36-1.34h23.62c.75 0 1.36.6 1.36 1.34v26.34zm0-60.48c0 .76-.61 1.36-1.36 1.36h-23.62c-.75 0-1.36-.6-1.36-1.36V301.7c0-.77.6-1.36 1.36-1.36h23.62c.75 0 1.36.59 1.36 1.36v26.33zm0-60.47c0 .75-.61 1.36-1.36 1.36h-23.62c-.75 0-1.36-.61-1.36-1.36v-26.34c0-.75.6-1.36 1.36-1.36h23.62c.75 0 1.36.61 1.36 1.36v26.34zm0-60.48c0 .75-.61 1.35-1.36 1.35h-23.62c-.75 0-1.36-.6-1.36-1.35v-26.35c0-.75.6-1.34 1.36-1.34h23.62c.75 0 1.36.59 1.36 1.34v26.35zm0-60.47c0 .74-.61 1.35-1.36 1.35h-23.62c-.75 0-1.36-.61-1.36-1.35v-26.34c0-.75.6-1.36 1.36-1.36h23.62c.75 0 1.36.6 1.36 1.36v26.34zM489.52 307.4c0 1.18-.95 2.13-2.12 2.13H381.26c-1.17 0-2.12-.94-2.12-2.13v-21.23c0-1.17.95-2.12 2.12-2.12H487.4c1.17 0 2.12.95 2.12 2.12v21.23zM366.57 137.53c-.34-1.13-1.35-1.97-2.59-1.97-.56 0-1.04.2-1.47.49-.07.04-.13.07-.19.12l-.87 1.1-101.44 128.67-.47.62a2.94 2.94 0 00-.88 2.01V426.68c0 1.39 1.13 2.51 2.54 2.51h103.1c1.4 0 2.52-1.13 2.52-2.51V138.59c-.01-.38-.11-.74-.25-1.06m-42.7 69.88l.73-.9c6.94-8.9 18.63-23.31 24.34-30.3l.75-.89a2.96 2.96 0 012.28-1.07c1.41 0 2.54 1.02 2.81 2.36v32.55c0 1.57-1.25 2.83-2.8 2.9-.04 0-.09.03-.13.03-.04 0-.08-.03-.13-.03h-25.34c-.05 0-.09.03-.13.03-.04 0-.08-.03-.13-.03-1.56-.07-2.81-1.33-2.81-2.9-.02-.66.2-1.26.56-1.75m-16.05 180.21c0 1.39-1.12 2.52-2.52 2.52h-30.76c-1.4 0-2.53-1.13-2.53-2.52v-19.26c0-1.39 1.13-2.51 2.53-2.51h30.76c1.4 0 2.52 1.12 2.52 2.51v19.26zm0-35.58c0 1.39-1.12 2.52-2.52 2.52h-30.76c-1.4 0-2.53-1.13-2.53-2.52v-19.26c0-1.41 1.13-2.52 2.53-2.52h30.76c1.4 0 2.52 1.11 2.52 2.52v19.26zm0-35.58c0 1.39-1.12 2.51-2.52 2.51h-30.76c-1.4 0-2.53-1.13-2.53-2.51V297.2c0-1.4 1.13-2.53 2.53-2.53h30.76c1.4 0 2.52 1.13 2.52 2.53v19.26zm.08-77.95v42.41c0 1.4-1.14 2.53-2.52 2.53h-30.76c-1.41 0-2.54-1.13-2.54-2.53v-5.34c.01-.34.09-.65.19-.94.06-.11.06-.15.16-.29.06-.12.14-.23.22-.34.08-.11.19-.27.29-.41 3.93-5.63 21.67-27.48 29.13-36.62l.75-.9c.54-.65 1.36-1.07 2.27-1.07 1.41 0 2.54 1.03 2.82 2.36v1.14zm46.94 149.11c0 1.39-1.14 2.52-2.52 2.52h-30.76c-1.41 0-2.54-1.13-2.54-2.52v-19.26c0-1.39 1.13-2.51 2.54-2.51h30.76a2.52 2.52 0 012.52 2.51v19.26zm0-35.58c0 1.39-1.14 2.52-2.52 2.52h-30.76c-1.41 0-2.54-1.13-2.54-2.52v-19.26c0-1.41 1.13-2.52 2.54-2.52h30.76c1.38 0 2.52 1.11 2.52 2.52v19.26zm0-35.58a2.52 2.52 0 01-2.52 2.51h-30.76c-1.41 0-2.54-1.13-2.54-2.51V297.2c0-1.4 1.13-2.53 2.54-2.53h30.76a2.53 2.53 0 012.52 2.53v19.26zm0-35.58a2.52 2.52 0 01-2.52 2.51h-30.76c-1.41 0-2.54-1.12-2.54-2.51v-19.25c0-1.4 1.13-2.52 2.54-2.52h30.76c1.38 0 2.52 1.12 2.52 2.52v19.25zm0-35.58c0 1.4-1.14 2.52-2.52 2.52h-30.76a2.52 2.52 0 01-2.54-2.52v-19.25c0-1.41 1.13-2.53 2.54-2.53h30.76a2.53 2.53 0 012.52 2.53v19.25z">
                                        </path>
                                    </svg>
                                </div>
                                <p>SUSTAINABLE CITIES AND COMMUNITIES</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points11">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG11 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg11_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG11Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG11 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG11Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG11Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG11 data
                                    function fetchSDG11Data(year, campus) {
                                        const url = `../../process/retrieve/sdg11_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG11 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points11').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG11Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG11 data:", error));
                                    }

                                    // Function to render the SDG11 chart
                                    function renderSDG11Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg11Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#FD9D24"; // SDG11 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 11: Sustainable Cities and Communities (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg11Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg11Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg11Modal" tabindex="-1" aria-labelledby="sdg11ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #FB8C00; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg11ModalLabel">SDG 11: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg11BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG11SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg11_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg11BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg11BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg11BarChartInstance) {
                                                window.sdg11BarChartInstance.destroy();
                                            }

                                            window.sdg11BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#FD9D24', // SDG 11 color (amber)
                                                        borderColor: '#e0881f',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#FD9D24',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#FD9D24',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#FD9D24',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 11 data:", error);
                                            document.getElementById('sdg11BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg11Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG11SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg11Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg11Modal').classList.contains('show')) {
                                                loadSDG11SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg11Modal').classList.contains('show')) {
                                                loadSDG11SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart11"></canvas>
                        </div>
                        <div id="sdg11Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 11 chart with filtering
                            function loadSDG11Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg11_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg11Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(253, 157, 36)' // Orange color for SDG 11
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 11 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg11Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg11Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG11 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG11Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG11Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG11Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container12">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg12">12</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#BF8B2E"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 cHtRKI">
                                        <path
                                            d="M448.44 152.54c-29.03-22.93-63.84-25.4-77.46-25.4-7.18 0-13.82.64-18.69 1.8l-1.92.44c-18.38 4.35-49.15 11.61-84.98 56.07l-1.05 1.3c-.59.85-.9 1.75-.9 2.69 0 .82.2 1.59.62 2.36l.82 1.34c5.91 9.88 10.83 18.47 14.74 25.77 1.4 2.71 5.13 3.59 7.66 1.08.25-.33.51-.68.67-.94 30.95-42.8 55.2-48.5 71.24-52.28l1.98-.47c2.21-.53 5.8-.83 9.83-.83 7.46 0 33.39 1.24 53.62 17.21 18 14.21 27.13 36.9 27.13 67.45 0 51.19-24.77 71.16-45.55 78.89-7.93 2.96-16.47 4.47-25.4 4.47-21.4 0-37.87-8.57-38.09-8.68l-1.48-.72c-17.87-7.77-44.57-23.94-69.8-74.61-51.73-103.89-95.17-113.73-123.94-120.24l-1.52-.34c-2.2-.5-8.42-1.66-18.54-1.66-16.66 0-48.71 3.28-76.17 25.2-18.75 14.96-41.11 44.02-41.11 97.48 0 32.58 6.71 54.1 23.9 76.73 3.24 4.42 33.21 43.12 90.76 43.12 8.52 0 17.37-.87 26.28-2.57 10.51-2.02 26.72-7.21 44.83-20.48l15.13 13.64c1.69 1.55 4.62 1.38 6.14-.28.74-.79 1.13-1.84 1.09-2.88l11.7-72.1.01-.84c-.02-1.23-.56-2.4-1.41-3.14-.77-.73-1.76-1.12-3.03-1.12h-.04l-70.19 19.4-1.34.22c-.88.18-1.66.64-2.23 1.29-.8.88-1.2 2-1.14 3.18.06 1.16.58 2.24 1.43 2.99l14.55 13.15c-7.65 4.69-15.29 7.79-22.73 9.23-6.33 1.21-12.6 1.82-18.62 1.82-39.77 0-59.34-26.1-60.14-27.21l-.39-.54c-12.1-15.89-16.19-29.42-16.19-53.63 0-30.64 8.97-53.35 26.66-67.48 19.68-15.7 45.01-16.92 52.31-16.92 3.98 0 7.61.3 9.94.83l1.55.35c22.96 5.2 54.41 12.31 98.01 99.9 23.03 46.23 51.91 76.48 88.21 92.42 4.22 2.15 26.73 12.89 55.6 12.89 13.48 0 26.52-2.31 38.79-6.88 21.2-7.92 70.53-34.96 70.53-114.9.04-53.41-22.65-82.54-41.68-97.57">
                                        </path>
                                    </svg>
                                </div>
                                <p>RESPONSIBLE CONSUMPTION AND PRODUCTION</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points12">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG12 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg12_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG12Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG12 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG12Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG12Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG12 data
                                    function fetchSDG12Data(year, campus) {
                                        const url = `../../process/retrieve/sdg12_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG12 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points12').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG12Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG12 data:", error));
                                    }

                                    // Function to render the SDG12 chart
                                    function renderSDG12Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg12Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#BF8B2E"; // SDG12 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 12: Responsible Consumption and Production (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg12Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg12Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg12Modal" tabindex="-1" aria-labelledby="sdg12ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #F4A900; color: black;">
                                            <h1 class="modal-title fs-5" id="sdg12ModalLabel">SDG 12: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-black"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg12BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG12SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg12_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg12BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg12BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg12BarChartInstance) {
                                                window.sdg12BarChartInstance.destroy();
                                            }

                                            window.sdg12BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#FFD700', // SDG 12 color (green)
                                                        borderColor: '#388E3C',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#c7912c',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#c7912c',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#43A047',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 12 data:", error);
                                            document.getElementById('sdg12BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg12Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG12SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg12Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg12Modal').classList.contains('show')) {
                                                loadSDG12SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg12Modal').classList.contains('show')) {
                                                loadSDG12SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart12"></canvas>
                        </div>
                        <div id="sdg12Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 12 chart with filtering
                            function loadSDG12Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg12_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg12Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(227, 161, 32)' // Yellow-orange color for SDG 12
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 12 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg12Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg12Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG12 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG12Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG12Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG12Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container13">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg13">13</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#3F7E44"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 fVyRUW">
                                        <path
                                            d="M485.79 263.35c-17.09-23.97-94.41-119.69-238.13-119.69-143.75 0-221.04 95.72-238.16 119.69-.72 1.03-1.36 1.91-1.86 2.67.51.77 1.14 1.65 1.86 2.7 17.11 23.96 94.41 119.69 238.16 119.69 143.71 0 221.03-95.72 238.13-119.69.74-1.04 1.36-1.92 1.85-2.7-.49-.76-1.1-1.64-1.85-2.67m-318.3-59.16c1.29-1.9 5.6-7.33 6.12-8.01 1.11-1.43 3.3-1.72 4.85-1.99 1.52-.3 3.55.56 3.8 1.71.26 1.15-.59 5.6-1.34 6.37-2.11 2.19-7.6 5.28-10.62 4.79-2.34-.38-3.25-2.18-2.81-2.87m-5.14 10.2c.23-.27.43-.49.52-.61 1.81-2.06 5.4-2.5 7.89-2.89 2.5-.43 5.82.83 6.22 2.48.43 1.65-6.25 4.67-7.47 5.8-3.46 3.19-8.87 9.68-12.04 10.37-1.03.24-1.88.08-2.58-.26 2.09-5.18 4.58-10.17 7.46-14.89m53.79 110.35c-1.94 7.66-4.22 10.41-6.15 12.83-1.93 2.44-9.1 5.56-13.65 5.22-4.55-.34-5.19-12.49-5.19-18.74 0-2.15-3.06 4.24-4.65-8.76-1.02-8.33-6.37.87-6.74-4.69-.38-5.54-3.05-4.44-5.86-7.9-2.79-3.47-6.28.34-10.19 2.09-3.88 1.73-2.28 2.64-7.8.9-.14-.05-.21-.09-.35-.14-5.07-11.98-7.87-25.15-7.87-38.97 0-3.38.18-6.7.49-10 .19-.33.39-.65.62-.93 5.3-6.27 5.18-7.73 5.18-7.73l5.86-2.03s9.35 1.44 16.4 4.09c5.8 2.17 14.95 7.1 20.26 4.94 3.84-1.59 6.85-3.69 6.49-6.89-.43-4.02-3.6-4.97-7.42-2.27-1.42 1-4.42-6.05-6.78-5.69-2.36.35 2.92 8.28.92 8.61-2 .34-6.04-8.26-6.73-9.66-.68-1.38-3.8-4.84-6.58-2.2-5.91 5.61-15.5 5.27-17.42 6.71-5.86 4.39-7.41-1.44-7.28-4.99.24-.82.47-1.63.74-2.44 1.91-2.11 8.78-2.81 11.14-1.24 2.6 1.74 4.45-.44 5.46-1.5 1.03-1.02.67-2.69.02-4.07-.65-1.39 1.3-2.41 2.64-2.77 1.35-.36 5.81-3.48 7.59-4.53 1.8-1.03 11.05-2.15 15.2-.08 4.15 2.09 7.95.38 10-2.02 2.55-3.04 5.81-5.35 7.26-6.06 1.46-.67-3.57-5.36-7.7-.25-4.14 5.09-6.24 5.56-8.19 5.56-1.94 0-13.5-2.88-14.93-6.54-1.41-3.64 3.61-6.38 7.88-8.45 4.26-2.03 15.93-2 18.92-2.68 6.07-1.33 13.83-4.38 17.73-1.72 3.89 2.62-16.31 7.22-9.67 10.8 2.37 1.3 13.05-6.14 16.71-8.05 8.61-4.44-8.35-5.91-6.15-14.93 2.49-10.21-20.8-6.26-32.41-5.39 15.57-9.98 34.06-15.78 53.92-15.78 47.23 0 86.8 32.73 97.35 76.73.07 2.17-.26 3.74-.49 4.63-.91 3.61-7.75 6.72-11.72.9-1.01-1.46-5.31-5.52-5.16 1.42.14 6.94 6.74 7.65.34 11.82-6.39 4.16-7.57 3.16-10.52 4.21-2.95 1.04-5.81 8.19-5.1 12.01.71 3.82 9.84 14.26 3.07 13.83-1.59-.12-13.56-8.29-15.53-13.54-2.09-5.54-4.36-10.95-5.98-15.12-1.63-4.16-5.85-5.23-9.44-2.77-3.55 2.44 1 4.87-1.56 10.09-2.55 5.21-4.39 9.85-8.15 5.55-9.77-11.2-23.97-5.67-26.2-18.13-1.21-6.76-7.02-6.11-11.88-9.94-4.89-3.8-7.61-5.87-8.44-3.12-.72 2.42 15.3 15.12 16.44 18.38 1.7 4.83-4.8 9.1-9.56 10.25-4.74 1.13-6.83-2.67-11.49-7.53-4.67-4.85-6.71-8.32-7.03-4.51-.47 5.51 4.44 13.6 9.19 16.62 4.05 2.57 8.59 3.73 7.28 7.89-1.32 4.18-.02 1.82-4.56 6.31-4.55 4.51-5.41 5.96-5.08 12.2.32 6.25-1.3 6.61-2.28 11.81-.99 5.23-3.25.73-5.22 8.35m107.41-39.92c3.37-.27 8.42 4.39 6.44 6.18-1.97 1.77-7.02 1.13-9.55-.86-2.51-1.96 1.6-5.19 3.11-5.32m-4.26-3.08c-1.07-.4-2.03-1.43-2.85-3.88-.82-2.46 1.25-3.86 3.27-2.88 2.06 1.05 4.72 4.11 4.72 5.75.01 1.64-4.03 1.44-5.14 1.01m-44.19-.17c-1.97 1.76-7.04 1.12-9.57-.86-2.52-1.96 1.6-5.21 3.1-5.33 3.38-.3 8.43 4.41 6.47 6.19m-40.88 19.88c-1.38 2.25-5.15 19.1-7.68 17.13-2.54-1.96 1.03-19.53 1.76-20.86 3.95-7.26 12.51-6.9 5.92 3.73m13.61 65.26c-9.79 0-19.22-1.43-28.15-4.03-1.28-1.05-2.02-2.8-1.21-4.9 3.1-8.08 12.32-11.24 19.6-11.94 16.24-1.58 37.58 10.54 40.97 8.59 3.41-1.96 10.27-10.89 20.34-10.51 6.87.27 6.82 1.42 9.13 2.29-16.83 12.85-37.85 20.5-60.68 20.5m70.61-29.14c-1-.28-2.03-.61-3.14-1.17-5.46-2.78-4.81 1.67-7.49.69-2.71-1 3.03-7.24-5.05-1.96-8.04 5.26-5.86-.82-9.38-9.72-3.54-8.92 4.04-19.1 10.37-21.4 8.7-3.14 14.1-3.79 18.18-4.8 12.03-3 14.57-10.14 16.75-5.79.41.81.81 1.59 1.17 2.31.7 1.3 1.5 3.93 1.55 6.52a100.361 100.361 0 01-22.96 35.32m27.43-50.56c-2.68-.73-13.93-16.28-5.04-26.5 1.48-1.68-2.98-6.63-1.76-6.73 4.86-.38 7.45 2.64 8.73 6.99.09 1.92.17 3.85.17 5.81 0 7-.74 13.84-2.1 20.43">
                                        </path>
                                    </svg>
                                </div>
                                <p>CLIMATE ACTION</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points13">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG13 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg13_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG13Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG13 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG13Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG13Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG13 data
                                    function fetchSDG13Data(year, campus) {
                                        const url = `../../process/retrieve/sdg13_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG13 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points13').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG13Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG13 data:", error));
                                    }

                                    // Function to render the SDG13 chart
                                    function renderSDG13Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg13Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#55A756"; // SDG13 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 13: Climate Action (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg13Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg13Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg13Modal" tabindex="-1" aria-labelledby="sdg13ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #4CAF50; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg13ModalLabel">SDG 13: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg13BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG13SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg13_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg13BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg13BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg13BarChartInstance) {
                                                window.sdg13BarChartInstance.destroy();
                                            }

                                            window.sdg13BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#3e7e45', // SDG 13 color 
                                                        borderColor: '#f0f0f0',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#3e7e45',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#3e7e45',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#3e7e45',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 13 data:", error);
                                            document.getElementById('sdg13BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg13Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG13SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg13Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg13Modal').classList.contains('show')) {
                                                loadSDG13SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg13Modal').classList.contains('show')) {
                                                loadSDG13SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart13"></canvas>
                        </div>
                        <div id="sdg13Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 13 chart with filtering
                            function loadSDG13Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg13_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg13Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(48, 126, 70)' // Dark Green color for SDG 13
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 13 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg13Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg13Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG13 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG13Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG13Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG13Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container14">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg14">14</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#0A97D9"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 jGKiSi">
                                        <path
                                            d="M488.63 341.89c-11.16-15.07-83.22-106.96-184.27-106.96-87.74 0-181.6 79.58-181.6 79.58S87.5 242.34 15.38 235.4c-.42 0-.88-.09-1.36-.09h-.44c-1.51.08-2.93 1.55-2.76 2.85.2 1.26 1.13 2.64 1.13 2.64 9.29 15.43 33.02 59.34 33.02 103.21 0 44.01-23.86 88.04-33.07 103.4l-.62.97c-.27.46-.45.93-.45 1.52 0 1.52 1.18 2.71 2.66 2.84l.78-.05c.24 0 .5 0 .76-.07 72.35-6.74 107.74-79.13 107.74-79.13s93.86 79.58 181.6 79.58c101.04 0 173.11-91.89 184.27-106.93.31-.41.56-.77.77-1.04.13-.35.24-.68.24-1.1 0-.4-.12-.79-.24-1.1-.23-.29-.48-.64-.78-1.01m-128.09 13.74c-16.29 0-29.49-13.22-29.49-29.5 0-16.29 13.2-29.47 29.49-29.47 16.33 0 29.53 13.18 29.53 29.47 0 16.28-13.2 29.5-29.53 29.5M13.1 62.22c-.22-.04-.37-.12-.56-.12-1.59 0-2.9 1.3-2.9 2.92v20.12c0 .84.32 1.58.85 2.08 48.78 42.38 94.96 2.67 105.64-7.82.23-.32.45-.63.77-.83.48-.3 1-.52 1.6-.52.75 0 1.46.3 1.95.78.04.05.1.1.14.13 55.1 52.57 112.87 9.99 124.89 0l1.18-1.09c.34-.15.7-.22 1.1-.22.41 0 .82.06 1.14.22l1.19 1.09c12.01 9.99 69.79 52.57 124.88 0 0-.03.07-.07.1-.13.52-.49 1.2-.78 1.96-.78.59 0 1.14.23 1.6.52.32.2.56.5.81.83 10.67 10.48 56.81 50.19 105.63 7.82.5-.5.84-1.24.84-2.08V65.02c0-1.62-1.26-2.92-2.86-2.92-.21 0-.41.07-.62.12-.46.26-.93.5-1.47.76-14.99 7.52-61.52 25.39-103.75-14.57-.41-.37-.81-.74-1.22-1.17-.39-.16-.77-.26-1.23-.26-.3 0-.61.08-.87.14-.63.25-1.13.65-1.47 1.14-12.59 9.59-70.35 48.7-121.81.7l-.75-.73c-.54-.48-1.27-.86-2.09-.86-.76 0-1.51.39-2.02.86l-.8.73c-51.42 48-109.25 8.89-121.82-.7-.33-.5-.81-.89-1.43-1.14-.3-.05-.59-.14-.92-.14-.41 0-.82.1-1.22.26-.37.43-.82.8-1.23 1.17C76.11 88.37 29.6 70.49 14.59 62.97c-.53-.25-1.03-.49-1.49-.75M116.14 152.56c.23-.33.45-.58.77-.8.47-.3.99-.54 1.58-.54.76 0 1.47.31 1.97.81.04.05.09.08.14.12 55.08 52.52 112.87 9.95 124.89 0l1.18-1.13c.33-.13.7-.18 1.09-.18.42 0 .82.05 1.16.18l1.18 1.13c12.01 9.95 69.78 52.52 124.88 0 .01-.04.05-.07.1-.12.52-.5 1.19-.81 1.95-.81.61 0 1.15.24 1.59.54.35.23.58.47.82.8 10.67 10.51 56.8 50.23 105.64 7.81.5-.52.85-1.2.85-2.04v-20.17c0-1.6-1.29-2.88-2.87-2.88-.22 0-.41.08-.63.12-.45.23-.92.48-1.46.74-14.98 7.52-61.53 25.35-103.75-14.56-.4-.37-.81-.75-1.22-1.15-.39-.23-.77-.29-1.23-.29-.3 0-.61.06-.87.22-.64.16-1.13.56-1.47 1.08-12.58 9.58-70.36 48.71-121.82.71l-.75-.76c-.53-.51-1.27-.8-2.09-.8-.76 0-1.5.29-2.02.8l-.79.76c-51.42 48-109.26 8.87-121.82-.71-.33-.52-.82-.92-1.43-1.08-.3-.15-.6-.22-.92-.22-.41 0-.82.06-1.21.29-.4.41-.82.78-1.25 1.15-42.23 39.91-88.73 22.08-103.75 14.56l-1.48-.74c-.23-.04-.37-.12-.55-.12-1.6 0-2.91 1.28-2.91 2.88v20.17c0 .84.32 1.51.84 2.04 48.79 42.42 94.98 2.7 105.66-7.81">
                                        </path>
                                    </svg>
                                </div>
                                <p>LIFE BELOW WATER</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points14">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG14 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg14_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG14Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG14 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG14Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG14Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG14 data
                                    function fetchSDG14Data(year, campus) {
                                        const url = `../../process/retrieve/sdg14_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG14 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points14').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG14Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG14 data:", error));
                                    }

                                    // Function to render the SDG14 chart
                                    function renderSDG14Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg14Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#0077B6"; // SDG14 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 14: Life Below Water (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg14Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg14Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg14Modal" tabindex="-1" aria-labelledby="sdg14ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header"
                                            style="background-color: rgb(79, 193, 233); color: white;">
                                            <h1 class="modal-title fs-5" id="sdg14ModalLabel">SDG 14: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg14BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG14SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg14_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg14BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg14BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg14BarChartInstance) {
                                                window.sdg14BarChartInstance.destroy();
                                            }

                                            window.sdg14BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#0288D1', // SDG 14 color (ocean blue)
                                                        borderColor: '#0277BD',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#0288D1',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#0288D1',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#0288D1',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 14 data:", error);
                                            document.getElementById('sdg14BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg14Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG14SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg14Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg14Modal').classList.contains('show')) {
                                                loadSDG14SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg14Modal').classList.contains('show')) {
                                                loadSDG14SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart14"></canvas>
                        </div>
                        <div id="sdg14Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 14 chart with filtering
                            function loadSDG14Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg14_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg14Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(0, 105, 168)' // Blue color for SDG 14
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 14 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg14Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg14Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG14 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG14Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG14Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG14Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container15">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg15">15</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#56C02B"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 eDCSJH">
                                        <path
                                            d="M170.5 287.79c1.19 0 2.16.98 2.16 2.17v71.33c0 1.2-.96 2.16-2.16 2.16h-28.86c-1.2 0-2.18-.96-2.18-2.16v-71.33c0-1.19.98-2.17 2.18-2.17h28.86zM487.47 394.08H11.81c-1.18 0-2.17 1.02-2.17 2.24v29.07c0 1.18.98 2.14 2.17 2.14h475.65c1.16 0 2.18-.96 2.18-2.14v-29.07c0-1.22-1.01-2.24-2.17-2.24M487.47 451.86H11.81c-1.18 0-2.17.96-2.17 2.14v29.16c0 1.16.98 2.15 2.17 2.15h475.65c1.16 0 2.18-.99 2.18-2.15V454c0-1.19-1.01-2.14-2.17-2.14M396.95 208.84c-5.95-4.65-21.8-15.5-41.15-15.5-13.82 0-26.68 5.44-38.19 16.23-.82.78-1.26 1.84-1.26 2.98v2.6c0 1.27.42 2.47 1.35 3.25 1.02.78 2.11 1.07 3.34.78.28-.04.62-.12.9-.23.88-.31 1.71-.84 2.38-1.51 2.5-1.67 9.31-3.96 19.05-3.96 10.08 0 29.87 2.7 49.01 20.54l.44.4c1.07 1.1 2.57 1.72 4.14 1.72 1.49 0 3.04-.63 4.02-1.68l.4-.4c19.23-17.88 39-20.58 49.07-20.58 9.81 0 16.61 2.29 19.1 3.96.69.68 1.52 1.21 2.63 1.62.43.12 1.63.37 2.79.08 1.76-.5 3-2.08 3-3.92v-2.29c0-1.09-.48-2.19-1.28-2.95-11.62-11.06-24.61-16.66-38.66-16.66-19.18-.01-34.97 10.68-41.08 15.52M367.44 19.27c-1.02.47-1.74 1.39-2.08 2.51l-.48 1.58c-.36 1.25-.13 2.57.63 3.57.74.98 1.78 1.55 2.94 1.6.22.03.43.09.59.03a5.31 5.31 0 002.31-.59c.42-.09 1.29-.33 2.88-.33 2.13 0 21.3.65 33.99 22.21l.16.3c.69 1.25 1.77 2.11 3.04 2.45.37.11 1.07.23 1.51.23.89 0 1.77-.23 2.4-.6l.32-.15c6.93-3.47 14.12-5.25 21.21-5.25 12.02 0 19.87 4.9 21.7 6.94.37.7.95 1.29 1.58 1.77.41.24 1.12.6 1.55.75.22.05.47.08.71.1.13.03.28.03.43.03.64 0 1.26-.16 1.88-.47.98-.5 1.71-1.38 2.02-2.45l.4-1.39c.12-.37.17-.76.17-1.16 0-.74-.19-1.45-.56-2.04-9.23-16.04-22.63-19.39-32.26-19.39-7.17 0-13.43 1.86-17.12 3.21-4.36-5.86-15.37-17.98-32.08-17.98-5.89 0-11.87 1.51-17.84 4.52M266.93 92.45l.13 2.14c.07 1.33.78 2.5 1.91 3.2.94.59 2.14.8 3.19.49.23-.05.5-.14.7-.22.82-.34 1.52-.86 2.06-1.52 2.02-1.45 8.54-4.11 18.14-4.11 9.24 0 23.29 2.46 37.62 14.22l.33.35c1.02.88 2.33 1.37 3.67 1.37h.35c1.49-.11 2.88-.8 3.73-1.79l.32-.36c15.86-16.77 32.93-19.27 41.7-19.27 6.25 0 10.68 1.29 12.4 2.27.66.56 1.46 1 2.48 1.28.28.06.98.19 1.74.11.31-.03.7-.14 1-.24a4.06 4.06 0 002.7-4.09l-.11-1.86c-.07-1.1-.59-2.11-1.43-2.83-9.46-7.96-19.67-11.97-30.42-11.97-16.73 0-30.08 9.88-35.61 14.71-5.05-3.44-17.32-10.53-31.73-10.53-12.66 0-24.01 5.25-33.75 15.59a4.19 4.19 0 00-1.12 3.06M26.23 130.63c0-28.48 23.09-51.57 51.57-51.57 1.11 0 2.2.1 3.3.17 2.72-36.05 32.75-64.48 69.51-64.48 38.53 0 69.76 31.24 69.76 69.77 0 10.91-2.58 21.2-7.05 30.4 34.93 7.73 61.07 38.83 61.07 76.06 0 43.06-34.91 77.97-77.97 77.97-3.14 0-104.06-.61-104.06-.61-30.49-.01-55.21-24.71-55.21-55.21 0-14.66 5.74-27.92 15.05-37.8-15.5-8.87-25.97-25.55-25.97-44.7">
                                        </path>
                                    </svg>
                                </div>
                                <p>LIFE ON LAND</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points15">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG15 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg15_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG15Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG15 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG15Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG15Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG15 data
                                    function fetchSDG15Data(year, campus) {
                                        const url = `../../process/retrieve/sdg15_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG15 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points15').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG15Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG15 data:", error));
                                    }

                                    // Function to render the SDG15 chart
                                    function renderSDG15Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg15Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#3E9A58"; // SDG15 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 15: Life on Land (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg15Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg15Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg15Modal" tabindex="-1" aria-labelledby="sdg15ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #4CAF50; color: white;">
                                            <!-- Accent color for SDG 15 -->
                                            <h1 class="modal-title fs-5" id="sdg15ModalLabel">SDG 15: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg15BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG15SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg15_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg15BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg15BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg15BarChartInstance) {
                                                window.sdg15BarChartInstance.destroy();
                                            }

                                            window.sdg15BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#388E3C', // SDG 15 color (green)
                                                        borderColor: '#2C6B2F',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#388E3C',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#388E3C',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#388E3C',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 15 data:", error);
                                            document.getElementById('sdg15BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg15Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG15SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg15Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg15Modal').classList.contains('show')) {
                                                loadSDG15SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg15Modal').classList.contains('show')) {
                                                loadSDG15SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart15"></canvas>
                        </div>
                        <div id="sdg15Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 15 chart with filtering
                            function loadSDG15Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg15_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg15Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(38, 115, 47)' // Green color for SDG 15
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 15 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg15Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg15Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG15 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG15Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG15Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG15Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container16">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg16">16</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#00689D"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 bwlNlD">
                                        <path
                                            d="M421.18 17.68s-9.87 13.12-7 25.9c2.89 12.79 17.47 20.39 17.47 20.39s9.87-13.12 6.99-25.89c-2.89-12.79-17.46-20.4-17.46-20.4M405.08 92.61s9.88-13.13 7-25.91c-2.89-12.8-17.47-20.38-17.47-20.38s-9.88 13.11-7.01 25.89c2.91 12.79 17.48 20.4 17.48 20.4M445.68 78.56s10.43 10.53 22.31 9.46c11.88-1.05 20.69-13.28 20.69-13.28s-10.42-10.53-22.31-9.47c-11.88 1.06-20.69 13.29-20.69 13.29M462.78 22.36c-9.66 9.81-8.31 27.16-8.31 27.16S471.52 51 481.2 41.2c9.66-9.79 8.31-27.16 8.31-27.16s-17.06-1.47-26.73 8.32M441.45 117.56c11.84 1.4 22.97-8.77 22.97-8.77s-8.06-12.42-19.89-13.83c-11.85-1.39-22.98 8.77-22.98 8.77s8.06 12.44 19.9 13.83M452.02 323.23h-88.49c-6.92 0-12.54 5.59-12.54 12.51 0 6.91 5.62 12.52 12.54 12.52h88.49c6.91 0 12.52-5.61 12.52-12.52 0-6.92-5.6-12.51-12.52-12.51M452.02 461.22h-88.49c-6.92 0-12.54 5.6-12.54 12.52 0 6.9 5.62 12.52 12.54 12.52h88.49c6.91 0 12.52-5.62 12.52-12.52 0-6.92-5.6-12.52-12.52-12.52M54.06 292.84c-2.08-.64-4.14-1.21-6.14-1.58 0 0 2.26.7 6.14 1.58">
                                        </path>
                                        <path
                                            d="M448.77 357.01h-82.01c-3.93 0-7.12 3.2-7.12 7.12v24.84l-53.53 5.88-78.2-1.79V345.3c10.39-1.33 20.78-3.4 31.12-6.31 75.27-21.24 91.7-83.49 90.05-126.54-1.64-43.86 12.4-60.89 32.56-68.47 5.77-2.17 11.48-3.53 16.72-4.42.22 10.77 2.4 23.29 7.22 38.21 1.79-.1 3.57-.24 5.34-.44-5.08-15.27-7.25-27.83-7.37-38.53 10.41-1.24 17.85-.54 17.85-.54s-7.04-3.78-16.99-12.09c3.38-20.77 15.75-33.52 28.5-46.56 7.01-7.18 14.24-14.59 19.95-23.43l-4.44-2.86c-5.39 8.39-12.48 15.61-19.3 22.59-12.43 12.72-24.97 25.71-29.23 46.34A170.43 170.43 0 01387 109.27c-18.56-20.82-42.46-5.53-76.53 26.21-34.09 31.71-76.96 32.8-118.84-10.05C136.38 68.88 88.2 69.2 55.15 72.4c22.61 9.63 30.52 30.76 41.96 84.44 11.99 56.34 42.23 81.83 83.61 85.34-23.02 8.14-24.16 21.12-54.98 42.41-24.07 16.62-57.95 11.36-71.68 8.24 25.21 7.86 55.07 34.3 81.78 43.51 15.56 5.35 31.95 8.66 48.75 9.99v45.73l-140.09-3.2v31.91l261.63-6 53.53 5.9v24.81c0 3.92 3.2 7.14 7.12 7.14h82.01c3.94 0 7.13-3.22 7.13-7.14v-81.36c-.02-3.91-3.22-7.11-7.15-7.11M197.48 347c5.83.1 11.68-.08 17.54-.47v46.23l-17.54-.41V347zM36.83 415.5c0 6.72-4.69 12.18-10.47 12.18h-6.3c-5.77 0-10.48-5.46-10.48-12.18v-22.05c0-6.73 4.71-12.19 10.48-12.19h6.3c5.78 0 10.47 5.46 10.47 12.19v22.05z">
                                        </path>
                                    </svg>
                                </div>
                                <p>PEACE, JUSTICE AND STRONG INSTITUTIONS</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points16">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG16 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg16_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG16Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG16 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG16Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG16Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG16 data
                                    function fetchSDG16Data(year, campus) {
                                        const url = `../../process/retrieve/sdg16_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG16 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points16').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG16Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG16 data:", error));
                                    }

                                    // Function to render the SDG16 chart
                                    function renderSDG16Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg16Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#5A2D8C"; // SDG16 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 16: Peace, Justice, and Strong Institutions (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg16Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg16Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg16Modal" tabindex="-1" aria-labelledby="sdg16ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #007bff; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg16ModalLabel">SDG 16: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg16BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG16SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg16_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg16BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg16BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg16BarChartInstance) {
                                                window.sdg16BarChartInstance.destroy();
                                            }

                                            window.sdg16BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#1976D2', // SDG 16 color (blue)
                                                        borderColor: '#1565C0',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#1976D2',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#1976D2',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#1976D2',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 16 data:", error);
                                            document.getElementById('sdg16BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg16Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG16SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg16Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg16Modal').classList.contains('show')) {
                                                loadSDG16SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg16Modal').classList.contains('show')) {
                                                loadSDG16SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart16"></canvas>
                        </div>
                        <div id="sdg16Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 16 chart with filtering
                            function loadSDG16Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg16_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg16Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(0, 104, 157)' // Purple color for SDG 16
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 16 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg16Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg16Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG16 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG16Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG16Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG16Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
                <br>
                <div class="sdg-container17">
                    <div class="sdg-card">
                        <div class="sdg-content">
                            <div class="sdg-header">
                                <div class="header-content">
                                    <span class="sdg17">17</span>
                                    <svg height="40px" width="60px" viewBox="0 0 500 500" fill="#19486A"
                                        class="SDGIcon___StyledSvg-sc-dv7s0f-0 hPQlgV">
                                        <path
                                            d="M489.64 226.64c0-67.9-54.01-123.37-121.29-125.82-17.3-48.86-63.99-83.98-118.72-83.98s-101.4 35.12-118.72 83.98C63.63 103.28 9.64 158.75 9.64 226.64c0 40.29 19.04 76.19 48.59 99.26-3.21 11.11-4.98 22.82-4.98 34.95 0 69.41 56.49 125.9 125.93 125.9 26.35 0 50.82-8.16 71.06-22.06 20.01 13.38 44.03 21.21 69.86 21.21 69.44 0 125.92-56.48 125.92-125.89 0-11.88-1.69-23.37-4.77-34.26 29.42-23.08 48.39-58.92 48.39-99.11M350.2 142.75c0 50.41-37.3 92.13-85.73 99.34-.79-5.05-1.31-10.19-1.31-15.45 0-50.41 37.3-92.15 85.72-99.35.79 5.04 1.32 10.18 1.32 15.46M250.11 432.04c-18.83-18.28-30.57-43.81-30.57-72.03 0-27.8 11.36-53.01 29.64-71.22 18.81 18.28 30.57 43.81 30.57 72.06-.01 27.79-11.35 52.98-29.64 71.19m-99.73-304.76c48.43 7.21 85.75 48.95 85.75 99.36 0 5.25-.54 10.4-1.33 15.45-48.42-7.21-85.73-48.93-85.73-99.34.01-5.28.53-10.42 1.31-15.47m74.99 144.33c-16.55 32.9-50.53 55.59-89.81 55.59-16.65 0-32.35-4.15-46.19-11.34 16.55-32.91 50.54-55.58 89.82-55.58 16.66 0 32.33 4.13 46.18 11.33m48.22-.68c13.92-7.31 29.73-11.5 46.52-11.5 39.54 0 73.72 23 90.16 56.27-13.94 7.31-29.76 11.5-46.53 11.5-39.55 0-73.74-23-90.15-56.27M249.63 42.18c41.2 0 76.65 24.92 92.19 60.47-40.91 7.22-75.06 34.22-92.19 70.76-17.11-36.55-51.26-63.55-92.18-70.76 15.54-35.55 50.98-60.47 92.18-60.47M34.99 226.64c0-51.82 39.39-94.58 89.78-99.99-.67 5.27-1.05 10.64-1.05 16.09 0 36.81 15.88 69.98 41.14 93.01-41.77 4.76-77.39 30-96.55 65.43-20.39-18.4-33.32-44.97-33.32-74.54m43.62 134.21c0-7.15.77-14.12 2.2-20.84 16.58 8.03 35.15 12.54 54.75 12.54 22.05 0 42.77-5.71 60.81-15.7-1.4 7.51-2.18 15.25-2.18 23.17 0 34.01 13.6 64.9 35.59 87.57-14.88 8.72-32.14 13.81-50.58 13.81-55.48-.01-100.59-45.12-100.59-100.55m342.07-.84c0 55.43-45.11 100.56-100.58 100.56-18.05 0-34.93-4.85-49.58-13.21 21.39-22.58 34.58-53.04 34.58-86.51 0-8.24-.83-16.3-2.35-24.1 18.08 10.06 38.86 15.8 60.98 15.8 19.67 0 38.31-4.55 54.9-12.64a99.6 99.6 0 012.05 20.1M335.2 235.02c24.8-23.02 40.37-55.86 40.37-92.28 0-5.45-.39-10.82-1.06-16.09 50.4 5.4 89.79 48.17 89.79 99.99 0 29.44-12.8 55.88-33.04 74.29-18.96-35.5-54.41-60.9-96.06-65.91">
                                        </path>
                                    </svg>
                                </div>
                                <p>PARTNERSHIPS FOR THE GOALS</p>
                            </div>
                            <div class="sdg-score-container">
                                <div class="separator"></div>
                                <div class="score-container">
                                    <div class="score-placeholder">
                                        <span>Points: </span>
                                        <p id="total-points17">Loading...</p>
                                    </div>
                                </div>
                            </div>
                            <script>
                                document.addEventListener("DOMContentLoaded", function() {
                                    console.log("Fetching SDG17 years...");

                                    // Fetch available years from the server
                                    fetch('../../process/retrieve/sdg17_points.php')
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data && data.years) {
                                                const yearFilter = document.getElementById('yearFilter');
                                                yearFilter.innerHTML = ''; // Clear existing options

                                                data.years.forEach(year => {
                                                    const option = document.createElement('option');
                                                    option.value = year;
                                                    option.textContent = year;
                                                    yearFilter.appendChild(option);
                                                });

                                                const latestYear = data.years[0];
                                                yearFilter.value = latestYear;

                                                const campusFilter = document.getElementById('campusFilter');
                                                const selectedCampus = campusFilter ? campusFilter.value : '';
                                                fetchSDG17Data(latestYear, selectedCampus);
                                            }
                                        })
                                        .catch(error => console.error("Error fetching SDG17 years:", error));

                                    // Event listeners for year and campus filters
                                    document.getElementById('yearFilter').addEventListener('change', function() {
                                        const selectedYear = this.value;
                                        const campusFilter = document.getElementById('campusFilter');
                                        const selectedCampus = campusFilter ? campusFilter.value : '';
                                        fetchSDG17Data(selectedYear, selectedCampus);
                                    });

                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        const selectedCampus = this.value;
                                        const yearFilter = document.getElementById('yearFilter');
                                        const selectedYear = yearFilter ? yearFilter.value : '';
                                        fetchSDG17Data(selectedYear, selectedCampus);
                                    });

                                    // Function to fetch and display SDG17 data
                                    function fetchSDG17Data(year, campus) {
                                        const url = `../../process/retrieve/sdg17_points.php?year=${year}&campus=${campus}`;
                                        console.log(`Fetching SDG17 data from URL: ${url}`);

                                        fetch(url)
                                            .then(response => response.json())
                                            .then(data => {
                                                if (data && data.totalPoints !== undefined) {
                                                    const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                                    const adjusted = Number(data.totalPoints) / divisor;
                                                    document.getElementById('total-points17').innerText = Number(adjusted).toFixed(2);
                                                }

                                                if (data && data.sdgData) {
                                                    console.log("Data received for chart:", data.sdgData);
                                                    renderSDG17Chart(data.sdgData, year, campus);
                                                }
                                            })
                                            .catch(error => console.error("Error fetching SDG17 data:", error));
                                    }

                                    // Function to render the SDG17 chart
                                    function renderSDG17Chart(chartData, year, campus) {
                                        const chartContainer = document.getElementById('sdg17Chart');
                                        if (!chartContainer) {
                                            console.error("Chart container not found");
                                            return;
                                        }

                                        const divisor = (campus === 'ALANGILAN_CAMPUSES' || campus === 'PABLO_BORBON_CAMPUSES') ? 4 : 1;
                                        const indicators = chartData.map(item => item.indicator_name);
                                        const points = chartData.map(item => Number(item.points) / divisor);

                                        const barColor = "#F1A800"; // SDG17 color

                                        const trace = {
                                            x: indicators,
                                            y: points,
                                            type: 'bar',
                                            marker: {
                                                color: barColor
                                            },
                                            text: points.map(p => `${Number(p).toFixed(2)} pts`),
                                            textposition: 'outside',
                                            insidetextanchor: 'middle',
                                            textangle: points.map(p => (p > 15 ? 0 : -90))
                                        };

                                        const layout = {
                                            title: `SDG 17: Partnerships for the Goals (${year}) - Campus: ${campus || 'All'}`,
                                            xaxis: {
                                                title: 'Indicators',
                                                tickangle: -45
                                            },
                                            yaxis: {
                                                title: 'Points',
                                                range: [0, 100]
                                            },
                                            margin: {
                                                t: 40,
                                                b: 100
                                            },
                                            responsive: true
                                        };

                                        const config = {
                                            displaylogo: false
                                        };

                                        // Uncomment this once Plotly is confirmed included
                                        // Plotly.newPlot('sdg17Chart', [trace], layout, config);
                                    }
                                });
                            </script>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#sdg17Modal">Details</button>
                            <!-- Modal -->
                            <div class="modal fade" id="sdg17Modal" tabindex="-1" aria-labelledby="sdg17ModalLabel"
                                aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <div class="modal-header" style="background-color: #19486A; color: white;">
                                            <h1 class="modal-title fs-5" id="sdg17ModalLabel">SDG 17: Subindicators</h1>
                                            <button type="button" class="btn-close btn-close-white"
                                                data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body" style="padding: 2rem; background-color: #f8f9fa;">
                                            <div
                                                style="background-color: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); height: 75vh;">
                                                <canvas id="sdg17BarChart" width="400" height="200"></canvas>
                                            </div>
                                        </div>
                                        <div class="modal-footer"></div>
                                    </div>
                                </div>
                            </div>
                            <script>
                                function loadSDG17SubIndicatorsChart() {
                                    const yearFilter = document.getElementById('yearFilter');
                                    const campusFilter = document.getElementById('campusFilter');

                                    const year = yearFilter ? yearFilter.value : '';
                                    const campus = campusFilter ? campusFilter.value : '';

                                    // Build URL with both year and campus parameters if available
                                    let url = '../../pages/admin/sdg17_subindicators.php';
                                    const params = [];

                                    if (year) {
                                        params.push(`year=${year}`);
                                    }

                                    if (campus) {
                                        params.push(`campus=${campus}`);
                                    }

                                    if (params.length > 0) {
                                        url += '?' + params.join('&');
                                    }

                                    fetch(url)
                                        .then(response => {
                                            if (!response.ok) {
                                                throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                            }
                                            return response.json();
                                        })
                                        .then(data => {
                                            if (!data || !Array.isArray(data.sdgData) || data.sdgData.length === 0) {
                                                document.getElementById('sdg17BarChart').parentNode.innerHTML =
                                                    '<div class="alert alert-info">No data available for the selected criteria.</div>';
                                                return;
                                            }

                                            const labels = data.sdgData.map(item => item.indicator_name);
                                            const points = data.sdgData.map(item => item.points);
                                            const ctx = document.getElementById('sdg17BarChart').getContext('2d');

                                            // Destroy existing chart before creating a new one
                                            if (window.sdg17BarChartInstance) {
                                                window.sdg17BarChartInstance.destroy();
                                            }

                                            window.sdg17BarChartInstance = new Chart(ctx, {
                                                type: 'bar',
                                                data: {
                                                    labels: labels,
                                                    datasets: [{
                                                        label: 'Total Points for Sub-Indicators',
                                                        data: points,
                                                        backgroundColor: '#18486a', // SDG 17 color
                                                        borderColor: '#dbe9f4',
                                                        borderWidth: 1
                                                    }]
                                                },
                                                options: {
                                                    indexAxis: 'y',
                                                    responsive: true,
                                                    maintainAspectRatio: false,
                                                    scales: {
                                                        x: {
                                                            beginAtZero: true,
                                                            max: 115,
                                                            grid: {
                                                                color: '#e0e0e0'
                                                            },
                                                            ticks: {
                                                                color: '#18486a',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        },
                                                        y: {
                                                            grid: {
                                                                display: false
                                                            },
                                                            ticks: {
                                                                color: '#18486a',
                                                                font: {
                                                                    weight: 500
                                                                }
                                                            }
                                                        }
                                                    },
                                                    plugins: {
                                                        legend: {
                                                            display: false
                                                        },
                                                        tooltip: {
                                                            backgroundColor: '#18486a',
                                                            titleColor: 'white',
                                                            bodyColor: 'white',
                                                            padding: 10,
                                                            cornerRadius: 4,
                                                            titleFont: {
                                                                weight: 600
                                                            }
                                                        }
                                                    }
                                                }
                                            });
                                        })
                                        .catch(error => {
                                            console.error("Error fetching SDG 17 data:", error);
                                            document.getElementById('sdg17BarChart').parentNode.innerHTML =
                                                `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                        });
                                }

                                // Ensure chart loads when modal opens
                                document.getElementById('sdg17Modal').addEventListener('shown.bs.modal', function() {
                                    loadSDG17SubIndicatorsChart();
                                    this.removeAttribute('aria-hidden');
                                });

                                // Reset modal attributes when closed
                                document.getElementById('sdg17Modal').addEventListener('hidden.bs.modal', function() {
                                    this.setAttribute('aria-hidden', 'true');
                                });

                                // Reload chart when the year or campus filter changes (if modal is open)
                                document.addEventListener('DOMContentLoaded', function() {
                                    const masterYearFilter = document.getElementById('yearFilter');
                                    if (masterYearFilter) {
                                        masterYearFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg17Modal').classList.contains('show')) {
                                                loadSDG17SubIndicatorsChart();
                                            }
                                        });
                                    }

                                    const masterCampusFilter = document.getElementById('campusFilter');
                                    if (masterCampusFilter) {
                                        masterCampusFilter.addEventListener('change', function() {
                                            if (document.getElementById('sdg17Modal').classList.contains('show')) {
                                                loadSDG17SubIndicatorsChart();
                                            }
                                        });
                                    }
                                });
                            </script>
                            <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

                        </div>
                    </div>
                    <div class="sdg-graph-container">
                        <div style="width: 100px; height: 280px; margin-left: -90px;">
                            <canvas id="myChart17"></canvas>
                        </div>
                        <div id="sdg17Chart"></div>
                        <script src="https://cdn.plot.ly/plotly-3.0.1.min.js"></script>
                        <script>
                            // Function to load and display the SDG 17 chart with filtering
                            function loadSDG17Chart(year = '', campus = '') {
                                // Get current campus from session if not provided
                                if (campus === '') {
                                    campus = '<?php echo $_SESSION['campus']; ?>';
                                }

                                const url = `../../process/fetch/get_sdg17_data.php?year=${year}&campus=${campus}`;

                                console.log(`Fetching data from URL: ${url}`);
                                console.log(`Current campus: ${campus}`);

                                fetch(url)
                                    .then(response => {
                                        console.log(`Received response with status: ${response.status}`);
                                        if (!response.ok) {
                                            throw new Error(`Server returned ${response.status} ${response.statusText}`);
                                        }
                                        return response.json();
                                    })
                                    .then(data => {
                                        console.log('Data received:', data);

                                        if (data.error) {
                                            console.error('Server error:', data.error);
                                            document.getElementById('sdg17Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${data.error}</div>`;
                                            return;
                                        }

                                        // Handle year dropdown population
                                        const yearFilter = document.getElementById('yearFilter');
                                        if (data.years && data.years.length > 0) {
                                            console.log('Populating year filter with years:', data.years);

                                            yearFilter.innerHTML = ''; // Clear existing options

                                            data.years.forEach(yr => {
                                                const option = document.createElement('option');
                                                option.value = yr;
                                                option.textContent = yr;
                                                yearFilter.appendChild(option);
                                            });

                                            // Set the default selected year to the latest year
                                            if (year) {
                                                yearFilter.value = year;
                                            } else if (data.selectedYear) {
                                                yearFilter.value = data.selectedYear;
                                            }
                                        } else {
                                            console.warn('No years available to populate the filter.');
                                            yearFilter.innerHTML = '<option selected>No Available Years</option>'; // Show placeholder option
                                        }

                                        // Handle case when no data is available
                                        let indicatorNames = [];
                                        let points = [];

                                        if (data.sdgData && Array.isArray(data.sdgData) && data.sdgData.length > 0) {
                                            indicatorNames = data.sdgData.map(item => `${item.indicator_name} (${item.points} pts)`);
                                            points = data.sdgData.map(item => item.points);
                                        } else {
                                            console.warn('No SDG data available for the selected criteria.');
                                            indicatorNames = ['No Data Available']; // Placeholder label
                                            points = [null]; // Prevents Plotly errors
                                        }

                                        // Prepare the trace for the chart
                                        const trace = {
                                            x: points,
                                            y: indicatorNames,
                                            type: 'bar',
                                            orientation: 'h',
                                            marker: {
                                                color: 'rgb(0, 71, 107)' // Dark blue color for SDG 17
                                            }
                                        };

                                        // Define layout
                                        const layout = {
                                            title: data.sdgData.length > 0 ? `SDG 17 Scores (${year || 'Latest'}) - Campus: ${campus || 'All'}` : '',
                                            xaxis: {
                                                title: 'Points',
                                                range: [0, 100],
                                                visible: data.sdgData.length > 0 // Hide x-axis if no data
                                            },
                                            yaxis: {
                                                automargin: true,
                                                showticklabels: data.sdgData.length > 0 // Hide y-axis labels when no data
                                            },
                                            annotations: data.sdgData.length === 0 ? [{
                                                text: "No Data Available",
                                                xref: "paper",
                                                yref: "paper",
                                                x: 0.5,
                                                y: 0.5,
                                                showarrow: false,
                                                font: {
                                                    size: 18,
                                                    color: "red"
                                                }
                                            }] : [],
                                            margin: {
                                                l: 200,
                                                t: 40,
                                                b: 100
                                            }
                                        };

                                        // Chart configuration
                                        const config = {
                                            displaylogo: false,
                                            modeBarButtonsToRemove: [
                                                'zoom2d', 'pan2d', 'select2d', 'lasso2d', 'zoomIn2d', 'zoomOut2d',
                                                'autoScale2d', 'resetScale2d', 'hoverClosestCartesian', 'hoverCompareCartesian'
                                            ],
                                            responsive: true
                                        };

                                        console.log('Rendering chart with Plotly.');
                                        Plotly.newPlot('sdg17Chart', [trace], layout, config);
                                    })
                                    .catch(error => {
                                        console.error('Error fetching data:', error);
                                        document.getElementById('sdg17Chart').innerHTML = `<div class="alert alert-danger">Error loading data: ${error.message}</div>`;
                                    });
                            }

                            // Initialize chart and year selection event listener
                            document.addEventListener('DOMContentLoaded', function() {
                                console.log('Document loaded. Initializing SDG17 chart.');

                                // Get the current campus from session
                                const currentCampus = '<?php echo $_SESSION['campus']; ?>';
                                console.log('Current campus from session:', currentCampus);

                                // Load chart with the current campus
                                loadSDG17Chart('', currentCampus);

                                // Add event listener to the year filter
                                document.getElementById('yearFilter').addEventListener('change', function() {
                                    console.log(`Year filter changed to: ${this.value}`);
                                    const campus = <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    document.getElementById('campusFilter').value || '<?php echo $_SESSION['campus']; ?>'
                                <?php else: ?>
                                        '<?php echo $_SESSION['campus']; ?>'
                                <?php endif; ?>;

                                loadSDG17Chart(this.value, campus);
                                });

                                <?php if ($_SESSION['campus'] === 'CSD'): ?>
                                    // Add event listener to the campus filter
                                    document.getElementById('campusFilter').addEventListener('change', function() {
                                        console.log(`Campus filter changed to: ${this.value}`);
                                        const year = document.getElementById('yearFilter').value;
                                        loadSDG17Chart(year, this.value);
                                    });
                                <?php endif; ?>
                            });
                        </script>
                    </div>
                </div>
        </div>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
            crossorigin="anonymous"></script>
</body>
</html>

<script>
document.addEventListener('DOMContentLoaded', function() {
   
    const campusFilter = document.getElementById('campusFilter');
    const yearFilter = document.getElementById('yearFilter');
    function getSelectedCampus() {
        return campusFilter ? campusFilter.value : '<?php echo $current_main; ?>';
    }
    // Update all data fetches to use getSelectedCampus()
    if (campusFilter) {
        campusFilter.addEventListener('change', function() {
            const campus = getSelectedCampus();
            const year = yearFilter ? yearFilter.value : '';
            // Update all dashboard sections here:
            loadChart(year, campus);
            loadSDG1Chart(year, campus);
            loadSDG2Chart(year, campus);
            loadSDG3Chart(year, campus);
            loadSDG4Chart(year, campus);
            loadSDG5Chart(year, campus);
            loadSDG6Chart(year, campus);
            loadSDG7Chart(year, campus);
            loadSDG8Chart(year, campus);
            loadSDG9Chart(year, campus);
            loadSDG10Chart(year, campus);
            loadSDG11Chart(year, campus);
            loadSDG12Chart(year, campus);
            loadSDG13Chart(year, campus);
            loadSDG14Chart(year, campus);
            loadSDG15Chart(year, campus);
            loadSDG16Chart(year, campus);
            loadSDG17Chart(year, campus);
            // Add more as needed
        });
    }
    if (yearFilter) {
        yearFilter.addEventListener('change', function() {
            const year = yearFilter.value;
            const campus = getSelectedCampus();
            // Update all dashboard sections here:
            loadChart(year, campus);
            loadSDG1Chart(year, campus);
            loadSDG2Chart(year, campus);
            loadSDG3Chart(year, campus);
            loadSDG4Chart(year, campus);
            loadSDG5Chart(year, campus);
            loadSDG6Chart(year, campus);
            loadSDG7Chart(year, campus);
            loadSDG8Chart(year, campus);
            loadSDG9Chart(year, campus);
            loadSDG10Chart(year, campus);
            loadSDG11Chart(year, campus);
            loadSDG12Chart(year, campus);
            loadSDG13Chart(year, campus);
            loadSDG14Chart(year, campus);
            loadSDG15Chart(year, campus);
            loadSDG16Chart(year, campus);
            loadSDG17Chart(year, campus);
            // Add more as needed
        });
    }
    // Initial load
    const initialCampus = getSelectedCampus();
    const initialYear = yearFilter ? yearFilter.value : '';
    loadChart(initialYear, initialCampus);
    loadSDG1Chart(initialYear, initialCampus);
    loadSDG2Chart(initialYear, initialCampus);
    loadSDG3Chart(initialYear, initialCampus);
    loadSDG4Chart(initialYear, initialCampus);
    loadSDG5Chart(initialYear, initialCampus);
    loadSDG6Chart(initialYear, initialCampus);
    loadSDG7Chart(initialYear, initialCampus);
    loadSDG8Chart(initialYear, initialCampus);
    loadSDG9Chart(initialYear, initialCampus);
    loadSDG10Chart(initialYear, initialCampus);
    loadSDG11Chart(initialYear, initialCampus);
    loadSDG12Chart(initialYear, initialCampus);
    loadSDG13Chart(initialYear, initialCampus);
    loadSDG14Chart(initialYear, initialCampus);
    loadSDG15Chart(initialYear, initialCampus);
    loadSDG16Chart(initialYear, initialCampus);
    loadSDG17Chart(initialYear, initialCampus);
    
});
</script>