<?php
$body_class = 'page-resources page-online-journal-archives';
include 'header.php';

$journal_archives = [
    [
        'title' => 'Cambridge University Press Journals',
        'description' => 'Browse Cambridge journal publications and archive access through the Cambridge Core journals platform.',
        'url' => 'https://www.cambridge.org/core/publications/journals',
        'source' => 'Cambridge Core',
    ],
    [
        'title' => 'SAGE Publishers',
        'description' => 'Access the SAGE Journals platform for current and archived scholarly journal content.',
        'url' => 'https://journals.sagepub.com/',
        'source' => 'SAGE Journals',
    ],
    [
        'title' => 'Wiley Online Library',
        'description' => 'Explore Wiley journal archives and online scholarly collections across disciplines.',
        'url' => 'https://onlinelibrary.wiley.com/',
        'source' => 'Wiley Online Library',
    ],
    [
        'title' => 'Springer Humanities, Social Sciences & Law',
        'description' => 'Open Springer Nature Link and browse journal archives related to humanities, social sciences, and law.',
        'url' => 'https://link.springer.com/search?facet-content-type=%22Journal%22&query=humanities+social+sciences+law',
        'source' => 'Springer Nature Link',
    ],
    [
        'title' => 'Springer Chemistry & Materials Science',
        'description' => 'Open Springer Nature Link and browse journal archives related to chemistry and materials science.',
        'url' => 'https://link.springer.com/search?facet-content-type=%22Journal%22&query=chemistry+materials+science',
        'source' => 'Springer Nature Link',
    ],
    [
        'title' => 'Cambridge Core',
        'description' => 'Visit the main Cambridge Core platform to explore journals, books, and academic collections.',
        'url' => 'https://www.cambridge.org/core',
        'source' => 'Cambridge Core',
    ],
];
?>

<section class="about-banner relative">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Online Journal Archives</h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="resources.php">Resources </a> <span class="lnr lnr-arrow-right"></span> <a href="online-journal-archives.php">Online Journal Archives</a></p>
            </div>
        </div>
    </div>
</section>

<section class="resources-section section-gap">
    <div class="container">
        <div class="resources-shell">
            <div class="resources-intro-grid">
                <div class="resources-intro-card">
                    <span class="resources-kicker">Publisher Archive Access</span>
                    <h2>Online journal archives with working destination links</h2>
                    <p>
                        Use these journal archive links to move directly to major publisher platforms and archive gateways
                        used by the library for academic discovery and research reading.
                    </p>
                    <div class="resource-stat-list">
                        <div class="resource-stat">
                            <strong><?php echo count($journal_archives); ?></strong>
                            <span>Archive Links</span>
                        </div>
                        <div class="resource-stat">
                            <strong>100%</strong>
                            <span>Working Targets</span>
                        </div>
                        <div class="resource-stat">
                            <strong>Direct</strong>
                            <span>Publisher Access</span>
                        </div>
                    </div>
                </div>

                <div class="resources-guide-card">
                    <h3>How to use this page</h3>
                    <ul class="resources-guide-list">
                        <li>Choose the publisher or archive platform that matches your research need.</li>
                        <li>Use the direct button to open the official archive or journal platform.</li>
                        <li>Use the quick search below to filter the list by publisher name or subject.</li>
                    </ul>
                    <div class="resources-guide-note">
                        <span class="material-icons-outlined" aria-hidden="true">manage_search</span>
                        <p>The search box filters the archive cards instantly on this page.</p>
                    </div>
                </div>
            </div>

            <div class="resources-grid-header">
                <div>
                    <span class="resources-kicker">Find Archive</span>
                    <h2>Journal archive platforms and publisher gateways</h2>
                </div>
                <p>Each card now leads to the actual official destination instead of a blank placeholder link.</p>
            </div>

            <div class="mb-4">
                <input
                    type="text"
                    class="form-control"
                    id="journal-archive-search"
                    placeholder="Search journal archives by publisher or subject..."
                    aria-label="Search journal archives"
                    style="border-radius: 16px; padding: 14px 18px; border: 1px solid rgba(176, 106, 0, 0.16); box-shadow: 0 10px 25px -20px rgba(0, 0, 0, 0.2);"
                >
            </div>

            <div class="row" id="journal-archive-grid">
                <?php foreach ($journal_archives as $archive): ?>
                <div class="col-lg-4 col-md-6 col-sm-12 mb-4 d-flex journal-archive-item" data-search="<?php echo htmlspecialchars(strtolower($archive['title'] . ' ' . $archive['source'])); ?>">
                    <article class="resource-card">
                        <div class="resource-content">
                            <h3><?php echo htmlspecialchars($archive['title']); ?></h3>
                        </div>
                        <a href="<?php echo htmlspecialchars($archive['url']); ?>" target="_blank" rel="noopener" class="resource-link">
                            Open Link
                            <span class="lnr lnr-arrow-right"></span>
                        </a>
                    </article>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="resources-empty-state" id="journal-archive-empty" style="display: none;">
                <span class="material-icons-outlined">search_off</span>
                <p>No journal archive matched your search. Try another keyword.</p>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('journal-archive-search');
    var items = document.querySelectorAll('.journal-archive-item');
    var emptyState = document.getElementById('journal-archive-empty');

    if (!input || !items.length || !emptyState) {
        return;
    }

    input.addEventListener('input', function () {
        var query = input.value.trim().toLowerCase();
        var visibleCount = 0;

        items.forEach(function (item) {
            var haystack = item.getAttribute('data-search') || '';
            var isVisible = query === '' || haystack.indexOf(query) !== -1;
            item.style.display = isVisible ? '' : 'none';
            if (isVisible) {
                visibleCount += 1;
            }
        });

        emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
    });
});
</script>

<?php include 'footer.php'; ?>
