<?php
// news.php
$body_class = 'page-news';
include 'header.php';

$news_items = [];

try {
    $news_items = $pdo->query('SELECT * FROM news ORDER BY created_at DESC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $news_items = [];
}

$featured_news = $news_items[0] ?? null;

if (!function_exists('news_excerpt')) {
    function news_excerpt($text, $limit = 180) {
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)));
        if ($clean === '') {
            return '';
        }
        if (mb_strlen($clean) <= $limit) {
            return $clean;
        }
        return rtrim(mb_substr($clean, 0, $limit - 3)) . '...';
    }
}
?>

<section class="banner-area relative banner-area-short" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Latest News</h1>
                <p class="text-white link-nav"><a href="index.php">Home</a> <span class="lnr lnr-arrow-right"></span> <a href="news.php">News</a></p>
            </div>
        </div>
    </div>
</section>

<section class="news-hub-section section-gap">
    <div class="container">
        <div class="news-hub-shell">
            <div class="news-hub-intro">
                <span class="news-kicker">MGU Library Updates</span>
                <h2>Announcements, activities, and important library notices</h2>
                <p>Browse the latest library updates in one place. The newest item is highlighted first, and older notices remain available below for quick reference.</p>
            </div>

            <?php if ($featured_news): ?>
                <div class="featured-news-panel">
                    <div class="row align-items-stretch">
                        <div class="col-lg-6">
                            <div class="featured-news-media">
                                <?php if (!empty($featured_news['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($featured_news['image']); ?>" alt="<?php echo htmlspecialchars($featured_news['title']); ?>">
                                <?php else: ?>
                                    <div class="featured-news-placeholder">
                                        <span class="material-icons-outlined" aria-hidden="true">campaign</span>
                                        <strong>Latest Library Update</strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="featured-news-content">
                                <span class="featured-news-badge">Featured Update</span>
                                <h3><?php echo htmlspecialchars($featured_news['title']); ?></h3>
                                <div class="featured-news-meta">
                                    <span><i class="fa fa-calendar"></i> <?php echo !empty($featured_news['created_at']) ? date('F j, Y', strtotime($featured_news['created_at'])) : 'Recent update'; ?></span>
                                </div>
                                <p><?php echo htmlspecialchars(news_excerpt($featured_news['description'] ?? '', 260)); ?></p>
                                <div class="featured-news-actions">
                                    <a href="news_detail.php?id=<?php echo (int) $featured_news['id']; ?>" class="primary-btn text-uppercase">Read Full News</a>
                                    <a href="search.php?q=<?php echo urlencode($featured_news['title']); ?>" class="secondary-link">Search related content</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="news-list-head">
                <div>
                    <span class="news-kicker">News Archive</span>
                    <h3>All recent notices</h3>
                </div>
                <p>Each news card opens the full update with image, description, and related recent news.</p>
            </div>

            <?php if (!empty($news_items)): ?>
                <div class="row news-card-grid">
                    <?php foreach ($news_items as $item): ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <article class="news-summary-card">
                                <a class="news-summary-media" href="news_detail.php?id=<?php echo (int) $item['id']; ?>">
                                    <?php if (!empty($item['image'])): ?>
                                        <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" class="img-fluid">
                                    <?php else: ?>
                                        <div class="news-summary-placeholder">
                                            <span class="material-icons-outlined" aria-hidden="true">article</span>
                                        </div>
                                    <?php endif; ?>
                                </a>
                                <div class="news-summary-body">
                                    <div class="news-summary-meta">
                                        <span><i class="fa fa-clock-o"></i> <?php echo !empty($item['created_at']) ? date('M j, Y', strtotime($item['created_at'])) : 'Recent'; ?></span>
                                    </div>
                                    <h4><a href="news_detail.php?id=<?php echo (int) $item['id']; ?>"><?php echo htmlspecialchars($item['title']); ?></a></h4>
                                    <p><?php echo htmlspecialchars(news_excerpt($item['description'] ?? '', 135)); ?></p>
                                    <a href="news_detail.php?id=<?php echo (int) $item['id']; ?>" class="news-read-link">Read update <span class="lnr lnr-arrow-right"></span></a>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">No news items have been published yet.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
