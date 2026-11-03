<?php
// plagiarism.php
include 'header.php';
$page_data = get_page_content('plagiarism');
?>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                    Research Integrity: Plagiarism Checking Services
                </h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="plagiarism_check.php"> Plagiarism Check</a></p>
            </div>
        </div>
    </div>
</section>
<?php if ($page_data): ?>
<section class="section-gap" style="padding-top: 80px;">
    <div class="container">
        <?php echo $page_data['content']; ?>
    </div>
</section>
<?php else: ?>
<section class="elements-area section-gap" style="padding-top: 80px;">
    <div class="container">
        
        <div class="container">
    
    <h3 class="text-heading text-center" style="color: #000000ff; 
        font-size: 2.5rem; 
        text-shadow: 2px 2px 5px rgba(0, 0, 0, 0.3); 
        font-family: 'Helvetica Neue', Arial, sans-serif; /* Added font stack for reliability */
        margin-bottom: 5px;">
        <!-- <span class="lnr lnr-mustache"></span>--> Upholding Academic Integrity
    </h3>
    <hr style="border-top: 4px solid #f8b600; width: 40%; margin: 10px auto 40px auto; border-radius: 5px;">
    
    <div class="section-top-border text-center p-4" style="background-color: #fcfcfc; border: 1px solid #eee; border-radius: 12px; font-family: 'Helvetica Neue', Arial, sans-serif;">
        
        <p class="mb-5 lead" style="line-height: 1.7; font-size: 1.15rem; color: #444;">
            The library offers dedicated software services to ensure the <strong>originality of scholarly work</strong> for researchers and faculty across all departments.
        </p>

        <div class="alert alert-success shadow-sm text-left" role="alert" style="padding: 24px; border-radius: 12px; border-left: 8px solid #28a745;">
            <h4 class="mb-3 font-weight-bold"><span class="lnr lnr-envelope mr-2"></span>Where to Send Your Paper</h4>
            <p class="mb-2" style="line-height: 1.6;">After paying the applicable fee through the MGU E-Pay Portal, send your paper and payment receipt to:</p>
            <p class="mb-2" style="font-size: 1.2rem;"><strong>Email: <a href="mailto:mgulds19@gmail.com">mgulds19@gmail.com</a></strong></p>
            <p class="mb-0" style="line-height: 1.6;">Please mention the author name, department or institution, document type, and your contact number in the email. Use a clear subject such as <strong>Plagiarism Check - [Author Name] - [Document Type]</strong>.</p>
        </div>
        
        <div class="row d-flex justify-content-center">
            <div class="col-lg-10">
                <div class="alert alert-info shadow-lg" role="alert" style="padding: 30px; border-radius: 15px; border-left: 10px solid #007bff; background-color: #e9f5ff; text-align: left; transition: box-shadow 0.3s;">
                    
                    <h4 class="mb-4 text-primary font-weight-bold" style="font-size: 1.5rem;"><span class="lnr lnr-link mr-2"></span> Quick Links & Support</h4>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <p class="mb-1" style="font-size: 1.05rem; line-height: 1.4;"><span class="lnr lnr-phone-handset text-primary mr-2"></span> <strong>Query Contact:</strong> <a href="tel:04812733544" class="text-dark font-weight-bold" style="text-decoration: underline;">0481 273 3544</a></p>
                        </div>
                        <div class="col-md-6">
                            <p class="mb-0" style="font-size: 1.05rem; line-height: 1.4;"><span class="lnr lnr-credit-card text-primary mr-2"></span> <strong>Fee Payment:</strong> <a href="https://epay.mgu.ac.in" target="_blank" class="text-info font-weight-bold" style="text-decoration: underline;">MGU E-Pay Portal</a></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</div>
        
        
        <hr class="mt-5 mb-5" style="border-top: 1px solid #eee;">

        <h3 class="text-heading mt-5" style="color: #000000ff; font-size: 2.2rem; text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.1);"><span class="lnr lnr-rocket"></span> DrillBit (UGC INFLIBNET) - PhD Theses Check</h3>
        <div class="section-top-border" style="border-top: 3px solid #f8b600;">
            <p class="lead" style="line-height: 1.6;"><strong>DrillBit</strong> is the designated software for <strong>mandatory plagiarism checking</strong> of <strong>PhD theses</strong> submitted to Mahatma Gandhi University.</p>
            
            <div class="row mt-4 align-items-center">
                <div class="col-lg-7">
                    <h4 class="mb-3" style="color: #333;">Required Procedure</h4>
                    <ul class="generic-list pl-3" style="line-height: 1.6;">
                        <li><strong>1. Prepare your thesis:</strong> Keep the final PhD thesis file ready for checking.</li>
                        <li><strong>2. Remittance:</strong> Pay the applicable fee using the MGU E-Pay facility.</li>
                        <li><strong>3. E-Pay path:</strong> E-Pay &rarr; Search Fee Head &rarr; <strong class="text-success">Thesis Checking for Plagiarism</strong>.</li>
                        <li><strong>4. Email submission:</strong> Send the thesis, payment receipt, author details, and department or institution details to <a href="mailto:mgulds19@gmail.com" class="text-info">mgulds19@gmail.com</a>.</li>
                        <li><strong>5. Follow-up:</strong> Use the subject <strong>Plagiarism Check - [Author Name] - PhD Thesis</strong> and include a phone number for communication.</li>
                    </ul>
                </div>
                <div class="col-lg-5 text-center">
                    <div class="alert alert-success" role="alert" style="padding: 40px; border-radius: 15px; box-shadow: 0 6px 12px rgba(0,128,0,0.2); background-color: #d4edda; color: #155724;">
                        <p class="mb-2 h5">Mandatory Fee (One-Time)</p>
                        <h1 class="display-3 font-weight-bold">₹155/-</h1>
                    </div>
                </div>
            </div>
        </div>

        <hr class="mt-5 mb-5" style="border-top: 1px solid #eee;">
        
        <h3 class="text-heading mt-5" style="color: #0b0b0bff; font-size: 2.2rem; text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.1);"><span class="lnr lnr-pencil"></span> iThenticate - For Publications & Projects</h3>
        <div class="section-top-border" style="border-top: 3px solid #f8b600;">
            <p class="lead" style="line-height: 1.6;"><strong>iThenticate</strong> is used for smaller, individual documents like <strong>journal articles, book chapters, project proposals, and conference papers</strong>. Payment is required for each document.</p>
            
            <div class="alert alert-warning text-center mt-4" role="alert" style="border-radius: 8px; border-left: 5px solid #ffc107; background-color: #fff3cd;">
                <p class="mb-0 h5" style="line-height: 1.6;"><span class="lnr lnr-star text-warning mr-2"></span> <strong>IMPORTANT:</strong> A Plagiarism Check Certificate will <strong>NOT</strong> be issued for documents checked using iThenticate.</p>
            </div>

            <h4 class="mb-4 mt-5" style="color: #333;">Submission & Fee Structure (Per Document)</h4>
            
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card p-4 text-center h-100 border-success" style="border-width: 3px !important; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                        <h5 class="card-title text-success mb-1">MGU Departments</h5>
                        <p class="card-text text-muted">Students / Research Scholars</p>
                        <h2 class="font-weight-bold display-4 text-success">₹100/-</h2>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card p-4 text-center h-100 border-primary" style="border-width: 3px !important; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                        <h5 class="card-title text-primary mb-1">MGU Departments</h5>
                        <p class="card-text text-muted">Faculty</p>
                        <h2 class="font-weight-bold display-4 text-primary">₹200/-</h2>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card p-4 text-center h-100 border-warning" style="border-width: 3px !important; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.05);">
                        <h5 class="card-title text-warning mb-1">Affiliated Colleges / Others</h5>
                        <p class="card-text text-muted">All Users</p>
                        <h2 class="font-weight-bold display-4 text-warning">₹250/-</h2>
                    </div>
                </div>
            </div>

            <h4 class="mb-3 mt-5" style="color: #333;"><span class="lnr lnr-envelope text-info mr-2"></span> Submission Requirements</h4>
            <p style="line-height: 1.6;">After remitting the applicable fee via E-Pay, email the following documents to <a href="mailto:mgulds19@gmail.com" class="text-info font-weight-bold">mgulds19@gmail.com</a>:</p>
            <ul class="generic-list pl-3" style="line-height: 1.6;">
                <li><strong>Manuscript File:</strong> Must be submitted in <strong>PDF, DOC, or DOCX</strong> format.</li>
                <li><strong>Fee Payment Receipt:</strong> A copy of the remittance receipt from the MGU E-Pay portal.</li>
                <li><strong>Applicant Details:</strong> Author name, department or institution, document type, and contact number.</li>
                <li><strong>Email Subject:</strong> <strong>Plagiarism Check - [Author Name] - [Document Type]</strong>.</li>
            </ul>
        </div>
        
    </div>
</section>
<?php endif; ?>
<?php include 'footer.php'; ?>
