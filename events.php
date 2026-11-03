<?php

// events.php

include 'header.php';



// --- DATA SOURCE: DEFINE ALL EVENTS WITH FULL CONTENT AND ID ---

// This array structure is used to generate the content blocks below.

$full_events = [

    [

        'id' => 'event-1',

        'title' => 'National Seminar on Digital Humanities',

        'image' => 'img/events/seminar_digital_humanities.jpg', // Use a clear image path

        'date' => '2025-11-15',

        'time' => '10:00 AM - 4:00 PM',

        'location' => 'Library Auditorium, MGU',

        'full_content' => 'This essential one-day national seminar explores the intersection of technology and liberal arts, focusing on new methodologies in research, archiving digital data, and computational analysis of texts. Keynote speakers include Prof. Amrita Rao and Dr. Sanjay Menon. The event provides a platform for scholarly exchange and is mandatory for all research scholars utilizing digital tools. Tea/coffee breaks and lunch are included for registered participants.',

        'organizer' => 'MGU Research Cell & Library',

    ],

    [

        'id' => 'event-2',

        'title' => 'Workshop: Mastering Scopus & Web of Science',

        'image' => 'img/events/workshop_scopus_wos.jpg',

        'date' => '2025-12-05',

        'time' => '1:00 PM - 3:00 PM',

        'location' => 'Digital Lab, Ground Floor',

        'full_content' => 'A practical, hands-on workshop dedicated to maximizing your use of key citation databases, Scopus and Web of Science. You will learn advanced search strategies, how to perform journal impact analysis, H-index calculation, and best practices for creating a comprehensive literature review. This session is crucial for scholars preparing manuscripts for indexed journals. **Note: Limited seats are available. Please bring your laptop.**',

        'organizer' => 'Library Information Services',

    ],

    [

        'id' => 'event-3',

        'title' => 'User Orientation for New Members',

        'image' => 'img/events/user_orientation.jpg',

        'date' => '2026-01-10',

        'time' => '11:00 AM - 12:00 PM',

        'location' => 'Main Reading Hall',

        'full_content' => 'Welcome new students and staff! This session covers essential library resources and services, including how to use the Web OPAC, accessing e-resources remotely, utilizing inter-library loan facilities, and understanding borrowing rules. It’s the perfect start for maximizing your library benefits.',

        'organizer' => 'User Services Department',

    ],

    // Add more events here following the same structure...

];



?>



<section class="about-banner relative">

    <div class="overlay overlay-bg"></div>

    <div class="container">

        <div class="row d-flex align-items-center justify-content-center">

            <div class="about-content col-lg-12">

                <h1 class="text-white">

                    Detailed Event Schedule

                </h1>

                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="events.php"> Events Detail</a></p>

            </div>

        </div>

    </div>

</section>

<section class="event-details-stack section-gap">

    <div class="container">

        

        <div class="row">

            <div class="col-lg-12">

                <h2 class="text-heading text-center mb-5" style="color: #333; border-bottom: 2px solid #f8b600; padding-bottom: 10px;">

                    <span class="lnr lnr-calendar-full mr-2" style="color: #f8b600;"></span> Full Event Details

                </h2>

            </div>

        </div>



        <?php foreach ($full_events as $event): ?>

        

        <div class="row event-block p-4 mb-5 rounded shadow-lg" id="<?php echo htmlspecialchars($event['id']); ?>" 

             style="border-left: 5px solid #337ab7; background-color: #f9f9f9;">

            

            <div class="col-lg-12 mb-4">

                <h3 class="font-weight-bold" style="color: #333; border-bottom: 1px dashed #ddd; padding-bottom: 10px;">

                    <?php echo htmlspecialchars($event['title']); ?>

                </h3>

            </div>

            

            <div class="col-lg-4 mb-4">

                <img class="img-fluid rounded mb-3" src="<?php echo htmlspecialchars($event['image']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" style="width: 100%; height: auto;">

                

                <div class="event-meta-summary card p-3 border-0" style="background-color: #e9f5ff;">

                    <p class="mb-1"><strong><span class="lnr lnr-calendar-full mr-2 text-primary"></span> Date:</strong> <?php echo date("F j, Y", strtotime($event['date'])); ?></p>

                    <p class="mb-1"><strong><span class="lnr lnr-clock mr-2 text-primary"></span> Time:</strong> <?php echo htmlspecialchars($event['time']); ?></p>

                    <p class="mb-1"><strong><span class="lnr lnr-map-marker mr-2 text-primary"></span> Location:</strong> <?php echo htmlspecialchars($event['location']); ?></p>

                    <p class="mb-0"><strong><span class="lnr lnr-user mr-2 text-primary"></span> Organizer:</strong> <?php echo htmlspecialchars($event['organizer']); ?></p>

                </div>

            </div>

            

            <div class="col-lg-8 mb-4">

                <h4 class="mb-3" style="color: #f8b600;">Full Details</h4>

                <p style="line-height: 1.8; color: #555;"><?php echo nl2br(htmlspecialchars($event['full_content'])); ?></p>

            </div>

            

        </div>

        

        <div class="text-center my-5">

            <span class="lnr lnr-chevron-down display-4 text-muted"></span>

        </div>



        <?php endforeach; ?>

        

        <div class="row mt-5">

            <div class="col-lg-12 text-center">

                <a href="calendar.php" class="genric-btn info large"><span class="lnr lnr-arrow-left mr-2"></span> Back to Full Calendar View</a>

            </div>

        </div>



    </div>

</section>

<?php include 'footer.php'; ?>