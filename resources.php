<?php
// resources.php
$body_class = 'page-resources';
include 'header.php';
$page_data = get_page_content('resources');

// Fetch all resource items from the database
$resources = $pdo->query('SELECT * FROM resources ORDER BY display_order ASC')->fetchAll(PDO::FETCH_ASSOC);

if (!function_exists('classify_resource_category')) {
    function classify_resource_category(array $resource) {
        $haystack = strtolower(($resource['title'] ?? '') . ' ' . ($resource['description'] ?? '') . ' ' . ($resource['link_url'] ?? ''));

        if (strpos($haystack, 'thes') !== false || strpos($haystack, 'repository') !== false) {
            return 'Research Archive';
        }

        if (strpos($haystack, 'remote') !== false || strpos($haystack, 'off-campus') !== false || strpos($haystack, 'login') !== false) {
            return 'Remote Access';
        }

        if (strpos($haystack, 'journal') !== false) {
            return 'Scholarly Journals';
        }

        if (strpos($haystack, 'database') !== false || strpos($haystack, 'data') !== false) {
            return 'Database Access';
        }

        if (strpos($haystack, 'catalogue') !== false || strpos($haystack, 'opac') !== false || strpos($haystack, 'search') !== false) {
            return 'Discovery Tool';
        }

        if (strpos($haystack, 'newspaper') !== false || strpos($haystack, 'magazine') !== false) {
            return 'Reading Collection';
        }

        return 'Digital Resource';
    }
}

if (!function_exists('get_resource_host_label')) {
    function get_resource_host_label($url) {
        $url = trim((string) $url);
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) {
            return $url !== '' && $url !== '#' ? 'MGU Library' : 'Library Access';
        }

        $host = preg_replace('/^www\./', '', $host);
        return strtoupper($host);
    }
}

if (!function_exists('resource_fallback_map')) {
    function resource_fallback_map() {
        return [
            'empire online' => ['url' => 'subscribed-databases.php', 'text' => 'View Database Details'],
            'ieee dataport' => ['url' => 'subscribed-databases.php', 'text' => 'View Database Details'],
            'cambridge university press ebooks' => ['url' => 'subscribed-e-books.php', 'text' => 'View E-Books'],
            'springer ebooks' => ['url' => 'subscribed-e-books.php', 'text' => 'View E-Books'],
            'taylor francis ebooks' => ['url' => 'subscribed-e-books.php', 'text' => 'View E-Books'],
            'cambridge university press journals' => ['url' => 'online-journal-archives.php', 'text' => 'View Journal Archives'],
            'sage publishers' => ['url' => 'online-journal-archives.php', 'text' => 'View Journal Archives'],
            'academic journals' => ['url' => 'open-resources.php', 'text' => 'View Open Resources'],
            'internet archive' => ['url' => 'open-resources.php', 'text' => 'View Open Resources'],
            'mahatma gandhi university online theses library' => ['url' => 'mgu-theses.php', 'text' => 'Open Thesis Access'],
            'developing library network' => ['url' => 'delnet.php', 'text' => 'Open DELNET'],
            'delnet' => ['url' => 'delnet.php', 'text' => 'Open DELNET'],
        ];
    }
}

if (!function_exists('resource_key_from_item')) {
    function resource_key_from_item(array $resource) {
        $title = strtolower(trim((string) ($resource['title'] ?? '')));
        $description = strtolower(trim((string) ($resource['description'] ?? '')));

        if (strpos($title, 'cambridge university press') !== false && strpos($description, 'journal') !== false) {
            return 'cambridge university press journals';
        }

        if (strpos($title, 'cambridge university press') !== false) {
            return 'cambridge university press ebooks';
        }

        if (strpos($title, 'springer') !== false && strpos($description, 'ebook') !== false) {
            return 'springer ebooks';
        }

        if ((strpos($title, 'taylor') !== false || strpos($title, 'francis') !== false) && strpos($description, 'ebook') !== false) {
            return 'taylor francis ebooks';
        }

        return preg_replace('/\s+/', ' ', $title);
    }
}

if (!function_exists('resolve_resource_link')) {
    function resolve_resource_link(array $resource) {
        $url = trim((string) ($resource['link_url'] ?? ''));
        $link_text = trim((string) ($resource['link_text'] ?? ''));
        $fallback = resource_fallback_map();
        $key = resource_key_from_item($resource);

        if ($url === '' || $url === '#') {
            if (isset($fallback[$key])) {
                $url = $fallback[$key]['url'];
                if ($link_text === '' || strtolower($link_text) === 'access resource') {
                    $link_text = $fallback[$key]['text'];
                }
            }
        }

        if ($link_text === '') {
            $link_text = 'Open Resource';
        }

        return [
            'url' => $url !== '' ? $url : 'resources.php',
            'text' => $link_text,
            'external' => (bool) preg_match('/^https?:\/\//i', $url),
        ];
    }
}

// If the database is empty, use this sample data as a placeholder.
// You can manage this content from your admin panel.
if (empty($resources)) {
    $resources = [
        [
            'icon' => 'menu_book',
            'title' => 'E-Journals',
            'description' => 'Access thousands of scholarly journals from leading publishers like IEEE, Springer, Taylor & Francis, and Oxford University Press through the e-Shodh Sindhu consortium.',
            'link_url' => 'https://ess.inflibnet.ac.in/',
            'link_text' => 'Access Journals'
        ],
        [
            'icon' => 'storage',
            'title' => 'Databases',
            'description' => 'Explore specialized databases for in-depth research, including EBSCO (Academic Search Premier), Manupatra, SCC Online, and Indiastat for comprehensive data.',
            'link_url' => '#',
            'link_text' => 'Browse Databases'
        ],
        [
            'icon' => 'school',
            'title' => 'MGU Online Theses',
            'description' => 'Access the full text of doctoral theses submitted to Mahatma Gandhi University through our digital thesis repository, a valuable resource for researchers.',
            'link_url' => 'http://www.mgutheses.in/',
            'link_text' => 'Search Theses'
        ],
        [
            'icon' => 'public',
            'title' => 'Off-Campus Access (Remote)',
            'description' => 'Faculty members and students can seamlessly access all our subscribed electronic resources from outside the university campus using their login credentials.',
            'link_url' => 'https://idp.mgu.ac.in/',
            'link_text' => 'Login for Remote Access'
        ],
        [
            'icon' => 'find_in_page',
            'title' => 'Online Public Access Catalogue (OPAC)',
            'description' => 'Search our library\'s extensive physical collection of books, print journals, and other materials to locate items on the shelves.',
            'link_url' => 'http://mgucat.mgu.ac.in/',
            'link_text' => 'Search the Catalogue'
        ],
        [
            'icon' => 'article',
            'title' => 'E-Newspapers & Magazines',
            'description' => 'Read popular worldwide magazines and newspapers on our digital platform. This service is available through the campus Wi-Fi network.',
            'link_url' => '#',
            'link_text' => 'Start Reading'
        ],
    ];
}

$resource_count = count($resources);
$category_count = count(array_unique(array_map('classify_resource_category', $resources)));
$featured_resource = $resource_count > 0 ? $resources[0] : null;
$resource_cards = $featured_resource ? array_slice($resources, 1) : [];
$featured_link = $featured_resource ? resolve_resource_link($featured_resource) : null;
$resource_shortcuts = [
    [
        'title' => 'Subscribed Databases',
        'description' => 'Access premium research databases and discipline-specific knowledge sources.',
        'url' => 'subscribed-databases.php',
        'icon' => 'dns',
    ],
    [
        'title' => 'Subscribed E-Books',
        'description' => 'Explore academic e-book collections from major publishers and platforms.',
        'url' => 'subscribed-e-books.php',
        'icon' => 'library_books',
    ],
    [
        'title' => 'Journal Archives',
        'description' => 'Browse archived journals and backfiles for long-term research support.',
        'url' => 'online-journal-archives.php',
        'icon' => 'auto_stories',
    ],
    [
        'title' => 'Open Resources',
        'description' => 'Find open-access databases, repositories, and digital collections.',
        'url' => 'open-resources.php',
        'icon' => 'public',
    ],
    [
        'title' => 'MGU Theses',
        'description' => 'Reach the university theses collection and related research outputs.',
        'url' => 'mgu-theses.php',
        'icon' => 'school',
    ],
    [
        'title' => 'DELNET',
        'description' => 'Use inter-library and networked resource support through DELNET.',
        'url' => 'delnet.php',
        'icon' => 'hub',
    ],
];
?>

<style>
    .modern-resources-wrap {
        background-color: #f4f7f6;
        padding-bottom: 80px;
    }
    .modern-resources-wrap .section-gap {
        padding: 80px 0;
    }
    
    /* Modern Card Styles */
    .modern-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid rgba(0,0,0,0.05);
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        transition: all 0.3s ease;
        height: 100%;
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    .modern-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    .modern-card-body {
        padding: 2.5rem 2rem;
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    
    /* Icons */
    .icon-box {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        background: rgba(248, 182, 0, 0.15); /* #f8b600 with opacity */
        color: #f8b600;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 1.5rem;
    }
    
    /* Typography */
    .card-title {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 1rem;
        color: #2c3e50;
    }
    .card-text {
        color: #6c757d;
        line-height: 1.6;
        margin-bottom: 1.5rem;
        flex: 1;
    }
    
    /* Badges */
    .badge-modern {
        background: #e9ecef;
        color: #495057;
        font-weight: 600;
        padding: 0.4em 1em;
        border-radius: 20px;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .badge-primary-light {
        background: rgba(248, 182, 0, 0.15);
        color: #d39e00; /* slightly darker yellow for text contrast */
    }

    /* Buttons */
    .btn-modern {
        background: #f8b600;
        color: #fff;
        border-radius: 30px;
        padding: 10px 25px;
        font-weight: 500;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: none;
        width: fit-content;
    }
    .btn-modern:hover {
        background: #e0a800;
        color: #fff;
        box-shadow: 0 4px 10px rgba(248, 182, 0, 0.3);
        text-decoration: none;
    }
    .btn-modern span {
        margin-left: 8px;
        font-size: 1.1em;
    }
    
    .btn-outline-modern {
        background: transparent;
        color: #d39e00;
        border: 2px solid #f8b600;
        border-radius: 30px;
        padding: 10px 25px;
        font-weight: 600;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 100%;
    }
    .btn-outline-modern:hover {
        background: #f8b600;
        color: #fff;
        text-decoration: none;
    }
    .btn-outline-modern span {
        margin-left: 8px;
    }

    /* Stats */
    .stats-container {
        display: flex;
        flex-wrap: wrap;
        gap: 2rem;
        margin-top: 2.5rem;
        padding-top: 1.5rem;
        border-top: 1px solid #e9ecef;
    }
    .stat-item h3 {
        font-size: 2.5rem;
        font-weight: 800;
        color: #f8b600;
        margin-bottom: 0;
        line-height: 1;
    }
    .stat-item p {
        color: #6c757d;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-top: 5px;
        margin-bottom: 0;
        font-weight: 600;
    }

    /* Section Titles */
    .section-title {
        font-size: 2.2rem;
        font-weight: 800;
        color: #2c3e50;
        margin-bottom: 1rem;
    }
    .section-subtitle {
        color: #6c757d;
        font-size: 1.1rem;
        margin-bottom: 3rem;
        max-width: 700px;
        line-height: 1.6;
    }
    
    /* Guide List */
    .guide-list {
        list-style: none;
        padding-left: 0;
        margin-top: 1.5rem;
    }
    .guide-list li {
        position: relative;
        padding-left: 40px;
        margin-bottom: 18px;
        color: #495057;
        line-height: 1.6;
        font-weight: 500;
    }
    .guide-list li .material-icons-outlined {
        position: absolute;
        left: 0;
        top: 0;
        color: #f8b600;
        font-size: 24px;
        background: rgba(248, 182, 0, 0.15);
        border-radius: 50%;
        padding: 4px;
    }

    /* Card Header Area */
    .resource-header-area {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    .resource-source-text {
        font-size: 0.75rem;
        color: #adb5bd;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 1px;
        text-align: right;
        max-width: 45%;
    }

    /* Featured Resource */
    .featured-resource {
        background: #fff;
        border-radius: 16px;
        padding: 2.5rem 3rem;
        margin-bottom: 4rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 2rem;
        box-shadow: 0 10px 30px rgba(248, 182, 0, 0.08);
        border: 1px solid rgba(248, 182, 0, 0.2);
        border-left: 6px solid #f8b600;
    }
    @media (max-width: 991px) {
        .featured-resource {
            flex-direction: column;
            align-items: flex-start;
            padding: 2rem;
        }
        .featured-resource .featured-action {
            width: 100%;
            text-align: left;
            margin-top: 1rem;
        }
    }
    .featured-resource-content {
        flex: 1;
    }
    .featured-resource .card-title {
        color: #2c3e50;
        font-size: 1.7rem;
        margin-bottom: 0.8rem;
        font-weight: 800;
    }
    .featured-resource .card-text {
        color: #6c757d;
        font-size: 1.05rem;
        margin-bottom: 0;
        line-height: 1.6;
        max-width: 800px;
    }
    .featured-resource .badge-modern {
        background: rgba(248, 182, 0, 0.15);
        color: #d39e00;
        border: none;
        margin-bottom: 0;
        display: inline-block;
    }
    .featured-resource .featured-action {
        flex-shrink: 0;
    }
    .featured-resource .btn-modern {
        background: #f8b600;
        color: #fff;
        font-weight: 700;
        padding: 12px 35px;
    }
    .featured-resource .btn-modern:hover {
        background: #e0a800;
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(248, 182, 0, 0.3);
    }

    /* Intro Section */
    .intro-section {
        background: #fff;
        border-radius: 16px;
        padding: 4rem;
        margin-bottom: 5rem;
        box-shadow: 0 10px 30px rgba(0,0,0,0.03);
        border: 1px solid rgba(0,0,0,0.04);
    }
    
    /* Shortcut Card */
    .shortcut-card {
        background: #fff;
        border-radius: 12px;
        padding: 1.8rem;
        display: flex;
        align-items: center;
        text-decoration: none;
        color: inherit;
        border: 1px solid rgba(0,0,0,0.05);
        border-left: 4px solid #f8b600;
        transition: all 0.3s ease;
        height: 100%;
    }
    .shortcut-card:hover {
        transform: translateX(5px);
        box-shadow: 0 8px 25px rgba(248, 182, 0, 0.15);
        text-decoration: none;
        border-left-color: #e0a800;
    }
    .shortcut-icon {
        font-size: 2.2rem;
        color: #f8b600;
        margin-right: 1.5rem;
        background: rgba(248, 182, 0, 0.1);
        padding: 15px;
        border-radius: 12px;
    }
    .shortcut-content {
        flex: 1;
    }
    .shortcut-content h4 {
        font-size: 1.15rem;
        font-weight: 700;
        margin-bottom: 0.3rem;
        color: #2c3e50;
    }
    .shortcut-content p {
        font-size: 0.9rem;
        color: #6c757d;
        margin-bottom: 0;
        line-height: 1.5;
    }
    .shortcut-arrow {
        color: #ced4da;
        font-size: 1.2rem;
        transition: color 0.3s ease;
    }
    .shortcut-card:hover .shortcut-arrow {
        color: #f8b600;
    }
</style>

<!-- start banner Area -->
<section class="about-banner relative">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Library Resources</h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> Resources <span class="lnr lnr-arrow-right"></span> <a href="resources.php"> E-Resources</a></p>
            </div>
        </div>
    </div>
</section>
<!-- End banner Area -->

<div class="modern-resources-wrap" id="digital-knowledge-centre">
    <div class="container section-gap">
        <?php if ($page_data): ?>
            <div class="row mb-5">
                <div class="col-lg-12">
                    <?php echo $page_data['content']; ?>
                </div>
            </div>
        <?php else: ?>
        <!-- Intro Section -->
        <div class="intro-section">
            <div class="row align-items-center">
                <div class="col-lg-6 mb-5 mb-lg-0 pr-lg-5">
                    <span class="badge-modern badge-primary-light mb-3 d-inline-block">Digital Knowledge Hub</span>
                    <h2 class="section-title">Library resources arranged for quick academic access</h2>
                    <p class="text-muted" style="font-size: 1.15rem; line-height: 1.8;">
                        Explore databases, journals, catalogues, theses, and remote access tools through a cleaner
                        library portal designed to help students, scholars, and faculty reach the right source faster.
                    </p>
                    <div class="stats-container">
                        <div class="stat-item">
                            <h3><?php echo str_pad($resource_count, 2, '0', STR_PAD_LEFT); ?></h3>
                            <p>Resource Links</p>
                        </div>
                        <div class="stat-item">
                            <h3><?php echo str_pad($category_count, 2, '0', STR_PAD_LEFT); ?></h3>
                            <p>Access Types</p>
                        </div>
                        <div class="stat-item">
                            <h3>24/7</h3>
                            <p>Online Reach</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="modern-card bg-light border-0" style="box-shadow: none; border-radius: 16px;">
                        <div class="modern-card-body p-5">
                            <h4 class="card-title mb-4" style="font-size: 1.4rem;">How to use this page</h4>
                            <ul class="guide-list">
                                <li>
                                    <span class="material-icons-outlined">check</span>
                                    Open subscribed journals and research databases from a single place.
                                </li>
                                <li>
                                    <span class="material-icons-outlined">check</span>
                                    Use discovery tools like OPAC and theses access for faster academic search.
                                </li>
                                <li>
                                    <span class="material-icons-outlined">check</span>
                                    Choose remote-access resources when you are outside the university campus.
                                </li>
                            </ul>
                            <div class="d-flex align-items-center mt-4 p-4 bg-white rounded shadow-sm">
                                <span class="material-icons-outlined text-warning mr-3" style="font-size: 28px;">tips_and_updates</span>
                                <p class="mb-0 text-muted" style="font-size: 0.95rem; font-weight: 500;">Each card highlights the resource type, source, and direct action link.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Featured Resource -->
        <?php if ($featured_resource): ?>
        <div class="featured-resource">
            <div class="featured-resource-content">
                <div class="d-flex align-items-center mb-3">
                    <div class="icon-box m-0 mr-3" style="width: 50px; height: 50px; font-size: 24px; background: rgba(248,182,0,0.15); color: #f8b600; box-shadow: none;">
                        <span class="material-icons-outlined"><?php echo htmlspecialchars($featured_resource['icon']); ?></span>
                    </div>
                    <div>
                        <span class="badge-modern mb-1"><?php echo htmlspecialchars(classify_resource_category($featured_resource)); ?></span>
                        <div class="text-muted text-uppercase font-weight-bold" style="font-size: 0.75rem; letter-spacing: 1px;">
                            <?php echo htmlspecialchars(get_resource_host_label($featured_link['url'])); ?> &bull; Featured
                        </div>
                    </div>
                </div>
                <h3 class="card-title"><?php echo htmlspecialchars($featured_resource['title']); ?></h3>
                <p class="card-text"><?php echo htmlspecialchars($featured_resource['description']); ?></p>
            </div>
            <div class="featured-action">
                <a href="<?php echo htmlspecialchars($featured_link['url']); ?>"<?php echo $featured_link['external'] ? ' target="_blank" rel="noopener"' : ''; ?> class="btn-modern">
                    <?php echo htmlspecialchars($featured_link['text']); ?>
                    <span class="lnr lnr-arrow-right"></span>
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- Shortcuts Grid -->
        <div class="row mb-5 pb-4">
            <?php foreach ($resource_shortcuts as $shortcut): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <a class="shortcut-card" href="<?php echo htmlspecialchars($shortcut['url']); ?>">
                    <span class="shortcut-icon material-icons-outlined"><?php echo htmlspecialchars($shortcut['icon']); ?></span>
                    <div class="shortcut-content">
                        <h4><?php echo htmlspecialchars($shortcut['title']); ?></h4>
                        <p><?php echo htmlspecialchars($shortcut['description']); ?></p>
                    </div>
                    <span class="shortcut-arrow lnr lnr-arrow-right pl-2"></span>
                </a>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Resources Grid -->
        <div class="text-center mb-5">
            <span class="badge-modern badge-primary-light mb-3 d-inline-block">Browse Collection</span>
            <h2 class="section-title mb-3">Electronic resources for study, teaching, and research</h2>
            <p class="section-subtitle mx-auto">Well-spaced cards and direct links help users find the right resource without scanning through clutter.</p>
        </div>

        <div class="row">
            <?php if (!empty($resource_cards)): ?>
                <?php foreach ($resource_cards as $resource): ?>
                <?php $resolved_link = resolve_resource_link($resource); ?>
                <div class="col-lg-4 col-md-6 mb-4 d-flex">
                    <article class="modern-card w-100">
                        <div class="modern-card-body">
                            <div class="resource-header-area">
                                <div class="d-flex align-items-center">
                                    <div class="icon-box m-0 mr-3" style="width: 50px; height: 50px; font-size: 24px;">
                                        <span class="material-icons-outlined"><?php echo htmlspecialchars($resource['icon']); ?></span>
                                    </div>
                                    <span class="badge-modern bg-light"><?php echo htmlspecialchars(classify_resource_category($resource)); ?></span>
                                </div>
                                <span class="resource-source-text"><?php echo htmlspecialchars(get_resource_host_label($resource['link_url'])); ?></span>
                            </div>
                            
                            <h3 class="card-title mt-2"><?php echo htmlspecialchars($resource['title']); ?></h3>
                            <p class="card-text"><?php echo htmlspecialchars($resource['description']); ?></p>
                            <div class="mt-auto pt-4">
                                <a href="<?php echo htmlspecialchars($resolved_link['url']); ?>"<?php echo $resolved_link['external'] ? ' target="_blank" rel="noopener"' : ''; ?> class="btn-outline-modern">
                                    <?php echo htmlspecialchars($resolved_link['text']); ?>
                                    <span class="lnr lnr-arrow-right"></span>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
                <?php endforeach; ?>
            <?php elseif ($featured_resource): ?>
                <div class="col-12">
                    <div class="p-5 text-center bg-white rounded shadow-sm border">
                        <p class="mb-0 text-muted">The featured resource above is currently the only active item in this section.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-12">
                    <div class="p-5 text-center bg-white rounded shadow-sm border">
                        <span class="material-icons-outlined text-muted" style="font-size: 48px; margin-bottom: 15px;">inventory_2</span>
                        <p class="mb-0 text-muted" style="font-size: 1.1rem;">No resources have been added yet. Please check back soon.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include 'footer.php'; ?>