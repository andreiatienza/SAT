<?php
session_start();

if (!isset($_SESSION['emp_card'])) {
    header('Location: /unauthorized');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consent Form</title>
    <link rel="shortcut icon" href="../../../assets/images/sdo/sdo-logo-lipa.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;600&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background-color: #f4f6f9;
            line-height: 1.6;
            color: #333;
            padding: 20px;
        }

        .consent {
            background-color: white;
            max-width: 900px;
            margin: 0 auto;
            padding: 40px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-radius: 10px;
        }

        .consent h2 {
            color: #8B0000;
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #8B0000;
            padding-bottom: 10px;
        }

        .consent h4 {
            color: #8B0000;
            margin-top: 25px;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .consent p {
            margin-bottom: 15px;
        }

        .consent a {
            color: #8B0000;
            text-decoration: none;
            font-weight: 500;
        }

        .consent a:hover {
            text-decoration: underline;
        }

        .consent-options {
            margin-top: 20px;
            display: flex;
            justify-content: center;
        }

        .consent-options label {
            display: flex;
            align-items: center;
            font-weight: 500;
        }

        .consent-options input {
            margin-right: 10px;
        }

        .button-container {
            display: flex;
            justify-content: center;
            margin-top: 20px;
        }

        .button-container button {
            background-color: #8B0000;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .button-container button:hover {
            background-color: #6B0000;
        }

        @media (max-width: 768px) {
            .consent {
                padding: 20px;
                margin: 0 10px;
            }
        }
    </style>
</head>

<body>
    <div class="consent">
        <!-- All original content remains unchanged -->
        <h2>CONSENT FORM</h2>
        <h6></h6>
        <p>Batangas State University-The National Engineering University Lipa Campus recognizes the importance of
            safeguarding the privacy of its employees, and understands that the collection of personal data is a delicate
            matter that requires utmost prudence. The university is committed to respecting the privacy rights of its
            employees and to ensuring that their personal data is processed in accordance with applicable laws and
            regulations.<br><br>
            We aim to comply with the Data Privacy Act of 2012 and ensure that all employee data that will be collected
            through this Employee Information Sheet (EIS) will be used for legitimate academic purposes only, and will be
            kept secure and confidential.</p>

        <!-- Rest of the original content continues... -->
        <h4>About the EIS Form</h4>
        <p class="second">
            The EIS is a standard form used by the Office of Guidance and Counseling at BatStateU-The NEU Lipa Campus to
            collect the
            socio-demographic profile of the employees for the purpose of facilitating academic processes such as
            enrollment, grading, scholarship, counseling and other employee affairs-related activities. The collected data will be used by the
            Sustainability Development Office for tracking the sustainability status of the campus.<br><br>

            The EIS is composed of several parts which includes Personal Information, Employement Information, Financial Information, Medical
            Information, Nutritional Information, Accessibility Information, and other information that are relevant to
            the profiling of the employees.<br><br>

            Personal Information <br>
            This section intends to collect the basic information of employees such as full name, address, contact
            details, age, religion, sex, civil status, citizenship, ethnicity, educational background, etc. This also
            includes the immediate family information such as spouse, children, parents and siblings. <br><br>

            Employement Information <br>
            This section intends to collect information about your workload, work experience, and job history to 
            understand your employment background.<br><br>

            Financial Information<br>
            This section intends to collect information from various financial aspects such as family income,
            scholarship grants, employment status as well as living arrangements.<br><br>

            Medical Information<br>
            This section intends to collect the essential data related to employee's health and medical conditions.
            Collecting this data ensures that the university can provide appropriate care and support to employees in
            case of medical emergencies or health-related needs while maintaining their safety and well-being throughout
            their academic journey. Some questions may ask sensitive and confidential information thus, participation is
            optional. But, we highly encourage you to answer the questions as this will provide us with the baseline
            information of how the University will better serve you.<br><br>

            Nutritional Information<br>
            This is composed of questions specifically intended to gather information about the extent to which
            university employees experience hunger in the context of poverty.<br><br>

            Accessibility Information<br>
            This section intends to collect the information regarding internet accessibility and gadget usage of
            employees. This refers to the degree to which employees have the ability to access the internet, which
            includes having access to devices such as smartphones, laptops, or desktop computers, as well as an internet
            connection that allows them to browse websites, use online tools, and communicate with others online<br><br>

            Other Information<br>
            This section intends to collect other relevant information from employees such as availability of land area
            at home for gardening, legal asEIStance needs, employee membership in external and internal
            organizations.<br><br></p>

            <h4>EIS Administration</h4>
        <p class="third">
            The EIS will be administered in two parts; 1.) Personal Information, 2.) Employement, Financial, Medical, Nutritional,
            Accessibility and Other Information. Each part will consume 30 minutes of your time in answering.<br><br>

            It is in the foremost interest of the University to best serve our employees. This Employee Information Sheet
            will provide us with information that we need to better assist you during your stay with us. We understand
            that this step has its own benefits and risks on your part as a data subject. Among the benefits are, better
            understanding of your needs and resources, securing your safety through emergency contact information,
            improving communication between you and the University and ultimately, creating a personalized and effective
            learning experience for you. On the other hand, collection of personal information may give rise to risks,
            such as privacy violations, discriminatory practices, information misuse, and inaccuracies. To ensure that
            the possibility of these risks are slim, below is the elaboration on the extent and purpose of data
            collection, data handling, data access, data sharing, data protection and confidentiality.
        </p><br>

        <h4 class="data"> A. Data Collection</h4>
        <p class="fourth">
            Through this EIS form, your data will be collected upon enrollment and during the course of your stay with
            us. Regular updating of EIS will be done every semester to ensure that we collect the relevant, accurate and
            up-to-date information of employees.
        </p>

        <h4 class="data"> B. Data Access</h4>
        <p class="fifth">
            Your personal information will be accessed and used by BatStateU-The NEU Lipa Campus, specifically the
            Office of
            Guidance and Counseling, Office of employee Affairs Services and the Health Services who have legitimate
            interest in it for the purpose of carrying out their mandated duty.<br><br>

            We take your privacy seriously and only use and disclose your information in accordance with applicable laws
            and regulations. As an educational institution, we may utilize your information for legitimate purposes,
            such as academic, administrative, historical, and statistical pursuits, that support our mission of
            providing high-quality education and services to our employees.<br><br>

            Among the legitimate purposes may include, but are not limited to- providing services such as health,
            counseling, information technology, library, sports/recreation, transportation, safety and security, etc.;
            compiling and generating reports for statistical and research purposes; managing and controlling access to
            campus facilities and equipment; investigating incidents that relate to employee behavior and implementing
            disciplinary measures; soliciting your participation in research and non-commercial surveys; and
            establishing and maintaining employee information systems.
        </p>

        <h4 class="data"> C. Data Protection </h4>
        <p class="sixth">
            BatStateU-The NEU shall institute adequate and suitable security protocols, encompassing organizational,
            physical, and technical measures, to safeguard any personal data provided by the employees.<br><br>

            The security measures should be designed to preserve the availability, integrity, and confidentiality of
            personal data, with the objective of safeguarding it from unintentional or illegal destruction, alteration,
            and disclosure, as well as any other illegitimate or unauthorized processing.<br><br>

            We solely allow authorized personnel who have committed to strict confidentiality to access and handle your
            data. We prohibit access to information by individuals who do not have a legitimate reason or authorization
            to obtain it.<br><br>

            In the event of any data security incident or breach, BatStateU-The NEU Lipa Campus will document and report
            it as
            required by law. BatStateU-The NEU will take all appropriate and reasonable actions to manage the incident
            or breach and minimize any negative consequences. You will be appropriately informed if the incident affects
            your personal information.
        </p>


        <h4 class="data"> D. Data Confidentiality </h4>
        <p class="seventh">
            Strict confidentiality rules will be followed by the University personnel in handling your personal data. To
            protect the privacy and security of your data, University personnel are obliged to sign non-disclosure
            agreements and have received training on the university's privacy and security policies.n.
        </p>

        <h4 class="data"> E. Data Privacy Rights </h4>
        <p class="eight">
            As provided by the Data Privacy Act of 2012, you may object to the processing of your personal data, request
            to access your personal information, and/or have it corrected, erased, or blocked on reasonable grounds. For
            more details of your rights as data subject, you may visit this link:
            <a href="https://www.privacy.gov.ph/know-your-rights/">https://www.privacy.gov.ph/know-your-rights/</a>.
        </p>

        <h4 class="data"> F. Consent </h4>
        <p class="nine">
            I have read this form, understood its contents and consent to the processing of my personal data. I
            understand that my consent does not preclude the existence of other criteria for lawful processing of
            personal data, and does not waive any of my rights under the Data Privacy Act of 2012 and other applicable
            laws.<br><br>
            By clicking I Agree, I certify that all information I will provide in the Employee Information Sheet is true,
            correct and complete to the best of my ability and knowledge.
        </p><br>
        <h6></h6>
        
        <!-- Consent checkboxes and submit button -->
        <form action="/employee/eis-process/" method="POST">
            <div class="consent-options">
                <label>
                    <input type="radio" name="consent" value="Agreed" required> I Agree
                </label>
            </div>
            <div class="button-container">
                <button type="submit">Submit</button>
            </div>
        </form>
    </div>
</body>
</html>