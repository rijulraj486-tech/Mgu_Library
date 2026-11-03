<?php
// onos.php
include 'header.php';
?>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                    One Nation One Subscription (ONOS)
                </h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="onos.php"> ONOS</a></p>
            </div>
        </div>
    </div>
</section>
<section class="elements-area section-gap" style="padding-top: 50px;"> 
    <div class="container">
        
        <h3 class="text-heading" style="color: #000000ff; font-size: 2.2rem; text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.1);"><span class="lnr lnr-flag"></span> National Academic Access Scheme</h3>
        <hr style="border-top: 3px solid #000000ff; width: 50%; margin: 10px auto 40px auto; border-radius: 5px;">
        
        <div class="section-top-border p-4 mb-5" style="border: 2px solid #007bff; border-radius: 12px; background-color: #f0f8ff;">
            <p class="lead" style="
                line-height: 1.7; 
                font-size: 1.2rem; 
                color: #1a1a1a; 
                padding: 10px 0; 
                margin-bottom: 0;
                font-family: Georgia, serif; 
            ">
                <span class="lnr lnr-bullhorn mr-2" style="color: #007bff;"></span>
                The <strong>One Nation One Subscription (ONOS)</strong> is a Central Sector Scheme led by the <strong>Ministry of Education (MoE), Government of India</strong>. This landmark initiative aims to provide <strong>unified and widespread access</strong> to global research literature nationwide, significantly boosting the country's academic ecosystem.
            </p>
        </div>
        
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="alert alert-success text-center shadow-sm" role="alert" style="padding: 20px; border-radius: 10px; border-left: 5px solid #5cb85c;">
                    <h4 class="mb-3 font-weight-bold text-success">Coverage & Implementation</h4>
                    <p class="mb-1 h5"><strong>Access to:</strong> 13,000+ journals from 30+ Publishers</p>
                    <p class="mb-1 h5"><strong>Available from:</strong> January 2025 onwards</p>
                    <p class="mb-0 small mt-2">Implementation entrusted to the <strong>INFLIBNET Centre, Gandhinagar</strong>.</p>
                </div>
            </div>
        </div>
        
        <p class="mt-4 text-center lead">
            For detailed information, please visit the official portal: <a href="https://www.onos.gov.in" target="_blank" class="font-weight-bold" style="color: #007bff; text-decoration: underline;">https://www.onos.gov.in</a>
        </p>
        
        <hr class="mt-5 mb-5" style="border-top: 1px solid #eee;">

        <h3 class="text-heading mt-5" style="color: #000000ff; font-size: 2.2rem; text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.1);"><span class="lnr lnr-lock"></span> Seamless Access: Two Methods</h3>
        <div class="section-top-border p-4" style="border-top: 3px solid #000000ff; border-radius: 0 0 8px 8px; background-color: #f9f9f9;">
            
            <p class="lead text-center mb-5" style="line-height: 1.6;">Researchers can access the entire ONOS journal collection both on-campus and remotely.</p>
            
            <div class="row d-flex align-items-stretch">
                <div class="col-md-6 mb-4">
                    <div class="card p-4 h-100 shadow-lg" style="border: 1px solid #337ab7; border-radius: 10px; background-color: #fff;">
                        <h4 class="text-primary font-weight-bold mb-3 text-center"><span class="lnr lnr-enter display-4 mb-2"></span><br>1. Campus Network Access (On-Site)</h4>
                        <p style="line-height: 1.6;">
                            Access is automatically granted to <strong>any device</strong> (computer, laptop, mobile) connected within the <strong>Campus-wide Network</strong>. 
                        </p>
                        <ul class="generic-list pl-3" style="list-style-type: none; line-height: 1.6;">
                            <li><span class="lnr lnr-chevron-right text-primary mr-2"></span> No separate individual user registration is required.</li>
                            <li><span class="lnr lnr-chevron-right text-primary mr-2"></span> Instant access to all considered publisher articles.</li>
                        </ul>
                    </div>
                </div>
                
                <div class="col-md-6 mb-4">
                    <div class="card p-4 h-100 shadow-lg" style="border: 1px solid #e74c3c; border-radius: 10px; background-color: #fff;">
                        <h4 class="text-danger font-weight-bold mb-3 text-center"><span class="lnr lnr-map-marker display-4 mb-2"></span><br>2. Off-Campus Access (via INFED)</h4>
                        <p style="line-height: 1.6;">
                            For remote access, users must utilize their <strong>institutional ID and password</strong> through the <strong>INFED</strong> (Indian Federation for Academic Access Management).
                        </p>
                        <ul class="generic-list pl-3" style="list-style-type: none; line-height: 1.6;">
                            <li><span class="lnr lnr-chevron-right text-danger mr-2"></span> Authentication is handled by the Shibboleth-based Institute Identity Provider (IDP).</li>
                            <li><span class="lnr lnr-chevron-right text-danger mr-2"></span> Connects through the INFED Access Management Federation at INFLIBNET.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
    </div>
</section>
<?php include 'footer.php'; ?>