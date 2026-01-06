<?php

session_start();

require_once '../../process/server/conn.php';

if (!isset($_SESSION['sr_code'])) {
    header('Location: ../../not_authorized.php');
    exit();
}


?>

<?php include('../../process/printing/print_sdg1.php'); ?>
<?php include('../../process/printing/print_sdg2.php'); ?>
<?php include('../../process/printing/print_sdg3.php'); ?>
<?php include('../../process/printing/print_sdg4.php'); ?>
<?php include('../../process/printing/print_sdg5.php'); ?>
<?php include('../../process/printing/print_sdg6.php'); ?>
<?php include('../../process/printing/print_sdg7.php'); ?>
<?php include('../../process/printing/print_sdg8.php'); ?>
<?php include('../../process/printing/print_sdg9.php'); ?>
<?php include('../../process/printing/print_sdg10.php'); ?>
<?php include('../../process/printing/print_sdg11.php'); ?>
<?php include('../../process/printing/print_sdg12.php'); ?>
<?php include('../../process/printing/print_sdg13.php'); ?>
<?php include('../../process/printing/print_sdg14.php'); ?>
<?php include('../../process/printing/print_sdg15.php'); ?>
<?php include('../../process/printing/print_sdg16.php'); ?>
<?php include('../../process/printing/print_sdg17.php'); ?>

<!DOCTYPE html>
<html lang="en">



<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>For-CCsUpdated_Sustainability-Dashboard</title>
    <link rel="stylesheet" href="../../styles/print.css">
    
</head>
<body>
    <div id="report-content">
        
        <button onclick="window.print()">Print Report</button>
        <button onclick="downloadPDF()">Download as PDF</button>
        
    
    <p><strong>Sustainability Assessment Tool (SAT) is a tool</strong> to accurately document and evaluate the
        sustainability initiatives
        of the University through the central
        administration and constituent campuses.</p>
    <p>Incorporating indicators from the <strong>
            THE Impact Rankings, UI GreenMetric, WURI QS Star Ranking, and the legal
            mandates on Gender and Development (GAD),
        </strong> other pertinent areas identified by the office, the SAT has been
        customized to serve as a localized
        instrument for sustainability reporting.</p>

    <p>This tool will assist the University in identifying its core areas of strength and, more significantly, areas
        that necessitate improvements in terms of sustainability.</p>
    <h5 style="background-color: #E5233D; color: white;">SDG 1 No Poverty</h5> <!-- Moved outside the container -->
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
                    <b>1.1.1 Research on poverty</b><br>
                    Total number of published research on poverty:
                    <span class="green-text"><?php echo $total_research_on_poverty; ?></span><br>
                    Total number of published research co-authored with low or lower-middle income countries:
                    <span class="green-text"><?php echo $total_research_coauthored_with_lmic; ?></span>
                    <br><br>

                    List of research: <a
                        href="../../components/forms/printing_form/printing_form_sdg1/form_sdg1_1.1.1.php">See Research
                        List</a><br><br>

                </td>
                <td><span class="green-text"><?php echo $total_research_poverty_pts; ?></span></td>
            </tr>

            <tr>
                <td>1.2</td>
                <td>Financial aid to low-income students</td>
                <td>
                    <b>1.2.1 Tuition assistance</b><br><br>
                    <b>Student overall population (male&emsp;<span
                            class="green-text"><?php echo htmlspecialchars($total_male_pop); ?></span>/female
                        &emsp;<span class="green-text"><?php echo htmlspecialchars($total_female_pop); ?></span>):<span
                            class="green-text"><?php echo htmlspecialchars($total_student_population); ?></span></b><br>
                    &emsp;•&emsp;First Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_first_pop); ?></span><br>
                    &emsp;•&emsp;Second Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_second_pop); ?></span><br>
                    &emsp;•&emsp;Third Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_third_pop); ?></span><br>
                    &emsp;•&emsp;Fourth Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_fourth_pop); ?></span><br>
                    &emsp;•&emsp;Fifth Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_fifth_pop); ?></span><br><br>

                    <b>Proportion of students who received tuition assistance:</b><br><br>

                    Total number of students who received tuition assistance:<span
                        class="green-text"><?php echo htmlspecialchars($total_stud_tuition_ass); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_male_tuition_ass); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_female_tuition_ass); ?></span>)
                    <br><br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_private_scholarship); ?></span> %
                    of campus students’ population received private-funded scholarship<br><br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_government_scholar); ?></span> % of
                    campus students’ population received government-funded scholarship<br><br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_both_scholar); ?></span> % of
                    campus students’ population received both private and government-funded scholarships<br><br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_other_scholar); ?></span> % of
                    campus students’ population received other available scholarship<br><br>

                    <b>Students from low-income families:</b><br>
                    &emsp;•&emsp;First Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_first_low_income); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_low_income); ?></span>
                    / female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_low_income); ?></span>)<br>

                    &emsp;•&emsp;Second Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_second_low_income); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_second_low_income); ?></span>
                    /female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_second_low_income); ?></span>)<br>

                    &emsp;•&emsp;Third Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_third_low_income); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_third_low_income); ?></span>
                    /female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_third_low_income); ?></span>)<br>

                    &emsp;•&emsp;Fourt Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_fourth_low_income); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_fourth_low_income); ?></span>
                    /female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_fourth_low_income); ?></span>)<br>

                    &emsp;•&emsp;Fifth Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_fifth_low_income); ?>
                    </span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_fifth_low_income); ?> </span>
                    /female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_fifth_low_income); ?></span>)<br><br>


                    <b>Students whose family is a member of 4Ps:</b><br>
                    &emsp;•&emsp;First Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_stud_4ps); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_stud_4ps); ?></span>
                    / female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_stud_4ps); ?></span>)<br>

                    &emsp;•&emsp;Second Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_stud_4ps_second); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_stud_4ps_second); ?></span>
                    /female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_stud_4ps_second); ?></span>)<br>

                    &emsp;•&emsp;Third Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_stud_4ps_third); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_stud_4ps_third); ?></span>
                    /female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_stud_4ps_third); ?></span>)<br>

                    &emsp;•&emsp;Fourt Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_stud_4ps_fourth); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_stud_4ps_fourth); ?></span>
                    /female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_stud_4ps_fourth); ?></span>)<br>

                    &emsp;•&emsp;Fifth Year: <span
                        class="green-text"><?php echo htmlspecialchars($total_stud_4ps_fifth); ?>
                    </span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male_stud_4ps_fifth); ?> </span>
                    /female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_stud_4ps_fifth); ?></span>)<br><br>



                    <b>Proportion of students from low-income families that received
                        tuition assistance (male/female):</b><br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_private_scholarship1); ?> </span>%
                    of campus low
                    income students’ population received private-funded scholarship<br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_govern_scholar1); ?> </span> % of
                    campus
                    low income students’ population received
                    government-funded scholarship<br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_both_scholar1); ?> </span>% of
                    campus low
                    income students’ population received both
                    private and government-funded scholarships<br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_other_scholar1); ?> </span>% of
                    campus low
                    income students’ population received other
                    available scholarship<br><br>

                    <b>1.2.2 Vouchers for study related expenses:</b><br><br>
                    <em>Vouchers for Books:</em><br>
                    Total number of students who received vouchers for books: <span
                        class="green-text"><?php echo htmlspecialchars($total_book_voucher_students); ?></span> <br>
                    Total amount provided: <span
                        class="green-text"><?php echo htmlspecialchars($total_amount_voucher_students); ?> </span>
                    <br><br>

                    <em>Vouchers for Computers:</em><br>
                    Total number of students who received vouchers for computers: <span
                        class="green-text"><?php echo htmlspecialchars($total_computer_voucher_students); ?></span> <br>
                    Total amount provided: <span
                        class="green-text"><?php echo htmlspecialchars($total_computer_voucher_amount); ?></span><br><br>

                    <em>Vouchers for School supplies:</em><br>
                    Total number of students who received vouchers for school
                    supplies: <span
                        class="green-text"><?php echo htmlspecialchars($total_school_supplies_voucher_amount); ?></span>
                    <br>
                    Total amount provided: <span
                        class="green-text"><?php echo htmlspecialchars($total_supplies_voucher_amount); ?></span>
                    <br><br>


                    <span class="green-text"><?php echo htmlspecialchars($result_pup_receive_vou); ?></span> % of the
                    student population receives vouchers for study related
                    expenses.<br><br>

                    <b>1.2.3 Other low-income support for students</b><br><br>

                    Total number of other low income support for students: <span
                        class="green-text"><?php echo htmlspecialchars($sdg1_ppa1); ?></span><br><br>

                    List of PPA's: <a
                        href="../../components/forms/printing_form/printing_form_sdg1/form_sdg1_1.2.3.php">See PPA's
                        list</a><br>

                </td>
                <td>value to be fetch</td>
            </tr>
            <tr>
                <td>1.3</td>
                <td>University anti-poverty programmes</td>
                <td>
                    <b>1.3.1 Admission target of low-income students</b><br>
                    Targets to admit students who fall into the low-income household
                    group.<br><br>

                    Campus target for admission of low-income students (%):<span
                        class="green-text"><?php echo htmlspecialchars($total_low_income_admitted); ?></span><br><br>

                    Total number of admitted students in the Bachelor of Public Administration: <span
                        class="green-text"><?php echo htmlspecialchars($total_bpa_student); ?></span> (male <span
                        class="green-text"><?php echo htmlspecialchars($total_bpa_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bpa_female); ?></span>)<br>
                    Total number of admitted students in the Bachelor of Science in Business Administration majoring in
                    Human Resource Management: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_hrm_student); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_hrm_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_hrm_female); ?></span> )<br>
                    Total number of admitted students in the Bachelor of Science Business Administration Major in
                    Marketing Resource Management: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_mrm_student); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_mrm_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_mrm_female); ?></span> )<br>
                    Total number of admitted students in the Bachelor of Science Business Administration Major in
                    Operations Management: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_om_student); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_om_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsba_om_female); ?></span> )<br>
                    Total number of admitted students in the Bachelor of Science in Management Accounting: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsma_student); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsma_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsma_female); ?></span> )<br>
                    Total number of admitted students in the Bachelor of Science in Psychology: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsp_students); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsp_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsp_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Arts in Communication: <span
                        class="green-text"><?php echo htmlspecialchars($total_bac_students); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bac_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bac_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Science in Industrial Engineering: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsie_students); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsie_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsie_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Industrial Technology - Electrical Technology:
                    <span class="green-text"><?php echo htmlspecialchars($total_bitet_students); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bitet_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bitet_female); ?></span>)<br>

                    Total number of admitted students in the Bachelor of Industrial Technology - Electronics Technology:
                    <span class="green-text"><?php echo htmlspecialchars($total_bitet_elec_students); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_bitet_elec_male); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_bitet_elec_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Industrial Technology - Instrumental and
                    Control Technology: <span
                        class="green-text"><?php echo htmlspecialchars($total_bitet_inst_ctrl_tech_students); ?></span>
                    ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bitet_inst_ctrl_tech_male); ?></span> /
                    female <span class="green-text"><?php echo htmlspecialchars($total_bitet_inst_ctrl_tech_female); ?>
                    </span> )<br>

                    Total number of admitted students in the Bachelor of Industrial Technology - Computer Technology:
                    <span class="green-text"><?php echo htmlspecialchars($total_bitet_comp_tech_students); ?></span> (
                    male <span class="green-text"><?php echo htmlspecialchars($total_bitet_comp_tech_male); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_bitet_comp_tech_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Science in Computer Science: <span
                        class="green-text"><?php echo htmlspecialchars($total_bscs_students); ?></span> (male <span
                        class="green-text"><?php echo htmlspecialchars($total_bscs_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bscs_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Science in Information Technology: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsit_students); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsit_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsit_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Secondary Education Major in English: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsed_eng_students); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsed_eng_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsed_eng_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Secondary Education Major in Mathematics: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsed_math_students); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_bsed_math_male); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_bsed_math_female); ?></span> )<br>

                    Total number of admitted students in the Bachelor of Secondary Education Major in Sciences: <span
                        class="green-text"><?php echo htmlspecialchars($total_bsed_sci_students); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_bsed_sci_male); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_bsed_sci_female); ?></span> )<br>



                    <span class="green-text"><?php echo htmlspecialchars($low_income_admitted); ?></span> % of admitted
                    students are from low-income families.<br><br>

                    <b>1.3.2 Graduation/completion targets of low-income students</b>
                    Graduation/completion targets for students who fall into the lowincome household group.<br>

                    Campus target for graduation of low-income students (%): <span
                        class="green-text"><?php echo htmlspecialchars($total_graduate_low_stud); ?></span><br>

                    Total number of graduates from Bachelor of Public Administration: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsa); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsa); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsa); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Science in Business Administration majoring in
                    Human Resource Management: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsa_hrm); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsa_hrm); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsa_hrm); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Science Business Administration Major in
                    Marketing Resource Management:
                    <span class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsa_mkt); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsa_mkt); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsa_mkt); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Science Business Administration Major in
                    Operations Management: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsa_ops); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsa_ops); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsa_ops); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Science in Management Accounting: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsa_ma); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsa_ma); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsa_ma); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Science in Psychology: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsc_psych); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsc_psych); ?></span>
                    / female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsc_psych); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Arts in Communication: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_ba_comm); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_ba_comm); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_ba_comm); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Science in Industrial Engineering: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsc_ie); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsc_ie); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsc_ie); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Industrial Technology - Electrical Technology:
                    <span class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bit_et); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bit_et); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bit_et); ?></span>)<br>

                    Total number of graduates from Bachelor of Industrial Technology - Electronics Technology:
                    <span class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bit_elex); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bit_elex); ?></span> /
                    female
                    <span class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bit_elex); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Industrial Technology - Instrumental and
                    Control Technology: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bit_ict); ?></span>
                    ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bit_ict); ?></span> /
                    female <span class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bit_ict); ?>
                    </span> )<br>

                    Total number of graduates from Bachelor of Industrial Technology - Computer Technology:
                    <span class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bit_ct); ?></span> (
                    male <span
                        class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bit_ct); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bit_ct); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Science in Computer Science: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bscs); ?></span> (male <span
                        class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bscs); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bscs); ?></span> )<br>

                    Total number of graduates from Bachelor of Science in Information Technology: <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsit); ?></span> (
                    male <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsit); ?></span>
                    / female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsit); ?></span> )<br>

                    Total number of graduates from Bachelor of Secondary Education Major in English: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsed_eng); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsed_eng); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsed_eng); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Secondary Education Major in Mathematics: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsed_math); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsed_math); ?></span>
                    / female
                    <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsed_math); ?></span>
                    )<br>

                    Total number of graduates from Bachelor of Secondary Education Major in Sciences: <span
                        class="green-text"><?php echo htmlspecialchars($total_addmiss_prog_bsed_sci); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_addmiss_prog_bsed_sci); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_addmiss_prog_bsed_sci); ?></span>
                    ) <br><br>

                    Total number of low-income graduates: <span
                        class="green-text"><?php echo htmlspecialchars($total_grad_low_stud); ?></span> (male <span
                        class="green-text"><?php echo htmlspecialchars($total_male_grad_low); ?></span> / female <span
                        class="green-text"><?php echo htmlspecialchars($total_female_grad_low); ?></span> )<br><br>

                    <span class="green-text"><?php echo htmlspecialchars($total_percent_grad_low_stud); ?></span> % of
                    graduated students are from low-income families.<br><br><br>

                    <b>1.3.3 Low-income student support (provided and directed by the institution)</b><br>
                    Provide support (e.g. food, housing, transportation, legal services) for
                    students from low-income families to enable them to complete university<br><br>

                    Statistics (male/female)<br>
                    &emsp;•&emsp;Total number of low-income students that cut size of meals due
                    to poverty: <span
                        class="green-text"><?php echo htmlspecialchars($total_students_cut_meals); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_male); ?></span>
                    /female <span class="green-text"><?php echo htmlspecialchars($total_female); ?></span>)<br>
                    &emsp;•&emsp;Total number of low-income students that eat less due to
                    poverty: <span
                        class="green-text"><?php echo htmlspecialchars($total_low_income_students_eat_less); ?></span>
                    (male <span class="green-text"><?php echo htmlspecialchars($total_low_income_male); ?></span> /
                    female <span class="green-text"><?php echo htmlspecialchars($total_low_income_female); ?></span>
                    )<br>
                    &emsp;•&emsp;Total number of low-income students that stays in boarding
                    house/dormitory: <span
                        class="green-text"><?php echo htmlspecialchars($total_low_income_students_dormitory); ?></span>
                    ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_low_income_male_dormitory); ?></span>
                    / female <span
                        class="green-text"><?php echo htmlspecialchars($total_low_income_female_dormitory); ?></span>
                    )<br>
                    &emsp;•&emsp;Total number of low-income students who spends Php 101 and
                    above in commuting: <span
                        class="green-text"><?php echo htmlspecialchars($total_students_high_commute); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_high_commute); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_female_high_commute); ?></span> )<br>
                    &emsp;•&emsp;Total number of low-income students that are in need of legal
                    assistance: <span
                        class="green-text"><?php echo htmlspecialchars($total_students_legal_assist); ?></span> (male
                    <span class="green-text"><?php echo htmlspecialchars($total_male_legal_assist); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_female_legal_assist); ?></span>)<br><br>



                    Total number of PPAs that supports low-income students: <span
                        class="green-text"><?php echo htmlspecialchars($sdg1_ppa2); ?></span><br><br>

                    List of PPA's: <a
                        href="../../components/forms/printing_form/printing_form_sdg1/form_sdg1_1.3.3.php">See PPA's
                        list</a><br><br>

                    <b>1.3.4 Student Employment</b>
                    Have measures to track student employment to support their financial needs.<br><br>
                    Total number of working students ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_male_working_stud); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_female_working_stud); ?></span> ) :
                    <span class="green-text"><?php echo htmlspecialchars($total_working_students); ?></span> <br><br>

                    &emsp;•&emsp; First Year level <span
                        class="green-text"><?php echo htmlspecialchars($total_first_working_stud); ?></span> <br>
                    &emsp;•&emsp; Working hours<br><br>

                    &emsp;•&emsp; Second Year level <span
                        class="green-text"><?php echo htmlspecialchars($total_second_working_stud); ?></span><br>
                    &emsp;•&emsp; Working hours<br><br>

                    &emsp;•&emsp; Third Year level <span
                        class="green-text"><?php echo htmlspecialchars($total_third_working_stud); ?></span><br>
                    &emsp;•&emsp; Working hours<br><br>

                    &emsp;•&emsp; Fourth Year level <span
                        class="green-text"><?php echo htmlspecialchars($total_fourth_working_stud); ?></span> <br>
                    &emsp;•&emsp; Working hours<br><br>

                    Total number of working students from low-income families: <span
                        class="green-text"><?php echo htmlspecialchars($total_low_income_working_students); ?></span> (
                    male <span class="green-text"><?php echo htmlspecialchars($total_low_male_working_stud); ?></span> /
                    female
                    <span class="green-text"><?php echo htmlspecialchars($total_low_female_working_stud); ?></span>)
                    <br><span class="green-text"><?php echo htmlspecialchars($percent_low_income_working); ?></span> %
                    of working students are from low income families.<br><br>

                    Total number of student assistants in the campus: <span
                        class="green-text"><?php echo htmlspecialchars($total_stud_assist); ?></span>
                    ( male <span class="green-text"><?php echo htmlspecialchars($total_male_stud_assist); ?></span> /
                    female <span class="green-text"><?php echo htmlspecialchars($total_female_stud_assist); ?></span> )
                    <br>Total amount of student paid to SAs:____<br>

                    &emsp;•&emsp; Year level<br>
                    &emsp;•&emsp; Length of service <br><br>

                    Total number of student assistants from low-income families: <span
                        class="green-text"><?php echo htmlspecialchars($total_low_stud_assist); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_low_male_stud_assist); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_low_female_stud_assist); ?></span>)
                    <br> <span class="green-text"><?php echo htmlspecialchars($percent_low_stud_assist); ?></span> % of
                    student assistants are from low-income families.<br><br>

                    <b>1.3.5 Student support from low-income countries</b><br>
                    Total number of foreign students: <span
                        class="green-text"><?php echo htmlspecialchars($total_foreign_stud); ?></span> ( male <span
                        class="green-text"><?php echo htmlspecialchars($total_foreign_male_stud); ?></span> / female
                    <span class="green-text"><?php echo htmlspecialchars($total_foreign_female_stud); ?></span> )<br>
                    Total number of foreign students from low-income<br>
                    countries: <span class="green-text"><?php echo htmlspecialchars($total_foreign_stud_low); ?></span>
                    ( male <span class="green-text"><?php echo htmlspecialchars($total_foreign_male_stud_low); ?></span>
                    / female <span
                        class="green-text"><?php echo htmlspecialchars($total_foreign_female_stud_low); ?></span> )<br>
                    Total number of foreign students from low-income countries that<br>
                    received financial support from the campus: <span
                        class="green-text"><?php echo htmlspecialchars($total_foreign_low_scholar); ?></span> ( male
                    <span class="green-text"><?php echo htmlspecialchars($total_foreign_male_low_scholar); ?></span> /
                    female <span
                        class="green-text"><?php echo htmlspecialchars($total_foreign_female_low_scholar); ?></span>
                    )<br><br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_foreign_low); ?></span> % of
                    foreign students studying at the campus are from low-income countries.<br>
                    <span class="green-text"><?php echo htmlspecialchars($percentage_foreign_low_scholar); ?></span>%
                    foreign students from low-income countries received financial
                    support from the campus.<br><br>
                    Total amount of grants provided to foreign students from low-income
                    countries:_______<br>
                    List of scholarships provided: _______
                </td>
                <td>value to be fetch</td>
            </tr>

            <td>1.4</td>
            <td> Community anti-poverty programmes <br><br>(Extension Activities)</td>

            <td><b>1.4.1 Local Start-Up Assistance</b>
                Provide assistance in the local community supporting the start-up of <br> financially and socially
                sustainable businesses through relevant <br>
                education or resources (e.g. mentorship programmes, training <br> workshops, access to university
                facilities) <br> <br>
                Total number of assistance provided to local start-up: <span class="green-text"><?php echo htmlspecialchars($sdg1_ppa3); ?></span><br> <br>
                
                 List of PPA's: <a
                        href="../../components/forms/printing_form/printing_form_sdg1/form_sdg1_1.4.1.php">See PPA's
                        list</a><br><br>


                <b>1.4.2 Local Start-up Financial Assistance</b><br>
                Provide financial assistance to the local community supporting the<br>
                start-up of financially and socially sustainable businesses.<br><br>
                Total number of start-ups provided
                with financial assistance: <span class="green-text"><?php echo htmlspecialchars($total_startup_financial); ?></span><br>
                Total amount provided: <span class="green-text"><?php echo htmlspecialchars($amount_startup_financial); ?></span> <br>
                Fund source: <span class="green-text"><?php echo htmlspecialchars($fund_startup_financial); ?></span><br>
                List of start-up assisted financially: <span class="green-text"><?php echo htmlspecialchars($list_startup_financial); ?></span> <br><br>

                <b>1.4.3 Programmes for services access (extension services)</b><br>
                Organize training or programmes to improve access to basic services
                for all (e.g. health- nutrition, child mortality; standard of living- cooking
                fuel, sanitation, drinking water, electricity, housing, assets)<br><br>
                Total number of PPAs implemented to improve community access to
                basic services: <span class="green-text"><?php echo htmlspecialchars($sdg1_ppa4); ?></span><br><br>
                
                                 List of PPA's: <a
                        href="../../components/forms/printing_form/printing_form_sdg1/form_sdg1_1.4.3.php">See PPA's
                        list</a><br><br>
            </td>
            <td>value to be fetch</td>
            </tr>
            <tr>
                <td>
                    1.5
                </td>
                <td>Policy addressing poverty</td>
                <td> <b>1.5.1 Participation in policy addressing poverty</b><br>
                    Participate in policy making at local, regional, national and/or global<br>
                    level to implement programmes and policies to end poverty in all its<br>
                    dimensions.<br><br>
                    Number of participation in policy making: <span class="green-text"><?php echo htmlspecialchars($participation_policy); ?></span><br>
                    Level of participation: <span class="green-text"><?php echo htmlspecialchars($level_participation); ?></span><br>
                </td>
                <td>value to be fetch</td>
            </tr>
        </tbody>
    </table>
    <h5 style="background-color: #FFA000; color: white;">SDG 2 Zero Hunger</h5> <!-- Moved outside the container -->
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
                <td>2.1</td>
                <td>Research on hunger</td>
                <td><b>2.1.1 Research on hunger</b><br><br>
                    Total number of published research on hunger:
                    <span class="green-text"><?php echo $total_research_on_hunger; ?></span><br><br>

                   List of research: <a
                        href="../../components/forms/printing_form/printing_form_sdg2/form_sdg2_2.1.1.php">See Research
                        List</a><br><br>

                </td>
                <td><span class="green-text"><?php echo $total_research_hunger_pts; ?></span></td>
            </tr>
            <tr>
                <td>2.2</td>
                <td>Campus food waste</td>
                <td><b>2.2.1 Total campus food waste</b><br><br>
                    This is the total food that is discarded or lost uneaten by all catering<br>
                    services on campus. <br><br>
                    Total food waste on campus:<span
                        class="green-text"><?php echo array_sum($total_food_waste); ?></span>(per month; kg)<br>
                    1. January <span class="green-text"><?php echo $jan_waste; ?></span> <br>
                    2. February<span class="green-text"><?php echo $feb_waste; ?></span><br>
                    3. March <span class="green-text"><?php echo $mar_waste; ?></span><br>
                    4. April <span class="green-text"><?php echo $apr_waste; ?></span><br>
                    5. May <span class="green-text"><?php echo $may_waste; ?></span><br>
                    6. June <span class="green-text"><?php echo $jun_waste; ?></span><br>
                    7. July <span class="green-text"><?php echo $jul_waste; ?></span><br>
                    8. August <span class="green-text"><?php echo $aug_waste; ?></span><br>
                    9. September <span class="green-text"><?php echo $sep_waste; ?></span><br>
                    10. October <span class="green-text"><?php echo $oct_waste; ?></span><br>
                    11. November <span class="green-text"><?php echo $nov_waste; ?></span><br>
                    12. December <span class="green-text"><?php echo $dec_waste; ?></span><br><br><br>
                    Campus population:<span class="green-text"><?php echo $total_campus_population; ?></span> <br>
                    The sum of the number of students and number of employees
                    in the <br> campus. <br><br>

                    <b>2.2.2 Food waste per capita</b>
                    This calculates the food waste per person.<br><br> Food waste per capita (month):<span
                        class="green-text"><?php echo htmlspecialchars($food_capita_month[0] ?? 'N/A'); ?></span><br>
                    Food waste per capita (annum):<span
                        class="green-text"><?php echo htmlspecialchars($food_capita_annum[0] ?? 'N/A'); ?></span>
                </td>
                <td>value to be fetch</td>
            </tr>
            <tr>
                <td>2.3</td>
                <td>Student and employee
                    hunger</td>
                <td><b>2.3.1 Proportion of students who experience hunger</b><br><br>
                    A total number of <span class="green-text"><?php echo $total_did_not_eat_students; ?></span>students
                    (male <span class="green-text"><?php echo $total_male_did_not_eat; ?></span>/ female <span
                        class="green-text"><?php echo $total_female_did_not_eat; ?></span>) from the campus<br>
                    experience hunger in the last 12 months, this equates to <span
                        class="green-text"><?php echo $percentage_hunger; ?></span>% of the<br>
                    student’s population.<br><br>
                    A total number of <span class="green-text"><?php echo $total_lost_weight_students; ?></span>students
                    (male <span class="green-text"><?php echo $total_male_lost_weight; ?></span> /female <span
                        class="green-text"><?php echo $total_female_lost_weight; ?></span>) from the campus<br>
                    lose weight in the last 12 months due to poverty, this equates to <span
                        class="green-text"><?php echo $percentage_lost_weight; ?></span>%<br>
                    of the student’s population.<br><br>

                    <b>2.3.2 Student food insecurity and hunger</b><br>
                    Have a long-term (usually a year and above) programme in place on student food insecurity<br><br>

                    Total number of long-term programme in place on student food
                    insecurity: <span class="green-text"><?php echo htmlspecialchars($sdg2_ppa1); ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg2/form_sdg2_2.3.2.php">See PPA List</a><br><br>
                    

                    <b>2.3.3 Proportion of employees who experience hunger</b><br><br>
                    A total number of <span
                        class="green-text"><?php echo $total_did_not_eat_employees; ?></span>employees (male<span
                        class="green-text"><?php echo $total_male_did_not_eat; ?></span>
                    /female<span class="green-text"><?php echo $total_female_did_not_eat; ?></span>) from the<br>
                    campus experience hunger in the last 12 months, this equates to <span
                        class="green-text"><?php echo $percentage_hunger_employees; ?></span>% of the employees
                    population.
                    <br><br>
                    A total number <span class="green-text"><?php echo $total_lose_weight_employees; ?></span> employees
                    (male<span class="green-text"><?php echo $total_male_lose_weight; ?></span>
                    /female<span class="green-text"><?php echo $total_female_lose_weight; ?></span>) from the campus
                    lose weight in the last 12 months due to poverty, this equates to <span
                        class="green-text"><?php echo $percentage_lose_weight_employees; ?></span>%of the employee’s
                    population<br><br>

                    <b>2.3.4 Students and staff hunger </b><br>
                    Have an intervention to prevent or alleviate hunger among students
                    and staff (e.g. including supply and access to food banks/pantries)<br><br>

                    Total number of hunger interventions: <span
                        class="green-text"><?php echo htmlspecialchars($sdg2_ppa2); ?></span><br><br>
                        List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg2/form_sdg2_2.3.4.php">See PPA List</a>
                        
                    <br><br>
                    <b>2.3.5 Sustainable, healthy and affordable food choices on campus</b><br>
                    Provide sustainable, healthy and affordable food choices for all on<br>
                    campus, including vegetarian and vegan food<br><br>
                    Total number of PPAs for sustainable food choices: <span
                        class="green-text"><?php echo htmlspecialchars($sdg2_ppa3); ?></span><br><br>
                        List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg2/form_sdg2_2.3.5.php">See PPA List</a>
                   
                </td>
                <td>value to be fetch</td>
            </tr>
            <tr>
                <td>2.4</td>
                <td>National Hunger</td>
                <td><b>2.4.1 Access to food security knowledge</b><br>
                    Total number of extension activities that provide food security<br>
                    knowledge: <span class="green-text"><?php echo htmlspecialchars($sdg2_ppa4); ?></span><br><br>
                     List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg2/form_sdg2_2.4.1.php">See PPA List</a><br><br>

                    <b>2.4.2 Events for local farmers and food producers</b><br><br>
                    Total number of events provided: <span
                        class="green-text"><?php echo htmlspecialchars($sdg2_ppa5); ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg2/form_sdg2_2.4.2.php">See PPA List</a><br><br>

                    <b>2.4.3 Access of local farmers and food producers to University
                        facilities</b><br>
                    Provide access to university facilities to improve sustainable farming
                    practices.<br><br>
                    Total number of local farmers and producers who were given access
                    to university facilities:<span class="green-text"><?php echo array_sum($total_farmers); ?></span>
                    (male <span class="green-text"><?php echo array_sum($total_male_farmers); ?></span> /female <span
                        class="green-text"><?php echo array_sum($total_female_farmers); ?></span> )<br><br>


                    <b>2.4.4 Sustainable food purchases</b><br>
                    Prioritize purchase of products from local, sustainable sources.<br><br>
                    Total amount of locally purchased food (monthly): <span
                        class="green-text"><?php echo array_sum($total_locally_purchased_food); ?></span><br>
                    No. of local producers whom the university purchased sustainable
                    food: <span class="green-text"><?php echo array_sum($number_local_producers); ?></span>

                </td>
                <td>value to be fetch</td>
            </tr>
        </tbody>
    </table>

    <h5 style="background-color: #4CAF50; color: white;">SDG 3 Good Health and Wellbeing</h5>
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
                <td>3.1</td>
                <td>Research on Health and Wellbeing</td>
                <td><b>3.1.1 Research on health and wellbeing
                    </b><br><br>
                    Total number of published research on health and wellbeing:<span
                        class="green-text"><?php echo $total_research_on_health; ?></span> <br><br>

                   List of research: <a
                        href="../../components/forms/printing_form/printing_form_sdg3/form_sdg3_3.1.1.php">See Research
                        List</a><br>

                    
                </td>
                <td><span class="green-text"><?php echo $total_research_health_pts; ?></span></td>
            </tr>

            <tr>
                <td>3.2</td>
                <td>Collaborations and health
                    services</td>
                <td><b>3.2.1 Current collaborations with health institutions </b><br><br>
                    Have current collaborations with local, national, or global health
                    institutions to improve health and well-being outcomes.
                    Total number of collaborations with health institutions: <span
                        class="green-text"><?php echo $total_collaborations; ?></span><br>
                    ● Total number of local collaborations: <span
                        class="green-text"><?php echo $total_local; ?></span><br>
                    ● Total number of national collaborations: <span
                        class="green-text"><?php echo $total_national; ?></span><br>
                    ● Total number of global collaborations: <span
                        class="green-text"><?php echo $total_global; ?></span><br><br>
                    List of Institution: <a href="../../components/forms/printing_form/printing_form_sdg3/form_sdg3_3.2.1.php">See Institution List</a><br><br>


                    <b>3.2.2 Health outreach programmes (extension project/activity)</b><br>
                    Deliver outreach programmes and projects in the local community
                    (which can include student volunteering programmes) to improve or
                    promote health well-being including hygiene, nutrition, family planning,
                    sports, exercise, aging well, and other health and well-being related
                    topics.<br><br>
                    Total number of health outreach programmes/activity: <span
                        class="green-text"><?php echo $sdg3_ppa1; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg3/form_sdg3_3.2.2.php">See PPA List</a><br><br>

                    <br><br><b>3.2.3 Shared sport facilities
                    </b><br>
                    Shared sports facilities (gymnasium, wellness gym, outdoor field) with
                    the local community, for instance with local schools or with the general
                    public.<br><br>
                    Does your campus share sports facilities to the general public? <span
                        class="green-text"><?php echo $campus_share_school_facility; ?></span><br>
                    Total number of guests benefited from free access:<span
                        class="green-text"><?php echo $total_guest_free_access; ?></span></span>
                    (<span class="green-text"><?php echo $male_guest; ?></span> male/ <span
                        class="green-text"><?php echo $female_guest; ?></span> female)<br>
                    Total amount generated from paid access to sport facilities: <span
                        class="green-text"><?php echo $amount_generated; ?></span><br><br>
                    List of Facilities: <a href="">See Facility List</a><br><br>

                    <b>3.2.4 Sexual and reproductive health care services for students</b><br>
                    Provide student access to sexual and reproductive health-care
                    services including information and education services.<br><br>

                    Total number of students that are sexually active: <span
                        class="green-text"><?php echo $total_stud_sexually_act; ?></span>(<span
                        class="green-text"><?php echo $total_male_students; ?></span> male/
                    <span class="green-text"><?php echo $total_female_students; ?></span> female)<br>
                    Total number of pregnant students: <span
                        class="green-text"><?php echo $total_pregnant_students; ?></span>
                    (<span class="green-text"><?php echo $total_male_students; ?></span> male/
                    <span class="green-text"><?php echo $total_female_students; ?></span> female)<br>
                    Total number of students have already given birth: <span
                        class="green-text"><?php echo $total_given_birth_students; ?></span><br>
                    Total number of students with pregnancy loss: <span
                        class="green-text"><?php echo $total_pregnancy_loss_students; ?></span><br>
                    Total number of students who have impregnated someone: <span
                        class="green-text"><?php echo $total_impregnated_students; ?></span><br>
                    Total number of students that has been tested for HIV/AIDS: <span
                        class="green-text"><?php echo $total_tested_hiv_aids; ?></span>
                    (<span class="green-text"><?php echo $total_male_tested; ?></span>male/
                    <span class="green-text"><?php echo $total_female_tested; ?></span>female)<br><br>
                    <span class="green-text"><?php echo number_format($sexually_active_percentage, 2); ?></span>
                    % of the student’s population is sexually active.<br>
                    <span class="green-text"><?php echo number_format($pregnant_percentage, 2); ?></span>
                    % of the female student’s population is currently pregnant.<br>
                    <span class="green-text"><?php echo number_format($given_birth_percentage, 2); ?>%</span>
                    % of the female student’s population have already given birth.<br>
                    <span class="green-text"><?php echo number_format($pregnancy_loss_percentage, 2); ?>%</span>
                    % of the female student’s population have experienced pregnancy
                    loss.<br>
                    <span class="green-text"><?php echo number_format($impregnated_percentage, 2); ?>%</span>
                    % of the male student’s population have impregnated someone<br>
                    <span class="green-text"><?php echo number_format($tested_hiv_aids_percentage, 2); ?>%</span>
                    % of the male/female student’s population have been tested for
                    HIV/AIDS.<br><br>
                    Total number of sexual and reproductive health-care services for
                    students: <span class="green-text"><?php echo $sdg3_ppa2; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg3/form_sdg3_3.2.4.php">See PPA List</a><br><br>

                    <br><br><b>3.2.5 Sexual and reproductive health care services for employees</b><br>
                    Provide employee access to sexual and reproductive health-care
                    services including information and education services.<br><br>

                    Total number of employees that are sexually active:<span
                        class="green-text"><?php echo $total_emp_sexually_act; ?></span>
                    (<span class="green-text"><?php echo $total_male_employees; ?></span>male/
                    <span class="green-text"><?php echo $total_female_employees; ?></span>female)<br>
                    Total number of pregnant employees: <span
                        class="green-text"><?php echo $total_emp_pregnant; ?></span><br>
                    Total number of employees who have already given birth:<span
                        class="green-text"><?php echo $total_emp_given_birth; ?></span><br>
                    Total number of employees with pregnancy loss: <span
                        class="green-text"><?php echo $total_emp_pregnancy_loss; ?></span><br>
                    Total number of employees who have impregnated someone: <span
                        class="green-text"><?php echo $total_emp_impregnated; ?></span><br>
                    Total number of employees that has been tested for HIV/AIDS: <span
                        class="green-text"><?php echo $total_emp_hiv_test; ?></span>
                    ( <span class="green-text"><?php echo $total_male_emp_hiv_test; ?></span>male/
                    <span class="green-text"><?php echo $total_female_emp_hiv_test; ?></span>female)<br><br>
                    <span class="green-text"><?php echo number_format($sexually_active_percentage, 2); ?></span>% of the
                    employee’s population is sexually active.<br>
                    <span class="green-text"><?php echo number_format($pregnant_percentage, 2); ?></span>% of the female
                    employee’s population is currently pregnant.<br>
                    <span class="green-text"><?php echo number_format($given_birth_percentage, 2); ?></span>% of the
                    female employee’s population have already given birth.<br>
                    <span class="green-text"><?php echo number_format($pregnancy_loss_percentage, 2); ?></span>% of the
                    female employee’s population have experienced
                    pregnancy loss.<br>
                    <span class="green-text"><?php echo number_format($impregnated_percentage, 2); ?></span>% of the
                    male employee’s population have impregnated someone<br>
                    <span class="green-text"><?php echo number_format($tested_hiv_aids_percentage, 2); ?></span>% of the
                    male and female employee’s population have been
                    tested for HIV/AIDS.<br><br>
                    Total number of sexual and reproductive health-care services for
                    employees: <span class="green-text"><?php echo $sdg3_ppa3; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg3/form_sdg3_3.2.5.php">See PPA List</a><br><br>



                    <b>3.2.6 Mental health support for students and employees</b><br>
                    Provide students and staff with access to mental health support.<br><br>

                    Total number of students with psychiatric disorder: <span
                        class="green-text"><?php echo $total_psychiatric_students; ?></span>
                    (<span class="green-text"><?php echo $total_male_psychiatric; ?></span>male/
                    <span class="green-text"><?php echo $total_female_psychiatric; ?></span>female)<br>
                    Total number of employees with psychiatric disorder:<span
                        class="green-text"><?php echo $total_psychiatric_employees; ?></span>
                    (<span class="green-text"><?php echo $total_male_psychiatric; ?></span> male/
                    <span class="green-text"><?php echo $total_female_psychiatric; ?></span>female)<br><br>
                    Total number of mental health support for students and employees: <span
                        class="green-text"><?php echo $sdg3_ppa4; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg3/form_sdg3_3.2.6.php">See PPA List</a><br><br>


                    <b>3.2.7 Smoke/vape-free policy</b><br><br>
                    Total Number of policy:<span class="green-text"><?php echo $sdg3_ppa5; ?></span><br>
                    Total number of PPAs implemented in accordance to the policy:<span
                        class="green-text"><?php echo $sdg3_ppa6; ?></span><br><br>
                        List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg3/form_sdg3_3.2.7.php">See PPA List</a><br><br>

                </td>
                <td>value to be fetch</td>
            </tr>
        </tbody>
    </table>

    <h5 style="background-color: #F44336; color: white;">SDG 4 Quality Education</h5>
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
                    Total number of research on early years and lifelong education:<span
                        class="green-text"><?php echo $total_research_on_education; ?></span><br><br>
                    List of research: <a href="../../components/forms/printing_form/printing_form_sdg4/form_sdg4_4.1.1.php">See Research List</a><br><br>
                    
                </td>
                <td><span class="green-text"><?php echo $total_research_education_pts; ?></span></td>
            </tr>

            <tr>
                <td>4.2</td>
                <td>Graduates </td>
                <td><b> 4.2.1 Proportion of graduates with relevant qualifications in each
                        respective field</b><br><br>
                    Total number of graduates who are eligible for licensure
                    examination:_____ (per program/male/female)<br><br>
                    Total number of graduates who take the licensure examination:______
                    (per program/male/female)<br><br>
                    Total number of graduates who acquired license:____(per
                    program/male/female)<br><br>
                    Total number of graduates who failed to pass the licensureexamination:______ (per
                    program/male/female)<br><br>
                    ___% of the total number of graduates are eligible for licensure
                    examination.<br><br>
                    ___% of the total number of graduates who are eligible for licensure
                    examination took the licensure examination.<br><br>
                    ___% of the graduates who took the licensure examination have
                    successfully acquired their license.<br><br>
                    ___% of graduates who took the licensure examination have failed to
                    pass.<br><br>

                    <b>4.2.2 Proportion of graduates with teaching qualifications to
                        teach at primary level</b><br><br>
                    Total number of LET passers: _____ (___male/___female)<br>
                    Total number of BSED LET passers:____ (___male/___female)<br>
                    Total number of BEED LET passers:____(___male/___female)<br>
                    Total number of BPED LET passers:____ (___male/___female)<br>
                    Total number of BTLED LET passers:____ (___male/___female)<br><br>
                    ___% of graduates who acquired a license have teaching
                    qualifications to teach at primary level.
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>4.3</td>
                <td>Lifelong Learning Measures</td>
                <td><b>4.3.1 Public resources (lifelong learning)</b><br><br>
                    Total number of free access provided to the general public:<span
                        class="green-text"><?php echo $sdg4_ppa1; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg4/form_sdg4_4.3.1.php">See PPA List</a><br><br>


                    <b>4.3.2 Public events (lifelong learning)</b><br><br>
                    Total number of educational events hosted at the university that are
                    open to the general public:<span class="green-text"><?php echo $sdg4_ppa2; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg4/form_sdg4_4.3.2.php">See PPA List</a><br><br>

                    <b>4.3.3 Vocational training events
                    </b><br><br>
                    Total number of vocational training events hosted at the university that
                    are open to the general public: <span class="green-text"><?php echo $sdg4_ppa3; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg4/form_sdg4_4.3.3.php">See PPA List</a><br><br>

                    <b>4.3.4 Education outreach activities beyond campus (extension
                        activities)
                    </b><br><br>
                    Total number of education outreach activities beyond
                    campus: <span class="green-text"><?php echo $sdg4_ppa4; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg4/form_sdg4_4.3.4.php">See PPA List</a><br><br>

                    <b>4.3.5 Lifelong learning access policy</b><br><br>
                    Total number of students who are 50 years old and above:<span
                        class="green-text"><?php echo $oldStudents; ?></span><br><br>
                    <span class="green-text"><?php echo number_format($percentageOldStudents, 2); ?></span>% of the
                    student population aged 50 years old and above.<br><br>
                    Total number of learning access policy:<span class="green-text"><?php echo $sdg4_ppa5; ?></span><br><br>
                    Total number of PPAs implemented in accordance to the policy:<span class="green-text"><?php echo $sdg4_ppa6; ?></span><br><br>
                    List of PPA: <a href="">See PPA List</a><br><br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>4.4</td>
                <td>Proportion of firstgeneration students</td>
                <td><b>4.4.1 Proportion of first-generation students </b><br><br>
                    Total number of first-generation students: <span class="green-text"><?php echo $total_first_attend; ?></span> 
                    (<span class="green-text"><?php echo $total_male_first_attend; ?></span> male/
                    <span class="green-text"><?php echo $total_female_first_attend; ?></span> female)<br><br>
                    Total number of first year students: <span class="green-text"><?php echo $total_first_pop; ?></span>
                    (<span class="green-text"><?php echo $total_first_male_pop; ?></span> male/
                    <span class="green-text"><?php echo $total_first_female_pop; ?></span> female)<br><br>
                    Total number of first-generation students in first year level: <span class="green-text"><?php echo $total_first_year_first_attend; ?></span>
                    (<span class="green-text"><?php echo $total_first_year_first_attend_male; ?></span> male/
                    <span class="green-text"><?php echo $total_first_year_first_attend_female; ?></span> female)<br><br>
                    <span class="green-text"><?php echo number_format($percentage_first_gen, 2); ?></span>% of the student population are first-generation students.<br><br>
                    <span class="green-text"><?php echo number_format($percentage_first_frist_yr, 2); ?></span>% of first year students are first-generation students. <br><br>
                </td>
                <td>value to be fetch</td>
            </tr>
        </tbody>

    </table>

    <h5 style="background-color: #E91E63; color: white;">SDG 5 Gender Equality</h5> <!-- Moved outside the container -->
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
                <td>5.1</td>
                <td>Research on gender
                    equality</td>
                <td><b> 5.1.1 Research on gender equality</b><br><br>
                    Total number of research on gender equality:<span
                        class="green-text"><?php echo $total_research_on_gender; ?></span><br><br>
                    List of research: <a href="">See Research List</a><br><br>

                </td>
                <td><span class="green-text"><?php echo $total_research_gender_pts; ?></span></td>
            </tr>

            <tr>
                <td>5.2</td>
                <td>First-Generation Female
                    Students</td>
                <td><b>5.2.1 Proportion of First-Generation Female Students</b><br><br>
                    Total number of students starting a degree:<span
                        class="green-text"><?php echo htmlspecialchars($total_first_pop); ?></span>
                    (male <span class="green-text"><?php echo $total_male_pop; ?></span> /
                    female <span class="green-text"><?php echo $total_female_pop; ?></span>)<br>
                    Total number of first-generation students starting a degree:<span
                        class="green-text"><?php echo $total_first_attend_pop; ?></span>
                    (male <span class="green-text"><?php echo $total_first_attend_male_pop; ?></span>/
                    female <span class="green-text"><?php echo $total_first_attend_female_pop; ?></span>)<br><br>
                    <span class="green-text"><?php echo number_format($percentage_female_first_year, 2); ?></span>% of
                    students starting a degree are female.<br>
                    <span class="green-text"><?php echo number_format($percentage_male_first_year, 2); ?></span>% of
                    students starting a degree are male.<br>
                    <span class="green-text"><?php echo number_format($percentage_first_attend_female, 2); ?></span>% of
                    first-generation students starting a degree are female.<br>
                    <span class="green-text"><?php echo number_format($percentage_first_attend_male, 2); ?></span>% of
                    first-generation students starting a degree are male. <br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>5.3</td>
                <td> Tracking Access Measures
                    of Students and Employees</td>
                <td><b>5.3.1 Tracking access measures for students</b><br><br>
                    Total number of college applicants:<span class="green-text"><?php echo $total_applicants; ?></span>
                    (male <span class="green-text"><?php echo $total_male; ?></span>
                    /female <span class="green-text"><?php echo $total_female; ?></span>)<br>
                    <span class="green-text"><?php echo $percent_female; ?></span>% of college applicants are
                    female.<br>
                    <span class="green-text"><?php echo $percent_male; ?></span>% of college applicants are
                    male.<br><br>
                    Total number of admitted college applicants:<span
                        class="green-text"><?php echo $total_admitted; ?></span>
                    (male <span class="green-text"><?php echo $total_admitted_male; ?></span>
                    /female <span class="green-text"><?php echo $total_admitted_female; ?></span>)<br>
                    <span class="green-text"><?php echo number_format($percent_admitted_female, 2); ?></span>% of female
                    college applicants were admitted.<br>
                    <span class="green-text"><?php echo number_format($percent_admitted_male, 2); ?></span>% of male
                    college applicants were admitted.<br><br>

                    Total number of enrollees:<span class="green-text"><?php echo $total_enrollees; ?></span><br>
                    Total number of enrollees in the Bachelor of Public Administration:(male <span
                        class="green-text"><?php echo $total_male_enrollees; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Bachelor of Science in Business Administration majoring
                    in
                    Human Resource Management:(male <span
                        class="green-text"><?php echo $total_male_enrollees_hrm; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_hrm; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Science Business Administration Major in
                    Marketing Management:(male 
                    <span class="green-text"><?php echo $total_male_enrollees_mkt; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_mkt; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Science Business Administration Major in
                    Operations Management:(male <span class="green-text"><?php echo $total_male_enrollees_ops; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_ops; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Science in Management Accounting:
                    (male <span class="green-text"><?php echo $total_male_enrollees_mgmt_acc; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_mgmt_acc; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Science in Psychology:
                    (male <span class="green-text"><?php echo $total_male_enrollees_psych; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_psych; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Arts in Communication:
                    (male <span class="green-text"><?php echo $total_male_enrollees_comm; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_comm; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Science in Industrial Engineering:
                    (male <span class="green-text"><?php echo $total_male_enrollees_ie; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_ie; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Industrial Technology - Electrical Technology:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bit_et; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bit_et; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Industrial Technology - Electronics Technology:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bit_elx; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bit_elx; ?></span>)<br>
                   Total number of enrollees in the Bachelor of Industrial Technology - Instrumental and
                    Control Technology:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bit_ict; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bit_ict; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Industrial Technology - Computer Technology:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bit_ct; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bit_ct; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Science in Computer Science:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bscs; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bscs; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Science in Information Technology:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bsit; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bsit; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Secondary Education Major in English:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bsed_english; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bsed_english; ?></span>)<br>
                    Total number of enrollees in the Secondary Education Major in Mathematics:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bsed_math; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bsed_math; ?></span>)<br>
                    Total number of enrollees in the Bachelor of Secondary Education Major in Sciences:
                    (male <span class="green-text"><?php echo $total_male_enrollees_bsed_science; ?></span>
                    /female <span class="green-text"><?php echo $total_female_enrollees_bsed_science; ?></span>)<br><br>
                    
                    <span class="green-text"><?php echo number_format($percentage_female_enrollees, 2); ?></span>% of admitted female students enrolled in the university.<br>
                    <span class="green-text"><?php echo number_format($percentage_male_enrollees, 2); ?></span>% of admitted male students enrolled in the university.<br><br>

                    <b>5.3.2 Tracking access measures for employees</b><br><br>
                    Total number of job applicants <span class="green-text"><?php echo $total_job_applicants; ?></span> 
                    (male <span class="green-text"><?php echo $total_male_job_applicants; ?></span> / female <span class="green-text"><?php echo $total_female_job_applicants; ?></span> ) (per month)<br>
                    <span class="green-text"><?php echo $total_percent_female_job_applicants; ?></span> % of job applicants are female.<br>
                    <span class="green-text"><?php echo $total_percent_male_job_applicants; ?></span> % of job applicants are male.<br><br>
                    
                    Total number of newly-hired employees by the campus: <span class="green-text"><?php echo $total_new_hired; ?></span>
                    (male <span class="green-text"><?php echo $total_male_new_hired; ?></span> / female <span class="green-text"><?php echo $total_female_new_hired; ?></span>) (per month)<br>
                    <span class="green-text"><?php echo $total_female_new_hired_percentage; ?></span> % of female job applicants are hired by the University.<br>
                    <span class="green-text"><?php echo $total_male_new_hired_percentage; ?></span> % of male job applicants are hired by the University.<br><br>

                    <b>5.3.3 Policy for women applications and entry</b><br><br>
                    Total number of women applications and entry policy: <span class="green-text"><?php echo $total_policy_women; ?></span><br><br>
                    Total number of PPAs implemented in accordance to the policy: <span class="green-text"><?php echo $sdg5_ppa1; ?></span> <br><br>
                 
                 List of PPA's: <a
                        href="../../components/forms/printing_form/printing_form_sdg5/form_sdg5_5.3.3.php">See PPA's
                        list</a><br><br>

                    <b>5.3.4 Women’s access schemes (Internal/External)</b><br><br>
                    <b>Scholarships:</b><br><br>
                    <span class="green-text"><?php echo $percent_female_scholar; ?></span> % of scholarship recipients are female.<br>
                    <span class="green-text"><?php echo $total_male_tuition_ass; ?></span> % of scholarship recipients are male.<br><br>
                    <span class="green-text"><?php echo $percent_fem_pri_fund; ?></span> % of campus students’ population who received private-funded
                    scholarships are female.<br><br>
                    <span class="green-text"><?php echo $percent_fem_govern; ?></span> % of campus female students’ population who received
                    government-funded scholarships are female.<br><br>
                    <span class="green-text"><?php echo $percent_fem_both; ?></span> % of campus students’ population who received both private and
                    government-funded scholarships are female<br><br>
                    <span class="green-text"><?php echo $percent_fem_other; ?></span> % of campus students’ population who received other available
                    scholarships are female.<br><br>
                    <b>Other provisions:</b><br><br>
                    Total number of other PPAs exclusively for women: <span class="green-text"><?php echo $sdg5_ppa2; ?></span> <br>
                    Number of Internal PPAs: <span class="green-text"><?php echo $internal_ppa_count; ?></span><br>
                    Number of External PPAs: <span class="green-text"><?php echo $external_ppa_count; ?></span><br><br>
                    
                    List of PPA's: <a
                        href="../../components/forms/printing_form/printing_form_sdg5/form_sdg5_5.3.4.php">See PPA's
                        list</a><br><br>

                    <b>5.3.5 Women’s application in underrepresented subjects
                    </b><br><br>
                    
                    Top 5 male-dominated courses:<br>
                    &emsp;1. <span class="green-text"><?php echo $male_dome1; ?></span><br>
                    &emsp;2. <span class="green-text"><?php echo $male_dome2; ?></span> <br>
                    &emsp;3. <span class="green-text"><?php echo $male_dome3; ?></span><br>
                    &emsp;4. <span class="green-text"><?php echo $male_dome4; ?></span><br>
                    &emsp;5. <span class="green-text"><?php echo $male_dome5; ?></span><br><br>
                   
                   
                   Top 5 female-dominated courses:<br>
                    &emsp;1. <span class="green-text"><?php echo $female_dome1; ?></span><br>
                    &emsp;2. <span class="green-text"><?php echo $female_dome2; ?></span> <br>
                    &emsp;3. <span class="green-text"><?php echo $female_dome3; ?></span><br>
                    &emsp;4. <span class="green-text"><?php echo $female_dome4; ?></span><br>
                    &emsp;5. <span class="green-text"><?php echo $female_dome5; ?></span><br><br>
                    
                    Least male-dominated courses:<br>
                    &emsp;1. <span class="green-text"><?php echo $male_least1; ?></span><br>
                    &emsp;2. <span class="green-text"><?php echo $male_least2; ?></span> <br>
                    &emsp;3. <span class="green-text"><?php echo $male_least3; ?></span><br>
                    &emsp;4. <span class="green-text"><?php echo $male_least4; ?></span><br>
                    &emsp;5. <span class="green-text"><?php echo $male_least5; ?></span><br><br>


                   Least female-dominated courses:<br>
                    &emsp;1. <span class="green-text"><?php echo $female_least1; ?></span><br>
                    &emsp;2. <span class="green-text"><?php echo $female_least2; ?></span> <br>
                    &emsp;3. <span class="green-text"><?php echo $female_least3; ?></span><br>
                    &emsp;4. <span class="green-text"><?php echo $female_least4; ?></span><br>
                    &emsp;5. <span class="green-text"><?php echo $female_least5; ?></span><br><br>


                    Total number of PPAs to encourage women’s application in
                    underrepresented subjects: <span class="green-text"><?php echo $sdg5_ppa4; ?></span><br><br>
                    
                    List of PPA's: <a
                        href="../../components/forms/printing_form/printing_form_sdg5/form_sdg5_5.3.5.php">See PPA's
                        list</a><br><br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>5.4</td>
                <td>Proportion of Senior Female
                    Academics</td>
                <td><b>5.4.1 Proportion of senior female academics</b><br><br>
                    Total number of employees: ________ (male__/female___)<br>
                    Total number of academic/teaching staff: ________
                    (male__/female___)<br>
                    Total number of senior academic staff:_______ (male__/female___)<br><br>
                    _____% of the campus total employee population are women.<br>
                    _____% of the academic staff holds senior academic roles.<br>
                    _____% of senior academic staff are women.<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>5.5</td>
                <td> Proportion of women
                    receiving degrees
                </td>
                <td><b> 5.5.1 Proportion of female graduates</b><br><br>
                    Total number of graduates: _________ (male__/female__)<br><br>
                    ____% of graduates are male.<br>
                    ____% of graduates are female.<br><br>
                    (Male/Female) graduation rate is ___% higher/equal than
                    (male/female) graduation rate.<br><br>

                    <b>5.5.2 Proportion of applicants for graduation to total number of
                        graduates</b><br><br>
                    Total number of applicants for graduation: <span class="green-text"><?php echo $applicants; ?></span> (male <span class="green-text"><?php echo $male_applicants; ?></span> / female <span class="green-text"><?php echo $female_applicants; ?></span> )<br><br>
                    <span class="green-text"><?php echo $percent_fully_grad; ?></span> % of applicants for graduation have successfully graduated.<br><br>
                    <span class="green-text"><?php echo $fem_percent_fully_grad; ?></span> % of female applicants for graduation have successfully
                    graduated.<br><br>
                    <span class="green-text"><?php echo $men_percent_fully_grad; ?></span> % of male applicants for graduation have successfully graduated.<br><br>

                    <b>5.5.3 Number of graduates by broad subject areas</b><br><br>
                    Total number of graduates in STEM: _______ (male__/female__)<br>
                    Total number of graduates in Medicine: _______(male__/female__)<br>
                    Total number of graduates in Arts and Humanities/Social Sciences:
                    ____ (male__/female__)<br><br>

                    <b>5.5.4 Proportion of female graduates by broad subject areas</b><br><br>
                    ___% of graduates in STEM are female.<br>
                    ___% of graduates in Medicine are female.<br>
                    ___% of graduates in Arts and Humanities/Social Sciences are
                    female.
                </td>

                <td>value to be fetch</td>

            </tr>

            <tr>
                <td>5.6</td>
                <td>Women’s progress
                    measures for students and
                    employees</td>
                <td><b> 5.6.1 Policy of non-discrimination against women </b><br><br>
                    Total number of non-discrimination against women policy:____<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br><br>

                    <b>5.6.2 Non-discrimination policies for transgender</b><br><br>
                    Total number of non-discrimination for transgender policy:___<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br><br>

                    <b>5.6.3 Maternity and paternity policies</b><br><br>
                    Total number of maternity and paternity policy:____<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br><br>

                    <b>5.6.4 Leave privileges of employees</b><br><br>
                    Total number of paternity leave availed in the campus: ____<br>
                    Total equivalent amount of paternity leave availed: _____<br><br>
                    Total number of maternity leave availed in the campus: ____<br>
                    Total equivalent amount of maternity leave availed: _____<br><br>
                    Total number of solo parent leave availed in the campus:___<br>
                    Total equivalent amount of solo parent leave availed: _____<br><br>
                    Total number of 10-day VAWC leave availed in the campus:___<br>
                    Total equivalent amount of 10-day VAWC leave availed: _____<br><br>
                    Total number of special leave benefits for women availed in the
                    campus:___<br>
                    Total equivalent amount of special leave benefits for women availed:
                    _____<br><br>

                    <b>5.6.5 Solo parent</b><br><br>
                    Total number of solo parent employees:____ (male__/female__)<br>
                    Total number of solo parent employees with solo parent ID:_____
                    (male__/female__)<br><br>
                    Total number of solo parent students:____ (male__/female__)<br>
                    Total number of solo parent students with solo parent ID:_____
                    (male__/female__)<br><br>
                    Total number of employees who are children of solo parent:___
                    (male/female)<br>
                    Total number of students who are children of solo parent:_____
                    (male/female)<br><br>

                    <b>5.6.6 Childcare facilities for students</b><br><br>
                    Total number of students who use the childcare facility (monthly): ___<br><br>
                    &emsp;• Paid (If paid, provide total amount of income:____)<br><br>

                    <b>5.6.7 Childcare facilities for staff and faculty</b><br><br>
                    Total number of staff and faculty who use the childcare facility
                    (monthly): ________<br><br>
                    &emsp;• Paid (If paid, provide total amount of income:____)<br><br>

                    <b>5.6.8 Women’s mentoring schemes </b><br><br>
                    Total number of mentoring schemes for female students:______<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br><br>

                    Total number of mentoring schemes for female employees:______<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br><br>

                    Total number of female employees who participate in the mentoring
                    schemes: ______ <br><br>
                    _____ % of the total number of female employees in the campus
                    participate in mentoring schemes.<br><br>

                    <b>5.6.9 Policies protecting those reporting discrimination</b><br><br>
                    Total number of policy protecting those reporting discrimination:___ <br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br><br>

                    <b>5.6.10 Reports against discrimination</b><br><br>
                    Total number of filed reports against discrimination: ______<br>
                    Total number of resolved discrimination cases: _______<br><br>
                    ___% of filed discrimination cases in the campus were resolved.
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>5.7</td>
                <td>Function GAD Mechanisms</td>
                <td><b>5.7.1 GAD Focal Point System </b><br><br>
                    Level of Functionality based on the FAT:_____<br>
                    Upload Memo of composition:______<br><br>

                    <b>5.7.2 Committee on Decorum and Investigation CODI</b><br><br>
                    Total number of activities conducted in the campus by CODI:___<br><br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br><br>

                    <b>5.7.3 Reports against sexual harassment</b><br><br>
                    Total number of filed sexual harassment cases: ____<br>
                    Total number of resolved sexual harassment cases: _____<br><br>
                    ___% of sexual harassment cases filed in the campus were resolved.<br><br>

                    <b>5.7.4 VAW desk and officer</b><br><br>
                    VAW Desk Officer: __(name)__________<br><br>

                    <b>5.7.5 Reports on VAWC cases</b><br><br>
                    Total number of filed VAWC cases: ____<br>
                    Total number of resolved VAWC cases: _____<br><br>
                    ___% of VAWC cases filed in the campus were resolved.<br><br>

                    <b>5.7.6 Statistics on abuse</b><br><br>
                    <b>5.7.6.1 Students</b><br><br>
                    Total number of students who experience abuse from family members: ___(male__/female___)<br><br>
                    Total number of students who experience abuse from former or current partner:___
                    (male___/female__)<br><br>
                    Total number of students who experience abuse from other people:___(male__/female__)<br><br>
                    Total number of students who reported the abuse to the authorities:___ (male__/female___)<br><br>
                    Total number of students who confide the abuse to trusted person:___ (male__/female__)<br><br>
                    __% of the student population have experienced abuse from family members. <br><br>
                    __% of the student population have experienced abuse from former/current partners.<br><br>
                    __% of the student population have experienced abuse from other people.<br><br>


                    <b>5.7.6.1 Employees</b><br><br>
                    Total number of employees who experience abuse from family members: ___(male__/female___)<br><br>
                    Total number of employees who experience abuse from former or current partner:___
                    (male___/female__)<br><br>
                    Total number of employees who experience abuse from other people:___(male__/female__)<br><br>
                    Total number of employees who reported the abuse to the authorities:___ (male__/female___)<br><br>
                    Total number of employees who confide the abuse to trusted person:___ (male___/female__)<br><br>
                    __% of the employee population have experienced abuse from family members.<br><br>
                    __% of the employee population have experienced abuse from former/current partners.<br><br>
                    __% of the employee population have experienced abuse from other people.<br><br>

                </td>
                <td>value to fetch</td>
            </tr>

            <tr>
                <td>5.8</td>
                <td>GAD Budget Allocation and
                    Utilization</td>
                <td><b>5.8.1 GAD Plan and Budget</b><br><br>
                    Total campus GAA: __________<br>
                    5% of total GAA: ____________<br>
                    Total GAD fund allotted in the GPB: __________<br><br>
                    ____% of GAD fund is allotted in the GPB for gender mainstreaming of
                    the campus.<br><br>

                    <b>5.8.2 GAD Accomplishment Report</b><br><br>
                    Total GAD fund utilized: ______<br>
                    ____% of total campus GAA is utilized for gender mainstreaming of
                    the campus.

                </td>

                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>5.9</td>
                <td>GAD Advocacies</td>
                <td><b>5.9.1 Capacity Development Sessions</b><br><br>
                    Total number of implemented CapDev sessions: ________<br>
                    Total number beneficiaries:_______ (male/female)<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br><br>

                    <b>5.9.2 GAD Observances</b><br><br>
                    Total number of conducted GAD observances:_____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br><br>

                    <b>5.9.3 GAD IEC Materials</b><br><br>
                    Total number of GAD IEC Materials produced and disseminated: ____<br>
                    Total cost: ______<br><br>
                    Total number of other IEC materials reviewed for the use of gender-fair language and images:
                    ______<br><br>

                    <b>5.9.4 Library Resources</b><br><br>
                    Total number of purchased GAD-related printed books (per title):_________<br>
                    Total number of purchased GAD-related e-sources books (per title):_______<br><br>
                    Total amount utilized: ___________<br><br>
                    ____% of the GAD fund was utilized for purchasing GAD-related library resources.

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>5.10</td>
                <td> Gender Equality in
                    Instruction</td>
                <td><b>5.10.1 Courses integrated with gender perspective</b><br>
                    Total number of courses integrated with gender perspective:_____</td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>5.11</td>
                <td> Gender Equality in Extension</td>
                <td><b>5.11.1 Extension PPAs integrated with gender perspective</b><br><br>
                    Total number of extension PPAs integrated with gender perspective:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Number of Beneficiaries (Male/Female):<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

        </tbody>
    </table>

    <h5 style="background-color: #03A9F4; color: white;">SDG 6 Clean Water and Sanitation</h5>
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
                <td>6.1</td>
                <td>Research on clean water and sanitation</td>
                <td><b>6.1.1 Research on clean water and sanitation</b><br><br>
                    Total number of research on clean water and sanitation: <span
                        class="green-text"><?php echo $total_research_on_sanitation; ?></span><br><br><br>
                   List of research: <a href="../../components/forms/printing_form/printing_form_sdg6/form_sdg6_6.1.1.php">See Research List</a><br><br>
                </td>
                <td><span class="green-text"><?php echo $total_research_sanitation_pts; ?></span></td>
            </tr>

            <tr>
                <td>6.2</td>
                <td> Water consumption per capita</td>
                <td><b> 6.2.1 Water consumption tracking</b><br><br>
                    Monthly average water consumption:<span class="green-text"><?php echo $monthly_average_water_consumption; ?></span>(in cubic meter)<br>
                    Water consumption: (monthly)<br>
                    1. January <span class="green-text"><?php echo $january_water; ?></span><br>
                    2. February <span class="green-text"><?php echo $february_water; ?></span><br>
                    3. March <span class="green-text"><?php echo $march_water; ?></span><br>
                    4. April <span class="green-text"><?php echo $april_water; ?></span><br>
                    5. May <span class="green-text"><?php echo $may_water; ?></span><br>
                    6. June <span class="green-text"><?php echo $june_water; ?></span> <br>
                    7. July <span class="green-text"><?php echo $july_water; ?></span><br>
                    8. August <span class="green-text"><?php echo $august_water; ?></span><br>
                    9. September <span class="green-text"><?php echo $september_water; ?></span><br>
                    10. October <span class="green-text"><?php echo $october_water; ?></span><br>
                    11. November <span class="green-text"><?php echo $november_water; ?></span><br>
                    12. December <span class="green-text"><?php echo $december_water; ?></span><br><br>
                    Monthly average drinking water consumption:<span class="green-text"><?php echo $monthly_average_drinking_water_consumption; ?></span>(in liters)<br>
                    Drinking water consumption: (monthly)<br>
                    1. January <span class="green-text"><?php echo $january_drinking; ?></span><br>
                    2. February <span class="green-text"><?php echo $february_drinking; ?></span><br>
                    3. March <span class="green-text"><?php echo $march_drinking; ?></span><br>
                    4. April <span class="green-text"><?php echo $april_drinking; ?></span><br>
                    5. May <span class="green-text"><?php echo $may_drinking; ?></span><br>
                    6. June <span class="green-text"><?php echo $june_drinking; ?></span> <br>
                    7. July <span class="green-text"><?php echo $july_drinking; ?></span><br>
                    8. August <span class="green-text"><?php echo $august_drinking; ?></span><br>
                    9. September <span class="green-text"><?php echo $september_drinking; ?></span><br>
                    10. October <span class="green-text"><?php echo $october_drinking; ?></span><br>
                    11. November <span class="green-text"><?php echo $november_drinking; ?></span><br>
                    12. December <span class="green-text"><?php echo $december_drinking; ?></span><br><br>
                    Campus population: <span class="green-text"><?php echo $total_campus_population; ?></span><br>
                    The sum of the number of students and number of employees in the
                    campus<br><br>


                    <b>6.2.2 Water consumption per capita</b><br>
                    This calculates the water consumption per person.<br><br>
                    Water consumption per capita (month): <span class="green-text"><?php echo $monthly_water_consumption; ?></span>L<br>
                    Water consumption per capita (annum): <span class="green-text"><?php echo $annum_water_consumption; ?></span>L<br>
                    Water consumption per capita (day): <span class="green-text"><?php echo $day_water_consumption; ?></span>L<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>6.3</td>
                <td>Water usage and care</td>
                <td><b> 6.3.1 Wastewater treatment</b><br><br>
                    Does your campus have a wastewater/sewage treatment plant?<br><br>

                    Monthly average volume of treated wastewater: <span class="green-text"><?php echo $monthly_average_treated_wastewater; ?></span>(in cubic meter)<br>
                    Volume of treated wastewater: (monthly)<br>
                     1. January <span class="green-text"><?php echo $january_treated_wastewater; ?></span><br>
                    2. February <span class="green-text"><?php echo $february_treated_wastewater; ?></span><br>
                    3. March <span class="green-text"><?php echo $march_treated_wastewater; ?></span><br>
                    4. April <span class="green-text"><?php echo $april_treated_wastewater; ?></span><br>
                    5. May <span class="green-text"><?php echo $may_treated_wastewater; ?></span><br>
                    6. June <span class="green-text"><?php echo $june_treated_wastewater; ?></span> <br>
                    7. July <span class="green-text"><?php echo $july_treated_wastewater; ?></span><br>
                    8. August <span class="green-text"><?php echo $august_treated_wastewater; ?></span><br>
                    9. September <span class="green-text"><?php echo $september_treated_wastewater; ?></span><br>
                    10. October <span class="green-text"><?php echo $october_treated_wastewater; ?></span><br>
                    11. November <span class="green-text"><?php echo $november_treated_wastewater; ?></span><br>
                    12. December <span class="green-text"><?php echo $december_treated_wastewater; ?></span><br><br>


                    <b>6.3.2 Preventing water system pollution</b><br><br>
                    Total number of processes to prevent polluted water: <span class="green-text"><?php echo $total_process_prevent_polluted_water; ?></span><br><br>
                    
                    List of processes: <a href="../../components/forms/printing_form/printing_form_sdg6/form_sdg6_6.3.2.php">See Research List</a><br><br>
                    

                    <b>6.3.3 Free drinking water provided</b><br><br>
                    Total number of drinking water fountains, bottle refilling station, water
                    dispensers in the campus: <span class="green-text"><?php echo $total_drinking_water_fountains; ?></span><br><br>

                    <b>6.3.4 Water-conscious building standards</b><br><br>
                    Total number of building standards applied to minimize water use: <span class="green-text"><?php echo $sdg6_ppa1; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg6/form_sdg6_6.3.4.php">See PPA List</a><br><br>

                    <b>6.3.5 Water-conscious planting</b><br><br>
                    Total number of trees in the campus:_____<br>
                    Total number of native trees in the campus: ____<br>
                    Proportion of native trees in the campus:____<br><br>
                    Total number of plants in the campus:_____<br>
                    Total number of native plants in the campus: ____<br>
                    Proportion of native plants in the campus:___<br><br>
                    Total number of drip irrigation/smart irrigation in the campus: ____<br><br>
                    Total number of campus soil conservation practices: ____<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>6.4</td>
                <td>Water Reuse</td>
                <td><b>6.4.1 Water reuse policy</b><br><br>
                    Total number of water reuse policy: <span class="green-text"><?php echo $total_water_reuse_policies; ?></span><br><br>

                    <b>6.4.2 Water reuse measurement</b><br><br>
                    Monthly average volume of treated wastewater being reused: <span class="green-text"><?php echo $total_water_reuse_policies; ?></span> (in
                    cubic meter)<br>
                    Volume of treated wastewater being reused (monthly)<br>
                    1. January <span class="green-text"><?php echo $jan_wastewater; ?></span><br>
                    2. February <span class="green-text"><?php echo $feb_wastewater; ?></span><br>
                    3. March <span class="green-text"><?php echo $mar_wastewater; ?></span><br>
                    4. April <span class="green-text"><?php echo $apr_wastewater; ?></span><br>
                    5. May <span class="green-text"><?php echo $may_wastewater; ?></span><br>
                    6. June <span class="green-text"><?php echo $jun_wastewater; ?></span> <br>
                    7. July <span class="green-text"><?php echo $jul_wastewater; ?></span><br>
                    8. August <span class="green-text"><?php echo $aug_wastewater; ?></span><br>
                    9. September <span class="green-text"><?php echo $sep_wastewater; ?></span><br>
                    10. October <span class="green-text"><?php echo $oct_wastewater; ?></span><br>
                    11. November <span class="green-text"><?php echo $nov_wastewater; ?></span><br>
                    12. December <span class="green-text"><?php echo $dec_wastewater; ?></span><br><br>
                   <span class="green-text"><?php echo $percent_wastewater_reused; ?></span>% of treated wastewater was reused.
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>6.5</td>
                <td>Water in the community</td>
                <td><b>6.5.1 Water management educational opportunities</b><br><br>
                    Total number of water management educational opportunities: <span class="green-text"><?php echo $sdg6_ppa2; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg6/form_sdg6_6.5.1.php">See PPA List</a><br><br>

                    <b>6.5.2 Promoting conscious water usage</b><br><br>
                    Total number of PPAs related to promotion of conscious water usage in
                    the campus: <span class="green-text"><?php echo $sdg6_ppa3; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg6/form_sdg6_6.5.2.php">See PPA List</a><br><br>

                    <b>6.5.3 Off-campus water conservation support</b><br><br>
                    Total number of off campus program that supports water
                    conservation: <span class="green-text"><?php echo $sdg6_ppa4; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg6/form_sdg6_6.5.3.php">See PPA List</a><br><br>

                    <b>6.5.4 Sustainable water extraction on campus</b><br><br>
                    Total number of sustainable water extraction technologies used in the
                    campus: <span class="green-text"><?php echo $sdg6_ppa5; ?></span><br><br>
                    List of Projects: <a href="../../components/forms/printing_form/printing_form_sdg6/form_sdg6_6.5.4.php">See List</a><br><br>

                    <b>6.5.5 Cooperation on water security</b><br><br>
                    Total number of programs partnered with local, regional, national or
                    global movements on water security: <span class="green-text"><?php echo $sdg6_ppa6; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg6/form_sdg6_6.5.5.php">See PPA List</a><br><br>
                </td>
                <td>value to be fetch</td>

            </tr>

        </tbody>

    </table>

    <h5 style="background-color: #FFEB3B; color: white;">SDG 7 Affordable and Clean Energy</h5>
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
                <td>7.1</td>
                <td>Research on clean energy</td>
                <td><b>7.1.1 Research on clean energy</b><br><br>
                    Total number of research on clean energy:<span class="green-text"><?php echo $total_research_on_energy; ?></span><br><br>
                     List of research: <a href="../../components/forms/printing_form/printing_form_sdg7/form_sdg7_7.1.1.php">See Research List</a><br><br>
                </td>
                <td><span class="green-text"><?php echo $total_research_energy_pts; ?></span></td>
            </tr>

            <tr>
                <td>7.2</td>
                <td>Campus measures towards
                    affordable and clean energy</td>
                <td><b> 7.2.1 Energy-efficient renovation and building </b><br><br>
                    Total number of energy efficient policy: <span class="green-text"><?php echo $sdg7_renovation; ?></span><br><br>
                    Total number of PPAs implemented in accordance to the policy: <span class="green-text"><?php echo $sdg7_ppa1; ?></span><br><br>
                   List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg7/form_sdg7_7.2.1.php">See PPA List</a><br><br>

                    <b>7.2.2 Upgrade buildings to higher energy efficiency
                    </b><br><br>
                    Total number of plans to upgrade buildings to higher energy
                    efficiency:____<br><br>
                    Total number of PPAs implemented in accordance to the plan:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br><br>

                    <b>7.2.3 Carbon reduction and emission process</b><br><br>
                    Total number of PPAs targeted to reduce carbon dioxide
                    emissions: <span class="green-text"><?php echo $sdg7_ppa3; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg7/form_sdg7_7.2.3.php">See PPA List</a><br><br>

                    <b>7.2.4 Plan to reduce energy consumption</b><br><br>
                    Total energy consumption last year: <span class="green-text"><?php echo $last_year_consumption; ?></span> (kWh)<br>
                    Total energy consumption of the current year: <span class="green-text"><?php echo $current_year_consumption; ?></span> (kWh)<br>

                    The energy consumption of the current year is <span class="green-text"><?php echo $percentage_change; ?></span>% higher/lower
                    than the previous year. <br><br>
                    Target energy consumption reduction in the following year: <span class="green-text"><?php echo $target_reduction; ?></span>%<br><br>

                    <b>7.2.5 Energy wasted identification</b><br><br>
                    Undergo energy reviews to identify areas where energy waste is
                    highest? <span class="green-text"><?php echo $energy_audit;?></span><br><br>

                    <b>7.2.6 Divestment Policy</b><br><br>
                    Total number of divestment policies:____<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>7.3</td>
                <td>Energy use density</td>
                <td><b>7.3.1 Total energy used</b><br><br>
                    Monthly average usage of energy in the campus:___ (kWh)<br>
                    Total energy used in the campus: (monthly)<br>
                    1. January____<br>
                    2. February___….<br><br>

                    <b>7.3.2 Energy from non-renewable sources</b><br>
                    <b>7.3.2.1 (Electricity Consumption)</b><br>
                    Monthly average electricity consumption:____ (in kWh)<br>
                    Electricity consumption in kWh (monthly) <br>
                    1. January:___<br>
                    2. February___….<br><br>
                    ___% of the campus total energy consumption was electricity
                    consumption as billed by the electric company provider.<br><br>
                    Campus population: ________<br>
                    The sum of the number of students and number of employees in the
                    campus.<br>

                    <b>Electricity consumption per capita</b>
                    This calculates the electricity consumption per person.<br><br>
                    Electricity consumption per capita (month): ______<br>
                    Electricity consumption per capita (annum):______<br><br>

                    <b>7.3.2.2 Energy from fossil fuel (Vehicle fuel consumption)</b><br><br>
                    Total number of campus-owned vehicle: _____<br>
                    Total number of approved and served vehicle requests (per vehicle,
                    per month) <br>
                    1. January:___<br>
                    2. February___….<br><br>
                    Fuel consumption of campus-owned vehicles (per vehicle, per month) <br>
                    1. January:___<br>
                    2. February___….<br><br>

                    ___% of the campus total energy consumption was used as fuel for
                    campus-owned vehicles.<br><br>
                    Total number of private vehicles entering in the campus (per month)<br>
                    1. January:____<br>
                    2. February:___<br><br>

                    <b>7.3.3 Energy from renewable sources</b><br><br>
                    Monthly average generation of solar energy in the campus:____ (kWh)<br>
                    Total solar electricity generated: (monthly)<br>
                    1. January_____<br>
                    2. February____ ….<br><br>
                    Monthly average usage of solar energy:___ (kWh)<br>
                    Total solar electricity used: (monthly)<br>
                    1. January____<br>
                    2. February____ ….<br><br>
                    ____% of total energy used by the campus was generated from non-renewable sources.<br><br>
                    ____% of total energy used by the campus was generated from renewable sources.
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>7.4</td>
                <td>Energy and the community</td>
                <td><b>7.4.1 Local community outreach for energy efficiency
                    </b><br><br>
                    Total number of PPAs for local community about energy efficiency and
                    clean energy:<span class="green-text"><?php echo $sdg7_ppa5; ?></span><br><br>
                   List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg7/form_sdg7_7.4.1.php">See PPA List</a><br><br>
                    
                    <b>7.4.2 100% renewable energy pledge</b><br><br>
                    Does your campus promote this promise/agreement by gathering
                    petitions, setting up meetings with most relevant people, and/or by
                    holding events and discussions?___<br><br>

                    Total number of PPAs for the renewable energy pledge:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br><br>

                    <b>7.4.3 Energy efficiency services for industry</b><br><br>
                    Total number of energy efficiency services provided for industry: <span class="green-text"><?php echo $sdg7_ppa7; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg7/form_sdg7_7.4.3.php">See PPA List</a><br><br>

                    <b>7.4.4 Policy development for clean energy technology</b><br><br>
                    Total number assistance provided in policy development for clean
                    energy technology: <span class="green-text"><?php echo $sdg7_ppa8; ?></span><br><br>
                    List of PPA: <a href="../../components/forms/printing_form/printing_form_sdg7/form_sdg7_7.4.4.php">See PPA List</a><br><br>

                    <b>7.4.5 Assistance to low-carbon innovation</b><br><br>
                    Total number of assistance provided to low-carbon innovation
                    startups: ___<br><br>
                    Title/Type of assistance:<br>
                    Short Description:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>7.5</td>
                <td> Proportion of students and
                    employees with access to
                    electricity</td>
                <td><b> 7.5.1 Number of students with access to electricity</b><br><br>

                    Total number of students with access to electricity:___<br><br>
                    ___% of the student population has access to electricity.<br><br>

                    <b>7.5.2 Number of employees with access to electricity</b><br><br>
                    Total number of employees with access to electricity:___<br><br>
                    ___% of the employee population has access to electricity.<br><br>

                </td>
                <td>Statistics only</td>
            </tr>
        </tbody>
    </table>

    <h5 style="background-color: #D81B60; color: white;">SDG 8 Decent Work and Economic Growth</h5>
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
                <td>8.1</td>
                <td>Research on economic
                    growth and employment</td>
                <td><b>8.1.1 Research on economic growth and employment</b><br><br>
                    Total number of research on economic growth and employment:<span
                        class="green-text"><?php echo $total_research_on_growth; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg8_research)) {
                        foreach ($sdg8_research as $research_sdg8): ?>
                            Title of research:<span class="green-text"><?php echo $research_sdg8['title']; ?></span><br>
                            Author:<span class="green-text"><?php echo $research_sdg8['author']; ?></span><br>
                            Year of publication:<span class="green-text"><?php echo $research_sdg8['year']; ?></span><br>
                            Total number of citations:<span
                                class="green-text"><?php echo $research_sdg8['citations']; ?></span><br><br>

                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>
                </td>
                <td><span class="green-text"><?php echo $total_research_growth_pts; ?></span></td>
            </tr>

            <tr>
                <td>8.2</td>
                <td> Employment Practice </td>
                <td><b> 8.2.1 Employment practice living wage</b><br><br>
                    <b>8.2.2 Employee benefits</b><br><br>
                    Total number of employees who are member of
                    GSIS:____(male__/female__)<br><br>
                    Total number of employees who are member of SSS:_____ <br>
                    (male__/female__)<br><br>
                    Total number of employees who are member of PhilHealth:___ <br>
                    (male__/female__)<br><br>
                    Total number of employees who are member of Pag-Ibig:_____ <br>
                    (male__/female__)<br><br>
                    ___% of the employee population are members of GSIS. <br>
                    ___% of the employee population are members of SSS. <br>
                    ___% of the employee population are members of PhilHealth. <br>
                    ___% of the employee population are members of Pag-Ibig. <br><br>

                    <b>8.2.3 Employment practice union</b><br><br>
                    Total number of existing employee organizations in the campus:___<br><br>
                    Total number of faculty/employee who are member of internal recognized organizations: ______
                    (male__/female__)<br><br>
                    Total number of faculty/employees who are member of external
                    organizations:_______ (male__/female__)<br><br>
                    __% of the employee population are members of internal recognized
                    institutions.<br><br>
                    __% of the employee population have membership in external
                    organizations.<br><br>

                    <b>8.2.4 Employment policy on discrimination </b><br><br>
                    Total number of employment policy on discrimination: ___<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA: <br>
                    Short description of the PPA: <br>
                    Total cost: <br>
                    Fund source:<br><br>

                    <b>8.2.5 Employment policy modern slavery</b><br><br>
                    Total number of employment policy for modern slavery:____<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA: <br>
                    Short description of the PPA: <br>
                    Total cost: <br>
                    Fund source:<br><br>

                    <b>8.2.6 Employment practice equivalent rights outsourcing</b><br><br>
                    Total number of policy for equivalent rights of workers:____ <br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA: <br>
                    Short description of the PPA: <br>
                    Total cost: <br>
                    Fund source:<br><br>

                    <b>8.2.7 Employment policy pay scale equity</b><br><br>
                    Total number of employment policy for pay scale equity:____<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA: <br>
                    Short description of the PPA: <br>
                    Total cost: <br>
                    Fund source:<br><br>

                    <b>8.2.8 Tracking pay scale for gender equity</b><br><br>
                    Total number of employees based on pay scale: (male/female) <br>
                    &emsp;•&emsp;Salary Grade 1:___ (male__/female__)<br>
                    &emsp;•&emsp;Salary Grade 2:___ (male__/female__)......<br><br>


                    <b>8.2.9 Employment practice appeal process</b><br><br>
                    Total number of employment practice appeal process:____<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA: <br>
                    Short description of the PPA: <br>
                    Total cost: <br>
                    Fund source:<br><br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>8.3</td>
                <td>Expenditure per employee</td>
                <td><b>8.3.1 Employee population</b><br><br>
                    Total number of employees: __________ (male__/female__)<br>
                    Total number of teaching staff: ________(male__/female__)<br>
                    Total number of non-teaching staff: _________(male__/female__)<br><br>

                    <b>8.3.2 Campus expenditure</b><br><br>
                    Approved campus total budget: _____________________<br>
                    Total campus expenditure: ________________________<br><br>

                    Breakdown: <br>
                    &emsp;•&emsp;Personnel services:______<br>
                    &emsp;•&emsp;MOOE:______<br>
                    &emsp;•&emsp;Capital expenditure:______<br><br>

                    <b>8.3.3 Campus expenditure per employee</b><br><br>
                    Campus expenditure per capita (month): ______<br>
                    Campus expenditure per capita (annum):______<br><br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>8.4</td>
                <td>Proportion of students
                    taking work placements</td>
                <td><b>8.4.1 Proportion of OJT students </b><br><br>
                    Total number of OJTs working inside the campus: ___________(male___/female___)<br><br>
                    Total number of OJTs working in outside organizations: ___________(male___/female___)<br><br>
                    Total number of OJTs working in both inside and outside organizations:
                    __________(male___/female___)<br><br>
                    ____% of the total student population of the campus has workplacements for over a month.
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>8.5</td>
                <td>Proportion of employees on secure contracts</td>
                <td><b>8.5.1 Proportion of employees with secure contracts</b><br><br>
                    Total number of permanent employees: ____ (male__/female__)<br>
                    Total number of temporary employees: ____(male__/female__)<br>
                    Total number of casual employees:____ (male__/female__)<br>
                    Total number of job order employees: ____ (male__/female__) <br>
                    Total number of contract of service employees:___ (male__/female__) <br><br>

                    Total number of non-permanent employees with over 2 years of
                    service: ______ (male__/female__) <br><br>
                    ___% of the total non-permanent employee population has over 2
                    years of service.<br><br>
                    Total number of teaching staff with over 2 years of service: ___
                    (male__/female__) <br><br>
                    ___% of the total non-permanent teaching staff population has over 2
                    years of service. <br><br>
                    Total number of non-teaching staff with over 2 years of service: __
                    (male__/female__) <br><br>
                    ___% of the total non-permanent non-teaching staff population has
                    over 2 years of service. <br><br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>8.6</td>
                <td> Community employment</td>
                <td><b>8.6.1 Community employment</b><br><br>
                    Total number of extension PPAs related to community employment:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br><br>
                </td>
                <td>value to be fetch</td>
            </tr>
        </tbody>
    </table>

    <h5 style="background-color: #FF9800; color: white;">SDG 9 Industry, Innovation and Infrastructure</h5>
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
                <td>9.1</td>
                <td>Research on industry,innovation and infrastructure</td>
                <td><b>9.1.1 Research on industry, innovation and infrastructure</b><br><br>
                    Total number of research on industry, innovation and infrastructure: <span
                        class="green-text"><?php echo $total_research_on_industry; ?></span><br><br>

                    <?php
                    // Check if the research array has data
                    if (!empty($sdg9_research)) {
                        foreach ($sdg9_research as $research_sdg9): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg9['title']; ?></span><br>
                            Author<span class="green-text"><?php echo $research_sdg9['author']; ?></span></span><br>
                            Year of publication:<span class="green-text"><?php echo $research_sdg9['year']; ?></span><br>
                            Total number of citations:<span
                                class="green-text"><?php echo $research_sdg9['citations']; ?></span></span><br>
                            Total number of patents citing:<span
                                class="green-text"><?php echo $research_sdg9['patents']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>

                </td>
                <td><span class="green-text"><?php echo $total_research_innovation_pts; ?></span></td>
            </tr>
            <tr>
                <td>9.2</td>
                <td>Campus Spin offs </td>
                <td><b>9.2.1 Number of campus spin offs</b><br><br>
                    Spin offs are registered companies’ set-up to exploit intellectual<br>
                    property that has originated from within the institution. They must still<br>
                    be active and have been established at least 3 years ago.<br><br>

                    Total number of spin offs with some campus ownership: ____<br>
                    Total number of spin offs not owned by the campus: _______<br><br>

                    Annual net income generated from..: (if available)<br>
                    &emsp;•&emsp;Spin offs (partially owned by campus):____<br>
                    &emsp;•&emsp;Spin offs (not owned by the campus):_____<br>
                </td>

                <td>value to be fetch</td>
            </tr>
            <tr>
                <td>9.3</td>
                <td>Research income from industry and commerce</td>
                <td><b>9.3.1 Research income from industry and commerce per
                        academic staff </b><br><br>
                    Provide a list of research with income from industry and commerce.<br>
                    (This should not include research grants, government programmes)<br><br>
                    Total research income from industry and commerce: _____<br>
                    Research income from industry and commerce by subject area:<br><br>
                    &emsp;•&emsp;STEM:___ (Php)<br>
                    &emsp;•&emsp;Medicine:____ (Php)<br>
                    &emsp;•&emsp;Arts and Humanities/ Social Sciences:____(Php)<br><br>

                    <b>9.3.2 Number of academic staff by subject area</b><br>
                    &emsp;•&emsp;STEM :_____<br>
                    &emsp;•&emsp;Medicine :_____<br>
                    &emsp;•&emsp;Arts and Humanities/ Social Sciences:____<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <td>9.4</td>
            <td>Proportion of students and
                employees with access to
                Internet
            </td>
            <td><b>9.4.1 Proportion of students with access to the Internet
                </b><br><br>
                Total number of students with access to Internet:___<br><br>
                ___% of the student population has access to the Internet.<br><br>
                <b>9.4.2 Proportion of employees with access to the Internet</b><br><br>
                Total number of employees with access to Internet:___<br><br>
                ___% of the student population has access to the Internet<br>
            </td>
            <td>value to be fetch</td>
            </tr>

            <td>9.5</td>
            <td>Industry, Innovation, andInfrastructure in thecommunity</td>
            <td><b>9.5.1 3 I’s in the community
                </b><br><br>

                Total number of extension PPAs related to industry, innovation <br>
                and infrastructure:____<br><br>

                Title of the PPA:<br>
                Short Description of the PPA:<br>
                Number of Beneficiaries (Male/Female):<br>
                Total Cost:<br>
                Fund Source:<br>
            </td>
            <td>value to be fetch</td>
            </tr>
        </tbody>
    </table>

    <h5 style="background-color: #E91E63; color: white;">SDG 10 Reduced Inequalities</h5>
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
                <td>10.1</td>
                <td> Research on reduced
                    inequalities</td>
                <td><b>10.1.1 Research on reduced inequalities
                    </b><br><br>
                    Total number of research on reduced inequalities: <span
                        class="green-text"><?php echo $total_research_on_growth; ?></span><br><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg10_research)) {
                        foreach ($sdg10_research as $research_sdg10): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg10['title']; ?></span><br>
                            Author: <span class="green-text"><?php echo $research_sdg10['author']; ?></span><br>
                            Year of publication: <span class="green-text"><?php echo $research_sdg10['year']; ?></span><br>
                            Total number of citations: <span
                                class="green-text"><?php echo $research_sdg10['citations']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>
                </td>
                <td><span class="green-text"><?php echo $total_research_inequalities_pts; ?></span></td>
            </tr>
            <td>10.3</td>
            <td>Proportion of students and employees with disabilities </td>
            <td><b>10.3.1 Proportion of students with disabilities
                </b><br><br>

                Total number of students with disabilities: ____(male__/female__)<br><br>
                &emsp;•&emsp;Psychosocial disability (ex. anxiety, depression):____<br>
                &emsp;•&emsp;Disability caused by chronic illness :_____<br>
                &emsp;•&emsp;Learning disability:_____<br>
                &emsp;•&emsp;Visual disability :_____<br>
                &emsp;•&emsp;Orthopedic/Locomotor disability:____<br>
                &emsp;•&emsp;Communication disability:_____<br><br>
                ___% of the student population belongs to PWDs.<br><br>
                Total number of PWDs students that have PWD ID:___<br><br>
                ___% of the PWD student population have a PWD ID. <br><br>

                <b>10.3.2 Proportion of employees with disabilities</b><br><br>
                Total number of employees with disabilities: ____(male__/female__)<br><br>
                &emsp;•&emsp;Psychiatric disorder: _______<br>
                &emsp;•&emsp;Disability caused by chronic illness:_____<br>
                &emsp;•&emsp;Learning disability:_____<br>
                &emsp;•&emsp;Visual disability:____<br>
                &emsp;•&emsp;Orthopedic/Locomotor Disability:_____<br>
                &emsp;•&emsp;Communication Disability:_____<br>
                &emsp;•&emsp;Congenital:____<br><br>
                ____% of employees population belongs to PWDs.<br><br>
                Total number of PWDs employees that have PWD ID:___<br><br>
                ___% of the PWD employee population have a PWD ID<br>
            </td>
            <td>value to be fetch</td>
            </tr>

            <td>10.4</td>
            <td> Proportion of students and
                employees who belong to
                Indigenous Peoples (IPs)
                group</td>
            <td><b>10.4.1 Proportion of students who belong to IPs
                </b><br><br>

                This is the total population of IP students.<br><br>
                Total number of IP students:_____ (male__/female__)<br><br>
                ___% of the total student population belong to IPs.<br><br>
                <b>10.4.2 Proportion of students who belong to IPs</b><br><br>
                This is the total population of IP employees.<br><br>
                Total number of IP employees:_____(male__/female__)<br><br>
                ___% of the total employee population belong to IPs. <br><br>
            </td>
            <td>value to be fetch</td>
            </tr>

            <td>10.5</td>
            <td> Proportion of students and employees who are member of LGBTQIA+ group</td>
            <td><b>10.5.1 Proportion of students who are member of LGBTQIA+ group
                </b><br><br>

                Total number of students who are member of LGBTQIA+:____<br><br>
                ___% of student population are members of LGBTQIA+ group.<br><br>
                <b>10.5.2 Proportion of employees who are member of LGBTQIA+</b><br><br>
                group
                Total number of employees who are member of LGBTQIA+:____<br><br>
                ___% of employee population are members of LGBTQIA+ group. <br><br>
            </td>
            <td>value to be fetch</td>
            </tr>

            <td>10.6</td>
            <td> Proportion of students and employees based on religion</td>
            <td><b>10.6.1 Proportion of students based on religion
                </b><br><br>

                Total number of students who belongs to religious groups: ___(male__/female__)<br><br>
                &emsp;•&emsp;Aglipayan:___ (male__/female__)<br>
                &emsp;•&emsp;Born Again:___ (male__/female__)<br>
                &emsp;•&emsp;Buddhism:____ (male__/female__)<br>
                &emsp;•&emsp;Hinduism:____ (male__/female__)<br>
                &emsp;•&emsp;Iglesia ni Cristo:____ (male__/female__)<br>
                &emsp;•&emsp;Islam:___ (male__/female__)<br>
                &emsp;•&emsp;Jehovah’s Witnesses:___ (male__/female__)<br>
                &emsp;•&emsp;Latter-Day Saints:___ (male__/female__)<br>
                &emsp;•&emsp;Protestant:____ (male__/female__)<br>
                &emsp;•&emsp;Roman Catholic:____ (male__/female__)<br>
                &emsp;•&emsp;Seventh-day Adventists:____ (male__/female__)<br>
                &emsp;•&emsp;Others: ____(male___/female___)<br><br>

                Majority of the student population belongs to ____, (___%)_____,<br>
                (___%) and ____(___%). This is the top three religions with percentage.<br>
                Meanwhile a total number of ____ students or __% of the student<br>
                population are not affiliated with any religious denomination.<br><br>

                <b>10.6.2 Proportion of employees students based on religion</b><br>
                Total number of employees who belongs to religious groups: ___
                (male__/female__)<br><br>
                &emsp;•&emsp;Aglipayan:___ (male__/female__)<br>
                &emsp;•&emsp;Born Again:___ (male__/female__)<br>
                &emsp;•&emsp;Buddhism:____ (male__/female__)<br>
                &emsp;•&emsp;Hinduism:____ (male__/female__)<br>
                &emsp;•&emsp;Iglesia ni Cristo:____ (male__/female__)<br>
                &emsp;•&emsp;Islam:___ (male__/female__)<br>
                &emsp;•&emsp;Jehovah’s Witnesses:___ (male__/female__)<br>
                &emsp;•&emsp;Latter-Day Saints:___ (male__/female__)<br>
                &emsp;•&emsp;Protestant:____ (male__/female__)<br>
                &emsp;•&emsp;Roman Catholic:____ (male__/female__)<br>
                &emsp;•&emsp;Seventh-day Adventists:____ (male__/female__)<br>
                &emsp;•&emsp;Others: ____(male___/female___)<br><br>

                Majority of the employee population belongs to ____, (___%)_____,<br>
                (___%) and ____(___%). This is the top three religions with percentage.<br><br>
                Meanwhile a total number of ____ employees or __% of the employee<br>
                population are not affiliated with any religious denomination.<br><br>
            </td>
            <td>value to be fetch</td>
            </tr>

            <td>10.7</td>
            <td> Proportion of refugee
                students and employees</td>
            <td><b>10.7.1 Proportion of refugee students
                </b><br><br>

                Total number of refugee students: ____ (male__/female__)<br><br>
                ___% of the student population are refugees.<br><br>

                <b>10.7.2 Proportion of refugee employees</b><br><br>
                Total number of refugee employees: ____ (male__/female__)<br><br>
                ___% of the employee population are refugees. <br><br>
            </td>
            <td>value to be fetch</td>
            </tr>

            <td>10.8</td>
            <td> Measures against
                discrimination on students and employees</td>
            <td><b>10.8.1 Non-discriminatory admissions policy
                </b><br><br>

                Have an admissions policy which is non-discriminatory or which details<br>
                and explains the logic for any appropriate positive discrimination
                policies in admissions.<br><br>
                Total number of non-discriminatory admission policy:___<br>
                (Ex. OUP Memo, IEC)<br><br>
                Total number of PPAs implemented in accordance to the policy:___<br><br>
                Title of the PPA:<br>
                Short description of the PPA:<br>
                Total cost:<br>
                Fund source:<br><br>

                <b>10.8.2 Access to university track underrepresented groups<br>
                    applications</b><br><br>
                Measure and track applications and admissions of underrepresented<br>
                (and potentially underrepresented) groups including ethnic minorities,<br>
                low-income students, non-traditional students, women, LGBTQIA+<br>
                students, disabled students and newly settled refugee students.<br><br>

                <b>Student applicants tracking</b><br><br>
                Total number of student applicants who belong to low-income<br>
                families:___ (male__/female__)<br>
                Total number of student applicants who belong to LGBTQIA+<br>
                group:___ (male__/female__)<br>
                Total number of student applicants who are refugee:___<br>
                (male__/female__)<br>
                Total number of student applicants who are disabled:____<br>
                (male___/female__)<br><br>

                Total number of student applicants are child of solo parent:____<br>
                (male__/female__)<br><br>
                Total number of student applicants are member of IPs:___<br>
                (male__/female___)<br><br>
                ___% of student applicants belong to low-income families<br>
                ___% of student applicants belong to LGBTQIA+ group<br>
                ___% of student applicants are refugee<br>
                ___% of student applicants have a disability<br>
                ___% of student applicants are child of solo parent<br>
                ___% of student applicants are member of IPs<br><br>

                <b>Job applicants tracking</b><br><br>
                Total number of job applicants who belong to low-income families:___<br>
                (male__/female__)<br><br>
                Total number of job applicants who belong to LGBTQIA+ group:___<br>
                (male__/female__)<br><br>
                Total number of job applicants who are refugee:___<br>
                (male__/female__)<br><br>
                Total number of job applicants who are disabled:____<br>
                (male___/female__)<br><br>
                Total number of job applicants who are solo parent:____<br>
                (male__/female__)<br><br>
                Total number of job applicants who are member of IPs:___<br>
                (male__/female___)<br><br>

                ___% of job applicants belong to low-income families<br>
                ___% of job applicants belong to LGBTQIA+ group <br>
                ___% of job applicants are refugee<br>
                ___% of job applicants have a disability<br>
                ___% of job applicants are solo parent<br>
                ___% of job applicants are member of IP groups<br><br>

                <b>10.8.3 Access to university underrepresented groups recruit</b><br>
                Take planned actions to recruit students, staff and faculty from<br>
                underrepresented groups.<br><br>
                Total number of recruitment programs for student and staff<br>
                underrepresented groups:____<br><br>
                Title/Type of recruitment programs:<br>
                Short Description:<br>
                Total Cost:<br>
                Fund Source:<br><br>

                <b>10.8.4 Anti-Discrimination Policies</b><br>
                Have anti-discrimination and anti-harassment policies<br>
                (OUP Memo, Sustainability Policy, Policy Guidelines for Sustainable
                Development)<br><br>
                Total number of PPAs implemented in accordance to the policy:___<br><br>
                Title of the PPA:<br>
                Short description of the PPA:<br>
                Total cost:<br>
                Fund source:<br><br>

                <b>10.8.5 Campus diversity officer</b><br>
                Have a diversity and equality committee, office or officer tasked by the<br>
                administration or governing body to advise on and implement policies,<br>
                programmes and training related to diversity, equity, inclusion and<br>
                human rights on campus.<br><br>

                &emsp;•&emsp;Existence of committee and/or <br>
                &emsp;&emsp;&emsp;•&emsp;Yes<br>
                &emsp;&emsp;&emsp;•&emsp;No<br><br>

                <b>10.8.6 Support for underrepresented groups (exclude PWDs)</b><br>
                Provide mentoring, counseling, or peer support programmes to<br>
                support students, staff and faculty from underrepresented groups.<br><br>
                Total number of implemented PPAs to support underrepresented
                groups:____<br><br>
                Title of the PPA:<br>
                Short Description:<br>
                Total Cost:<br>
                Fund Source:<br><br>

                <b>10.8.7 Accessible facilities</b><br>
                Provide accessible facilities for people with disabilities<br><br>
                Total number of facilities available in the campus for PWDs: ___<br><br>

                <b>10.8.8 Disability support services for students and employees</b><br>
                Support services for people with disabilities.<br><br>
                Total number of support services for PWDs:_____<br><br>
                Title/type of the support service:<br>
                Short description:<br>
                Total Cost:<br>
                Fund Source:<br><br>

                <b>10.8.9 Disability access scheme</b><br>
                Provide access schemes for people with disabilities such as mentoring<br>
                or other targeted support.<br><br>
                Total number of access schemes for PWDs:_____<br><br>
                Title of the access scheme:<br>
                Short Description:<br>
                Total Cost:<br>
                Fund Source:<br><br>

                <b>10.8.10 Disability accommodation policy</b><br>
                Have reasonable accommodation policy or strategy for people with<br>
                disabilities including adequate funding. Accommodations can be<br>
                physical, emotional, mental, academic or employment related.<br><br>
                Total number of disability accommodation policy:_____<br><br>
                (OUP Memo)<br><br>
                Total number of PPAs implemented in accordance to the policy:___<br><br>
                Title of the PPA:<br>
                Short description of the PPA:<br>
                Total cost:<br>
                Fund source:<br>

            </td>
            <td>value to be fetch</td>
            </tr>
        </tbody>
    </table>

    <h5 style="background-color: #FFD700; color: white;">SDG 11 Sustainable Cities and Communities</h5>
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
                    Total number of research on sustainable cities and communities:<span
                        class="green-text"><?php echo $total_research_on_communities; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg11_research)) {
                        foreach ($sdg11_research as $research_sdg11): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg11['title']; ?></span><br>
                            Author: <span class="green-text"><?php echo $research_sdg11['author']; ?></span><br>
                            Year of publication: <span class="green-text"><?php echo $research_sdg11['year']; ?></span><br>
                            Total number of citations: <span
                                class="green-text"><?php echo $research_sdg11['citations']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>

                </td>
                <td><span class="green-text"><?php echo $total_research_communities_pts; ?></span></td>
            </tr>

            <tr>
                <td>11.2</td>
                <td> Campus land use </td>
                <td><b>11.2.1 Campus land use</b><br><br>
                    Land use for existing buildings, facilities, other infrastructure within the<br>
                    jurisdiction of the campus including spaces, open and recreational<br>
                    spaces (in sqm)<br><br>
                    &emsp;•&emsp;Total campus land area:____<br>
                    &emsp;•&emsp;Total campus building area:_____<br>
                    &emsp;•&emsp;Total area in campus covered in forest vegetation:____<br>
                    &emsp;•&emsp;Total area in campus covered in planted vegetation (green spaces):___<br>
                    &emsp;•&emsp;Total ground parking area:____<br>
                    &emsp;•&emsp;Total number of pedestrian paths on campus:____<br>
                    &emsp;•&emsp;Campus setting:____ (rural/suburban/city center/high-rise<br>
                    building area)<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>11.3</td>
                <td>Support of arts and heritage</td>
                <td><b>11.3.1 Public access to buildings</b><br><br>
                    Provide public access to buildings and/or monuments or natural<br>
                    heritage landscapes of cultural significance.<br><br>
                    Total number of buildings and/or monuments or natural heritage<br>
                    landscapes of cultural significance in the campus:____<br><br>
                    Total number of visitors/guests that visit:____ (male__/female__)<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.3.2 Public access to libraries</b><br><br>
                    Provide public access to libraries including books and publications<br>
                    Total number of internal stakeholders visiting the campus library (per<br>
                    month):___ (male_/female_)<br><br>
                    Total number of visitors/guests visiting the campus library (per<br>
                    month):____ (identify the purpose of visitation) (male_/female_)<br><br>
                    Total number of books/publications borrowed by internal stakeholders<br>
                    (per month):____<br><br>
                    Total number of books/publications borrowed by guests (per month):
                    ____<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.3.3 Public access to museums </b><br><br>
                    Provide public access to museums, exhibition spaces or galleries, or<br>
                    works of art and artifacts.<br><br>
                    Total number of internal stakeholders visiting the campus museum (per<br>
                    year):___ (male__/female__)<br><br>
                    Total number of visitors/guests visiting the campus museum (per<br>
                    year):____ (male__/female__)<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.3.4 Public access to green spaces</b><br><br>
                    Provide free public access to open spaces and green spaces<br><br>
                    Total number of school activities held at campus open/green spaces:<br>
                    _____ (provide list and number of participants)<br><br>
                    Total number of events open to general public held at campus<br>
                    open/green spaces:_____ (provide list and number of participants) <br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.3.5 Arts and heritage contribution </b><br><br>
                    Contribute to local arts, in terms of number of annual performances of<br>
                    campus choir, theater groups, orchestras etc. either ad-hoc or as part<br>
                    of ongoing programme<br><br>
                    Total number of performances:_____<br>
                    Total number of performers: ____ (male___/female__)<br><br>
                    Total number of campus choir performances (with list of events)<br>
                    Internal:_____<br>
                    External:____<br><br>
                    Total number of campus theater groups performances<br>
                    (with list of events)<br>
                    Internal: ____<br>
                    External:____<br><br>
                    Total number of campus dance group performances (with list of<br>
                    events)<br>
                    Internal: ____<br>
                    External:____<br><br>
                    Total number of campus band group performances (with list of events)<br>
                    Internal: ____<br>
                    External:____<br><br>

                    Total number of donated paintings and sculptures to community<br>
                    museums: _____<br>
                    Total amount value of donated paintings and sculptures:____<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.3.6 Record and preserve cultural heritage</b><br><br>
                    Deliver projects to record and preserve intangible cultural heritage<br>
                    such as local folklore, traditions, language, and knowledge. This can<br>
                    include the heritage of displaced communities.<br><br>
                    Total number of projects intended to preserve cultural heritage:___<br>
                    Title of project:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.3.7 Other campus’ support for arts and heritage </b><br><br>
                    Provide additional support to promote arts and heritage<br><br>
                    Total number of other support for arts and heritage:____<br><br>
                    Title of PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>11.4 </td>
                <td>Expenditure on arts and heritage </td>
                <td><b>11.4.1 Arts and heritage expenditure</b><br><br>
                    Total campus expenditure on arts and heritage: ______ (per annum)<br>
                    ___% of the total allocated budget for arts and heritage was utilized.<br>
                    ___% of total campus expenditure was allotted to arts and heritage.<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>11.5</td>
                <td>Sustainable practices</td>
                <td><b>11.5.1 Sustainable practices targets </b><br><br>
                    Measure and set targets for more sustainable commuting <br><br>
                    <b>11.5.1.1 Student commuting practices </b><br><br>

                    Total number of students who walk to school:___ (male__/female__)<br>
                    Total number of students who use bicycle:___ (male__/female__)<br>
                    Total number of students who commute: ___ (male__/female__)<br>
                    Total number of students who use their own vehicle: ___<br>
                    (male__/female__)<br>
                    Total number of students who carpools:___ (male__/female__)<br><br>
                    _______% of total student population walks to school<br>
                    _______% of total student population use bicycle to go to school<br>
                    _______% of total student population commute to school<br>
                    _______% of total student population use their own vehicle to go to<br>
                    school<br>
                    _______% of the total student population carpools with<br>
                    relatives/friends to go to school. <br>

                </td>

                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.1.2 Employee commuting practices</b><br><br>
                    Total number of employees who walk to school:___ (male__/female__)<br>
                    Total number of employees who use bicycle:___ (male__/female__)<br>
                    Total number of employees who commute: ___ (male__/female__)<br>
                    Total number of employees who use their own vehicle: ___<br>
                    (male__/female__)<br>
                    Total number of employees who carpools:___ (male__/female__)<br><br>
                    _______% of total employee population walks to school<br>
                    _______% of total employee population use bicycle to go to school<br>
                    _______% of total employee population commute to school<br>
                    _______% of total employee population use their own vehicle to go to<br>
                    school<br>
                    _______% of the total employee population carpools with<br>
                    relatives/friends to go to school. <br>

                </td>

                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.1.3 Campus population commuting practices</b><br><br>
                    _______% of total campus population walks to school<br>
                    _______% of total campus population use bicycle to go to school<br>
                    _______% of total campus population commute to school<br>
                    _______% of total campus population use their own vehicle to go to<br>
                    school<br>
                    _______% of total campus population carpools with relatives/friends to<br>
                    go to school<br>
                </td>

                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.2 Promote sustainable commuting </b><br><br>
                    Undertake actions to promote more sustainable commuting<br><br>
                    Total number of PPAs that promotes sustainable commuting:___<br><br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>

                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.3 Allow remote working</b><br><br>
                    Promote or allow telecommuting or remote working for employees as a<br>
                    matter of policy or standard practice, or offer a condensed working<br>
                    week to reduce employee commuting.<br><br>

                    Total number of PPAs that allow remote working:___<br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>

                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.4 Proportion of employees that practice remote working</b><br><br>
                    Measure and set targets for remote working practices of employees<br><br>
                    Total number of employees that practice flexible work<br>
                    arrangements:____ (male___/female___)<br><br>
                    Total number or employees that work remotely:____<br>
                    (male___/female___)<br><br>
                    Total number of employees that practice condensed working<br>
                    week:____ (male___/female___)<br><br>
                    ___% of the employee population practice sustainable working<br>
                    arrangements.<br>
                </td>

                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.5 Affordable housing for employees</b><br><br>
                    Provide affordable housing for employees<br><br>
                    Total number of employees who live in their own house:___<br>
                    (male___/female__)<br>
                    Total number of employee who are living with their relatives:____<br>
                    (male__/female___)<br>
                    Total number of employee who stays at the boarding house:____<br>
                    (male___/female___)<br>
                    Total number of employee who rents apartment:___<br>
                    (male__/female___)<br>
                    Total number of employee who stays at the dormitory:___<br>
                    (male__/female___)<br><br>
                    ____% of the employee population live in their own house.<br>
                    ____% of the employee population are living with their relatives.<br>
                    ____% of the employee population stays at the boarding house.<br>
                    ____% of the employee population rent in the apartment.<br>
                    ____% of the employee population stays at the dormitory.<br><br>

                    Total number of PPAs for affordable housing for employees:___<br>
                    Total number of employees provided with housing: ____<br>
                    (male__/female__)<br><br>
                    Title of PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.6 Affordable housing for students</b><br><br>
                    Provide affordable housing for students<br><br>
                    Total number of students who live in their own house:___<br>
                    (male___/female__)<br>
                    Total number of students who are living with their relatives:____<br>
                    (male__/female___)<br>
                    Total number of students who stays at the boarding house:____<br>
                    (male___/female___)<br>
                    Total number of students who rents apartment:___ <br>
                    (male__/female___)<br>
                    Total number of students who stays at the dormitory:___<br>
                    (male__/female___)<br><br>
                    ____% of the student population live in their own house.<br>
                    ____% of the student population are living with their relatives.<br>
                    ____% of the student population stays at the boarding house.<br>
                    ____% of the student population rent in the apartment.<br>
                    ____% of the student population stays at the dormitory<br><br>

                    Total number of PPAs for affordable housing for students:___<br>
                    Total number of students provided with housing: ____<br>
                    (male__/female__)<br><br>
                    Title of PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.7 Pedestrian priority on campus </b><br>
                    Prioritize pedestrian access on campus.<br><br>
                    Total number of pedestrian access in campus:_______<br>
                    Total number of PPAs prioritizing pedestrian access in the<br>
                    campus:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:__<br>
                    Fund Source:___<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.8 Local authority collaboration regarding planning and<br>
                        development</b><br><br>
                    Work with local authorities to address planning issues and<br>
                    development, including ensuring that local residents are able to access<br>
                    affordable housing<br><br>
                    Total number of collaborations with local authority for the affordable<br>
                    housing for employees and students:_____ <br><br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.9 Planning development-new build standards</b><br>
                    Build new buildings to sustainable standards. This could be policies<br>
                    and practices that the campus chose to adhere to, or from evidence of<br>
                    prior development.<br><br>
                    Total number of policies and/or plans in adhering to sustainable<br>
                    standards of new builds:_____<br><br>
                    Total number of campus practices for sustainable standards of new<br>
                    builds:___<br>

                </td>
                <td>value to be fetch</td>

            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>11.5.10 Build on brownfield sites</b><br>
                    Build on brownfield sites, where possible. This could be policies and<br>
                    practices that the campus chose to adhere to, or from evidence of prior<br>
                    development.<br><br>
                    Total number of policies and/or plans in building infrastructure on<br>
                    brownfield sites:_____<br><br>
                    Total number of campus infrastructure built on brownfield sites:___<br>
                    Total Cost:_____<br>
                    Fund Source:___<br>

                </td>
                <td>value to be fetch</td>
            </tr>
        </tbody>
    </table>

    <h5 style="background-color: #FDD835; color: white;">SDG 12 Responsible Consumption and Production </h5>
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
        <td>
            <tr>
                <td>12.1</td>
                <td>Research on responsible consumption and production
                </td>
                <td><b>12.1.1 Research on responsible consumption and production</b><br><br>
                    Total number of research on responsible consumption and<br>
                    production:<span class="green-text"><?php echo $total_research_on_production; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg12_research)) {
                        foreach ($sdg12_research as $research_sdg12): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg12['title']; ?></span><br>
                            Author: <span class="green-text"><?php echo $research_sdg12['author']; ?></span><br>
                            Year of publication: <span class="green-text"><?php echo $research_sdg12['year']; ?></span><br>
                            Total number of citations: <span
                                class="green-text"><?php echo $research_sdg12['citations']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>
                </td>
                <td><span class="green-text"><?php echo $total_research_production_pts; ?></span></td>
            </tr>

            <tr>
                <td>12.2</td>
                <td> Operational measures</td>
                <td><b> 12.2.1 Ethical sourcing policy</b><br><br>
                    Have a policy on ethical sourcing of food and supplies<br><br>
                    Total number of ethical sourcing policy:___<br><br>
                    (Ex. OUP Memo)<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>12.2.2 Policy waste disposal -hazardous materials</b><br><br>
                    Have a policy, process or practice on waste disposal covering<br>
                    hazardous materials<br><br>
                    Total number of waste disposal policy for hazardous waste:___<br><br>
                    (Ex. OUP Memo, proof of dissemination)<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>12.2.2 Policy waste disposal -hazardous materials</b><br><br>
                    Have a policy, process or practice on waste disposal covering<br>
                    hazardous materials<br><br>
                    Total number of waste disposal policy for hazardous waste:___<br><br>
                    (Ex. OUP Memo, proof of dissemination)<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>12.2.3 Policy waste disposal -landfill policy</b><br><br>
                    Have a policy on waste disposal to measure the amount of waste sent<br>
                    to landfill and recycled<br><br>
                    Total number of waste disposal policy for landfill waste:____<br><br>
                    (Ex. OUP Memo)<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>12.2.4 Policy for minimization of plastic use </b><br>
                    Have policies around for minimization of plastic use<br><br>
                    Total number of minimization policy for plastic use:____<br><br>
                    (Ex. OUP Memo)<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>12.2.5 Policy for minimization of disposable items </b><br>
                    Have policies around for minimization of disposable items<br>
                    Total number of minimization policy for disposable items:____<br><br>
                    (Ex. OUP Memo)<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>12.2.6 Disposable policy: extensions to services</b><br>
                    Ensuring these policies extend to outsourced services and the supply<br>
                    chain<br><br>

                    Total number of disposable policy for external suppliers:_____<br><br>
                    (Ex. OUP Memo)<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>12.2.7 Minimization policies extended to suppliers </b><br>
                    Ensuring these policies extend to outsourced suppliers and the supply<br>
                    chain- (suppliers of equipment, stationary, building contracts)<br><br>

                    Total number of minimization policy extended to external<br>
                    suppliers:____<br><br>
                    (Ex. OUP Memo)<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>12.3</td>
                <td>Proportion of recycled waste</td>
                <td><b>12.3.1 Waste tracking </b><br>
                    Measure the amount of waste generated and recycled across the<br>
                    university<br><br>

                    Total amount of campus waste generated: ____ (in kilograms, per<br>
                    month)<br><br>
                    Municipal Solid Waste (MSW): ____<br>
                    &emsp;•&emsp;Biodegradable: ___<br>
                    &emsp;•&emsp;Recyclable waste:___<br>
                    Agricultural Waste: ____<br>
                    Special Waste:____<br>
                    Industrial Waste:___<br>
                    Residual Waste:____<br><br>
                    ____% of total campus waste is biodegradable.<br>
                    ____% of total campus waste is recyclable.<br>
                    ____% of total campus waste is residual.<br><br>
                    Total amount of waste recycled: _____ (in kilograms, per month)<br>
                    &emsp;•&emsp;January:___<br>
                    &emsp;•&emsp;February___….<br>
                    Total amount of waste sent to landfill: _____ (in kilograms, per month)<br>
                    &emsp;•&emsp;January___<br>
                    &emsp;•&emsp;February__…<br>
                    Total campus income from recyclables: ______ (per month)<br>
                    &emsp;•&emsp;January___<br>
                    &emsp;•&emsp;February___…<br><br>
                    ____% of total campus waste is recycled.<br>
                    ____% of total campus waste was sent to landfill. <br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>12.4</td>
                <td>Publication of a sustainability report</td>
                <td><b>12.4.1 Publication of a campus sustainability report</b><br>
                    Have a localized annual campus sustainability report that reflects the<br>
                    campus initiatives and efforts on sustainability.<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>12.5</td>
                <td>Campus Procurement</td>
                <td><b>12.5.1 Campus Procurement</b><br>
                    Total amount incurred in the the procurement of:<br>
                    &emsp;•&emsp;Common-Use Supplies and Equipment (CSE):____<br>
                    &emsp;•&emsp;Non-CSE Goods:_____<br>
                    &emsp;•&emsp;Infrastructure Projects:____<br>
                    &emsp;•&emsp;Services:____<br><br>
                    <b>12.5.2 Food concessionaires</b><br><br>
                    Total amount of income generated through food<br>
                    concessionaires:______ (monthly per concessionaire)<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>12.6</td>
                <td>Responsible consumption and production in the community</td>
                <td><b> 12.6.1 Responsible consumption and production in the community</b><br>
                    Total number of extension PPAs related to responsible consumption<br>
                    and production:____<br><br>
                    Title of the PPA:<br>
                    Short Description:<br>
                    Total Cost:<br>
                    Fund Source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>
            </tbody>
    </table>

    <h5 style="background-color: #4CAF50; color: white;">SDG 13 Climate Action</h5> <!-- Moved outside the container -->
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
                    Total number of research on climate action:<span
                        class="green-text"><?php echo $total_research_on_climate; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg13_research)) {
                        foreach ($sdg13_research as $research_sdg13): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg13['title']; ?></span><br>
                            Author: <span class="green-text"><?php echo $research_sdg13['author']; ?></span><br>
                            Year of publication: <span class="green-text"><?php echo $research_sdg13['year']; ?></span><br>
                            Total number of citations: <span
                                class="green-text"><?php echo $research_sdg13['citations']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>
                </td>
                <td><span class="green-text"><?php echo $total_research_climate_pts; ?></span></td>
            </tr>

            <tr>
                <td>13.2 </td>
                <td>Low-carbon energy use</td>
                <td><b>13.2.1 Low carbon energy tracking and usage</b><br><br>
                    Measure the amount of low carbon energy used across the university<br><br>
                    Total amount of energy generated from low carbon sources:___ (kWh)<br>
                    &emsp;•&emsp;January:___<br>
                    &emsp;•&emsp;February:___…<br><br>
                    Total amount of low carbon energy utilized:____(kWh)<br>
                    &emsp;•&emsp;January:___<br>
                    &emsp;•&emsp;February:___…<br><br>
                    Total equivalent amount of consumption:____ (in Php)<br><br>
                    ___% of campus total energy used was from low carbon sources<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>13.3 </td>
                <td>Environmental education measures </td>
                <td><b>13.3.1 Local education programme on climate</b><br><br>
                    Provide local education programmes or campaigns on climate change<br>
                    risks, impacts, mitigation, adaptation, impact reduction and early<br>
                    warning<br><br>
                    Total number of local education programme on climate change:___<br><br>
                    Title of the PPA:<br>
                    Short Description:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td> </td>
                <td><b>13.3.2 Climate Action Plan, shared</b><br><br>
                    Have a university Climate Action plan, shared with local government<br>
                    and local community groups<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td> </td>
                <td><b>13.3.3 Co-operative planning for climate change disasters</b><br>
                    Participate in co-operative planning for climate change disasters, that<br>
                    may include the displacement of people both within a country and<br>
                    across borders, working with government<br><br>
                    Total number or partnerships/engagements with LGU in planning for<br>
                    climate change induced disasters: ____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:____<br>
                    Fund Source:___<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td> </td>
                <td><b>13.3.4 Inform and support government</b><br>
                    Inform and support local or regional government in local climate<br>
                    change disaster or risk early warning and monitoring<br><br>
                    Total number of partnership/engagement with the LGU for risk warning<br>
                    and monitoring:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:____<br>
                    Fund Source:___<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td> </td>
                <td><b>13.3.5 Environmental education collaborate with NGO</b><br>
                    Collaborate with NGOs on climate adaptation<br><br>
                    Total number of PPAs in environmental education implemented in<br>
                    partnership with NGO: _____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:____<br>
                    Fund Source:___<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>13.4</td>
                <td>Disaster risk reduction management</td>
                <td><b>13.4.1 Programs relative to DRRM</b><br>
                    Have campus projects, programs and activities for DRRM<br><br>
                    Total number of PPAs for DRRM:___<br><br>
                    Title of the PPA:<br>
                    Short Description:<br>
                    Total Cost:____<br>
                    Fund Source:___<br><br>

                    13.4.2 Available technology for DRRM<br>
                    This includes all the available technology (hardware and software) of<br>
                    the campus for DRRM<br><br>
                    Total number of available technology:___<br><br>
                    Name/Title of technology:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>13.4.3 Proportion of students living in disaster prone area</b><br><br>
                    Total number of students living in disaster prone area:____<br><br>
                    ___% of the total student population lives in disaster prone areas.<br><br>
                    <b>13.4.4 Proportion of employees living in disaster prone area</b><br><br>
                    Total number of employees living in disaster prone area:____<br><br>
                    ___% of the total employee population lives in disaster prone areas. <br>

                </td>
                <td>value to be fetch</td>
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
                    campus?<br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Total number of PPAs implemented in accordance to the<br>
                    commitment:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>


        </tbody>
    </table>

    <h5 style="background-color: #03A9F4; color: white;">SDG 14 Life Below Water</h5>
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
                <td>14.1</td>
                <td>Research on life below water</td>
                <td><b>14.1.1 Research on life below water </b><br><br>
                    Total number of research on life below water:<span
                        class="green-text"><?php echo $total_research_on_belowwater; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg14_research)) {
                        foreach ($sdg14_research as $research_sdg14): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg14['title']; ?></span><br>
                            Author: <span class="green-text"><?php echo $research_sdg14['author']; ?></span><br>
                            Year of publication: <span class="green-text"><?php echo $research_sdg14['year']; ?></span><br>
                            Total number of citations: <span
                                class="green-text"><?php echo $research_sdg14['citations']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>
                </td>
                <td><span class="green-text"><?php echo $total_research_belowwater_pts; ?></span></td>
            </tr>

            <tr>
                <td>14.2</td>
                <td>Supporting aquatic ecosystems through education</td>
                <td><b> 14.2.1 Fresh-water ecosystems (community outreach)</b><br><br>
                    Offer educational programmes on freshwater ecosystems (water<br>
                    irrigation practices, water management/conservation) for local or<br>
                    national communities<br><br>
                    Total number of educational programs on freshwater ecosystems for<br>
                    community:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.2.2 Sustainable fisheries (community outreach)</b><br><br>
                    Total number of educational programs on freshwater ecosystems for<br>
                    community:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.2.3 Overfishing (community outreach)</b><br><br>
                    Total number of educational programs addressing overfishing:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>14.3</td>
                <td>Supporting aquatic ecosystems through action</td>
                <td><b>14.3.1 Conservation and sustainable utilization of the oceans(events)</b><br><br>
                    Total number of PPAs that promote conservation and sustainable utilization of the
                    oceans:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.3.2 Food from aquatic ecosystems (policy)</b><br><br>
                    Total number of policy for sustainable harvesting of aquatic ecosystem:_____<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.3.3 Maintain ecosystems and their biodiversity (direct work)</b><br><br>
                    Total number of PPAs that aim to maintain ecosystems and
                    biodiversity:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.3.4 Technologies towards aquatic ecosystem damage prevention (direct work) </b><br><br>
                    Total number of technologies/practices that aims to minimize or
                    prevent damage to aquatic ecosystems:____<br><br>
                    Title of the PPA or Name of Technology:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>14.4</td>
                <td>Water sensitive waste disposal</td>
                <td><b>14.4.1 Water discharge guidelines and standards</b><br><br>
                    Does your campus have water quality standards and guidelines for<br>
                    water discharges?___<br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Total number of PPAs implemented in accordance to the guidelines<br>
                    and standards:___<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.4.2 Action plan to reducing plastic waste</b><br><br>
                    Does your campus have water quality standards and guidelines for<br>
                    water discharges?__<br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Total number of PPAs implemented in accordance to the guidelines<br>
                    and standards:___<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.4.3 Reducing marine pollution (policy) </b><br><br>
                    Does your campus have a policy on preventing and reducing marine<br>
                    pollution of all kinds, in particular from land-based activities?___<br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>4.5</td>
                <td>Maintaining a local system</td>
                <td><b>14.5.1 Minimizing alteration of aquatic ecosystems (plan)</b><br><br>
                    Does your campus have a plan to minimize physical, chemical and
                    biological alterations of related aquatic ecosystems?___<br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.5.2 Monitoring the health of aquatic ecosystems</b><br><br>
                    Total number of monitoring PPAs for the health of nearby aquatic<br>
                    ecosystems:___<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.5.3 Programmes towards good aquatic stewardship practices</b><br><br>
                    Total number of programs offered towards good aquatic stewardship<br>
                    practices: ____<br><br>
                    Title of the program:<br>
                    Short Description:<br>
                    Total enrollees: (male__/female__)<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.5.4 Collaboration for shared aquatic ecosystems</b><br><br>
                    Total number of collaborations with local community to maintain<br>
                    shared aquatic ecosystems:_____<br><br>
                    Title of the collaboration:<br>
                    Short Description:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>14.5.5 Watershed management strategy </b><br><br>
                    Does your campus have a watershed management strategy based on<br>
                    location specific diversity of aquatic species?_____<br><br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Total number of strategies:_____<br>
                </td>
                <td>value to be fetch</td>
            </tr>

        </tbody>
    </table>

    <h5 style="background-color: #69F0AE; color: white;">SDG 15 Life on Land</h5> <!-- Moved outside the container -->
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
                <td>15.1</td>
                <td>Research on land ecosystems</td>
                <td><b>15.1.1 Research on land ecosystems</b><br>
                    Total number of research on land ecosystems: <span
                        class="green-text"><?php echo $total_research_on_land; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg15_research)) {
                        foreach ($sdg15_research as $research_sdg15): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg15['title']; ?></span><br>
                            Author: <span class="green-text"><?php echo $research_sdg15['author']; ?></span><br>
                            Year of publication: <span class="green-text"><?php echo $research_sdg15['year']; ?></span><br>
                            Total number of citations: <span
                                class="green-text"><?php echo $research_sdg15['citations']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>

                </td>
                <td><span class="green-text"><?php echo $total_research_land_pts; ?></span></td>
            </tr>

            <tr>
                <td>15.2</td>
                <td>Sustainable land practices</td>
                <td><b>15.2.1 Measures that promote sustainable land practices</b><br><br>
                    <b>15.2.1.1 Students</b><br><br>
                    Total number of students with available space at home for<br>
                    gardening:___ (male__/female__)<br><br>
                    Total number of students with available space at home for vertical<br>
                    gardening: ___ (male__/female__)<br><br>
                    ___% of the student population has available space at home for<br>
                    gardening.<br>
                    ___% of the student population has available space at home for vertical<br>
                    gardening.<br><br>
                    <b>15.2.1.2 Employees</b><br><br>
                    Total number of employees with available space at home for<br>
                    gardening:___ (male__/female__)<br><br>
                    Total number of employees with available space at home for vertical<br>
                    gardening: ___ (male__/female__)<br><br>
                    ___% of the employee population has available space at home for<br>
                    gardening.<br>
                    ___% of the employee population has available space at home for<br>
                    vertical gardening.<br><br>
                    Total number of sustainable land practices implemented: ___<br>
                    Title of the PPA:<br>
                    Short Description:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>15.3</td>
                <td> Proportion of endangered flora and fauna in the campus</td>
                <td><b>15.3.1 Number of endangered flora/fauna in the campus </b><br><br>
                    Total number of endangered flora/fauna in the campus:___<br><br>
                    <b>15.3.2 Measures to conserve the endangered species</b><br><br>
                    Total number of conservation measures for endangered species:___<br><br>
                    Title of PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>15.4</td>
                <td>Sustainable use of land</td>
                <td><b>15.4.1 Events about sustainable use of land</b><br>
                    Total number of events organized/supported by the campus:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>15.4.2 Sustainably farmed food on campus</b><br>
                    Total number of policies ensuring that food on campus is sustainably farmed: _____<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>15.4.3 Maintain and extend current ecosystems biodiversity</b><br><br>
                    Total number of campus initiatives to maintain and extend current<br>
                    ecosystem biodiversity:____<br><br>

                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>15.5 </td>
                <td>Sustaining biodiversity of<br>
                    the community</td>
                <td><b>15.5.1 Biodiversity in the community</b><br><br>
                    Total number of extension PPAs that sustain the biodiversity of the<br>
                    community: _____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>
        </tbody>
    </table>

    <h5 style="background-color: #126A9F; color: white;">SDG 16 Peace, Justice and Strong Institutions</h5>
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
                <td>16.1 </td>
                <td>Research on peace and justice</td>
                <td><b>16.1.1 Biodiversity in the community</b><br><br>
                    Total number of research on peace and justice: <span
                        class="green-text"><?php echo $total_research_on_justice; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg16_research)) {
                        foreach ($sdg16_research as $research_sdg16): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg16['title']; ?></span><br>
                            Author: <span class="green-text"><?php echo $research_sdg16['author']; ?></span><br>
                            Year of publication: <span class="green-text"><?php echo $research_sdg16['year']; ?></span><br>
                            Total number of citations: <span
                                class="green-text"><?php echo $research_sdg16['citations']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>
                </td>
                <td><span class="green-text"><?php echo $total_research_justice_pts; ?></span></td>
            </tr>

            <tr>
                <td>16.2 </td>
                <td>University governance measures</td>
                <td><b>16.2.1 Elected representation</b><br><br>
                    Does your campus have elected representation on the campus’<br>
                    highest governing body from students, faculty and staff?____<br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>16.2.2 Students’ organizations</b><br><br>
                    Total number of recognized campus student organizations:___<br><br>
                    Total number of students who are member of internal recognized
                    students organizations: ______ (male__/female__)<br><br>
                    Total number of students who are member of external
                    organizations:_______ (male__/female__)<br><br>
                    ____% of the student population are member or recognized campus
                    student organizations.<br><br>
                    ___% of the student population are affiliated with external
                    organizations.<br><br>
                </td>
                <td>value to be fetch</td>
            </tr>


            <tr>
                <td></td>
                <td></td>
                <td><b>16.2.3 Identify and engage with local stakeholders</b><br><br>
                    Total number of policies and/or procedures for local and external
                    stakeholders engagement:____ <br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>16.2.4 Participatory bodies for stakeholder engagement</b><br><br>
                    Does your campus ensure that local stakeholders in the campus can
                    participate or has a meaningful mechanism in campus decision making?____ <br><br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Total number of strategies to ensure that local stakeholders participate
                    in the campus decision making:_____<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>16.2.5 University principles on corruption and bribery</b><br><br>
                    Does your campus publish any campus principles and commitments
                    on organized crime, corruption and bribery?____ <br><br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Number of published campus principles and commitments on
                    organized crime, corruption and bribery: ____<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>16.2.6 Academic freedom policy </b><br><br>
                    Does your campus as a body have a policy on supporting academic
                    freedom (freedom to choose areas of research and to speak and teach
                    publicly about the area of their research)?____ <br><br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Total number of PPAs implemented in accordance to the policy:___<br><br>
                    Title of the PPA:<br>
                    Short description of the PPA:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>16.2.7 Publish financial data</b><br><br>
                    Does your campus have a publication of campus financial data?____ <br><br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>16.3</td>
                <td> Working with government </td>
                <td><b>16.3.1 Provide expert advice to government</b><br><br>
                    Total number of campus stakeholders’ participation in giving expert
                    advice to local, regional or national government:____<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>16.3.2 Policy and lawmakers outreach and education</b><br><br>
                    Total number of provided outreach and education to policy and
                    lawmakers:____<br><br>
                    Title of the PPA:<br>
                    Short Description of the PPA:<br>
                    Total Cost:<br>
                    Fund Source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>16.3.3 Participation in government research </b><br><br>
                    Total number of policy-focused research undertaken in collaboration
                    with government departments:____<br><br>
                    Title of the research:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>16.3.4 Neutral platform to discuss issues</b><br><br>
                    Total number of neutral platforms provided by the campus to discuss
                    issues: ____<br><br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>
                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>16.4 </td>
                <td>Proportion of students and employees that are in need of legal assistance</td>
                <td><b>16.4.1 Number of students that are in need of legal assistance</b><br><br>
                    Total number of students that are in need of legal assistance:___
                    (male___/female___)<br><br>

                    <b>16.4.2 Number of employees that are in need of legal assistance</b><br><br>
                    Total number of employees that are in need of legal assistance:___
                    (male___/female___)<br><br>

                </td>
                <td>value to be fetch</td>
            </tr>

        </tbody>
    </table>

    <h5 style="background-color: #2196F3; color: white;">SDG 17 Partnerships for the goals</h5>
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
                <td>17.1</td>
                <td>Research into partnership for the goals </td>
                <td><b>17.1.1 Research into partnership for the goals </b><br><br>
                    Total number of research into partnership for the goals:<span
                        class="green-text"><?php echo $total_research_on_goals; ?></span><br>
                    Total number of research co-authored with low or lower-middle income
                    countries:<span
                        class="green-text"><?php echo $total_research_coauthored_with_goals; ?></span><br><br>
                    <?php
                    // Check if the research array has data
                    if (!empty($sdg17_research)) {
                        foreach ($sdg17_research as $research_sdg17): ?>
                            Title of research: <span class="green-text"><?php echo $research_sdg17['title']; ?></span><br>
                            Author: <span class="green-text"><?php echo $research_sdg17['author']; ?></span><br>
                            Year of publication: <span class="green-text"><?php echo $research_sdg17['year']; ?></span><br>
                            Total number of citations: <span
                                class="green-text"><?php echo $research_sdg17['citations']; ?></span><br><br>
                        <?php endforeach;
                    } else {
                        echo "<em>No research data found.</em>";
                    }
                    ?>

                </td>
                <td><span class="green-text"><?php echo $total_research_goals_pts; ?></span></td>
            </tr>

            <tr>
                <td>17.2</td>
                <td>Relationships to support the goals</td>
                <td><b>17.2.1 Relationships with regional NGOs and government for SDG policy</b><br><br>
                    Total number of campus direct involvement with regional NGOs and
                    government for SDG policy:___<br><br>
                    Title of the policy:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source: <br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>17.2.2 Cross sectoral dialogue about SDGs</b><br><br>
                    Total number of cross-sectoral SDG dialogue initiated and/or
                    participated:___<br><br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>17.2.3 International collaboration data gathering for SDG </b><br><br>
                    Total number of international collaboration on SDG data gathering:___<br><br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>17.2.4 Collaboration for SDG best practice</b><br><br>
                    Total number of international collaboration for SDG best practice:___<br><br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>17.2.5 Collaboration with NGOs for SDGs </b><br><br>
                    Total number of SDG projects in collaboration with NGOs:___<br><br>
                    Total number of volunteering programmes:___<br>
                    Total number of research programmes:___<br>
                    Total number of developed educational resources:___<br><br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>17.3</td>
                <td>Publication of SDG Reports</td>
                <td><b>17.3.1 Publication of SDG reports - per SDG</b><br><br>
                    Does your campus have separate publications per SDGs?___<br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    If yes, kindly check all the SDGs with separate publications:<br>
                    &emsp;•&emsp;SDG 1<br>
                    &emsp;•&emsp;SDG 2<br>
                    &emsp;•&emsp;SDG 3…<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>17.4</td>
                <td>Education for the SDGs</td>
                <td><b>17.4.1. Education for SDGs commitment to meaningful education</b><br><br>
                    Does your campus have a commitment to meaningful education
                    around the SDGs that is relevant and applicable to all students?___<br>
                    &emsp;•&emsp;Yes<br>
                    &emsp;•&emsp;No<br><br>
                    Total number of PPAs implemented in accordance to the
                    commitment:______<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>17.4.3 Education for SDGs in the wider community</b><br><br>
                    Total number of educational outreach activities for the wider
                    community:____<br><br>
                    Total number of educational outreach activities for campus alumni:___<br>
                    Total number of educational outreach activities for local residents:____<br>
                    Total number of educational outreach activities for displaced people:___<br><br>
                    Title of the PPA:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td>17.5</td>
                <td>Local and international partnerships</td>
                <td><b>17.5.1 Number of local partnerships </b><br><br>
                    Total number of local partnerships: ___<br><br>
                    Title of partnership:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source:<br>

                </td>
                <td>value to be fetch</td>
            </tr>

            <tr>
                <td></td>
                <td></td>
                <td><b>17.5.2 Number of international partnerships</b><br><br>
                    Total number of international partnerships:___<br><br>
                    Title of partnership:<br>
                    Short description:<br>
                    Total cost:<br>
                    Fund source: <br>

                </td>
                <td>value to be fetch</td>
            </tr>

        </tbody>
    </table>
    </div>
  
    
</body>

</html>