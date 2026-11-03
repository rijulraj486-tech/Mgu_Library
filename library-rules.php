<?php
// library-rules.php
include 'header.php';
$page_data = get_page_content('library-rules');
?>
<!-- start banner Area -->
<section class="about-banner relative">
	<div class="overlay overlay-bg"></div>
	<div class="container">				
		<div class="row d-flex align-items-center justify-content-center">
			<div class="about-content col-lg-12">
				<h1 class="text-white">Library Rules & Regulations</h1>	
				<p class="text-white link-nav"><a href="index.php">Home </a>  <span class="lnr lnr-arrow-right"></span> <a href="about.php"> About</a> <span class="lnr lnr-arrow-right"></span> <a href="library-rules.php"> Library Rules</a></p>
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
            <div class="row d-flex justify-content-center">
                <div class="menu-content pb-60 col-lg-9">
                    <div class="title text-center">
                        <h1 class="mb-10">General Rules and Information</h1>
                        <p>Please observe these guidelines for the orderly use of the library and its resources.</p>
                    </div>
                </div>
            </div>
    		<div class="row">
    			<div class="col-lg-12">
                    <h3>Admission and Conduct</h3>
                    <p>Admission to the library is restricted to members. Members must sign the gate register and deposit their bags and belongings at the property counter. Printed materials, personal belongings, and library books already checked out are not allowed inside the library. Laptops may be brought inside only after registration at the circulation desk. Members must carry their ID cards and produce them to security or library staff on demand.</p>
                    <p>The library is a place for individual study and research. Members should refrain from conversation, maintain strict silence, and keep mobile phones switched off or in silent mode. Food items are not allowed. Users must maintain decency and decorum inside the library.</p>

                    <h3>Loan of Books</h3>
                    <p>Members may receive books only on showing their reader's ticket and library ID card. All member categories have a 25-day borrowing period. A loan may be renewed once for the designated period.</p>

                    <h3>Renewal</h3>
                    <p>A book can be renewed only when there is no reservation for it, and only one renewal is permitted. The book must be returned and reissued before it is used further. Before the due date, members may renew books by phone, in person, or online at <a href="http://mgucat.mgu.ac.in" target="_blank" rel="noopener">mgucat.mgu.ac.in</a> by logging in with their username and password.</p>

                    <h3>Reservation</h3>
                    <p>A member may reserve a book currently on loan or on display in the recent additions section. When it is ready for issue, the member will be notified by phone or email. If the book is not collected within seven days, the reservation will be cancelled.</p>

                    <h3>Overdues, Loss, and Damage</h3>
                    <p>If a book is overdue, a late fee of Rs. 1 per day per volume will be charged. Loss of a reader's ticket or ID card must be reported immediately to the circulation department. If a book is lost, the borrower must replace it with the same or latest edition, or pay three times the price of the book if it is out of print. The Librarian has discretion to make the final decision.</p>

                    <h3>Non-liability</h3>
                    <p>Members must return books checked out from the library before proceeding on long leave and obtain a No Due Certificate. Members will receive a No Due Certificate at the time of course completion, leaving the institution, or retirement only after surrendering the library reader's ticket and ID card and paying any outstanding dues.</p>
    			</div>
    		</div>
        <?php endif; ?>
	</div>
</section>
<!-- End content Area -->

<?php include 'footer.php'; ?>
