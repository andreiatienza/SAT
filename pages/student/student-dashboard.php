<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Page</title>
    <link rel="shortcut icon" href="../../assets/images/sdo/sdo-logo-lipa.png" type="image/x-icon">
    <link rel="stylesheet" href="../../styles/stud-dash.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
        integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>

<body>
    <?php
    require_once "../../process/server/conn.php"; // Include your database connection
    
    include "../../components/navbar/stud_dash_navbar.php";

    // Check if sr_code is set in the session
    if (isset($_SESSION['sr_code'])) {
        $sr_code = htmlspecialchars($_SESSION['sr_code']); // Sanitize output
    
        // Fetch the student's name from the database
        $sql = "SELECT name FROM tb_student WHERE sr_code = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $sr_code);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $student = $result->fetch_assoc();
            $student_name = htmlspecialchars($student['name']); // Sanitize the name
        } else {
            // Handle case where student is not found
            $student_name = "Student";
        }
    } else {
        // Redirect to login if not set
        header("Location: ./not_authorized.php");
        exit();
    }

    // Close the database connection
    $conn->close();
    ?>

    <div class="welcome-message">
        <h3><i class="fa-solid fa-circle-info"></i> Welcome, <?php echo $student_name; ?></h3>
    </div>

    <div class="container">
        <div class="box">
            <!-- Content for the first box -->
            <h4><i class="fa-solid fa-pencil"></i> Student Information Sheet (SIS)</h4>
            <p>Fill-up / View the SIS</p>
            <p>Every School Year</p>
            <a href="sis" class="button">Open</a> <!-- Button 1 -->
        </div>
        <div class="box">
            <!-- Content for the second box -->
            <h4><i class="fa-solid fa-pen-to-square"></i> Student Information Sheet (SIS) Update</h4>
            <p>Fill-up / View the SIS Updating Form</p>
            <p>Every Semester</p>
            <a href="update_sis/update_sis.php" class="button">Open</a> <!-- Button 2 -->
        </div>
    </div>


</body>

</html>