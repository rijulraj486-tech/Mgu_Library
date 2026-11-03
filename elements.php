<?php
// elements.php
include 'header.php';
?>

<!-- start banner Area -->
<section class="about-banner relative">
    <div class="overlay overlay-bg"></div>
    <div class="container">                 
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                    Site Elements               
                </h1>   
                <p class="text-white link-nav"><a href="index.php">Home </a>  <span class="lnr lnr-arrow-right"></span>  <a href="elements.php"> Elements</a></p>
            </div>  
        </div>
    </div>
</section>
<!-- End banner Area -->

<!-- Start elements Area -->
<section class="elements-area section-gap">
    <div class="container">
        <!-- TYPOGRAPHY -->
        <h3 class="text-heading">Typography and Text Elements</h3>
       

        <!-- BUTTONS -->
        <h3 class="text-heading mt-5">Button Elements</h3>
        <div class="section-top-border">
            <p>These are the button styles used throughout the website.</p>
            <a href="#" class="genric-btn primary">Primary Button</a>
            <a href="#" class="genric-btn success">Success Button</a>
            <a href="#" class="genric-btn info">Info Button</a>
            <a href="#" class="genric-btn warning">Warning Button</a>
            <a href="#" class="genric-btn danger">Danger Button</a>
            <a href="#" class="genric-btn link">Link Button</a>
            <a href="#" class="genric-btn disable">Disabled Button</a>
        </div>

        <!-- FORMS -->
        <h3 class="text-heading mt-5">Form Elements</h3>
        <div class="section-top-border">
            <div class="row">
                <div class="col-lg-8 col-md-8">
                    <h4 class="mb-3">Sample Book Request Form</h4>
                    <form action="#">
                        <div class="mt-10">
                            <input type="text" name="book_title" placeholder="Book Title" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Book Title'" required class="single-input">
                        </div>
                        <div class="mt-10">
                            <input type="text" name="author" placeholder="Author Name" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Author Name'" required class="single-input">
                        </div>
                        <div class="input-group-icon mt-10">
                            <div class="icon"><i class="fa fa-user" aria-hidden="true"></i></div>
                            <input type="text" name="your_name" placeholder="Your Name" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Your Name'" required class="single-input">
                        </div>
                        <div class="input-group-icon mt-10">
                            <div class="icon"><i class="fa fa-envelope" aria-hidden="true"></i></div>
                            <input type="email" name="email" placeholder="Email Address" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Email Address'" required class="single-input">
                        </div>
                        <div class="form-select" id="default-select">
                            <select>
                                <option value="1">Department</option>
                                <option value="2">Computer Science</option>
                                <option value="3">Literature</option>
                                <option value="4">History</option>
                            </select>
                        </div>
                        <div class="mt-10">
                            <textarea class="single-textarea" placeholder="Additional Notes or Justification" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Additional Notes or Justification'" required></textarea>
                        </div>
                         <div class="mt-10">
                            <button type="submit" class="genric-btn primary">Submit Request</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- ALERTS -->
        <h3 class="text-heading mt-5">Alerts</h3>
        <div class="section-top-border">
            <div class="alert-wrap">
                <div class="alert alert-primary" role="alert">
                    <strong>Primary Notice!</strong> This is an informational message for library users.
                </div>
                <div class="alert alert-success" role="alert">
                    <strong>Success!</strong> Your book has been successfully renewed.
                </div>
                <div class="alert alert-warning" role="alert">
                    <strong>Warning!</strong> Your library books are due for return soon.
                </div>
                <div class="alert alert-danger" role="alert">
                    <strong>Overdue!</strong> Please return your overdue items to avoid fines.
                </div>
            </div>
        </div>
    </div>
</section>
<!-- End elements Area -->

<?php include 'footer.php'; ?>
