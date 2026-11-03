<?php
// news_detail.php
$body_class = 'page-news-detail';
include 'header.php';

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: news.php');
    exit;
}

$id = (int) $_GET['id'];
$stmt = $pdo->prepare('SELECT * FROM news WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$news_item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$news_item) {
    echo "<section class='section-gap'><div class='container'><div class='alert alert-danger'>News item not found.</div></div></section>";
    include 'footer.php';
    exit;
}

$recent_stmt = $pdo->prepare('SELECT id, title, created_at FROM news WHERE id <> ? ORDER BY created_at DESC, id DESC LIMIT 5');
$recent_stmt->execute([$id]);
$recent_news = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="banner-area relative banner-area-short" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">News Update</h1>
                <p class="text-white link-nav"><a href="index.php">Home</a> <span class="lnr lnr-arrow-right"></span> <a href="news.php">News</a> <span class="lnr lnr-arrow-right"></span> Details</p>
            </div>
        </div>
    </div>
</section>

<section class="news-detail-section section-gap">
    <div class="container">
        <div class="news-detail-shell">
            <div class="row">
                <div class="col-lg-8 mb-4 mb-lg-0">
                    <article class="news-article-card">
                        <?php if (!empty($news_item['image'])): ?>
                            <div class="news-article-media">
                                <img src="<?php echo htmlspecialchars($news_item['image']); ?>" alt="<?php echo htmlspecialchars($news_item['title']); ?>">
                            </div>
                        <?php endif; ?>

                        <div class="news-article-body">
                            <div class="news-article-meta">
                                <span class="news-article-tag">Library News</span>
                                <span><i class="fa fa-calendar"></i> <?php echo !empty($news_item['created_at']) ? date('F j, Y', strtotime($news_item['created_at'])) : 'Recent update'; ?></span>
                            </div>
                            <h2><?php echo htmlspecialchars($news_item['title']); ?></h2>
                            <div class="news-article-text">
                                <?php echo nl2br(htmlspecialchars($news_item['description'])); ?>
                            </div>
                            <div class="news-article-actions">
                                <a href="news.php" class="primary-btn text-uppercase">Back to All News</a>
                                <a href="search.php?q=<?php echo urlencode($news_item['title']); ?>" class="secondary-link">Search related pages</a>
                            </div>
                        </div>
                    </article>
                </div>

                <div class="col-lg-4">
                    <aside class="news-sidebar">
                        <div class="news-sidebar-card">
                            <span class="news-kicker">Recent News</span>
                            <h4>More updates</h4>
                            <?php if (!empty($recent_news)): ?>
                                <div class="news-sidebar-list">
                                    <?php foreach ($recent_news as $item): ?>
                                        <a href="news_detail.php?id=<?php echo (int) $item['id']; ?>" class="news-sidebar-item">
                                            <span class="news-sidebar-icon"><i class="fa fa-newspaper-o"></i></span>
                                            <span>
                                                <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                                                <small><?php echo !empty($item['created_at']) ? date('M j, Y', strtotime($item['created_at'])) : 'Recent'; ?></small>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="mb-0">No additional news items are available right now.</p>
                            <?php endif; ?>
                        </div>

                        <div class="news-sidebar-card">
                            <span class="news-kicker">Need More?</span>
                            <h4>Find related website content</h4>
                            <p>Use the website search to find connected events, services, pages, and announcements from the same topic.</p>
                            <form action="search.php" method="get" class="news-sidebar-search">
                                <input type="text" class="form-control" name="q" value="<?php echo htmlspecialchars($news_item['title']); ?>" aria-label="Search related content">
                                <button type="submit" class="primary-btn text-uppercase">Search Site</button>
                            </form>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
