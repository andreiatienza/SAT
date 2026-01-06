<?php
session_start();

if (!isset($_SESSION['office_role'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require '../../../../../../process/function/year_dropdown.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 8 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg8.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted8.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    
    <form id="employeeCountForm" method="POST" enctype="multipart/form-data">

        <div class="research-form fade-in">
            <h2 class="header">8.2.8 Tracking pay scale for gender equity</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <fieldset>
                <legend>Salary Grade 1</legend>
                <div class="input-group">
                    <label for="maleGrade1">Male:</label>
                    <input type="number" id="maleGrade1" name="male_grade_1" placeholder="Enter number of male employees base on salary grade 1" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade1">Female:</label>
                    <input type="number" id="femaleGrade1" name="female_grade_1" placeholder="Enter number of female employees base on salary grade 1" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 2</legend>
                <div class="input-group">
                    <label for="maleGrade2">Male:</label>
                    <input type="number" id="maleGrade2" name="male_grade_2" placeholder="Enter number of male employees base on salary grade 2" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade2">Female:</label>
                    <input type="number" id="femaleGrade2" name="female_grade_2" placeholder="Enter number of female employees base on salary grade 2" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 3</legend>
                <div class="input-group">
                    <label for="maleGrade3">Male:</label>
                    <input type="number" id="maleGrade3" name="male_grade_3" placeholder="Enter number of male employees base on salary grade 3" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade3">Female:</label>
                    <input type="number" id="femaleGrade3" name="female_grade_3" placeholder="Enter number of female employees base on salary grade 3" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 4</legend>
                <div class="input-group">
                    <label for="maleGrade4">Male:</label>
                    <input type="number" id="maleGrade4" name="male_grade_4" placeholder="Enter number of male employees base on salary grade 4" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade4">Female:</label>
                    <input type="number" id="femaleGrade4" name="female_grade_4" placeholder="Enter number of female employees base on salary grade 4" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 5</legend>
                <div class="input-group">
                    <label for="maleGrade5">Male:</label>
                    <input type="number" id="maleGrade5" name="male_grade_5" placeholder="Enter number of male employees base on salary grade 5" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade5">Female:</label>
                    <input type="number" id="femaleGrade5" name="female_grade_5" placeholder="Enter number of female employees base on salary grade 5" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 6</legend>
                <div class="input-group">
                    <label for="maleGrade6">Male:</label>
                    <input type="number" id="maleGrade6" name="male_grade_6" placeholder="Enter number of male employees base on salary grade 6" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade6">Female:</label>
                    <input type="number" id="femaleGrade6" name="female_grade_6" placeholder="Enter number of female employees base on salary grade 6" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 7</legend>
                <div class="input-group">
                    <label for="maleGrade7">Male:</label>
                    <input type="number" id="maleGrade7" name="male_grade_7" placeholder="Enter number of male employees base on salary grade 7" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade7">Female:</label>
                    <input type="number" id="femaleGrade7" name="female_grade_7" placeholder="Enter number of female employees base on salary grade 7" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 8</legend>
                <div class="input-group">
                    <label for="maleGrade8">Male:</label>
                    <input type="number" id="maleGrade8" name="male_grade_8" placeholder="Enter number of male employees base on salary grade 8" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade8">Female:</label>
                    <input type="number" id="femaleGrade8" name="female_grade_8" placeholder="Enter number of female employees base on salary grade 8" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 9</legend>
                <div class="input-group">
                    <label for="maleGrade9">Male:</label>
                    <input type="number" id="maleGrade9" name="male_grade_9" placeholder="Enter number of male employees base on salary grade 9" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade9">Female:</label>
                    <input type="number" id="femaleGrade9" name="female_grade_9" placeholder="Enter number of female employees base on salary grade 9" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 10</legend>
                <div class="input-group">
                    <label for="maleGrade10">Male:</label>
                    <input type="number" id="maleGrade10" name="male_grade_10" placeholder="Enter number of male employees base on salary grade 10" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade10">Female:</label>
                    <input type="number" id="femaleGrade10" name="female_grade_10" placeholder="Enter number of female employees base on salary grade 10" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 11</legend>
                <div class="input-group">
                    <label for="maleGrade11">Male:</label>
                    <input type="number" id="maleGrade11" name="male_grade_11" placeholder="Enter number of male employees base on salary grade 11" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade11">Female:</label>
                    <input type="number" id="femaleGrade11" name="female_grade_11" placeholder="Enter number of female employees base on salary grade 11" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 12</legend>
                <div class="input-group">
                    <label for="maleGrade12">Male:</label>
                    <input type="number" id="maleGrade12" name="male_grade_12" placeholder="Enter number of male employees base on salary grade 12" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade12">Female:</label>
                    <input type="number" id="femaleGrade12" name="female_grade_12" placeholder="Enter number of female employees base on salary grade 12" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 13</legend>
                <div class="input-group">
                    <label for="maleGrade13">Male:</label>
                    <input type="number" id="maleGrade13" name="male_grade_13" placeholder="Enter number of male employees base on salary grade 13" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade13">Female:</label>
                    <input type="number" id="femaleGrade13" name="female_grade_13" placeholder="Enter number of female employees base on salary grade 13" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 14</legend>
                <div class="input-group">
                    <label for="maleGrade14">Male:</label>
                    <input type="number" id="maleGrade14" name="male_grade_14" placeholder="Enter number of male employees base on salary grade 14" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade14">Female:</label>
                    <input type="number" id="femaleGrade14" name="female_grade_14" placeholder="Enter number of female employees base on salary grade 14" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 15</legend>
                <div class="input-group">
                    <label for="maleGrade15">Male:</label>
                    <input type="number" id="maleGrade15" name="male_grade_15" placeholder="Enter number of male employees base on salary grade 15" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade15">Female:</label>
                    <input type="number" id="femaleGrade15" name="female_grade_15" placeholder="Enter number of female employees base on salary grade 15" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 16</legend>
                <div class="input-group">
                    <label for="maleGrade16">Male:</label>
                    <input type="number" id="maleGrade16" name="male_grade_16" placeholder="Enter number of male employees base on salary grade 16" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade16">Female:</label>
                    <input type="number" id="femaleGrade16" name="female_grade_16" placeholder="Enter number of female employees base on salary grade 16" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 17</legend>
                <div class="input-group">
                    <label for="maleGrade17">Male:</label>
                    <input type="number" id="maleGrade17" name="male_grade_17" placeholder="Enter number of male employees base on salary grade 17" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade17">Female:</label>
                    <input type="number" id="femaleGrade17" name="female_grade_17" placeholder="Enter number of female employees base on salary grade 17" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 18</legend>
                <div class="input-group">
                    <label for="maleGrade18">Male:</label>
                    <input type="number" id="maleGrade18" name="male_grade_18" placeholder="Enter number of male employees base on salary grade 18" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade18">Female:</label>
                    <input type="number" id="femaleGrade18" name="female_grade_18" placeholder="Enter number of female employees base on salary grade 18" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 19</legend>
                <div class="input-group">
                    <label for="maleGrade19">Male:</label>
                    <input type="number" id="maleGrade19" name="male_grade_19" placeholder="Enter number of male employees base on salary grade 19" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade19">Female:</label>
                    <input type="number" id="femaleGrade19" name="female_grade_19" placeholder="Enter number of female employees base on salary grade 19" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 20</legend>
                <div class="input-group">
                    <label for="maleGrade20">Male:</label>
                    <input type="number" id="maleGrade20" name="male_grade_20" placeholder="Enter number of male employees base on salary grade 20" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade20">Female:</label>
                    <input type="number" id="femaleGrade20" name="female_grade_20" placeholder="Enter number of female employees base on salary grade 20" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 21</legend>
                <div class="input-group">
                    <label for="maleGrade21">Male:</label>
                    <input type="number" id="maleGrade21" name="male_grade_21" placeholder="Enter number of male employees base on salary grade 21" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade21">Female:</label>
                    <input type="number" id="femaleGrade21" name="female_grade_21" placeholder="Enter number of female employees base on salary grade 21" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 22</legend>
                <div class="input-group">
                    <label for="maleGrade22">Male:</label>
                    <input type="number" id="maleGrade22" name="male_grade_22" placeholder="Enter number of male employees base on salary grade 22" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade22">Female:</label>
                    <input type="number" id="femaleGrade22" name="female_grade_22" placeholder="Enter number of female employees base on salary grade 22" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 23</legend>
                <div class="input-group">
                    <label for="maleGrade23">Male:</label>
                    <input type="number" id="maleGrade23" name="male_grade_23" placeholder="Enter number of male employees base on salary grade 23" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade23">Female:</label>
                    <input type="number" id="femaleGrade23" name="female_grade_23" placeholder="Enter number of female employees base on salary grade 23" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 24</legend>
                <div class="input-group">
                    <label for="maleGrade24">Male:</label>
                    <input type="number" id="maleGrade24" name="male_grade_24" placeholder="Enter number of male employees base on salary grade 24" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade24">Female:</label>
                    <input type="number" id="femaleGrade24" name="female_grade_24" placeholder="Enter number of female employees base on salary grade 24" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 25</legend>
                <div class="input-group">
                    <label for="maleGrade25">Male:</label>
                    <input type="number" id="maleGrade25" name="male_grade_25" placeholder="Enter number of male employees base on salary grade 25" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade25">Female:</label>
                    <input type="number" id="femaleGrade25" name="female_grade_25" placeholder="Enter number of female employees base on salary grade 25" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 26</legend>
                <div class="input-group">
                    <label for="maleGrade26">Male:</label>
                    <input type="number" id="maleGrade26" name="male_grade_26" placeholder="Enter number of male employees base on salary grade 26" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade26">Female:</label>
                    <input type="number" id="femaleGrade26" name="female_grade_26" placeholder="Enter number of female employees base on salary grade 26" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 27</legend>
                <div class="input-group">
                    <label for="maleGrade27">Male:</label>
                    <input type="number" id="maleGrade27" name="male_grade_27" placeholder="Enter number of male employees base on salary grade 27" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade27">Female:</label>
                    <input type="number" id="femaleGrade27" name="female_grade_27" placeholder="Enter number of female employees base on salary grade 27" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 28</legend>
                <div class="input-group">
                    <label for="maleGrade28">Male:</label>
                    <input type="number" id="maleGrade28" name="male_grade_28" placeholder="Enter number of male employees base on salary grade 28" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade28">Female:</label>
                    <input type="number" id="femaleGrade28" name="female_grade_28" placeholder="Enter number of female employees base on salary grade 28" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 29</legend>
                <div class="input-group">
                    <label for="maleGrade29">Male:</label>
                    <input type="number" id="maleGrade29" name="male_grade_29" placeholder="Enter number of male employees base on salary grade 29" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade29">Female:</label>
                    <input type="number" id="femaleGrade29" name="female_grade_29" placeholder="Enter number of female employees base on salary grade 29" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 30</legend>
                <div class="input-group">
                    <label for="maleGrade30">Male:</label>
                    <input type="number" id="maleGrade30" name="male_grade_30" placeholder="Enter number of male employees base on salary grade 30" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade30">Female:</label>
                    <input type="number" id="femaleGrade30" name="female_grade_30" placeholder="Enter number of female employees base on salary grade 30" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 31</legend>
                <div class="input-group">
                    <label for="maleGrade31">Male:</label>
                    <input type="number" id="maleGrade31" name="male_grade_31" placeholder="Enter number of male employees base on salary grade 31" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade31">Female:</label>
                    <input type="number" id="femaleGrade31" name="female_grade_31" placeholder="Enter number of female employees base on salary grade 31" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 32</legend>
                <div class="input-group">
                    <label for="maleGrade32">Male:</label>
                    <input type="number" id="maleGrade32" name="male_grade_32" placeholder="Enter number of male employees base on salary grade 32" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade32">Female:</label>
                    <input type="number" id="femaleGrade32" name="female_grade_32" placeholder="Enter number of female employees base on salary grade 32" min="0"
                        required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Salary Grade 33</legend>
                <div class="input-group">
                    <label for="maleGrade33">Male:</label>
                    <input type="number" id="maleGrade33" name="male_grade_33" placeholder="Enter number of male employees base on salary grade 33" min="0"
                        required>
                </div>
                <div class="input-group">
                    <label for="femaleGrade33">Female:</label>
                    <input type="number" id="femaleGrade33" name="female_grade_33" placeholder="Enter number of female employees base on salary grade 33" min="0"
                        required>
                </div>
            </fieldset>

            <!-- Upload Evidence -->
            <div class="input-group">
                <label for="evidence1">Evidence:</label>
                <span class="selection-reminder">HRMO Report on Employee Pay Scale</span>
                <div class="file-input-container">
                    <input type="file" id="evidence1" name="evidence[]" multiple accept=".pdf, .xlsx, .xls"
                        onchange="displayFileNames('evidence1', 'fileList1')" />
                </div>
                <ul id="fileList1"></ul> <!-- Correctly named list for displaying uploaded files -->
                <span class="selection-reminder"><i>*File must be in format of pdf or excel (pdf, xls, xlsx) and no larger than 40MB</i></span>
            </div>

            <br><br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

    <script src="../../../../../../javascript/sdg8_js/8.2.8.js"></script>
    <script src="../../../../../../javascript/addRemoveFiles.js"></script>
</body>

</html>