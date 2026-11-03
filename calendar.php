<?php
// calendar.php
$body_class = 'page-calendar';
include 'header.php';

// --- Calendar Logic ---
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int) date('m');
$year = isset($_GET['year']) ? (int)$_GET['year'] : (int) date('Y');

if (!isset($_GET['month']) && !isset($_GET['year'])) {
    $stmt = $pdo->query("SELECT event_date FROM calendar_events WHERE event_date >= CURDATE() ORDER BY event_date ASC LIMIT 1");
    $next_event = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$next_event) {
        $stmt = $pdo->query("SELECT event_date FROM calendar_events WHERE event_date < CURDATE() ORDER BY event_date DESC LIMIT 1");
        $next_event = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if ($next_event && !empty($next_event['event_date'])) {
        $month = (int) date('m', strtotime($next_event['event_date']));
        $year = (int) date('Y', strtotime($next_event['event_date']));
    }
}

// --- Search Logic ---
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_results = [];

if (!empty($search_term)) {
    // If there is a search term, fetch matching events
    $stmt = $pdo->prepare("SELECT id, title, description, image, event_date, event_time, location FROM calendar_events WHERE title LIKE ? OR description LIKE ? ORDER BY event_date DESC");
    $stmt->execute(['%' . $search_term . '%', '%' . $search_term . '%']);
    $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// --- Calendar Grid Logic (still needed for the visual calendar) ---
$prev_month = $month - 1; $prev_year = $year;
if ($prev_month == 0) { $prev_month = 12; $prev_year = $year - 1; }

$next_month = $month + 1; $next_year = $year;
if ($next_month == 13) { $next_month = 1; $next_year = $year + 1; }

$days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$first_day_of_month = date('w', strtotime("$year-$month-01"));

// Fetch all events for the current month (for calendar grid + day click)
$stmt = $pdo->prepare("SELECT id, title, description, image, event_date, event_time, location FROM calendar_events WHERE event_date IS NOT NULL AND MONTH(event_date) = ? AND YEAR(event_date) = ? ORDER BY event_date, event_time");
$stmt->execute([$month, $year]);
$events_for_month = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all events for search across months
$stmt = $pdo->query("SELECT id, title, description, image, event_date, event_time, location FROM calendar_events WHERE event_date IS NOT NULL ORDER BY event_date DESC, event_time DESC");
$all_events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$events_by_date = [];
foreach ($events_for_month as $event) {
    $day = date('j', strtotime($event['event_date']));
    $events_by_date[$day][] = $event;
}

$today_day = (int) date('j');
$today_month = (int) date('n');
$today_year = (int) date('Y');
?>

<style>
.event-description-preview{
    display:-webkit-box;
    -webkit-line-clamp:2;
    -webkit-box-orient:vertical;
    overflow:hidden;
    text-overflow:ellipsis;
    line-height:1.6;
    max-height:3.2em;
    margin-bottom:15px;
}

.event-card{
    background:#fff;
    border-radius:12px;
    padding:20px;
    margin-bottom:20px;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
}

.event-image{
    width:100%;
    height:220px;
    object-fit:cover;
    border-radius:10px;
    margin-bottom:15px;
}
</style>

<!-- start banner Area -->

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                    Calendar of Events
                </h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="calendar.php"> Calendar</a></p>
            </div>
        </div>
    </div>
</section>
<!-- End banner Area -->

<!-- Start calendar Area -->
<section class="section-gap calendar-section">
    <div class="container">
        <div class="calendar-container">
            <!-- Left Sidebar -->
            <aside class="calendar-sidebar">
                <div class="calendar-widget">
                <div class="calendar-header">
                    <a class="calendar-nav-btn" href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" aria-label="Previous month"><i class="fa fa-chevron-left"></i></a>
                    <h4><?php echo date('F Y', strtotime("$year-$month-01")); ?></h4>
                    <a class="calendar-nav-btn" href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" aria-label="Next month"><i class="fa fa-chevron-right"></i></a>
                </div>
                    <div class="calendar-grid">
                        <div class="calendar-day-name">Su</div><div class="calendar-day-name">Mo</div><div class="calendar-day-name">Tu</div><div class="calendar-day-name">We</div><div class="calendar-day-name">Th</div><div class="calendar-day-name">Fr</div><div class="calendar-day-name">Sa</div>
                        <?php
                        for ($i = 0; $i < $first_day_of_month; $i++) { echo "<div class='calendar-day empty'></div>"; }
                        for ($day = 1; $day <= $days_in_month; $day++) {
                            $class = 'calendar-day';
                            if ($day == $today_day && $month == $today_month && $year == $today_year) { $class .= ' today'; }
                            if (isset($events_by_date[$day])) { $class .= ' has-event'; }
                            echo "<div class='$class' data-day='$day'>$day</div>";
                        }
                        ?>
                    </div>
                    <div class="calendar-search">
                        <input type="text" id="event-search-input" placeholder="Search all events..." class="form-control" value="<?php echo htmlspecialchars($search_term); ?>">
                        <small class="calendar-hint">Tip: click any highlighted date to see details.</small>
                    </div>

                    <div class="calendar-library-note">
                        <img src="img/lib2.jpg" alt="MGU Library reading area" class="calendar-library-image">
                        <div class="calendar-library-note-body">
                            <h5>Library Activity Desk</h5>
                            <p>Track orientations, workshops, research guidance sessions, and reading initiatives from one place.</p>
                        </div>
                    </div>
                </div>
            </aside>
            
            <!-- Right Content -->
            <main class="calendar-events-main">
                <div class="events-list">
                    <h2 id="events-title">Events</h2>
                    <div id="events-content">
                        <div class="events-empty">
                            <strong>Welcome to the Library Event Calendar</strong>
                            <p>Choose a highlighted date to see scheduled programs, academic sessions, and library activities.</p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</section>
<!-- End calendar Area -->

<script type="application/json" id="calendar-data">
    
<?php echo json_encode([
    'allEvents' => array_values($all_events),
    'eventsByDate' => $events_by_date,
    'searchResults' => $search_results,
    'month' => $month,
    'year' => $year,
    'todayDay' => $today_day,
    'todayMonth' => $today_month,
    'todayYear' => $today_year,
    'searchTerm' => $search_term,
], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); ?>
</script>

<?php include 'footer.php'; ?>
