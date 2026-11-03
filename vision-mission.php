<?php
// vision-mission.php
include 'header.php';
$page_data = get_page_content('vision-mission');
?>
<!-- start banner Area -->
<section class="about-banner relative">
	<div class="overlay overlay-bg"></div>
	<div class="container">				
		<div class="row d-flex align-items-center justify-content-center">
			<div class="about-content col-lg-12">
				<h1 class="text-white">Vision & Mission</h1>	
				<p class="text-white link-nav"><a href="index.php">Home </a>  <span class="lnr lnr-arrow-right"></span> <a href="about.php"> About</a> <span class="lnr lnr-arrow-right"></span> <a href="vision-mission.php"> Vision & Mission</a></p>
			</div>	
		</div>
	</div>
</section>
<!-- End banner Area -->

<!-- Start content Area -->
<section class="section-gap">
	<div class="container">
		<?php if ($page_data): ?>
			<div class="row">
				<div class="col-lg-12">
					<?php echo $page_data['content']; ?>
				</div>
			</div>
		<?php else: ?>
			<div class="row">
				<div class="col-lg-6">
	                <h2>Our Vision</h2>
	                <p>
	                    To be a world-class knowledge resource centre and to provide innovative services and collections to the research and learning community of Mahatma Gandhi University. We aim to facilitate lifelong learning and foster a spirit of intellectual curiosity and creativity.
	                </p>
	            </div>
	            <div class="col-lg-6">
	                <h2>Our Mission</h2>
	                <p>
	                    The mission of the MGU Library is to provide comprehensive resources and services in support of the research, teaching, and learning needs of the University community. We are committed to providing access to high-quality information, preserving our cultural heritage, and promoting information literacy.
	                </p>
	            </div>
			</div>
		<?php endif; ?>
	</div>
</section>
<!-- End content Area -->

<?php include 'footer.php'; ?>
