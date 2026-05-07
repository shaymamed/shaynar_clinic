<?php
// page d'accueil - visible par tout le monde
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';

// si déjà connecté -> redirect vers son dashboard
if (is_logged_in()) {
    $role = current_role();
    header('Location: ' . BASE_URL . '/pages/' . $role . '/dashboard.php');
    exit();
}

// get les stats réelles depuis la base de données
$totalDoctors      = $mysqli->query('SELECT COUNT(*) FROM medecin')->fetch_row()[0];
$totalPatients     = $mysqli->query('SELECT COUNT(*) FROM patient')->fetch_row()[0];
$totalSpecialties  = $mysqli->query('SELECT COUNT(DISTINCT specialty) FROM medecin')->fetch_row()[0];
$totalAppointments = $mysqli->query('SELECT COUNT(*) FROM rendez_vous')->fetch_row()[0];

// get les médecins pour la section "notre équipe"
$result  = $mysqli->query('SELECT first_name, last_name, specialty, phone FROM medecin ORDER BY id LIMIT 4');
$doctors = $result->fetch_all(MYSQLI_ASSOC);

// photos des médecins - associées manuellement par ordre d'insertion
$doctorPhotos = [
    'dr-belkadi.webp',
    'dr-sara.jpg',
    'dr-merabti.jpg',
    'dr-hadj.jpg',
];

// get quelques patients pour les témoignages
$resultPatients  = $mysqli->query('SELECT first_name, last_name FROM patient LIMIT 3');
$testimonialUsers = $resultPatients->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Shaynar Clinic — Cabinet Médical en Ligne, Chlef</title>
    <meta name="description" content="Shaynar Clinic — Cabinet médical moderne à Chlef, Algérie. Prenez rendez-vous en ligne avec nos médecins spécialistes. Simple, rapide et gratuit."/>
    <meta name="keywords" content="cabinet médical Chlef, clinique Chlef Algérie, médecin Chlef, rendez-vous médical en ligne, consultation médicale, shaynar clinic, cardiologue Chlef, neurologue Chlef, pédiatre Chlef, médecine générale Chlef, dossier médical en ligne, prescription médicale, santé Algérie, healthcare Algeria, doctor appointment online, medical clinic Algeria"/>
    <meta name="author" content="Shaynar Clinic"/>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>

<!-- header / navigation -->
<header class="site-header">
    <div class="header-inner">
        <div class="brand">
            <div class="brand-icon"><i class="fas fa-heart-pulse"></i></div>
            <span>Shaynar<strong>Clinic</strong></span>
        </div>
        <nav class="site-nav">
            <a href="#services">Services</a>
            <a href="#doctors">Médecins</a>
            <a href="#contact">Contact</a>
        </nav>
        <div class="header-cta">
            <button class="btn-outline" onclick="location.href='<?= BASE_URL ?>/pages/auth/login.php'">Connexion</button>
            <button class="btn-primary" onclick="location.href='<?= BASE_URL ?>/pages/auth/register.php'">Prendre RDV</button>
        </div>
    </div>
</header>

<!-- section hero -->
<section class="hero">
    <div class="hero-inner">
        <div class="hero-content">
            <div class="hero-tag">
                <span></span>
                Cabinet Médical &mdash; Chlef, Algérie
            </div>
            <h1>Votre Santé,<br>Notre <span>Priorité</span></h1>
            <p class="hero-sub">Prenez rendez-vous en ligne avec nos médecins spécialistes à Chlef. Simple, rapide et gratuit.</p>
            <div class="hero-actions">
                <button class="btn-hero-p" onclick="location.href='<?= BASE_URL ?>/pages/auth/register.php'">
                    <i class="fas fa-calendar-check"></i> Prendre un Rendez-vous
                </button>
                <button class="btn-hero-g" onclick="document.getElementById('services').scrollIntoView({behavior:'smooth'})">
                    <i class="fas fa-play" style="font-size:10px"></i> Voir nos Services
                </button>
            </div>
            <!-- stats tirées de la base de données -->
            <div class="hero-stats">
                <div class="hero-stat"><strong><?= $totalDoctors ?></strong><span>Médecins</span></div>
                <div class="stat-divider"></div>
                <div class="hero-stat"><strong><?= $totalPatients ?></strong><span>Patients</span></div>
                <div class="stat-divider"></div>
                <div class="hero-stat"><strong><?= $totalSpecialties ?></strong><span>Spécialités</span></div>
            </div>
        </div>
        <div class="hero-image-wrap">
            <img src="<?= BASE_URL ?>/assets/images/hero-banner.webp" alt="Shaynar Clinic"/>
        </div>
    </div>
</section>

<!-- bande de statistiques -->
<div class="stats-strip">
    <div class="stats-strip-inner">
        <div class="strip-stat"><h3><?= $totalDoctors ?></h3><p>Médecins Actifs</p></div>
        <div class="strip-stat"><h3><?= $totalPatients ?></h3><p>Patients Inscrits</p></div>
        <div class="strip-stat"><h3><?= $totalSpecialties ?></h3><p>Spécialités</p></div>
        <div class="strip-stat"><h3><?= $totalAppointments ?></h3><p>Rendez-vous</p></div>
    </div>
</div>

<!-- nos services -->
<section class="section" id="services">
    <div class="section-inner">
        <div class="section-head reveal">
            <div class="section-label">Nos Spécialités</div>
            <h2>Soins pour <span>Tous</span></h2>
            <p>Nos médecins couvrent plusieurs spécialités pour prendre en charge toute la famille.</p>
        </div>
        <div class="services-grid">
            <div class="service-card reveal">
                <img class="service-img" src="<?= BASE_URL ?>/assets/images/svc-cardiology.jpg" alt="Cardiologie"/>
                <div class="service-body">
                    <h3>Cardiologie</h3>
                    <p>Bilan cardiaque et suivi des maladies cardiovasculaires.</p>
                </div>
            </div>
            <div class="service-card reveal" style="transition-delay:.08s">
                <img class="service-img" src="<?= BASE_URL ?>/assets/images/svc-neurology.jpg" alt="Neurologie"/>
                <div class="service-body">
                    <h3>Neurologie</h3>
                    <p>Diagnostic et traitement des maladies du système nerveux.</p>
                </div>
            </div>
            <div class="service-card reveal" style="transition-delay:.16s">
                <img class="service-img" src="<?= BASE_URL ?>/assets/images/svc-pediatrics.jpg" alt="Pédiatrie"/>
                <div class="service-body">
                    <h3>Pédiatrie</h3>
                    <p>Soins médicaux pour les nourrissons, enfants et adolescents.</p>
                </div>
            </div>
            <div class="service-card reveal" style="transition-delay:.24s">
                <img class="service-img" src="<?= BASE_URL ?>/assets/images/svc-general.jpg" alt="Médecine Générale"/>
                <div class="service-body">
                    <h3>Médecine Générale</h3>
                    <p>Consultations de routine et suivi médical pour tous les âges.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- notre équipe - tirée de la base de données -->
<section class="section" id="doctors">
    <div class="section-inner">
        <div class="section-head reveal">
            <div class="section-label">Notre Équipe</div>
            <h2>Nos <span>Médecins</span></h2>
            <p>Une équipe de médecins qualifiés et dévoués à votre santé.</p>
        </div>
        <div class="doctors-grid">
            <?php foreach ($doctors as $index => $doctor): ?>
            <div class="doctor-card reveal" style="transition-delay:<?= $index * 0.1 ?>s">
                <div class="doctor-avatar">
                    <img src="<?= BASE_URL ?>/assets/images/<?= $doctorPhotos[$index] ?? 'dr-belkadi.webp' ?>"
                         alt="Dr. <?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?>"/>
                </div>
                <div class="doctor-name">Dr. <?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']) ?></div>
                <div class="doctor-spec"><?= htmlspecialchars($doctor['specialty']) ?></div>
                <div class="doctor-info"><i class="fas fa-phone"></i> <?= htmlspecialchars($doctor['phone'] ?: '—') ?></div>
                <button class="doctor-btn" onclick="location.href='<?= BASE_URL ?>/pages/auth/login.php'">Prendre RDV</button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- témoignages - noms tirés de la base de données -->
<section class="section-alt">
    <div class="section-inner">
        <div class="section-head reveal">
            <div class="section-label">Avis Patients</div>
            <h2>Ce que disent nos <span>Patients</span></h2>
        </div>
        <div class="testi-grid">

            <?php if (!empty($testimonialUsers[0])): ?>
            <div class="testi-card reveal">
                <div class="testi-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                <p class="testi-text">"Les médecins sont très attentifs. La prise de rendez-vous en ligne est vraiment pratique et rapide."</p>
                <div class="testi-user">
                    <div class="testi-av"><?= strtoupper(mb_substr($testimonialUsers[0]['first_name'], 0, 1)) ?></div>
                    <div>
                        <div class="testi-name"><?= htmlspecialchars($testimonialUsers[0]['first_name'] . ' ' . mb_substr($testimonialUsers[0]['last_name'], 0, 1)) ?>.</div>
                        <div class="testi-role">Patient &mdash; Chlef</div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($testimonialUsers[1])): ?>
            <div class="testi-card reveal" style="transition-delay:.1s">
                <div class="testi-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                <p class="testi-text">"Cabinet moderne et personnel accueillant. Le pédiatre a bien expliqué le traitement de mon fils."</p>
                <div class="testi-user">
                    <div class="testi-av"><?= strtoupper(mb_substr($testimonialUsers[1]['first_name'], 0, 1)) ?></div>
                    <div>
                        <div class="testi-name"><?= htmlspecialchars($testimonialUsers[1]['first_name'] . ' ' . mb_substr($testimonialUsers[1]['last_name'], 0, 1)) ?>.</div>
                        <div class="testi-role">Patient &mdash; Chlef</div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($testimonialUsers[2])): ?>
            <div class="testi-card reveal" style="transition-delay:.2s">
                <div class="testi-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                <p class="testi-text">"Très bonne expérience, pas d'attente et le suivi médical est bien organisé. Je recommande."</p>
                <div class="testi-user">
                    <div class="testi-av"><?= strtoupper(mb_substr($testimonialUsers[2]['first_name'], 0, 1)) ?></div>
                    <div>
                        <div class="testi-name"><?= htmlspecialchars($testimonialUsers[2]['first_name'] . ' ' . mb_substr($testimonialUsers[2]['last_name'], 0, 1)) ?>.</div>
                        <div class="testi-role">Patient &mdash; Chlef</div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<!-- section inscription -->
<section class="cta-section" id="contact">
    <div class="cta-inner reveal">
        <h2>Prenez soin de votre santé dès aujourd'hui</h2>
        <p>Créez votre compte gratuitement et accédez à nos services médicaux en ligne.</p>
        <button class="btn-cta" onclick="location.href='<?= BASE_URL ?>/pages/auth/register.php'">
            <i class="fas fa-user-plus"></i> Créer un Compte — Gratuit
        </button>
    </div>
</section>

<!-- footer -->
<footer>
    <div class="footer-inner">
        <div class="footer-grid">
            <div>
                <div class="footer-brand">
                    <div class="footer-brand-icon"><i class="fas fa-heart-pulse"></i></div>
                    ShaynarClinic
                </div>
                <p class="footer-desc">Cabinet médical en ligne pour la communauté de Chlef. Connecter patients et médecins grâce au numérique.</p>
            </div>
            <div class="footer-col">
                <h5>Navigation</h5>
                <a href="<?= BASE_URL ?>/pages/auth/login.php">Espace Patient</a>
                <a href="<?= BASE_URL ?>/pages/auth/login.php">Espace Médecin</a>
                <a href="<?= BASE_URL ?>/pages/auth/register.php">Inscription</a>
            </div>
            <div class="footer-col">
                <h5>Contact</h5>
                <a href="#">Chlef, Algérie</a>
                <a href="#">+213 27 000 000</a>
                <a href="#">contact@shaynarclinic.dz</a>
                <a href="#">Sam&ndash;Jeu: 8h&ndash;18h</a>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; 2026 Shaynar Clinic. Tous droits réservés.</span>
            <span>Chlef, Algérie</span>
        </div>
    </div>
</footer>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
