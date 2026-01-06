<?php
session_start();

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../../../../../not_authorized.php');
    exit();
}

require_once '../../../../../../process/retrieve/sdg5/retrieve_5.3.5.php';
require_once '../../../../../../process/function/year_filter.php';
require_once '../../../../../../process/function/program_list.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SDG 5 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg5.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted5.png" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://site-assets.fontawesome.com/releases/v6.7.2/css/all.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>

<a href="../../../../../../pages/admin/edit_data/admin_edit.php" class="back-button fade-in">
    <i class="fas fa-arrow-left"></i> Back
</a>

    <form id="courseEnrollmentForm" method="POST">

        <div class="research-form fade-in">
            <h2 class="header">5.3.5 Women's Application in Underrepresented Subjects</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year" id="year" onchange="filterYear(this.value)">
                    <option selected hidden disabled value="">Select Year</option>
                    <?php generateYearFilter() ?>
                </select>
            </div>

            <fieldset>
                <legend>Top 5 Male-Dominated Courses</legend>
                <div class="input-group">
                    <label for="programMaleDominated1">1. Top 1 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programMaleDominated1', true, $male_dom_one_program); ?>
                </div>
                <div class="input-group">
                    <label for="maleDominated1" id="labelMaleDominated1">Number of Students:</label>
                    <input type="text" id="maleDominated1" name="male_dominated_1" value="<?php echo $male_dom_one;?>">
                </div>

                <div class="input-group">
                    <label for="programMaleDominated2">2. Top 2 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programMaleDominated2', true, $male_dom_two_program); ?>
                </div>
                <div class="input-group">
                    <label for="maleDominated2" id="labelMaleDominated2">Number of Students:</label>
                    <input type="text" id="maleDominated2" name="male_dominated_2" value="<?php echo $male_dom_two;?>">
                </div>

                <div class="input-group">
                    <label for="programMaleDominated3">3. Top 3 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programMaleDominated3', true, $male_dom_three_program); ?>
                </div>
                <div class="input-group">
                    <label for="maleDominated3" id="labelMaleDominated3">Number of Students:</label>
                    <input type="text" id="maleDominated3" name="male_dominated_3" value="<?php echo $male_dom_three;?>">
                </div>

                <div class="input-group">
                    <label for="programMaleDominated4">4. Top 4 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programMaleDominated4', true, $male_dom_four_program); ?>
                </div>
                <div class="input-group">
                    <label for="maleDominated4" id="labelMaleDominated4">Number of Students:</label>
                    <input type="text" id="maleDominated4" name="male_dominated_4" value="<?php echo $male_dom_four;?>">
                </div>

                <div class="input-group">
                    <label for="programMaleDominated5">5. Top 5 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programMaleDominated5', true, $male_dom_five_program); ?>
                </div>
                <div class="input-group">
                    <label for="maleDominated5" id="labelMaleDominated5">Number of Students:</label>
                    <input type="text" id="maleDominated5" name="male_dominated_5" value="<?php echo $male_dom_five;?>">
                </div>
            </fieldset>

            <fieldset>
                <legend>Top 5 Female-Dominated Courses</legend>
                <div class="input-group">
                    <label for="programFemaleDominated1">1. Top 1 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programFemaleDominated1', true, $female_dom_one_program); ?>
                </div>
                <div class="input-group">
                    <label for="femaleDominated1" id="labelFemaleDominated1">Number of Students:</label>
                    <input type="text" id="femaleDominated1" name="female_dominated_1" value="<?php echo $female_dom_one; ?>">
                </div>

                <div class="input-group">
                    <label for="programFemaleDominated2">2. Top 2 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programFemaleDominated2', true, $female_dom_two_program); ?>
                </div>
                <div class="input-group">
                    <label for="femaleDominated2" id="labelFemaleDominated2">Number of Students:</label>
                    <input type="text" id="femaleDominated2" name="female_dominated_2" value="<?php echo $female_dom_two; ?>">
                </div>

                <div class="input-group">
                    <label for="programFemaleDominated3">3. Top 3 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programFemaleDominated3', true, $female_dom_three_program); ?>
                </div>
                <div class="input-group">
                    <label for="femaleDominated3" id="labelFemaleDominated3">Number of Students:</label>
                    <input type="text" id="femaleDominated3" name="female_dominated_3" value="<?php echo $female_dom_three; ?>">
                </div>

                <div class="input-group">
                    <label for="programFemaleDominated4">4. Top 4 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programFemaleDominated4', true, $female_dom_four_program); ?>
                </div>
                <div class="input-group">
                    <label for="femaleDominated4" id="labelFemaleDominated4">Number of Students:</label>
                    <input type="text" id="femaleDominated4" name="female_dominated_4" value="<?php echo $female_dom_four; ?>">
                </div>

                <div class="input-group">
                    <label for="programFemaleDominated5">5. Top 5 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programFemaleDominated5', true, $female_dom_five_program); ?>
                </div>
                <div class="input-group">
                    <label for="femaleDominated5" id="labelFemaleDominated5">Number of Students:</label>
                    <input type="text" id="femaleDominated5" name="female_dominated_5" value="<?php echo $female_dom_five; ?>">
                </div>
            </fieldset>

            <fieldset>
                <legend>Least Male-Dominated Courses</legend>
                <div class="input-group">
                    <label for="programLeastMaleDominated1">1. Least 1 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programLeastMaleDominated1', true, $male_least_one_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastMaleDominated1" id="labelLeastMaleDominated1">Number of Students:</label>
                    <input type="text" id="leastMaleDominated1" name="least_male_dominated_1" value="<?php echo $male_least_one;?>">
                </div>

                <div class="input-group">
                    <label for="programLeastMaleDominated2">2. Least 2 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programLeastMaleDominated2', true, $male_least_two_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastMaleDominated2" id="labelLeastMaleDominated2">Number of Students:</label>
                    <input type="text" id="leastMaleDominated2" name="least_male_dominated_2" value="<?php echo $male_least_two;?>">
                </div>

                <div class="input-group">
                    <label for="programLeastMaleDominated3">3. Least 3 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programLeastMaleDominated3', true, $male_least_three_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastMaleDominated3" id="labelLeastMaleDominated3">Number of Students:</label>
                    <input type="text" id="leastMaleDominated3" name="least_male_dominated_3" value="<?php echo $male_least_three;?>">
                </div>

                <div class="input-group">
                    <label for="programLeastMaleDominated4">4. Least 4 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programLeastMaleDominated4', true, $male_least_four_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastMaleDominated4" id="labelLeastMaleDominated4">Number of Students:</label>
                    <input type="text" id="leastMaleDominated4" name="least_male_dominated_4" value="<?php echo $male_least_four;?>">
                </div>

                <div class="input-group">
                    <label for="programLeastMaleDominated5">5. Least 5 Dominated Male Course:</label>
                    <?php generateProgramDropdown('programLeastMaleDominated5', true, $male_least_five_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastMaleDominated5" id="labelLeastMaleDominated5">Number of Students:</label>
                    <input type="text" id="leastMaleDominated5" name="least_male_dominated_5" value="<?php echo $male_least_five;?>">
                </div>
            </fieldset>

            <fieldset>
                <legend>Least Female-Dominated Courses</legend>
                <div class="input-group">
                    <label for="programLeastFemaleDominated1">1. Least 1 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programLeastFemaleDominated1', true, $female_least_one_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastFemaleDominated1" id="labelLeastFemaleDominated1">Number of Students:</label>
                    <input type="text" id="leastFemaleDominated1" name="least_female_dominated_1" value="<?php echo $female_least_one;?>">
                </div>

                <div class="input-group">
                    <label for="programLeastFemaleDominated2">2. Least 2 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programLeastFemaleDominated2', true, $female_least_two_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastFemaleDominated2" id="labelLeastFemaleDominated2">Number of Students:</label>
                    <input type="text" id="leastFemaleDominated2" name="least_female_dominated_2" value="<?php echo $female_least_two;?>">
                </div>

                <div class="input-group">
                    <label for="programLeastFemaleDominated3">3. Least 3 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programLeastFemaleDominated3', true, $female_least_three_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastFemaleDominated3" id="labelLeastFemaleDominated3">Number of Students:</label>
                    <input type="text" id="leastFemaleDominated3" name="least_female_dominated_3" value="<?php echo $female_least_three;?>">
                </div>

                <div class="input-group">
                    <label for="programLeastFemaleDominated4">4. Least 4 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programLeastFemaleDominated4', true, $female_least_four_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastFemaleDominated4" id="labelLeastFemaleDominated4">Number of Students:</label>
                    <input type="text" id="leastFemaleDominated4" name="least_female_dominated_4" value="<?php echo $female_least_four;?>">
                </div>

                <div class="input-group">
                    <label for="programLeastFemaleDominated5">5. Least 5 Dominated Female Course:</label>
                    <?php generateProgramDropdown('programLeastFemaleDominated5', true, $female_least_five_program); ?>
                </div>
                <div class="input-group">
                    <label for="leastFemaleDominated5" id="labelLeastFemaleDominated5">Number of Students:</label>
                    <input type="text" id="leastFemaleDominated5" name="least_female_dominated_5" value="<?php echo $female_least_five;?>">
                </div>
            </fieldset>

            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-solid fa-pen-field"></i> 
                Update Data</button>
            </div>
        </div>
    </form>
    
    <script>
        function confirmSubmission() {
          Swal.fire({
            title: "Are you sure?",
            text: "Once submitted, you will not be able to change the data!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3e8e41",
            cancelButtonColor: "#d33",
            confirmButtonText: "Yes, submit it!",
            cancelButtonText: "No, cancel!",
          }).then((result) => {
            if (result.isConfirmed) {
              submitForm();
            }
          });
        }
        
        function submitForm() {
          var formData = new FormData($("form")[0]);
        
          $.ajax({
            type: "POST",
            url: "../../../../../../process/update/update_5.3.5.php",
            data: formData,
            processData: false,
            contentType: false,
            dataType: "json",
            success: function (response) {
              console.log("Response from server:", response);
        
              if (response.success) {
                Swal.fire("Success!", response.message, "success");
              } else {
                Swal.fire(
                  "Error!",
                  response.message || "An unknown error occurred",
                  "error"
                );
              }
            },
            error: function (xhr, status, error) {
              console.error("AJAX error:", status, error);
              console.log("Response text:", xhr.responseText);
        
              Swal.fire(
                "Error!",
                "There was an error submitting your data. Please try again later.",
                "error"
              );
            },
          });
        }
    </script>

    <script src="../../../../../../javascript/yearFilter.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>