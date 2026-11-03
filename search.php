<?php
// search.php
$body_class = 'page-search';
include 'header.php';

$query = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$results = [];
$seen = [];

if (!function_exists('normalize_search_text')) {
    function normalize_search_text($text) {
        $text = strip_tags((string) $text);
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/\s+/', ' ', $text);
        return trim((string) $text);
    }
}

if (!function_exists('create_search_excerpt')) {
    function create_search_excerpt($text, $query, $radius = 90) {
        $clean_text = normalize_search_text($text);
        if ($clean_text === '') {
            return '';
        }

        $position = stripos($clean_text, $query);
        if ($position === false) {
            return mb_strlen($clean_text) > 180 ? mb_substr($clean_text, 0, 180) . '...' : $clean_text;
        }

        $start = max(0, $position - $radius);
        $excerpt = mb_substr($clean_text, $start, 220);
        if ($start > 0) {
            $excerpt = '...' . ltrim($excerpt);
        }
        if ($start + 220 < mb_strlen($clean_text)) {
            $excerpt .= '...';
        }
        return $excerpt;
    }
}

if (!function_exists('search_score')) {
    function search_score($title, $description, $query) {
        $title = normalize_search_text($title);
        $description = normalize_search_text($description);
        $query = trim((string) $query);
        $score = 0;

        if ($query === '') {
            return $score;
        }

        if (stripos($title, $query) !== false) {
            $score += 100;
        }
        if (stripos($description, $query) !== false) {
            $score += 45;
        }

        $words = preg_split('/\s+/', strtolower($query));
        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }
            if (stripos(strtolower($title), $word) !== false) {
                $score += 18;
            }
            if (stripos(strtolower($description), $word) !== false) {
                $score += 8;
            }
        }

        return $score;
    }
}

if (!function_exists('push_search_result')) {
    function push_search_result(&$results, &$seen, array $item) {
        $key = ($item['type'] ?? 'Item') . '|' . ($item['title'] ?? '') . '|' . ($item['link'] ?? '');
        if (isset($seen[$key])) {
            return;
        }

        $seen[$key] = true;
        $results[] = $item;
    }
}

if (!empty($query)) {
    $search_term = "%{$query}%";

    try {
        $stmt = $pdo->prepare("SELECT id, title, description, event_date, event_time, location FROM calendar_events WHERE title LIKE :query OR description LIKE :query OR location LIKE :query ORDER BY event_date ASC, event_time ASC");
        $stmt->execute(['query' => $search_term]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $event) {
            $meta = [];
            if (!empty($event['event_date'])) {
                $meta[] = date('F j, Y', strtotime($event['event_date']));
            }
            if (!empty($event['event_time']) && $event['event_time'] !== '00:00:00') {
                $meta[] = date('g:i A', strtotime($event['event_time']));
            }
            if (!empty($event['location'])) {
                $meta[] = $event['location'];
            }

            push_search_result($results, $seen, [
                'type' => 'Event',
                'title' => $event['title'],
                'description' => create_search_excerpt($event['description'] ?? '', $query),
                'link' => 'event_detail.php?id=' . (int) $event['id'],
                'meta' => implode(' | ', $meta),
                'score' => search_score($event['title'], ($event['description'] ?? '') . ' ' . ($event['location'] ?? ''), $query) + 30,
            ]);
        }

        $stmt = $pdo->prepare("SELECT id, title, description, created_at FROM news WHERE title LIKE :query OR description LIKE :query ORDER BY created_at DESC");
        $stmt->execute(['query' => $search_term]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $news_item) {
            push_search_result($results, $seen, [
                'type' => 'News',
                'title' => $news_item['title'],
                'description' => create_search_excerpt($news_item['description'] ?? '', $query),
                'link' => 'news_detail.php?id=' . (int) $news_item['id'],
                'meta' => !empty($news_item['created_at']) ? date('F j, Y', strtotime($news_item['created_at'])) : '',
                'score' => search_score($news_item['title'], $news_item['description'] ?? '', $query) + 20,
            ]);
        }

        $stmt = $pdo->prepare("SELECT id, title, description, link_url, link_text FROM services WHERE title LIKE :query OR description LIKE :query ORDER BY display_order ASC, id ASC");
        $stmt->execute(['query' => $search_term]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $service) {
            $service_link = !empty($service['link_url']) ? $service['link_url'] : 'services.php';
            push_search_result($results, $seen, [
                'type' => 'Service',
                'title' => $service['title'],
                'description' => create_search_excerpt($service['description'] ?? '', $query),
                'link' => $service_link,
                'meta' => !empty($service['link_text']) ? $service['link_text'] : 'Open service',
                'score' => search_score($service['title'], $service['description'] ?? '', $query) + 14,
            ]);
        }

        $stmt = $pdo->prepare("SELECT id, title, description, link_url, link_text, category FROM resources WHERE title LIKE :query OR description LIKE :query OR category LIKE :query ORDER BY display_order ASC, id ASC");
        $stmt->execute(['query' => $search_term]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $resource) {
            $resource_link = !empty($resource['link_url']) ? $resource['link_url'] : 'resources.php';
            push_search_result($results, $seen, [
                'type' => 'Resource',
                'title' => $resource['title'],
                'description' => create_search_excerpt(($resource['description'] ?? '') . ' ' . ($resource['category'] ?? ''), $query),
                'link' => $resource_link,
                'meta' => !empty($resource['category']) ? $resource['category'] : 'Library resource',
                'score' => search_score($resource['title'], ($resource['description'] ?? '') . ' ' . ($resource['category'] ?? ''), $query) + 12,
            ]);
        }

        $stmt = $pdo->prepare("SELECT id, title, description, link_url FROM systems WHERE title LIKE :query OR description LIKE :query ORDER BY display_order ASC, id ASC");
        $stmt->execute(['query' => $search_term]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $system) {
            push_search_result($results, $seen, [
                'type' => 'Supporting System',
                'title' => $system['title'],
                'description' => create_search_excerpt($system['description'] ?? '', $query),
                'link' => $system['link_url'],
                'meta' => 'Homepage supporting system',
                'score' => search_score($system['title'], $system['description'] ?? '', $query) + 10,
            ]);
        }

        $stmt = $pdo->prepare("SELECT title, content, slug FROM pages WHERE title LIKE :query OR content LIKE :query ORDER BY title ASC");
        $stmt->execute(['query' => $search_term]);
        $page_routes = [
            'about' => 'about.php',
            'vision-mission' => 'vision-mission.php',
            'library-rules' => 'library-rules.php',
            'plagiarism' => 'plagiarism_check.php',
            'quillbot' => 'quillbot_premium.php',
            'grammarly' => 'grammarly_premium.php',
            'research-support' => 'research-support.php',
        ];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $page) {
            $slug = $page['slug'];
            if (!isset($page_routes[$slug])) {
                continue;
            }

            push_search_result($results, $seen, [
                'type' => 'Page',
                'title' => $page['title'],
                'description' => create_search_excerpt($page['content'] ?? '', $query),
                'link' => $page_routes[$slug],
                'meta' => 'Website page',
                'score' => search_score($page['title'], $page['content'] ?? '', $query) + 16,
            ]);
        }

        $stmt = $pdo->prepare("SELECT name, title FROM team WHERE name LIKE :query OR title LIKE :query ORDER BY display_order ASC, id ASC");
        $stmt->execute(['query' => $search_term]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $member) {
            push_search_result($results, $seen, [
                'type' => 'Library Team',
                'title' => $member['name'],
                'description' => create_search_excerpt($member['title'] ?? '', $query),
                'link' => 'about.php#library-team',
                'meta' => $member['title'],
                'score' => search_score($member['name'], $member['title'] ?? '', $query) + 10,
            ]);
        }

        $stmt = $pdo->prepare("SELECT title, description FROM research_support WHERE title LIKE :query OR description LIKE :query ORDER BY display_order ASC, id ASC");
        $stmt->execute(['query' => $search_term]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $support_item) {
            push_search_result($results, $seen, [
                'type' => 'Research Support',
                'title' => $support_item['title'],
                'description' => create_search_excerpt($support_item['description'] ?? '', $query),
                'link' => 'research-support.php',
                'meta' => 'Research support service',
                'score' => search_score($support_item['title'], $support_item['description'] ?? '', $query) + 12,
            ]);
        }

        $static_pages = [
            ['type' => 'Page', 'title' => 'Latest News', 'description' => 'Latest announcements, notices, and library updates collected in one organized news page.', 'link' => 'news.php'],
            ['type' => 'Page', 'title' => 'Library Membership', 'description' => 'Membership categories, caution deposit, application process, and online membership access.', 'link' => 'membership.php'],
            ['type' => 'Page', 'title' => 'Apply Online for Membership', 'description' => 'Online membership application form for permanent and temporary library membership.', 'link' => 'membership_form.php'],
            ['type' => 'Page', 'title' => 'Contact Us', 'description' => 'Contact details, map, and contact form for MGU Library.', 'link' => 'contact.php'],
            ['type' => 'Page', 'title' => 'Calendar', 'description' => 'Academic calendar, events, and important dates for the library and campus.', 'link' => 'calendar.php'],
            ['type' => 'Page', 'title' => 'Gallery', 'description' => 'Gallery of library events, spaces, facilities, and campus memories.', 'link' => 'gallery.php'],
            ['type' => 'Page', 'title' => 'Print Resources', 'description' => 'Books, theses, journals, and print collection statistics available in the library.', 'link' => 'print_resources.php'],
            ['type' => 'Page', 'title' => 'Open Resources', 'description' => 'Open-access databases, repositories, and freely available scholarly resources.', 'link' => 'open-resources.php'],
            ['type' => 'Page', 'title' => 'Online Journal Archives', 'description' => 'Archive access for journal collections from Cambridge, SAGE, Wiley, and Springer platforms.', 'link' => 'online-journal-archives.php'],
            ['type' => 'Page', 'title' => 'Subscribed Databases', 'description' => 'Subscribed research databases and academic data platforms connected to the library.', 'link' => 'subscribed-databases.php'],
            ['type' => 'Page', 'title' => 'Subscribed E-Books', 'description' => 'Subscribed e-book collections from Cambridge, Springer, Taylor & Francis, and other platforms.', 'link' => 'subscribed-e-books.php'],
            ['type' => 'Page', 'title' => 'ONOS', 'description' => 'One Nation One Subscription access information and guidance for journal usage.', 'link' => 'onos.php'],
            ['type' => 'Page', 'title' => 'DELNET', 'description' => 'Developing Library Network access and related library network support.', 'link' => 'delnet.php'],
            ['type' => 'Page', 'title' => 'MGU Theses', 'description' => 'University theses and research archive access for Mahatma Gandhi University.', 'link' => 'mgu-theses.php'],
        ];

        foreach ($static_pages as $page_item) {
            $score = search_score($page_item['title'], $page_item['description'], $query);
            if ($score > 0) {
                $page_item['meta'] = 'Website page';
                $page_item['score'] = $score + 8;
                $page_item['description'] = create_search_excerpt($page_item['description'], $query);
                push_search_result($results, $seen, $page_item);
            }
        }
    } catch (PDOException $e) {
        $results = [];
        $search_error = 'An error occurred while searching. Please try again later.';
    }
}

usort($results, function ($a, $b) {
    $score_comparison = ($b['score'] ?? 0) <=> ($a['score'] ?? 0);
    if ($score_comparison !== 0) {
        return $score_comparison;
    }
    return strcasecmp($a['title'] ?? '', $b['title'] ?? '');
});
?>

<section class="banner-area relative banner-area-short" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Search Results</h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="search.php">Search</a></p>
            </div>
        </div>
    </div>
</section>

<section class="section-gap">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-sm border-0 mb-5">
                    <div class="card-body p-4">
                        <form action="search.php" method="GET">
                            <div class="input-group">
                                <input type="text" name="q" class="form-control" placeholder="Search pages, events, resources, services, support..." value="<?php echo htmlspecialchars($query); ?>" required>
                                <div class="input-group-append">
                                    <button class="btn btn-primary" type="submit">Search</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (empty($query)): ?>
                    <div class="alert alert-info">Enter a keyword to search across the MGU Library website.</div>
                <?php elseif (!empty($search_error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($search_error); ?></div>
                <?php elseif (!empty($results)): ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                        <h2 class="mb-2 mb-md-0">Results for "<?php echo htmlspecialchars($query); ?>"</h2>
                        <span class="badge badge-light p-2">Found <?php echo count($results); ?> result(s)</span>
                    </div>

                    <div class="search-results-list">
                        <?php foreach ($results as $result): ?>
                            <?php $is_external = preg_match('/^https?:\/\//i', $result['link']); ?>
                            <article class="search-result-item">
                                <div class="d-flex flex-wrap align-items-center mb-2">
                                    <span class="badge badge-primary result-type mr-2"><?php echo htmlspecialchars($result['type']); ?></span>
                                    <?php if (!empty($result['meta'])): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($result['meta']); ?></small>
                                    <?php endif; ?>
                                </div>
                                <h3>
                                    <a href="<?php echo htmlspecialchars($result['link']); ?>"<?php echo $is_external ? ' target="_blank" rel="noopener"' : ''; ?>>
                                        <?php echo htmlspecialchars($result['title']); ?>
                                    </a>
                                </h3>
                                <?php if (!empty($result['description'])): ?>
                                    <p><?php echo htmlspecialchars($result['description']); ?></p>
                                <?php endif; ?>
                                <a class="btn btn-outline-warning btn-sm mt-2" href="<?php echo htmlspecialchars($result['link']); ?>"<?php echo $is_external ? ' target="_blank" rel="noopener"' : ''; ?>>
                                    Open Result
                                </a>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning">No results found for "<?php echo htmlspecialchars($query); ?>". Try another keyword.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
