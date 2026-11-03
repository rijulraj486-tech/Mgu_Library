<?php
// quillbot_premium.php
$body_class = 'page-quillbot-premium';
include 'header.php';
$page_data = get_page_content('quillbot');
?>

<style>
/* Modern QuillBot Premium Styles */
.quillbot-section {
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
    background: #fff8e1;
    color: #d49800;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 15px;
}
.modern-card-q {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    padding: 40px;
    border: 1px solid #f1f5f9;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}
.modern-card-q:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.08);
}
.btn-modern-primary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 15px 30px;
    border-radius: 50px;
    background: #f8b600;
    color: #ffffff !important;
    font-size: 18px;
    font-weight: 600;
    text-decoration: none;
    transition: 0.3s;
    box-shadow: 0 10px 20px rgba(248, 182, 0, 0.2);
}
.btn-modern-primary:hover {
    background: #d49800;
    color: #ffffff !important;
    transform: translateY(-3px);
    box-shadow: 0 15px 25px rgba(248, 182, 0, 0.3);
    text-decoration: none;
}
.feature-list-q {
    list-style: none;
    padding: 0;
    margin: 0;
}
.feature-list-q li {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 20px;
    font-size: 16px;
    color: #475569;
    line-height: 1.6;
}
.feature-list-q li i {
    color: #d49800;
    background: #fff8e1;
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
    background: #fff8e1;
    color: #d49800;
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    margin: 0 auto 20px;
    box-shadow: 0 10px 20px rgba(248, 182, 0, 0.1);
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
</style>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12 text-center text-white">
                <h1 class="text-white">QuillBot Premium Access</h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="quillbot_premium.php"> QuillBot Premium</a></p>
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
<section class="quillbot-section">
    <div class="container">
        
        <!-- Application Link at the Top -->
        <div class="row justify-content-center mb-5 pb-4 border-bottom">
            <div class="col-lg-8 text-center">
                <div class="modern-badge">
                    <i class="fa fa-star"></i>
                    Premium Access
                </div>
                <h2 style="font-size: 32px; font-weight: 700; color: #1d2433; margin-bottom: 20px;">Ready to Elevate Your Academic Writing?</h2>
                <p style="font-size: 18px; color: #667085; margin-bottom: 30px;">Apply now to access QuillBot's advanced AI paraphrasing tool, grammar checker, and summarizer.</p>
                <a href="quillbot_form.php" class="btn-modern-primary" style="color: #ffffff !important;">
                    <i class="fa fa-pencil-square-o" style="color: #ffffff !important;"></i> Apply Online for QuillBot Premium
                </a>
            </div>
        </div>

        <!-- Core Benefits -->
        <div class="row align-items-center mb-5 pb-5 border-bottom">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <h2 style="font-size: 32px; font-weight: 700; color: #1d2433; margin-bottom: 20px;">Refine Your Scholarly Text</h2>
                <p style="font-size: 16px; color: #64748b; line-height: 1.8; margin-bottom: 30px;">
                    QuillBot Premium is an advanced AI-powered writing and paraphrasing tool designed to empower users—especially academics, researchers, and professionals—to significantly enhance the clarity, originality, and professionalism of their work.
                </p>
                <ul class="feature-list-q">
                    <li>
                        <i class="fa fa-retweet"></i>
                        <div>
                            <strong>Advanced Paraphrasing Modes</strong><br>
                            Explore diverse writing styles—Fluency, Formal, Creative, and Shorten—to perfectly tailor your academic tone.
                        </div>
                    </li>
                    <li>
                        <i class="fa fa-text-height"></i>
                        <div>
                            <strong>Increased Word Limit</strong><br>
                            Paraphrase up to 10,000 characters at once, essential for efficiently handling large sections of research papers.
                        </div>
                    </li>
                    <li>
                        <i class="fa fa-search"></i>
                        <div>
                            <strong>Grammar & Plagiarism Checker</strong><br>
                            Maintain academic integrity by ensuring both grammatical accuracy and originality before submission.
                        </div>
                    </li>
                    <li>
                        <i class="fa fa-list-alt"></i>
                        <div>
                            <strong>Advanced Summarizer Tool</strong><br>
                            Generate concise, meaningful summaries from lengthy academic articles or reports.
                        </div>
                    </li>
                </ul>
            </div>
            <div class="col-lg-6">
                <div class="modern-card-q p-3 text-center">
                    <img src="img/quillbot.png" alt="QuillBot Premium Interface" class="img-fluid rounded" style="width: 100%; border-radius: 15px;">
                    <p class="mt-3 mb-0 text-muted" style="font-size: 14px; font-weight: 500;">AI-Powered Writing Assistant</p>
                </div>
            </div>
        </div>

        <!-- Access Procedure -->
        <div class="section-heading-modern">
            <div class="modern-badge">
                <i class="fa fa-list-ol"></i>
                How to Access
            </div>
            <h2>Exclusive Access for Research Scholars</h2>
            <p>Our library provides exclusive access to QuillBot Premium for registered research scholars.</p>
        </div>
        
        <div class="row justify-content-center mb-5 pb-5">
            <div class="col-md-5 mb-4">
                <div class="modern-card-q step-card">
                    <div class="step-icon"><i class="fa fa-file-text-o"></i></div>
                    <h4>Step 1: Request Access</h4>
                    <p>To obtain your login credentials, apply online by filling out the official library application form.</p>
                    <a href="quillbot_form.php" class="btn btn-outline-warning mt-3" style="border-radius: 20px; font-weight: 600; color: #d49800; border-color: #f8b600;">Submit Access Request</a>
                </div>
            </div>
            <div class="col-md-5 mb-4">
                <div class="modern-card-q step-card">
                    <div class="step-icon"><i class="fa fa-book"></i></div>
                    <h4>Step 2: Learn How to Use</h4>
                    <p>Download the user manual or consult the Library Information Desk to get started and master premium features.</p>
                    <a href="research-support.php" class="btn btn-outline-warning mt-3" style="border-radius: 20px; font-weight: 600; color: #d49800; border-color: #f8b600;">Get Guidance</a>
                </div>
            </div>
        </div>

    </div>
</section>
<?php endif; ?>
<?php include 'footer.php'; ?>