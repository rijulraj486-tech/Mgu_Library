<?php
// event_detail.php
$body_class = 'page-event-detail';
include 'header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: calendar.php');
    exit;
}

$id = (int) $_GET['id'];
$stmt = $pdo->prepare('SELECT * FROM calendar_events WHERE id = ?');
$stmt->execute([$id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    echo "<section class='section-gap'><div class='container'><div class='alert alert-danger'>Event not found.</div></div></section>";
    include 'footer.php';
    exit;
}

$formatted_event_time = 'Not specified';
if (!empty($event['event_time']) && $event['event_time'] !== '00:00:00') {
    $formatted_event_time = date('g:i A', strtotime($event['event_time']));
}
?>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white"><?php echo htmlspecialchars($event['title']); ?></h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="calendar.php"> Calendar</a> <span class="lnr lnr-arrow-right"></span> Details</p>
            </div>
        </div>
    </div>
</section>

<section class="section-gap">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 mb-4">
                <?php if (!empty($event['image'])): ?>
                    <img src="<?php echo htmlspecialchars($event['image']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" class="img-fluid rounded shadow">
                <?php else: ?>
                    <div class="alert alert-light">No image available.</div>
                <?php endif; ?>
            </div>
            <div class="col-lg-6">
                <h2><?php echo htmlspecialchars($event['title']); ?></h2>
                <p><strong>Date:</strong> <?php echo date('F j, Y', strtotime($event['event_date'])); ?></p>
                <p><strong>Time:</strong> <?php echo htmlspecialchars($formatted_event_time); ?></p>
                <p><strong>Location:</strong> <?php echo htmlspecialchars($event['location'] ?: 'N/A'); ?></p>
                <p><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                <a href="calendar.php" class="btn btn-primary mt-3">Back to Calendar</a>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
