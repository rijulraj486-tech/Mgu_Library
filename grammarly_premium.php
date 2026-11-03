<?php
// grammarly_premium.php
include 'header.php';
$page_data = get_page_content('grammarly');
?>

<style>
/* Modern Grammarly Premium Styles */
.grammarly-section {
    padding: 80px 0;
    background: #f8fafc;
}
.section-heading-modern {
    text-align: center;
    margin-bottom: 50px;
}
.section-heading-modern h2 {
    font-size: 36px;
    font-weight: 700;
    color: #1d2433;
    margin-bottom: 15px;
}
.section-heading-modern p {
    font-size: 18px;
    color: #667085;
    max-width: 700px;
    margin: 0 auto;
}
.modern-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 10px 20px;
    border-radius: 50px;
    background: #fff7e6;
    color: #b87300;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 15px;
}
.modern-card-g {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    padding: 40px;
    border: 1px solid #f1f5f9;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}
.modern-card-g:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.08);
}
.btn-modern-primary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 15px 30px;
    border-radius: 50px;
    background: #b87300;
    color: #ffffff !important;
    font-size: 18px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.3s;
    box-shadow: 0 10px 20px rgba(184, 115, 0, 0.2);
}
.btn-modern-primary:hover {
    background: #8c5600;
    color: #ffffff !important;
    transform: translateY(-3px);
    box-shadow: 0 15px 25px rgba(184, 115, 0, 0.3);
    text-decoration: none;
}
.feature-list-g {
    list-style: none;
    padding: 0;
    margin: 0;
}
.feature-list-g li {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 20px;
    font-size: 16px;
    color: #475569;
    line-height: 1.6;
}
.feature-list-g li i {
    color: #b87300;
    background: #fff7e6;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 2px;
}
.step-card {
    text-align: center;
}
.step-icon {
    width: 70px;
    height: 70px;
    background: #fff7e6;
    color: #b87300;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    margin: 0 auto 20px;
    box-shadow: 0 10px 20px rgba(184, 115, 0, 0.1);
}
.step-card h4 {
    font-size: 20px;
    font-weight: 700;
    color: #1d2433;
    margin-bottom: 15px;
}
.step-card p {
    color: #64748b;
    font-size: 15px;
    line-height: 1.6;
}
.fee-card {
    text-align: center;
    border-top: 4px solid #b87300;
}
.fee-card h5 {
    font-size: 18px;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 5px;
}
.fee-card p {
    color: #94a3b8;
    font-size: 14px;
    margin-bottom: 20px;
}
.fee-card .amount {
    font-size: 48px;
    font-weight: 800;
    color: #1d2433;
    display: block;
}
</style>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12 text-center text-white">
                <h1 class="text-white">Grammarly Premium Access</h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="grammarly_premium.php"> Grammarly Premium</a></p>
            </div>
        </div>
    </div>
</section>

<?php if ($page_data): ?>
<section class="section-gap" style="padding-top: 50px;">
    <div class="container">
        <?php echo $page_data['content']; ?>
    </div>
</section>
<?php else: ?>
<section class="grammarly-section">
    <div class="container">
        
        <!-- Application Link at the Top -->
        <div class="row justify-content-center mb-5 pb-4 border-bottom">
            <div class="col-lg-8 text-center">
                <div class="modern-badge">
                    <i class="fa fa-star"></i>
                    Premium Access
                </div>
                <h2 style="font-size: 32px; font-weight: 700; color: #1d2433; margin-bottom: 20px;">Ready to Elevate Your Writing?</h2>
                <p style="font-size: 18px; color: #667085; margin-bottom: 30px;">Apply now to access Grammarly's advanced AI writing assistance, plagiarism checker, and tone adjustments.</p>
                <a href="grammarly_form.php" class="btn-modern-primary" style="color: #ffffff !important;">
                    <i class="fa fa-pencil-square-o" style="color: #ffffff !important;"></i> Apply Online for Grammarly Premium
                </a>
            </div>
        </div>

        <!-- Core Benefits -->
        <div class="row align-items-center mb-5 pb-5 border-bottom">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h2 style="font-size: 32px; font-weight: 700; color: #1d2433; margin-bottom: 20px;">Elevate Your Writing</h2>
                <p style="font-size: 16px; color: #64748b; line-height: 1.8; margin-bottom: 30px;">
                    Grammarly Premium is your advanced AI solution for professional, precise, and original writing. It helps you fix inconsistencies in spelling and punctuation, adjust the tone of your writing, and receive advanced feedback far beyond basic grammar checks.
                </p>
                <ul class="feature-list-g">
                    <li>
                        <i class="fa fa-check"></i>
                        <div>
                            <strong>Clarity and Consistency</strong><br>
                            Ensure every sentence is perfectly clear, concise, and free of grammatical errors.
                        </div>
                    </li>
                    <li>
                        <i class="fa fa-bullseye"></i>
                        <div>
                            <strong>Tone Adjustment</strong><br>
                            Get sophisticated suggestions to match the correct formal or academic tone required for your document.
                        </div>
                    </li>
                    <li>
                        <i class="fa fa-shield"></i>
                        <div>
                            <strong>Originality Check</strong><br>
                            Guarantee your work is fresh and original by checking it against 16 billion web pages.
                        </div>
                    </li>
                </ul>
            </div>
            <div class="col-lg-6">
                <div class="modern-card-g p-3 text-center">
                    <img src="img/grammarly.png" alt="Grammarly Plagiarism Check Interface" class="img-fluid rounded" style="width: 100%; border-radius: 15px;">
                    <p class="mt-3 mb-0 text-muted" style="font-size: 14px; font-weight: 500;">Ensure 100% Originality in Your Work</p>
                </div>
            </div>
        </div>

        <!-- Access Procedure -->
        <div class="section-heading-modern">
            <div class="modern-badge">
                <i class="fa fa-list-ol"></i>
                How to Access
            </div>
            <h2>3-Step Access Procedure</h2>
            <p>To gain access to Grammarly Premium, please follow the simple process below.</p>
        </div>
        
        <div class="row mb-5 pb-5 border-bottom">
            <div class="col-md-4 mb-4">
                <div class="modern-card-g step-card">
                    <div class="step-icon"><i class="fa fa-file-text-o"></i></div>
                    <h4>Step 1: Application Form</h4>
                    <p>Download the required application form from the <a href="http://library.mgu.ac.in" target="_blank" style="color: #b87300; font-weight: 600;">library website</a> and fill it out completely.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="modern-card-g step-card">
                    <div class="step-icon"><i class="fa fa-credit-card"></i></div>
                    <h4>Step 2: Effect Payment</h4>
                    <p>Make the necessary fee payment at the MGU e-pay facility. <a href="https://epay.mgu.ac.in" target="_blank" style="color: #b87300; font-weight: 600;">Locate fees here</a>.</p>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="modern-card-g step-card">
                    <div class="step-icon"><i class="fa fa-check-square-o"></i></div>
                    <h4>Step 3: Submit Documents</h4>
                    <p>Submit the filled application form to the library along with the official payment receipt for activation.</p>
                </div>
            </div>
        </div>

        <!-- Fee Details -->
        <div class="section-heading-modern">
            <div class="modern-badge">
                <i class="fa fa-money"></i>
                Pricing
            </div>
            <h2>Fee Details (Annual Access)</h2>
            <p>Fees are payable at the MGU E-Pay facility prior to submitting your application.</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-md-4 mb-4">
                <div class="modern-card-g fee-card">
                    <h5>Faculty Members</h5>
                    <p>University & Affiliated Colleges</p>
                    <span class="amount">₹500</span>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="modern-card-g fee-card">
                    <h5>Non-Teaching Staff</h5>
                    <p>University</p>
                    <span class="amount">₹250</span>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="modern-card-g fee-card">
                    <h5>Graduate Members</h5>
                    <p>Alumni / Registered Graduates</p>
                    <span class="amount">₹200</span>
                </div>
            </div>
        </div>

    </div>
</section>
<?php endif; ?>
<?php include 'footer.php'; ?>