<?php
// contact.php
$body_class = 'page-contact';
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once 'config/contact_messages.php';
require_once 'config/mail_helper.php';
	
// Contact form handler logic
$form_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
	    mgu_require_form_csrf();
	    $retry_after = mgu_rate_limit_retry_after('contact-form', 8, 900);
	    $name = mb_substr(strip_tags(trim((string) ($_POST["name"] ?? ''))), 0, 150);
	    $email = trim((string) ($_POST["email"] ?? ''));
	    $department = mb_substr(strip_tags(trim((string) ($_POST["department"] ?? ''))), 0, 150);
	    $library_number = mb_substr(strip_tags(trim((string) ($_POST["library_number"] ?? ''))), 0, 80);
	    $subject = mb_substr(strip_tags(trim((string) ($_POST["subject"] ?? ''))), 0, 255);
	    $message = mb_substr(trim((string) ($_POST["message"] ?? '')), 0, 5000);

	    if ($retry_after > 0) {
	        http_response_code(429);
	        header('Retry-After: ' . $retry_after);
	        $form_message = '<div class="alert alert-warning" role="alert">Too many messages were submitted from this connection. Please try again later.</div>';
	    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
	        $form_message = '<div class="alert alert-danger" role="alert">Please fill in all required fields with valid information.</div>';
	    } else {
	        $stored = store_contact_message($pdo, [
	            'name' => $name,
	            'email' => $email,
	            'department' => $department,
	            'library_number' => $library_number,
	            'subject' => $subject,
	            'message' => $message,
	        ]);

	        $mail_notice = ' Your message has been saved in the website records.';
	        if (mail_is_configured()) {
	            $mail_config = get_mail_config();

	            $admin_plain_body = "New contact message from MGU Library website\n\n"
	                . "Name: {$name}\n"
	                . "Email: {$email}\n"
	                . "Department: {$department}\n"
	                . "Library Number: {$library_number}\n"
	                . "Subject: {$subject}\n\n"
	                . $message;
	            $admin_html_body = nl2br(htmlspecialchars($admin_plain_body));

	            $admin_mail_error = '';
	            $admin_sent = send_site_mail(
	                $mail_config['contact_to'],
	                'Website Contact Message - MGU Library',
	                $admin_html_body,
	                $admin_plain_body,
	                $admin_mail_error,
	                $email,
	                $name
	            );

	            if ($admin_sent) {
	                $mail_notice = ' A notification has been sent to the library team.';
	            } else {
	                $mail_notice = ' Your message was saved, but email delivery failed on this server right now.';
	            }
	        } else {
	            $mail_notice = ' Your message was saved, but email sending is not configured on this server yet.';
	        }

	        if ($stored) {
	            mgu_rate_limit_record_attempt('contact-form', 900);
	            $form_message = '<div class="alert alert-success" role="alert">Thank you for your message. It has been received successfully.' . htmlspecialchars($mail_notice) . '</div>';
	        } else {
	            $form_message = '<div class="alert alert-danger" role="alert">Your message could not be saved. Please try again.</div>';
	        }
	    }
	}

include 'header.php';
$page_data = get_page_content('contact');
?>

<!-- start banner Area -->

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                    Contact Us
                </h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="contact.php">Contact Us </a></p>
            </div>
        </div>
    </div>
</section>
<!-- End banner Area -->                

<!-- Start contact-page Area -->
<section class="contact-page-area section-gap contact-v2-area">
    <div class="container">
        <?php if ($page_data): ?>
            <div class="row mb-5">
                <div class="col-lg-12">
                    <?php echo $page_data['content']; ?>
                </div>
            </div>
        <?php else: ?>
        <div class="row justify-content-center text-center">
            <div class="col-md-8">
                <h1 class="contact-v2-title">Get in Touch</h1>
                <p class="contact-v2-subtitle">We'd love to hear from you. Find our location and contact details below.</p>
            </div>
        </div>
        <?php endif; ?>
        <div class="row">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <div class="map-wrapper">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3933.2363325632223!2d76.53331349999999!3d9.6608371!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3b07d496c34fdd45%3A0xb1558e61e953f8ec!2sM.G%20University%20Library!5e0!3m2!1sen!2sin!4v1763394769967!5m2!1sen!2sin" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
               </div>
            </div>
            <div class="col-lg-6">
                <div class="contact-info-card">
                    <div class="contact-info-icon"><i class="fa fa-home"></i></div>
                    <div class="contact-info-details">
                        <h5>Mahatma Gandhi University Library</h5>
                        <p>Priyadarsini Hills Post, Athirampuzha, Kerala, India 686560</p>
                    </div>
                </div>
                <div class="contact-info-card">
                    <div class="contact-info-icon"><i class="fa fa-phone"></i></div>
                    <div class="contact-info-details">
                        <h5>0481 273 3244</h5>
                        <p><?php echo htmlspecialchars($library_hours_summary); ?></p>
                    </div>
                </div>
                <div class="contact-info-card">
                    <div class="contact-info-icon"><i class="fa fa-envelope"></i></div>
                    <div class="contact-info-details">
                        <h5>library@mgu.ac.in</h5>
                        <p>Send us your query anytime!</p>
                    </div>
                </div>
            </div>
        </div>
    </div>  
</section>
<!-- End contact-page Area -->

<!-- Start contact-form Area -->
<section class="contact-form-v2-area section-gap pt-0">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-md-8">
                <h1 class="contact-v2-title">Send us a Message</h1>
                <p class="contact-v2-subtitle">Fill out the form below and we'll get back to you shortly.</p>
            </div>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="contact-form-wrapper">
                    <?php if ($form_message) echo $form_message; ?>
                    <form class="form-area" action="contact.php" method="post">
	                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(mgu_form_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="row">   
                            <div class="col-lg-6 form-group">
                                <input name="name" placeholder="Enter your name" class="common-input mb-20 form-control" required="" type="text">
                            </div>
                            <div class="col-lg-6 form-group">
                                <input name="email" placeholder="Enter email address" class="common-input mb-20 form-control" required="" type="email">
                            </div>
                            <div class="col-lg-6 form-group">
                                <input name="department" placeholder="Enter your department" class="common-input mb-20 form-control" required="" type="text">
                            </div>
                            <div class="col-lg-6 form-group">
                                <input name="library_number" placeholder="Enter library number" class="common-input mb-20 form-control" type="text">
                            </div>
                            <div class="col-lg-12 form-group">
                                <input name="subject" placeholder="Enter subject" class="common-input mb-20 form-control" required="" type="text">
                            </div>
                            <div class="col-lg-12 form-group">
                                <textarea class="common-textarea form-control" name="message" placeholder="Enter Message" required=""></textarea>
                            </div>
                            <div class="col-lg-12 text-center">
                                <button class="genric-btn primary circle text-uppercase">Send Message</button>
                            </div>
                        </div>
                    </form> 
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End contact-form Area -->

<?php include 'footer.php'; ?>
