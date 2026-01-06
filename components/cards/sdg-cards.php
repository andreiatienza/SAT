<?php
session_start();
$campus = isset($_SESSION['campus']) ? $_SESSION['campus'] : '';

$campusLogos = [
    'ALANGILAN' => '../../assets/images/campuses/alangilan-logo.png',
    'ARASOF-NASUGBU' => '../../assets/images/campuses/arasof-nasugbu-logo.png',
    'BALAYAN' => '../../assets/images/campuses/batstateu-logo.png',
    'JPLPC-MALVAR' => '../../assets/images/campuses/jplpc-malvar-logo.png',
    'LEMERY' => '../../assets/images/campuses/batstateu-logo.png',
    'LIPA' => '../../assets/images/campuses/lipa-logo.png',
    'LOBO' => '../../assets/images/campuses/batstateu-logo.png',
    'MABINI' => '../../assets/images/campuses/batstateu-logo.png',
    'PABLO BORBON' => '../../assets/images/campuses/pablo-borbon-logo.png',
    'ROSARIO' => '../../assets/images/campuses/batstateu-logo.png',
    'SAN JUAN' => '../../assets/images/campuses/batstateu-logo.png'
];

$defaultLogo = '../../assets/images/sdo/sdo-logo.png';
$campusLogoSrc = isset($campusLogos[$campus]) ? $campusLogos[$campus] : $defaultLogo;
?>

<div class="container-fluid">
    <div class="row flex-nowrap">
        <!-- SDG Cards -->
        <div class="col py-3 ml-0">
            <header class="text-center my-4">
                <img src="../../assets/images/campuses/batstateu-logo.png" alt="BSU Lipa" class="img-fluid logo">
                <img src="../../assets/images/sat/sat-logo.png" alt="Sat Logo" class="img-fluid logo">
                <?php if ($campus !== 'LEMERY' && $campus !== 'ROSARIO'): ?>
                    <img src="<?= htmlspecialchars($campusLogoSrc) ?>" alt="Campus Logo" class="img-fluid logo">
                <?php endif; ?>
            </header>
            <div class="info">
                <p><i class="fa-solid fa-circle-info"></i> Select an office by clicking on an SDG image.</p>
            </div>

            <?php include '../../includes/sdg_includes.php'; ?>

            <div class="container">
                <div class="row g-3 justify-content-center">
                    <!-- SDG Cards 1-17 -->
                    <?php for ($i = 1; $i <= 17; $i++): ?>
                        <div class="col-4 col-md-3 col-lg-2 hover-image">
                            <div class="image-container" data-bs-toggle="modal" data-bs-target="#sdgModal<?= $i ?>">
                                <div class="image-placeholder">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Loading...</span>
                                    </div>
                                </div>
                                <img src="../../assets/images/sdg-icons/g<?= $i ?>.png"
                                     alt="SDG <?= $i ?>" 
                                     class="img-fluid"
                                     loading="lazy"
                                     onload="hidePlaceholder(this)">
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .image-container {
        position: relative;
        min-height: 100px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: transform 0.3s ease;
    }

    .image-placeholder {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0, 0, 0, 0.05);
        border-radius: 8px;
    }

    .image-container img {
        transition: opacity 0.3s ease;
        opacity: 0;
    }

    .image-container img.loaded {
        opacity: 1;
    }

    .hover-image:hover .image-container {
        transform: scale(1.1);
    }
</style>

<script>
    function hidePlaceholder(img) {
        const container = img.parentElement;
        const placeholder = container.querySelector('.image-placeholder');
        
        if (placeholder) {
            img.classList.add('loaded');
            placeholder.style.display = 'none';
        }
    }

    // Preload images
    document.addEventListener('DOMContentLoaded', function() {
        const images = document.querySelectorAll('.image-container img[loading="lazy"]');
        images.forEach(img => {
            const preloadImg = new Image();
            preloadImg.src = img.src;
        });
    });
</script>