<?php
$body_class = 'page-divyangjan-ability-centre';
$page_meta_title = 'Divyangjan Ability Centre - MGU Library';
include 'header.php';
?>

<style>
.ability-page { padding: 64px 0 76px; background: #f7f8fa; }
.ability-intro { max-width: 860px; margin: 0 auto 34px; text-align: center; }
.ability-kicker { display: inline-flex; align-items: center; gap: 7px; margin-bottom: 12px; color: #896000; font-size: 12px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
.ability-intro h2 { margin: 0 0 13px; color: #202a3a; font-size: clamp(28px, 4vw, 40px); font-weight: 750; line-height: 1.2; }
.ability-intro p { margin: 0; color: #5e6a7a; font-size: 16px; line-height: 1.75; }
.ability-gallery { display: grid; grid-template-columns: 1.12fr .88fr; height: 430px; overflow: hidden; border-radius: 18px; background: #e8edf2; box-shadow: 0 12px 30px rgba(31, 41, 55, .08); }
.ability-gallery figure { margin: 0; overflow: hidden; }
.ability-gallery img { display: block; width: 100%; height: 100%; object-fit: cover; }
.ability-gallery figure:first-child img { object-position: 53% center; }
.ability-gallery figure:last-child img { object-position: 52% center; }
.ability-services { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; margin-top: 30px; }
.ability-service { height: 100%; padding: 25px; border: 1px solid #e3e8ee; border-radius: 16px; background: #fff; box-shadow: 0 8px 22px rgba(31, 41, 55, .05); }
.ability-service-icon { display: inline-flex; width: 42px; height: 42px; align-items: center; justify-content: center; margin-bottom: 15px; border-radius: 12px; color: #8a6200; background: #fff1ca; }
.ability-service h3 { margin: 0 0 10px; color: #28364b; font-size: 19px; font-weight: 750; line-height: 1.35; }
.ability-service p, .ability-service li { color: #667282; font-size: 14px; line-height: 1.65; }
.ability-service p { margin: 0; }
.ability-service ul { margin: 13px 0 0; padding-left: 19px; }
.ability-service li + li { margin-top: 8px; }
.ability-audiobook-note { margin-top: 15px !important; padding: 12px 14px; border-left: 3px solid #d69b08; color: #5c6877 !important; background: #fff8e6; }
.ability-back { display: inline-flex; align-items: center; gap: 6px; margin-top: 30px; color: #8a6200; font-size: 14px; font-weight: 700; }
.ability-back:hover, .ability-back:focus { color: #5e4300; text-decoration: underline; }
@media (max-width: 991px) { .ability-services { grid-template-columns: 1fr; } .ability-service { height: auto; } }
@media (max-width: 767px) { .ability-page { padding: 42px 0 52px; } .ability-gallery { height: 285px; } .ability-gallery img { min-height: 285px; } .ability-service { padding: 22px; } }
</style>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Divyangjan Ability Centre</h1>
                <p class="text-white link-nav"><a href="index.php">Home</a> <span class="lnr lnr-arrow-right"></span> <a href="services.php">Services</a> <span class="lnr lnr-arrow-right"></span> <a href="divyangjan-ability-centre.php">Divyangjan Ability Centre</a></p>
            </div>
        </div>
    </div>
</section>

<main class="ability-page">
    <div class="container">
        <header class="ability-intro">
            <span class="ability-kicker"><span class="material-icons-outlined" aria-hidden="true">accessible</span> Inclusive learning</span>
            <h2>Divyangjan Ability Centre</h2>
            <p>For maintaining an inclusive, digitally accessible educational environment, the University Library has actively enhanced an electronic lab with state-of-the-art facilities. Advanced hardware and software support visually challenged students, faculty and research scholars, creating an environment for learning and assistive technology research that caters to their information requirements.</p>
        </header>

        <section class="ability-gallery" aria-label="Divyangjan Ability Centre facilities">
            <figure><img src="uploads/divyangjan-ability-centre/kibo-xs-workstation.jpeg" alt="A user using the Kibo XS assistive reading workstation at the University Library"></figure>
            <figure><img src="uploads/divyangjan-ability-centre/accessible-learning-workstation.jpeg" alt="A user accessing assistive technology with headphones at the University Library"></figure>
        </section>

        <section class="ability-services" aria-label="Services available in the Divyangjan Ability Centre">
            <article class="ability-service">
                <span class="ability-service-icon material-icons-outlined" aria-hidden="true">document_scanner</span>
                <h3>Kibo XS Screen Reader</h3>
                <p>To eliminate delays traditionally involved in translating materials into Braille or recording audio manually, the University Library has deployed Kibo (Knowledge In a Box), an AI-powered application and hardware suite for instantly processing reading and learning materials.</p>
                <ul>
                    <li><strong>Real-time document transformation:</strong> Visually impaired users can listen to, translate, digitise and convert printed, handwritten or digital content into audio format.</li>
                    <li><strong>Format flexibility:</strong> The system scans physical documents or inaccessible image-based PDFs and exports them in editable formats such as DOCX and TXT, or as text-to-speech audio.</li>
                </ul>
            </article>
            <article class="ability-service">
                <span class="ability-service-icon material-icons-outlined" aria-hidden="true">record_voice_over</span>
                <h3>JAWS (Job Access With Speech) Screen Reader</h3>
                <p>JAWS is a powerful software program that reads aloud everything on a computer screen, providing seamless digital accessibility. It is fully compatible with Microsoft Office, Adobe Reader and Google Docs, and includes built-in Optical Character Recognition (OCR) to read text from images.</p>
            </article>
            <article class="ability-service">
                <span class="ability-service-icon material-icons-outlined" aria-hidden="true">headphones</span>
                <h3>Audiobooks &amp; Digital Library Resources</h3>
                <p>The central library has systematically upgraded its repositories to support auditory learning.</p>
                <p class="ability-audiobook-note"><strong>About 350 digital audio titles</strong> are available for use in the library.</p>
            </article>
        </section>

        <a class="ability-back" href="services.php"><span class="material-icons-outlined" aria-hidden="true">arrow_back</span> Back to all services</a>
    </div>
</main>

<?php include 'footer.php'; ?>
