<?php
// index.php
$body_class = 'page-home';
require_once __DIR__ . '/config/security.php';
include 'header.php';
require_once __DIR__ . '/config/new_arrivals_module.php';
require_once __DIR__ . '/config/library_hours.php';
mgu_library_hours_ensure_display_columns($pdo);

// Fetch all the dynamic content needed for the homepage
try {
    $events = $pdo->query("SELECT id, title, description, image, event_date, event_time, location, event_date as created_at
        FROM calendar_events
        WHERE is_featured = 1 AND event_date IS NOT NULL
        ORDER BY event_date DESC, event_time DESC
        LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $events = [];
}
$news = $pdo->query('SELECT * FROM news ORDER BY created_at DESC LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
$services = $pdo->query('SELECT * FROM services ORDER BY display_order ASC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
$systems = $pdo->query('SELECT * FROM systems WHERE show_on_homepage = 1 ORDER BY display_order ASC, id ASC LIMIT 4')->fetchAll(PDO::FETCH_ASSOC);
// Fetch library timings
$timings = $pdo->query('SELECT * FROM library_hours ORDER BY display_order ASC')->fetchAll(PDO::FETCH_ASSOC);
$banner_timings = mgu_library_hours_for_surface($timings, 'banner');
$hours_timings = mgu_library_hours_for_surface($timings, 'hours');
try {
    ensure_new_arrivals_table($pdo);
    $new_arrivals = $pdo->query('SELECT * FROM new_arrivals WHERE is_visible = 1 ORDER BY display_order ASC, arrival_date DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $new_arrivals = [];
}

// --- NEW: Combine and sort news/events into a single activity feed ---
$activity_feed = [];
foreach ($news as $item) {
    // Add a 'type' key to differentiate
    $activity_feed[] = array_merge($item, ['type' => 'news']);
}
foreach ($events as $item) {
    // Add a 'type' key to differentiate
    $activity_feed[] = array_merge($item, ['type' => 'event']);
}

// Sort the combined array by the 'created_at' timestamp, newest first
usort($activity_feed, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});
// --- END OF NEW LOGIC ---

?>

<section class="banner-area relative home-cinematic-hero" id="home">

    <div class="hero-slideshow">
        <div class="slide active"></div>
        <div class="slide"></div>
        <div class="slide"></div>
        <div class="slide"></div>
    </div>

    <div class="overlay overlay-bg"></div>
    <div class="hero-wing hero-wing-left" aria-hidden="true"></div>
    <div class="hero-wing hero-wing-right" aria-hidden="true"></div>
    <div class="hero-vignette" aria-hidden="true"></div>
    <div class="container hero-shell">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-11">
                <div class="hero-spotlight">
                    <h1 class="hero-title">
                        <span>MAHATMA GANDHI</span>
                        <span class="hero-title-accent">UNIVERSITY LIBRARY</span>
                    </h1>

                    <p class="hero-copy">Where tradition meet innovation, a gateway to knowledge that inspires curiosity, fuel research, and transform learning into discovery  </p>

                    <!-- <div class="hero-pill-row">
                        <span class="hero-pill"><strong><?php echo count($events); ?></strong> Featured Events</span>
                        <span class="hero-pill"><strong><?php echo count($news); ?></strong> Latest Notices</span>
                        <span class="hero-pill"><strong>Research</strong> Tools & Support</span>
                    </div> -->
                    <div class="hero-link-grid">
                        <a href="https://mgucat.mgu.ac.in/" class="hero-link-card">
                            <span class="hero-link-icon"><i class="fa fa-book"></i></span>
                            <span class="hero-link-text">
                                <strong>Search Book</strong>
                                <small>Open the Web OPAC</small>
                            </span>
                        </a>
                        <a href="membership.php" class="hero-link-card">
                            <span class="hero-link-icon"><i class="fa fa-user-plus"></i></span>
                            <span class="hero-link-text">
                                <strong>Membership</strong>
                                <small>Join the library</small>
                            </span>
                        </a>
                        <a href="https://www.mgutheses.in/" class="hero-link-card">
                            <span class="hero-link-icon"><i class="fa fa-graduation-cap"></i></span>
                            <span class="hero-link-text">
                                <strong>MGU Theses</strong>
                                <small>Browse scholarship</small>
                            </span>
                        </a>
                        <a href="plagiarism_check.php" class="hero-link-card">
                            <span class="hero-link-icon"><i class="fa fa-shield"></i></span>
                            <span class="hero-link-text">
                                <strong>Plagiarism</strong>
                                <small>Get originality support</small>
                            </span>
                        </a>
                    </div>

                </div>
            </div>
        </div>

        <div class="hero-updates-row">
        <?php if (!empty($events)): ?>
        <aside class="hero-latest-events" aria-label="Latest library events">
            <div class="hero-latest-events-heading">
                <a href="calendar.php">View all <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="hero-event-stage">
                <?php foreach ($events as $event_index => $event): ?>
                    <?php
                        $hero_event_image = !empty($event['image']) ? $event['image'] : 'img/calendar1.jpg';
                        $hero_event_date = !empty($event['event_date']) ? date('M j, Y', strtotime($event['event_date'])) : 'Date TBA';
                    ?>
                    <a class="hero-event-card<?php echo $event_index === 0 ? ' is-active' : ''; ?>"
                       href="event_detail.php?id=<?php echo (int) $event['id']; ?>"
                       aria-label="View event: <?php echo htmlspecialchars($event['title']); ?>">
                        <span class="hero-event-media">
                            <img src="<?php echo htmlspecialchars($hero_event_image); ?>" alt="" aria-hidden="true">
                            <span class="hero-event-media-label"><i class="fa fa-calendar" aria-hidden="true"></i> Latest Events</span>
                        </span>
                        <span class="hero-event-content">
                            <small><?php echo htmlspecialchars($hero_event_date); ?></small>
                            <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                            <?php if (!empty($event['description'])): ?>
                                <span class="hero-event-description"><?php echo htmlspecialchars($event['description']); ?></span>
                            <?php endif; ?>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </aside>
        <?php endif; ?>

        <?php if (!empty($news)): ?>
        <div class="banner-news-ticker hero-news-ticker">
            <div class="ticker-label">
                <span class="ticker-label-main">

                    <span>Latest News</span>
                </span>
                <a href="news.php" class="ticker-view-all">View All</a>
            </div>
            <div class="ticker-track-wrap">
                <div class="ticker-track">
                    <?php foreach ($news as $news_item): ?>
                        <a href="news_detail.php?id=<?php echo (int) $news_item['id']; ?>" class="ticker-item">
                            <span class="ticker-dot" aria-hidden="true"></span>
                            <span class="ticker-text"><?php echo htmlspecialchars($news_item['title']); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        </div>
    </div>
    <div class="hero-hours-badge" aria-label="Today's library hours">
        <i class="fa fa-clock-o" aria-hidden="true"></i>
        <span>
            <strong>Today:</strong> <?php echo htmlspecialchars($library_hours_status['timing_label']); ?>
            <strong class="hero-hours-status <?php echo $library_hours_status['is_open'] ? 'is-open' : 'is-closed'; ?>">
                <span class="hero-hours-status-dot" aria-hidden="true"></span><?php echo $library_hours_status['is_open'] ? 'Open' : 'Closed'; ?>
            </strong>
        </span>
    </div>
</section>
<!-- ==============================
     ACHIEVEMENTS + LIBRARY STATS
================================ -->
<div class="library-showcase">

    <!-- LEFT SIDE SLIDER -->
    <div class="showcase-slider">
        <button class="slider-arrow prev-slide">
    <i class="fa fa-chevron-left"></i>
</button>
        <div class="achievement-slide active">
            <img src="img/library-resources.jpg" alt="Library stacks and digital resources">
            <div class="slide-overlay">
                <h2>8,000+ Digital Resources</h2>
                <p>"Gateway to research and innovation."</p>
            </div>
        </div>

        <div class="achievement-slide">
            <img src="img/new5.jpg" alt="Digital Resources">
            <div class="slide-overlay">
                <h2>Focus and Ambition: Creating Your Future in the Stacks</h2>
                <p><i>"The only way to do great work is to love what you do."</i> – Steve Jobs</p>
            </div>
        </div>
        <div class="achievement-slide">
            <img src="img/new9.jpg" alt="Digital Resources">
            <div class="slide-overlay">
                <h2>8,000+ Digital Resources</h2>
                <p>"Gateway to research and innovation."</p>
            </div>
        </div>
        <div class="achievement-slide">
            <img src="img/new7.jpg" alt="Digital Resources">
            <div class="slide-overlay">
                <h2>8,000+ Digital Resources</h2>
                <p>"Gateway to research and innovation."</p>
            </div>
        </div>
        <div class="achievement-slide">
            <img src="img/new8.jpg" alt="Digital Resources">
            <div class="slide-overlay">
                <h2>8,000+ Digital Resources</h2>
                <p>"Gateway to research and innovation."</p>
            </div>
        </div>
        <div class="achievement-slide">
            <img src="img/new2.jpg" alt="Library Building">
            <div class="slide-overlay">
                <h2>Supporting Academic Excellence</h2>
                <p>"Knowledge grows when shared."</p>
            </div>
        </div>

        <div class="achievement-slide">
            <img src="img/new3.jpg" alt="Digital Resources">
            <div class="slide-overlay">
                <h2>8,000+ Digital Resources</h2>
                <p>"Gateway to research and innovation."</p>
            </div>
        </div>
        <button class="slider-arrow next-slide">
    <i class="fa fa-chevron-right"></i>
</button>


    </div>

    <!-- RIGHT SIDE STATS -->
    <div class="showcase-stats stats-collection" aria-label="Library collection statistics">

        <div class="stat-card">
            <i class="fa fa-book"></i>
            <h3 class="counter" data-target="134313">0</h3>
            <span>Books Collection</span>
        </div>

        <div class="stat-card">
            <i class="fa fa-tablet"></i>
            <h3 class="counter" data-target="8076">0</h3>
            <span>E-Books Available</span>
        </div>

        <div class="stat-card">
            <i class="fa fa-file-text-o"></i>
            <h3 class="counter" data-target="9356">0</h3>
            <span>Bound Journals</span>
        </div>

        <div class="stat-card">
            <i class="fa fa-graduation-cap"></i>
            <h3 class="counter" data-target="3852">0</h3>
            <span>Theses Collection</span>
        </div>

    </div>

</div>
<!-- ==============================
     NEW ARRIVALS
================================ -->
<?php if (!empty($new_arrivals)): ?>
<section class="new-arrivals-section" aria-labelledby="new-arrivals-title">
    <div class="container-fluid px-0">
        <div class="new-arrivals-shell">
            <div class="new-arrivals-heading">
                <span class="new-arrivals-kicker">Fresh on the shelf</span>
                <h2 id="new-arrivals-title">New Arrivals</h2>
                <p>Discover recently added titles from the University Library collection.</p>
            </div>

            <div class="book-flow" aria-roledescription="carousel" aria-label="New arrival books">
                <button class="book-flow-control book-flow-prev" type="button" aria-label="Show previous book">
                    <i class="fa fa-chevron-left" aria-hidden="true"></i>
                </button>

                <div class="book-flow-stage" data-book-count="<?php echo count($new_arrivals); ?>">
                    <?php foreach ($new_arrivals as $book): ?>
                        <?php $has_cover = trim((string) $book['image_path']) !== ''; ?>
                        <button class="arrival-book<?php echo $has_cover ? ' arrival-book--with-cover' : ''; ?>" type="button" data-title="<?php echo htmlspecialchars($book['title']); ?>" data-author="<?php echo htmlspecialchars($book['author']); ?>" data-catalogue-url="<?php echo htmlspecialchars($book['catalogue_url']); ?>" aria-label="<?php echo htmlspecialchars($book['title']); ?>">
                            <?php if ($has_cover): ?><img class="arrival-book-cover" src="<?php echo htmlspecialchars($book['image_path']); ?>" alt=""><?php endif; ?>
                            <span class="book-label"><?php echo htmlspecialchars($book['publisher'] ?: 'New arrival'); ?></span>
                            <strong><?php echo htmlspecialchars($book['title']); ?></strong>
                            <small><?php echo htmlspecialchars($book['description'] ?: ($book['isbn'] ? 'ISBN: ' . $book['isbn'] : 'Recently added to the collection')); ?></small>
                            <em><?php echo htmlspecialchars($book['author'] ?: 'University Library'); ?></em>
                        </button>
                    <?php endforeach; ?>
                </div>

                <button class="book-flow-control book-flow-next" type="button" aria-label="Show next book">
                    <i class="fa fa-chevron-right" aria-hidden="true"></i>
                </button>
            </div>

            <div class="book-flow-caption" aria-live="polite">
                <span class="book-flow-caption-label">Now featuring</span>
                <div><h3><?php echo htmlspecialchars($new_arrivals[0]['title']); ?></h3><p><?php echo htmlspecialchars($new_arrivals[0]['author'] ? 'by ' . $new_arrivals[0]['author'] : 'New to the University Library collection'); ?></p></div>
                <a class="book-flow-catalogue-link" href="<?php echo htmlspecialchars($new_arrivals[0]['catalogue_url'] ?: 'https://mgucat.mgu.ac.in/'); ?>" target="_blank" rel="noopener">Search catalogue <i class="fa fa-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>
<section class="systems-section section-gap">
    <div class="row align-items-center">

    <!-- LEFT CONTENT -->
    <div class="col-lg-4">

        <div class="systems-info-panel">

            <h2>
                Digital Gateways
            </h2>

            <p>
                Quick access to the most important academic
                platforms connected with the MGU Library ecosystem,
                including catalogues, thesis repositories,
                digital collections and official portals.
            </p>

            <div class="systems-nav">

    <div class="nav-line"></div>

    <button class="nav-btn prev-btn" id="systems-prev">
        <span class="nav-icon">
            <i class="fa fa-arrow-left"></i>
        </span>
        <span class="nav-text">Previous</span>
    </button>

    <button class="nav-btn next-btn" id="systems-next">
        <span class="nav-text">Next</span>
        <span class="nav-icon">
            <i class="fa fa-arrow-right"></i>
        </span>
    </button>

</div>

        </div>

    </div>

    <!-- RIGHT CAROUSEL -->
    <div class="col-lg-8">

        <?php if (!empty($systems)): ?>

        <div class="owl-carousel systems-carousel">

            <?php foreach($systems as $system): ?>

            <?php $system_host = parse_url((string)$system['link_url'], PHP_URL_HOST); ?>

            <div class="item">

                <a href="<?php echo htmlspecialchars($system['link_url']); ?>"
                   target="_blank"
                   rel="noopener"
                   class="system-card-link">

                    <div class="system-card">

                        <div class="thumb">

                            <img src="<?php echo htmlspecialchars($system['image']); ?>"
                                 alt="<?php echo htmlspecialchars($system['title']); ?>">

                            <?php if (!empty($system_host)): ?>

                            <span class="system-source-badge">
                                <?php echo htmlspecialchars(
                                    strtoupper(
                                        preg_replace('/^www\./', '', $system_host)
                                    )
                                ); ?>
                            </span>

                            <?php endif; ?>

                        </div>

                        <div class="details">

                            <h4>
                                <?php echo htmlspecialchars($system['title']); ?>
                            </h4>

                            <p>
                                <?php echo htmlspecialchars($system['description']); ?>
                            </p>

                        </div>

                    </div>

                </a>

            </div>

            <?php endforeach; ?>

        </div>

        <?php endif; ?>

    </div>

</div>
</section>
<section class="library-features-parallax">

    <div class="feature-overlay">

        <div class="container">

            <div class="feature-content-wrap">

                <div class="feature-content">

                    <!-- <span class="feature-kicker">
                        Discover the Library
                    </span> -->

                    <h2>
                        Explore Library Features
                    </h2>

                    <p>
                        Discover galleries, schedules, library spaces,
                        virtual tours and services that make the
                        Mahatma Gandhi University Library a vibrant
                        centre for learning, research and innovation.
                    </p>

                </div>

            </div>

            <div class="feature-cards-row">

                <a href="calendar.php" class="glass-feature-card">

                    <div class="card-icon">
                        <i class="fa fa-calendar"></i>
                    </div>

                    <h4>Calendar</h4>

                    <span>
                        Events & Schedules
                    </span>

                </a>

                <a href="gallery.php" class="glass-feature-card">

                    <div class="card-icon">
                        <i class="fa fa-image"></i>
                    </div>

                    <h4>Gallery</h4>

                    <span>
                        Library Moments
                    </span>

                </a>

                <a href="virtual-tour.php" class="glass-feature-card">

                    <div class="card-icon">
                        <i class="fa fa-vr-cardboard"></i>
                    </div>

                    <h4>360° Tour</h4>

                    <span>
                        Explore Virtually
                    </span>

                </a>

            </div>

        </div>

    </div>

</section>
<style>
/* Modern Library Hours Styles */
.modern-hours-section {
    padding: 80px 0;
    background: #f8fafc;
}
.hours-header-modern {
    text-align: center;
    margin-bottom: 50px;
}
.hours-badge {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 10px 20px;
    border-radius: 50px;
    background: #fff7e6;
    color: #b87300;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 15px;
}
.hours-header-modern h2 {
    font-size: 36px;
    font-weight: 700;
    color: #1d2433;
    margin-bottom: 15px;
}
.hours-header-modern p {
    font-size: 18px;
    color: #667085;
    max-width: 600px;
    margin: 0 auto;
}
.hours-card-modern {
    background: #fff;
    border-radius: 30px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.05);
    padding: 50px;
    border: 1px solid #f1f5f9;
}
.hours-grid-modern {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 50px;
}
.hour-row-modern {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 0;
    border-bottom: 1px solid #f1f5f9;
}
.hour-row-modern:last-child {
    border-bottom: none;
}
.hour-day-modern {
    font-weight: 600;
    color: #1d2433;
    font-size: 16px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.hour-day-modern i {
    color: #b87300;
    background: #fff7e6;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-size: 14px;
}
.hour-time-modern {
    text-align: right;
}
.hour-time-modern strong {
    display: block;
    color: #b87300;
    font-size: 16px;
}
.hour-time-modern small {
    color: #64748b;
    font-size: 13px;
    display: block;
    margin-top: 4px;
}
.contact-info-modern {
    background: #f8fafc;
    border-radius: 20px;
    padding: 35px;
    display: flex;
    flex-direction: column;
    gap: 25px;
    justify-content: center;
}
.contact-item-modern {
    display: flex;
    align-items: center;
    gap: 15px;
}
.contact-icon-modern {
    width: 45px;
    height: 45px;
    flex: 0 0 45px;
    background: #fff;
    color: #b87300;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.03);
}
.contact-text-modern {
    color: #1d2433;
    font-weight: 600;
    font-size: 15px;
    line-height: 1.5;
}
.contact-item-modern:last-child { align-items: flex-start; }
.contact-item-modern:last-child .contact-icon-modern { margin-top: 2px; }
@media (max-width: 991px) {
    .hours-grid-modern { grid-template-columns: 1fr; gap: 30px; }
    .hours-card-modern { padding: 30px; }
}
</style>

<section class="modern-hours-section" id="library-hours">

    <div class="container">

        <div class="hours-header-modern">
            <div class="hours-badge">
                <i class="fa fa-clock-o"></i>
                Plan Your Visit
            </div>
            <h2>Library Hours</h2>
            <p>
                Opening hours and visitor information for the Mahatma Gandhi University Library.
            </p>
        </div>

        <div class="hours-card-modern">
            <div class="hours-grid-modern">
                <div class="hours-list-modern">
                    <?php if (!empty($timings)): ?>
                        <?php foreach($hours_timings as $time): ?>
                        <div class="hour-row-modern">
                            <div class="hour-day-modern">
                                <i class="fa fa-calendar-check-o"></i>
                                <?php echo htmlspecialchars($time['day_range']); ?>
                            </div>
                            <div class="hour-time-modern">
                                <strong><?php echo htmlspecialchars($time['timing']); ?></strong>
                                <?php if (!empty($time['notes'])): ?>
                                    <small><?php echo htmlspecialchars($time['notes']); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted">Library timings have not been set yet.</p>
                    <?php endif; ?>
                </div>

                <div class="contact-info-modern">
                    <div class="contact-item-modern">
                        <div class="contact-icon-modern"><i class="fa fa-phone"></i></div>
                        <span class="contact-text-modern">+91 0481 273 3244</span>
                    </div>
                    <div class="contact-item-modern">
                        <div class="contact-icon-modern"><i class="fa fa-envelope"></i></div>
                        <span class="contact-text-modern">library@mgu.ac.in</span>
                    </div>
                    <div class="contact-item-modern">
                        <div class="contact-icon-modern" aria-hidden="true"><i class="fa fa-map-marker"></i></div>
                        <span class="contact-text-modern">Mahatma Gandhi University Library, Priyadarsini Hills Post, Athirampuzha, Kerala, India 686560</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

</section>
<section class="library-help-section">

    <div class="container">

        <div class="help-header text-center" id="ask-a-librarian">

            <span class="help-kicker">ASK A LIBRARIAN</span>

            <h2>Need Assistance?</h2>

            <p>
                Send your question to the library team and we will get back to you.
            </p>

        </div>

        <div class="help-wrapper help-wrapper-form-only">

            <?php if (isset($_GET['librarian_message'])): ?>
                <?php $librarian_message_status = (string) $_GET['librarian_message']; ?>
                <?php if ($librarian_message_status === 'sent'): ?>
                    <div class="alert alert-success" role="alert">Thank you. Your message has been received by the library team.</div>
                <?php elseif ($librarian_message_status === 'expired'): ?>
                    <div class="alert alert-warning" role="alert">Your form session expired. Please submit your message again.</div>
                <?php elseif ($librarian_message_status === 'invalid'): ?>
                    <div class="alert alert-danger" role="alert">Please complete your name, valid email address, subject, and message.</div>
                <?php else: ?>
                    <div class="alert alert-danger" role="alert">Your message could not be submitted right now. Please try again or use the Contact page.</div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="contact-form-card">

                <h3>Send Us a Message</h3>

                <form action="submit_librarian_message.php" method="post">
	                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(mgu_form_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="form-group">
                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            placeholder="Your Name"
                            required>
                    </div>

                    <div class="form-group">
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="Your Email"
                            required>
                    </div>

                    <div class="form-group">
                        <input
                            type="text"
                            name="subject"
                            class="form-control"
                            placeholder="Subject"
                            required>
                    </div>

                    <div class="form-group">
                        <textarea
                            name="message"
                            rows="6"
                            class="form-control"
                            placeholder="Write your message here..."
                            required></textarea>
                    </div>

                    <button type="submit" class="send-btn">
                        Send Message
                    </button>

                </form>

            </div>

        </div>

    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', function(){

    const slides = document.querySelectorAll('.hero-slideshow .slide');

    let current = 0;

    setInterval(function(){

        slides[current].classList.remove('active');

        current++;

        if(current >= slides.length){
            current = 0;
        }

        slides[current].classList.add('active');

    }, 5000);

    const eventCards = document.querySelectorAll('.hero-event-card');
    let activeEvent = 0;

    if (eventCards.length > 1) {
        setInterval(function(){
            eventCards[activeEvent].classList.remove('is-active');
            activeEvent = (activeEvent + 1) % eventCards.length;
            eventCards[activeEvent].classList.add('is-active');
        }, 4200);
    }

});
</script>
<script>
document.addEventListener('DOMContentLoaded', function(){

    const slides = document.querySelectorAll('.achievement-slide');

    const nextBtn = document.querySelector('.next-slide');
    const prevBtn = document.querySelector('.prev-slide');

    let current = 0;

    function showSlide(index){

        slides.forEach(slide=>{
            slide.classList.remove('active');
        });

        slides[index].classList.add('active');
    }

    function nextSlide(){

        current++;

        if(current >= slides.length){
            current = 0;
        }

        showSlide(current);
    }

    function prevSlide(){

        current--;

        if(current < 0){
            current = slides.length - 1;
        }

        showSlide(current);
    }

    nextBtn.addEventListener('click', nextSlide);
    prevBtn.addEventListener('click', prevSlide);

    setInterval(nextSlide, 5000);

});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var stats = document.querySelector('.stats-collection');
    if (!stats) return;

    var counters = stats.querySelectorAll('.counter');
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function animateCounter(counter) {
        var target = Number(counter.getAttribute('data-target')) || 0;
        if (reducedMotion) {
            counter.textContent = target.toLocaleString();
            return;
        }

        var duration = 1650;
        var startedAt = null;

        function tick(timestamp) {
            if (!startedAt) startedAt = timestamp;
            var progress = Math.min((timestamp - startedAt) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 4);
            counter.textContent = Math.round(target * eased).toLocaleString();

            if (progress < 1) {
                window.requestAnimationFrame(tick);
            } else {
                counter.closest('.stat-card').classList.add('counter-complete');
            }
        }

        window.requestAnimationFrame(tick);
    }

    function revealStats() {
        if (stats.classList.contains('stats-revealed')) return;
        stats.classList.add('stats-revealed');
        counters.forEach(function (counter, index) {
            window.setTimeout(function () {
                animateCounter(counter);
            }, index * 120);
        });
    }

    if ('IntersectionObserver' in window && !reducedMotion) {
        var observer = new IntersectionObserver(function (entries) {
            if (entries[0].isIntersecting) {
                revealStats();
                observer.unobserve(stats);
            }
        }, { threshold: 0.28 });
        observer.observe(stats);
    } else {
        revealStats();
    }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var carousel = document.querySelector('.book-flow');
    if (!carousel) return;

    var stage = carousel.querySelector('.book-flow-stage');
    var caption = document.querySelector('.book-flow-caption');
    var title = caption.querySelector('h3');
    var author = caption.querySelector('p');
    var catalogueLink = caption.querySelector('.book-flow-catalogue-link');
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var timer;

    function featuredPosition(bookCount) {
        return bookCount >= 4 ? 3 : Math.floor(bookCount / 2);
    }

    function updateFeaturedBook() {
        var books = stage.querySelectorAll('.arrival-book');
        if (!books.length) return;
        var featured = books[featuredPosition(books.length)];
        books.forEach(function (book) { book.classList.remove('is-active'); });
        featured.classList.add('is-active');
        title.textContent = featured.getAttribute('data-title');
        var featuredAuthor = featured.getAttribute('data-author');
        author.textContent = featuredAuthor ? 'by ' + featuredAuthor : 'New to the University Library collection';
        catalogueLink.href = featured.getAttribute('data-catalogue-url') || 'https://mgucat.mgu.ac.in/';
    }

    function move(direction) {
        if (direction === 'next') {
            stage.appendChild(stage.firstElementChild);
        } else {
            stage.insertBefore(stage.lastElementChild, stage.firstElementChild);
        }
        updateFeaturedBook();
    }

    function restartAutoplay() {
        window.clearInterval(timer);
        if (!reducedMotion) timer = window.setInterval(function () { move('next'); }, 5000);
    }

    carousel.querySelector('.book-flow-next').addEventListener('click', function () { move('next'); restartAutoplay(); });
    carousel.querySelector('.book-flow-prev').addEventListener('click', function () { move('prev'); restartAutoplay(); });
    stage.addEventListener('click', function (event) {
        var book = event.target.closest('.arrival-book');
        if (!book) return;
        var position = Array.prototype.indexOf.call(stage.children, book);
        var targetPosition = featuredPosition(stage.children.length);
        while (position < targetPosition) { stage.appendChild(stage.firstElementChild); position++; }
        while (position > targetPosition) { stage.insertBefore(stage.lastElementChild, stage.firstElementChild); position--; }
        updateFeaturedBook();
        restartAutoplay();
    });
    carousel.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowRight') { move('next'); restartAutoplay(); }
        if (event.key === 'ArrowLeft') { move('prev'); restartAutoplay(); }
    });
    carousel.addEventListener('mouseenter', function () { window.clearInterval(timer); });
    carousel.addEventListener('mouseleave', restartAutoplay);

    updateFeaturedBook();
    restartAutoplay();
});
</script>

<?php include 'footer.php'; ?>
