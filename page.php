<?php
// page.php
$slug = trim((string) ($_GET['slug'] ?? ''));

$core_page_routes = [
    'about' => 'about.php#about-mgu',
    'vision-mission' => 'about.php#vision-mission',
    'library-rules' => 'library-rules.php',
    'plagiarism' => 'plagiarism_check.php',
    'quillbot' => 'quillbot_premium.php',
    'grammarly' => 'grammarly_premium.php',
    'membership' => 'membership.php',
    'services' => 'services.php',
    'resources' => 'resources.php',
    'contact' => 'contact.php',
    'downloads' => 'downloads.php',
    'gallery' => 'gallery.php',
    'events' => 'events.php',
    'news' => 'news.php',
    'library-team' => 'about.php#library-team',
    'edzter' => 'edzter.php',
    'printjournals' => 'printjournals.php',
];

if ($slug !== '' && isset($core_page_routes[$slug])) {
    header('Location: ' . $core_page_routes[$slug], true, 302);
    exit;
}

include 'header.php';

if ($slug === '') {
    echo "<div class='container section-gap'><h1>Page Not Found</h1></div>";
    include 'footer.php';
    exit;
}

$page_data = get_page_content($slug);

if (!$page_data) {
    echo "<div class='container section-gap'><h1>Page Not Found</h1></div>";
    include 'footer.php';
    exit;
}
?>
<!-- start banner Area -->
<section class="about-banner relative">
	<div class="overlay overlay-bg"></div>
	<div class="container">				
		<div class="row d-flex align-items-center justify-content-center">
			<div class="about-content col-lg-12">
				<h1 class="text-white"><?php echo htmlspecialchars($page_data['title']); ?></h1>	
				<p class="text-white link-nav">
                    <a href="index.php">Home </a>  
                    <span class="lnr lnr-arrow-right"></span> 
                    <a href="page.php?slug=<?php echo urlencode($slug); ?>"> <?php echo htmlspecialchars($page_data['title']); ?></a>
                </p>
			</div>	
		</div>
	</div>
</section>
<!-- End banner Area -->

<!-- Start content Area -->
<section class="section-gap">
	<div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="page-content-wrapper">
                    <?php echo $page_data['content']; ?>
                </div>
            </div>
        </div>
	</div>
</section>
<!-- End content Area -->

<?php include 'footer.php'; ?>
