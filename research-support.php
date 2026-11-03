<?php
// research-support.php
$body_class = 'page-research-support';
include 'header.php';

$support_items = $pdo->query('SELECT * FROM research_support ORDER BY display_order ASC')->fetchAll(PDO::FETCH_ASSOC);

$support_page_defaults = [
    'banner_title' => 'Research Support',
    'intro_kicker' => 'MGU Library Support Desk',
    'intro_heading' => 'Detailed academic support for research, writing, originality, and citation work',
    'intro_text' => 'The library supports students, scholars, and faculty throughout the research lifecycle with focused services for plagiarism awareness, research discovery, citation help, and academic writing tools.',
    'contact_heading' => 'Need help from the library?',
    'contact_text' => 'Use the support pages below or reach the library for assistance with research queries, manuscript preparation, and academic resource guidance.',
    'contact_email' => 'library@mgu.ac.in',
    'contact_phone' => '+91 0481 273 3244',
    'contact_hours' => 'Mon-Sat: 8:30 AM to 12:00 AM',
    'contact_button_text' => 'Contact the Library',
    'tools_heading' => 'Support services and scholarly tools',
    'tools_text' => 'Every major research support page is available here directly, so users can move quickly without searching through the navigation again.',
    'workflow_heading' => 'Simple support workflow for users',
    'additional_heading' => 'Additional research support areas',
    'additional_text' => 'These sections highlight other kinds of library support and can be expanded later from the admin panel.',
];

$support_page = $support_page_defaults;
$support_page_stmt = $pdo->prepare('SELECT title, content FROM pages WHERE slug = ? LIMIT 1');
$support_page_stmt->execute(['research-support']);
$support_page_record = $support_page_stmt->fetch(PDO::FETCH_ASSOC);
if ($support_page_record) {
    $decoded_content = json_decode((string) ($support_page_record['content'] ?? ''), true);
    if (is_array($decoded_content)) {
        foreach ($support_page_defaults as $key => $default_value) {
            if (isset($decoded_content[$key]) && trim((string) $decoded_content[$key]) !== '') {
                $support_page[$key] = $decoded_content[$key];
            }
        }
    } elseif (!empty($support_page_record['title'])) {
        $support_page['intro_heading'] = $support_page_record['title'];
    }
}

if (!function_exists('format_support_description')) {
    function format_support_description($description) {
        $description = trim((string) $description);
        if ($description === '') {
            return ['Our library team provides practical support for research discovery, manuscript preparation, plagiarism awareness, and scholarly communication.'];
        }

        $parts = preg_split("/\R{2,}/", $description);
        $clean_parts = [];
        foreach ($parts as $part) {
            $part = trim(preg_replace("/\R+/", ' ', $part));
            if ($part !== '') {
                $clean_parts[] = $part;
            }
        }

        return !empty($clean_parts) ? $clean_parts : [$description];
    }
}

if (empty($support_items)) {
    $support_items = [
        [
            'title' => 'Plagiarism and Similarity Guidance',
            'description' => 'Get support for plagiarism screening workflows, submission preparation, and best practices for academic integrity across theses, articles, and project reports.',
            'icon' => 'verified',
        ],
        [
            'title' => 'Citation and Reference Support',
            'description' => 'Use library-backed citation resources and writing tools to format references correctly and strengthen scholarly communication.',
            'icon' => 'format_quote',
        ],
        [
            'title' => 'Research Discovery Assistance',
            'description' => 'Find relevant journals, databases, and repositories through focused research support services that save time and improve source quality.',
            'icon' => 'travel_explore',
        ],
    ];
}

$primary_item = $support_items[0] ?? null;
$secondary_items = count($support_items) > 1 ? array_slice($support_items, 1) : [];

$support_tools = [
    [
        'title' => 'Plagiarism Check',
        'description' => 'Submission guidance, thesis screening details, and related verification support.',
        'icon' => 'fact_check',
        'url' => 'plagiarism_check.php',
        'cta' => 'Open Plagiarism Support',
    ],
    [
        'title' => 'Citation Databases',
        'description' => 'Citation intelligence and research visibility tools to strengthen scholarly work.',
        'icon' => 'hub',
        'url' => 'citation_databases.php',
        'cta' => 'Browse Citation Tools',
    ],
    [
        'title' => 'QuillBot Premium',
        'description' => 'Writing refinement support for drafting, paraphrasing, and improving clarity.',
        'icon' => 'edit_note',
        'url' => 'quillbot_premium.php',
        'cta' => 'Use QuillBot',
    ],
    [
        'title' => 'Grammarly Premium',
        'description' => 'Language enhancement support for academic writing, proofreading, and polishing.',
        'icon' => 'spellcheck',
        'url' => 'grammarly_premium.php',
        'cta' => 'Use Grammarly',
    ],
];

$support_process = [
    [
        'step' => '01',
        'title' => 'Choose the right support path',
        'description' => 'Start with plagiarism guidance, citation support, or writing tools depending on your current research stage.',
    ],
    [
        'step' => '02',
        'title' => 'Prepare your files or query',
        'description' => 'Keep your manuscript, thesis, draft, or question ready so the library can guide you quickly and accurately.',
    ],
    [
        'step' => '03',
        'title' => 'Get assisted with the next action',
        'description' => 'Use the linked support pages, required forms, payment steps, or library contact support to complete the process.',
    ],
];
?>

<section class="about-banner relative">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white"><?php echo htmlspecialchars($support_page['banner_title']); ?></h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="research-support.php"> Research Support</a></p>
            </div>
        </div>
    </div>
</section>

<section class="support-section section-gap">
    <div class="container">
        <div class="support-shell">
            <div class="support-intro-grid">
                <div class="support-intro-card">
                    <span class="support-kicker"><?php echo htmlspecialchars($support_page['intro_kicker']); ?></span>
                    <h2><?php echo htmlspecialchars($support_page['intro_heading']); ?></h2>
                    <p><?php echo htmlspecialchars($support_page['intro_text']); ?></p>
                    <div class="support-stat-list">
                        <div class="support-stat">
                            <strong><?php echo count($support_tools); ?></strong>
                            <span>Support Paths</span>
                        </div>
                        <div class="support-stat">
                            <strong><?php echo count($support_items); ?></strong>
                            <span>Detailed Support Areas</span>
                        </div>
                        <div class="support-stat">
                            <strong>24/7</strong>
                            <span>Digital Tool Access</span>
                        </div>
                    </div>
                </div>

                <div class="support-contact-card">
                    <h3><?php echo htmlspecialchars($support_page['contact_heading']); ?></h3>
                    <p><?php echo htmlspecialchars($support_page['contact_text']); ?></p>
                    <ul class="support-contact-list">
                        <li><i class="fa fa-envelope"></i> <?php echo htmlspecialchars($support_page['contact_email']); ?></li>
                        <li><i class="fa fa-phone"></i> <?php echo htmlspecialchars($support_page['contact_phone']); ?></li>
                        <li><i class="fa fa-clock-o"></i> <?php echo htmlspecialchars($support_page['contact_hours']); ?></li>
                    </ul>
                    <a href="contact.php" class="support-primary-link"><?php echo htmlspecialchars($support_page['contact_button_text']); ?> <span class="lnr lnr-arrow-right"></span></a>
                </div>
            </div>

            <div class="support-tools-panel">
                <div class="support-panel-heading">
                    <span class="support-kicker">Quick Access</span>
                    <h2><?php echo htmlspecialchars($support_page['tools_heading']); ?></h2>
                    <p><?php echo htmlspecialchars($support_page['tools_text']); ?></p>
                </div>
                <div class="support-tools-grid">
                    <?php foreach ($support_tools as $tool): ?>
                    <a href="<?php echo htmlspecialchars($tool['url']); ?>" class="support-tool-card">
                        <span class="support-tool-icon material-icons-outlined"><?php echo htmlspecialchars($tool['icon']); ?></span>
                        <div class="support-tool-content">
                            <h3><?php echo htmlspecialchars($tool['title']); ?></h3>
                            <p><?php echo htmlspecialchars($tool['description']); ?></p>
                            <span class="support-tool-link"><?php echo htmlspecialchars($tool['cta']); ?> <span class="lnr lnr-arrow-right"></span></span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($primary_item): ?>
            <div class="support-detail-grid">
                <article class="support-feature-card">
                    <div class="support-feature-head">
                        <span class="support-feature-icon material-icons-outlined"><?php echo htmlspecialchars($primary_item['icon'] ?: 'biotech'); ?></span>
                        <div>
                            <span class="support-kicker">Featured Support Area</span>
                            <h2><?php echo htmlspecialchars($primary_item['title']); ?></h2>
                        </div>
                    </div>
                    <div class="support-feature-body">
                        <?php foreach (format_support_description($primary_item['description']) as $paragraph): ?>
                        <p><?php echo htmlspecialchars($paragraph); ?></p>
                        <?php endforeach; ?>
                    </div>
                </article>

                <aside class="support-process-card">
                    <span class="support-kicker">How It Works</span>
                    <h3><?php echo htmlspecialchars($support_page['workflow_heading']); ?></h3>
                    <div class="support-process-list">
                        <?php foreach ($support_process as $process): ?>
                        <div class="support-process-step">
                            <span class="support-process-number"><?php echo htmlspecialchars($process['step']); ?></span>
                            <div>
                                <h4><?php echo htmlspecialchars($process['title']); ?></h4>
                                <p><?php echo htmlspecialchars($process['description']); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </aside>
            </div>
            <?php endif; ?>

            <?php if (!empty($secondary_items)): ?>
            <div class="support-secondary-wrap">
                <div class="support-panel-heading">
                    <span class="support-kicker">More Guidance</span>
                    <h2><?php echo htmlspecialchars($support_page['additional_heading']); ?></h2>
                    <p><?php echo htmlspecialchars($support_page['additional_text']); ?></p>
                </div>
                <div class="row">
                    <?php foreach ($secondary_items as $item): ?>
                    <div class="col-lg-6 mb-4 d-flex">
                        <article class="support-secondary-card">
                            <div class="support-secondary-header">
                                <span class="support-secondary-icon material-icons-outlined"><?php echo htmlspecialchars($item['icon'] ?: 'biotech'); ?></span>
                                <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                            </div>
                            <div class="support-secondary-body">
                                <?php foreach (format_support_description($item['description']) as $paragraph): ?>
                                <p><?php echo htmlspecialchars($paragraph); ?></p>
                                <?php endforeach; ?>
                            </div>
                        </article>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
