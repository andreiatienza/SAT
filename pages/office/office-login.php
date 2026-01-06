<?php
session_start();

// Check if there's an error message in the session
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']); // Clear the message after displaying it
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Office Login</title>
    <link rel="shortcut icon" href="../../assets/images/sat/sat-logo.png" type="image/x-icon">
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    <link rel="stylesheet" href="../../styles/login.css">
    <style>
        /* Add custom styles for the logo interaction */
        .logo-container {
            transition: transform 0.3s ease;
            cursor: pointer;
            display: inline-block;
            text-align: center;
        }
        
        .logo-container:hover {
            transform: scale(1.1);
        }

        .logo-container img {
            max-width: 100%;
            height: auto;
            transition: all 0.5s ease;
        }
        
        .campus-name {
            margin-top: 10px;
            font-weight: bold;
            color: #003366;
            transition: all 0.3s ease;
            opacity: 0;
            transform: translateY(-10px);
        }
        
        .campus-name.visible {
            opacity: 1;
            transform: translateY(0);
        }
        
        .pulse {
            animation: pulse-animation 1s ease-in-out;
        }
        
        @keyframes pulse-animation {
            0% { transform: scale(1); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        
        .rotate {
            animation: rotate-animation 1s ease-in-out;
        }
        
        @keyframes rotate-animation {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .logo-transition {
            animation: logo-fade 0.5s ease-in-out;
        }

        @keyframes logo-fade {
            0% { opacity: 0.5; transform: scale(0.9); }
            100% { opacity: 1; transform: scale(1); }
        }

        /* SDO modal styling */
        #sdoContactModal .modal-dialog {
            max-width: 550px;
        }

        #sdoContactModal .modal-content {
            border-radius: 12px;
            border: 1px solid #e0e0d8;
            background-color: #f7f7f2; /* soft off-white */
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.18);
        }

        #sdoContactModal .modal-header {
            border-bottom: 1px solid #e0e0d8;
        }

        #sdoContactModal .modal-title {
            font-weight: 600;
        }

        #sdoContactModal .modal-body {
            padding-top: 1.25rem;
            padding-bottom: 1.5rem;
        }

        #sdoContactModal .modal-body p {
            margin-bottom: 1rem;
        }

        #sdoContactModal .modal-body ul {
            margin: 0;
        }

        #sdoContactModal .modal-body ul li {
            font-size: 1.05rem;
            margin-bottom: 0.15rem;
        }

        #sdoContactModal .modal-body a {
            color:rgb(0, 123, 255); /* green accent */
        }

        #sdoContactModal .modal-body a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="logo-container" id="logoContainer">
            <img src="../../assets/images/sat/sat-logo1.png" alt="Campus Logo" id="logoImage">
            <div class="campus-name" id="campusName"></div>
        </div>
        <div class="login-form">
            <h2>Office Login</h2>

            <!-- Display general error message at the top -->
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger text-center" role="alert">
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" action="../../process/login/office-login-process.php" method="post">
                <div class="form-group">
                    <label for="campus">Campus</label>
                    <select class="form-control campus" id="campus" name="campus" required>
                        <option value="" disabled selected hidden>Select your campus</option>
                        <option value="ABOITIZ-LIMA">ABOITIZ-LIMA</option>
                        <option value="ALANGILAN">ALANGILAN</option>
                        <option value="ARASOF-NASUGBU">ARASOF-NASUGBU</option>
                        <option value="BALAYAN">BALAYAN</option>
                        <option value="JPLPC-MALVAR">JPLPC-MALVAR</option>
                        <option value="LEMERY">LEMERY</option>
                        <option value="LIPA">LIPA</option>
                        <option value="LOBO">LOBO</option>
                        <option value="MABINI">MABINI</option>
                        <option value="PABLO BORBON">PABLO BORBON</option>
                        <option value="ROSARIO">ROSARIO</option>
                        <option value="SAN JUAN">SAN JUAN</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="sr-code">Username</label>
                    <input type="text" class="form-control" id="sr-code" name="sr_code" placeholder="Username" required>
                </div>

                <div class="form-group password-container">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Password"
                        required>
                    <span class="material-symbols-outlined toggle-password" onclick="togglePasswordVisibility()">
                        visibility_off
                    </span>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Login</button>
                <div class="links">
                    <a href="#" data-toggle="modal" data-target="#sdoContactModal">Forgot Password? Contact SDO</a>
                </div>
            </form>
        </div>
    </div>

    <!-- SDO Contact Modal -->
    <div class="modal fade" id="sdoContactModal" tabindex="-1" role="dialog" aria-labelledby="sdoContactModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="sdoContactModalLabel">SDO Contact Emails</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Please contact your campus SDO to request a password reset:</p>
                    <ul class="list-unstyled mb-0 small">
                        <li><strong>ALANGILAN</strong>: <a href="mailto:sdo.alangilan@g.batstate-u.edu.ph">sdo.alangilan@g.batstate-u.edu.ph</a></li>
                        <li><strong>ARASOF-NASUGBU</strong>: <a href="mailto:sdo.nasugbu@g.batstate-u.edu.ph">sdo.nasugbu@g.batstate-u.edu.ph</a></li>
                        <li><strong>BALAYAN</strong>: <a href="mailto:sdo.balayan@g.batstate-u.edu.ph">sdo.balayan@g.batstate-u.edu.ph</a></li>
                        <li><strong>JPLPC-MALVAR</strong>: <a href="mailto:sdo.malvar@g.batstate-u.edu.ph">sdo.malvar@g.batstate-u.edu.ph</a></li>
                        <li><strong>LEMERY</strong>: <a href="mailto:sdo.lemery@g.batstate-u.edu.ph">sdo.lemery@g.batstate-u.edu.ph</a></li>
                        <li><strong>LIPA</strong>: <a href="mailto:sdo.lipa@g.batstate-u.edu.ph">sdo.lipa@g.batstate-u.edu.ph</a></li>
                        <li><strong>LOBO</strong>: <a href="mailto:sdo.lobo@g.batstate-u.edu.ph">sdo.lobo@g.batstate-u.edu.ph</a></li>
                        <li><strong>MABINI</strong>: <a href="mailto:sdo.mabinig@g.batstate-u.edu.ph">sdo.mabinig@g.batstate-u.edu.ph</a></li>
                        <li><strong>PABLO BORBON</strong>: <a href="mailto:sdo.pb@g.batstate-u.edu.ph">sdo.pb@g.batstate-u.edu.ph</a></li>
                        <li><strong>ROSARIO</strong>: <a href="mailto:sdo.rosario@g.batstate-u.edu.ph">sdo.rosario@g.batstate-u.edu.ph</a></li>
                        <li><strong>SAN JUAN</strong>: <a href="mailto:sdo.sanjuan@g.batstate-u.edu.ph">sdo.sanjuan@g.batstate-u.edu.ph</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS and dependencies -->
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <!-- Custom JS -->
    <script src="../../javascript/togglePassVisibility.js"></script>
    
    <!-- Logo Interactivity Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const logoContainer = document.getElementById('logoContainer');
            const logoImage = document.getElementById('logoImage');
            const campusDropdown = document.getElementById('campus');
            const campusName = document.getElementById('campusName');
            let clickCount = 0;
            
            // Campus logo paths - in a real implementation, you would have actual paths to each campus logo
            const campusLogos = {
                'ALANGILAN': '../../assets/images/campuses/alangilan-logo.png',
                'ARASOF-NASUGBU': '../../assets/images/campuses/arasof-nasugbu-logo.png',
                'BALAYAN': '../../assets/images/campuses/batstateu-logo.png',
                'JPLPC-MALVAR': '../../assets/images/campuses/jplpc-malvar-logo.png',
                'LEMERY': '../../assets/images/campuses/batstateu-logo.png',
                'LIPA': '../../assets/images/campuses/lipa-logo.png',
                'MABINI': '../../assets/images/campuses/batstateu-logo.png',
                'PABLO BORBON': '../../assets/images/campuses/pablo-borbon-logo.png',
                'ROSARIO': '../../assets/images/campuses/batstateu-logo.png',
                'SAN JUAN': '../../assets/images/campuses/batstateu-logo.png'
            };
            
            // Default logo
            const defaultLogo = '../../assets/images/sat/sat-logo1.png';
            
            // Function to change logo based on campus selection
            function updateLogo(campus) {
                // Remove animation classes first
                logoImage.classList.remove('logo-transition');
                
                // Trigger reflow to restart animation
                void logoImage.offsetWidth;
                
                // Add animation class
                logoImage.classList.add('logo-transition');
                
                // Change logo image and campus name
                if (campus && campusLogos[campus]) {
                    logoImage.src = campusLogos[campus];
                    campusName.textContent = campus;
                    campusName.classList.add('visible');
                } else {
                    logoImage.src = defaultLogo;
                    campusName.textContent = '';
                    campusName.classList.remove('visible');
                }
            }
            
            // Add event listener to campus dropdown
            campusDropdown.addEventListener('change', function() {
                updateLogo(this.value);
            });
            
            // Add click interaction to logo
            logoContainer.addEventListener('click', function() {
                clickCount++;
                
                // Reset animation classes
                logoImage.classList.remove('pulse', 'rotate');
                
                // Trigger reflow to restart animation
                void logoImage.offsetWidth;
                
                // Apply different animations based on click count
                if (clickCount % 3 === 1) {
                    logoImage.classList.add('pulse');
                } else if (clickCount % 3 === 2) {
                    logoImage.classList.add('rotate');
                } else {
                    // Combined effect
                    setTimeout(() => {
                        logoImage.classList.add('pulse');
                        setTimeout(() => {
                            logoImage.classList.remove('pulse');
                            logoImage.classList.add('rotate');
                        }, 1000);
                    }, 100);
                }
            });
            
            // Easter egg: Konami code detection
            let konamiCode = ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a', 'Enter'];
            let konamiPosition = 0;
            
            document.addEventListener('keydown', function(e) {
                // Check if the key pressed matches the next key in the Konami Code
                if (e.key === konamiCode[konamiPosition]) {
                    konamiPosition++;
                    
                    // If the entire sequence is matched
                    if (konamiPosition === konamiCode.length) {
                        // Activate special animation
                        logoImage.style.transition = 'all 0.5s ease';
                        logoImage.style.filter = 'hue-rotate(360deg) brightness(1.5)';
                        
                        // Rainbow effect
                        let degrees = 0;
                        const rainbowInterval = setInterval(() => {
                            logoImage.style.filter = `hue-rotate(${degrees}deg) brightness(1.5)`;
                            degrees = (degrees + 10) % 360;
                        }, 100);
                        
                        // Stop the effect after 5 seconds
                        setTimeout(() => {
                            clearInterval(rainbowInterval);
                            logoImage.style.filter = '';
                            konamiPosition = 0; // Reset for next attempt
                        }, 5000);
                    }
                } else {
                    konamiPosition = 0; // Reset position if wrong key
                }
            });

            // Handle case where user might have selected a campus before script loaded
            if (campusDropdown.value) {
                updateLogo(campusDropdown.value);
            }
        });
    </script>
</body>

</html>