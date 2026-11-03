<?php
// print_resources.php
include 'header.php';
?>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                    Print Resources Collection
                </h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="print_resources.php"> Print Resources</a></p>
            </div>
        </div>
    </div>
</section>
<section class="elements-area section-gap">
    <div class="container">
        
        <h3 class="text-heading text-center" style="color: #000000ff; font-size: 2.2rem; text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.2);">
            <span class="lnr lnr-book"></span> Our Rich Print Collection
        </h3>
        <hr style="border-top: 3px solid #000000ff; width: 50%; margin-top: 10px; margin-bottom: 50px;">
        
        <p class="lead text-center mb-5">As of <strong>March 2023</strong>, the University Library maintains a substantial and diverse collection of physical resources to support all levels of academic research and study.</p>

        <h4 class="mb-4 text-center text-primary">Core Library Holdings</h4>
        <div class="row text-center mb-5">
            
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card p-5 h-100 resource-card" style="border: 2px solid #337ab7; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                    <span class="lnr lnr-book display-3 text-primary mb-3"></span>
                    <h2 class="display-4 font-weight-bold text-primary">71,106</h2>
                    <p class="h5 mt-2">Books</p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card p-5 h-100 resource-card" style="border: 2px solid #5cb85c; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                    <span class="lnr lnr-graduation-hat display-3 text-success mb-3"></span>
                    <h2 class="display-4 font-weight-bold text-success">3,659</h2>
                    <p class="h5 mt-2">Theses</p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 mb-4 mx-auto">
                <div class="card p-5 h-100 resource-card" style="border: 2px solid #f0ad4e; border-radius: 10px; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
                    <span class="lnr lnr-layers display-3 text-warning mb-3"></span>
                    <h2 class="display-4 font-weight-bold text-warning">8,950</h2>
                    <p class="h5 mt-2">Bound Journal Volumes</p>
                </div>
            </div>
            
        </div>
        
        <hr style="border-top: 1px dashed #ddd;">

        <h4 class="mb-4 mt-5 text-center text-primary">Current Print Subscriptions (Journals & Periodicals)</h4>
        <div class="row mb-5 d-flex align-items-stretch">
            
            <div class="col-lg-6 mb-4">
                <div class="card p-4 h-100 subscription-card" style="border: 2px solid #e74c3c; border-radius: 10px; background-color: #fceceb;">
                    <span class="lnr lnr-file-empty display-4 text-danger mb-3"></span>
                    <h5 class="card-title text-danger">Print Journal Subscriptions</h5>
                    <p class="card-text">We subscribe to a total of <strong>96 print journals</strong>, ensuring access to current research and scholarly discourse.</p>
                    <ul class="generic-list pl-3 mt-3" style="list-style-type: none;">
                        <li><span class="lnr lnr-chevron-right text-danger mr-2"></span> <strong>Total Journals:</strong> 96</li>
                        <li><span class="lnr lnr-chevron-right text-danger mr-2"></span> <strong>Foreign Journals:</strong> 29 (of international standard)</li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-6 mb-4">
                <div class="card p-4 h-100 subscription-card" style="border: 2px solid #777; border-radius: 10px; background-color: #f7f7f7;">
                    <span class="lnr lnr-map display-4 text-dark mb-3"></span>
                    <h5 class="card-title text-dark">News & Popular Reading</h5>
                    <p class="card-text">Stay informed with a selection of current periodicals covering news, culture, and general interest.</p>
                    <ul class="generic-list pl-3 mt-3" style="list-style-type: none;">
                        <li><span class="lnr lnr-chevron-right text-dark mr-2"></span> <strong>Newspapers:</strong> 13 titles</li>
                        <li><span class="lnr lnr-chevron-right text-dark mr-2"></span> <strong>Popular Magazines:</strong> 28 titles</li>
                    </ul>
                </div>
            </div>

        </div>

        <div class="alert alert-info text-center" role="alert" style="border-radius: 10px;">
            <p class="mb-0"><span class="lnr lnr-calendar-full mr-2"></span> Note: All statistics are current as of <strong>March 2023</strong>.</p>
        </div>

    </div>
</section>
<?php include 'footer.php'; ?>