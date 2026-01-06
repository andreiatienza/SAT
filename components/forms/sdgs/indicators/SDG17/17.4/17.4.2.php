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
    <title>SDG 17 Indicator</title>
    <link rel="stylesheet" href="../../../../../../styles/indicator.css">
    <link rel="stylesheet" href="../../../../../../styles/sdg17.css">
    <link rel="shortcut icon" href="../../../../../../assets/images/sdg-icons/inverted17.png" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>

<body>

    <form id="sustainabilityCoursesForm"  method="POST">

        <div class="research-form">
            <h2>17.4.2 Education for SDGs: specific courses on sustainability</h2>
            
            <div class="input-group">
                <label for="year">Select Year:</label>
                <select name="year">
                    <option value="" selected disabled hidden>Select Year</option> <!-- Empty default option -->
                    <?php generateYearDropdown(); ?>
                </select>
            </div>

            <!-- Offer of Courses on Sustainability -->
            <div class="input-group">
                <label>Does your campus offer specific courses on sustainability? <br> <span class="selection-reminder">Please select an option below</span></label>
                <div class="radio-group">
                    <input type="radio" id="sustainabilityCoursesYes" name="sustainability_courses_offer" value="yes"
                        >
                    <label class="radio-label" for="sustainabilityCoursesYes">Yes</label>
                    <input type="radio" id="sustainabilityCoursesNo" name="sustainability_courses_offer" value="no"
                        >
                    <label class="radio-label" for="sustainabilityCoursesNo">No</label>
                </div>
            </div>

            <!-- Total number of specific courses -->
            <div class="input-group">
                <label for="totalSpecificCourses">Total number of specific courses on sustainability:</label>
                <input type="number" id="totalSpecificCourses" name="total_specific_courses"
                    value="0" readonly >
            </div>

            <fieldset>
                <legend>Course Details</legend>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#courseModal">
                    <i class="fas fa-plus"></i> Add Course Details
                </button>
                <div class="modal fade" id="courseModal" tabindex="-1" aria-labelledby="courseModalLabel"
                    aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h1 class="modal-title fs-5" id="courseModalLabel">Add Course Details</h1>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label for="course" class="form-label"><i class="fas fa-heading"></i> Title of course</label>
                                    <input type="text" class="form-control" id="course"
                                        placeholder="Enter title of course" >
                                </div>

                                <div class="mb-3">
                                    <label for="type" class="form-label"><i class="fa-solid fa-layer-group"></i> Type of course</label>
                                    <select name="type_course[]" class="form-control" id="type" >
                                        <option value="" hidden>Select type of course</option>
                                        <option value="Electives">Electives</option>
                                        <option value="Full Undergraduate">Full Undergraduate</option>
                                        <option value="Full Graduate">Full Graduate</option>
                                    </select>
                                </div>
                        
                                <div class="mb-3">
                                    <label for="description" class="form-label"><i class="fa-solid fa-list"></i> Short description</label>
                                    <textarea id="description" class="form-control" 
                                        placeholder="Enter description's name"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="totalCost" class="form-label"><i
                                            class="fa-solid fa-money-bill-wave"></i> Total cost</label>
                                    <input type="text" id="totalCost" class="form-control"
                                        placeholder="Enter total cost" min="0" >
                                </div>
                                 <div class="mb-3">
                                    <label for="fundSource" class="form-label"><i class="fa-solid fa-folder-plus"></i> Fund Source:</label>
                                        <select id="fundSource" class="form-control">
                                            <option value="" selected hidden>Select an option</option>
                                            <option value="MDS">MDS</option>
                                            <option value="STF">STF</option>
                                            <option value="RTF">RTF</option>
                                            <option value="Externally funded">Externally funded</option>
                                            <option value="Others">Others</option>
                                    </select>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-primary" id="courseBtn">Add
                                    Course</button>
                            </div>
                        </div>
                    </div>
                </div>
                <br><br>
                <table class="table table-striped" id="courseTable">
                    <thead>
                        <tr>
                            <th scope="col">Title of course</th>
                            <th scope="col">Type of course</th>
                            <th scope="col">Short description</th>
                            <th scope="col">Total cost</th>
                            <th scope="col">Fund source</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Dynamic rows will be added here -->
                    </tbody>
                </table>
            </fieldset>

            <br>
            <div class="submit-btn-container">
                <button type="button" class="submit-btn" onclick="confirmSubmission()"><i class="fa-regular fa-paper-plane fa-1x"></i> Submit Data</button>
            </div>
        </div>


    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

    <script src="../../../../../../javascript/sdg17_js/17.4.2.js"></script>
</body>

</html>