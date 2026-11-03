<?php
// services.php
include 'header.php';

$page_data = get_page_content('services');
$service_groups = [
    [
        'title' => 'Collections & Digital Access',
        'icon' => 'library_books',
        'services' => [
            ['title' => 'OPAC Search', 'description' => 'Search the library catalogue for books and other materials.', 'icon' => 'search', 'url' => 'https://mgucat.mgu.ac.in/', 'link' => 'Search the catalogue', 'external' => true],
            ['title' => 'Book Lending', 'description' => 'Find information about library membership and borrowing access.', 'icon' => 'menu_book', 'url' => 'membership.php', 'link' => 'Membership information'],
            ['title' => 'Access to E-Resources', 'description' => 'Browse the library’s electronic journals, databases, and other digital resources.', 'icon' => 'devices', 'url' => 'resources.php', 'link' => 'Browse e-resources'],
            ['title' => 'Digital Knowledge Centre', 'description' => 'Explore digital collections, research tools, and online knowledge resources.', 'icon' => 'hub', 'url' => 'resources.php#digital-knowledge-centre', 'link' => 'Explore digital resources'],
            ['title' => 'Remote Access Facility', 'description' => 'Access subscribed electronic resources when working off campus.', 'icon' => 'cloud_done', 'url' => 'https://idp.mgu.ac.in/', 'link' => 'Open remote access', 'external' => true],
            ['title' => 'Inter-Library Loan through DELNET', 'description' => 'Discover inter-library resource sharing and access through DELNET.', 'icon' => 'swap_horiz', 'url' => 'delnet.php', 'link' => 'Explore DELNET'],
            ['title' => 'Database on Kerala Studies', 'description' => 'Browse the library’s databases and research resources.', 'icon' => 'storage', 'url' => 'subscribed-databases.php', 'link' => 'Browse databases'],
            ['title' => 'Institutional Repository', 'description' => 'Find university theses and other scholarly research outputs.', 'icon' => 'inventory_2', 'url' => 'mgu-theses.php', 'link' => 'Browse theses'],
        ],
    ],
    [
        'title' => 'Research & Scholarly Support',
        'icon' => 'science',
        'services' => [
            ['title' => 'Research Support Services', 'description' => 'Get help with research discovery, writing, citations, and scholarly tools.', 'icon' => 'support_agent', 'url' => 'research-support.php', 'link' => 'Explore research support'],
            ['title' => 'Reference Service', 'description' => 'Contact library staff for help finding and using information resources.', 'icon' => 'help_outline', 'url' => 'contact.php', 'link' => 'Contact the library'],
            ['title' => 'Journal Article Indexing', 'description' => 'Explore citation and indexing tools for scholarly publications.', 'icon' => 'manage_search', 'url' => 'citation_databases.php', 'link' => 'Browse citation tools'],
            ['title' => 'Publication Assistance', 'description' => 'Find guidance and tools to support academic writing and publication.', 'icon' => 'edit_note', 'url' => 'research-support.php', 'link' => 'Explore research support'],
            ['title' => 'Plagiarism Checking', 'description' => 'Read about plagiarism-checking procedures and research integrity support.', 'icon' => 'verified', 'url' => 'plagiarism_check.php', 'link' => 'Open plagiarism support'],
            ['title' => 'Document Delivery', 'description' => 'Contact the library to enquire about help obtaining documents.', 'icon' => 'local_shipping', 'url' => 'contact.php', 'link' => 'Request assistance'],
            ['title' => 'Bibliographic Services', 'description' => 'Find citation and reference tools to support your research.', 'icon' => 'format_quote', 'url' => 'citation_databases.php', 'link' => 'Browse citation tools'],
        ],
    ],
    [
        'title' => 'Learning & Engagement',
        'icon' => 'school',
        'services' => [
            ['title' => 'Alert Service', 'description' => 'Keep up with library announcements, updates, and events.', 'icon' => 'notifications_active', 'url' => 'news.php', 'link' => 'View library updates'],
            ['title' => 'Orientation Programmes', 'description' => 'See library orientation and information-literacy programme updates.', 'icon' => 'event_available', 'url' => 'events.php', 'link' => 'View programmes'],
            ['title' => 'Training Centre', 'description' => 'Contact the library to enquire about training and learning programmes.', 'icon' => 'cast_for_education', 'url' => 'contact.php', 'link' => 'Enquire with the library'],
            ['title' => 'Extension Services', 'description' => 'Contact the library about outreach and extension activities.', 'icon' => 'campaign', 'url' => 'contact.php', 'link' => 'Contact the library'],
        ],
    ],
    [
        'title' => 'Facilities & Inclusive Services',
        'icon' => 'meeting_room',
        'services' => [
            ['title' => '24*7 A/C Reading Room', 'description' => 'View library hours and plan your visit to the reading room.', 'icon' => 'ac_unit', 'url' => 'index.php#library-hours', 'link' => 'View library hours'],
            ['title' => 'Divyangjan Ability Centre', 'description' => 'Explore accessible learning tools, digital resources and assistive technology support.', 'icon' => 'accessible', 'url' => 'divyangjan-ability-centre.php', 'link' => 'Explore the centre'],
            ['title' => 'Reprographic Services', 'description' => 'Contact the library to enquire about reprographic support.', 'icon' => 'content_copy', 'url' => 'contact.php', 'link' => 'Enquire with the library'],
        ],
    ],
];
?>

<style>
.services-directory {
    padding: 64px 0 76px;
    background: #f7f8fa;
}
.services-intro {
    max-width: 760px;
    margin: 0 auto 42px;
    text-align: center;
}
.services-intro .services-kicker {
    display: inline-block;
    margin-bottom: 10px;
    color: #9a6a00;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .14em;
    text-transform: uppercase;
}
.services-intro h2 {
    margin: 0 0 12px;
    color: #202a3a;
    font-size: clamp(28px, 4vw, 40px);
    font-weight: 750;
}
.services-intro p {
    margin: 0;
    color: #667085;
    font-size: 16px;
    line-height: 1.7;
}
.services-group {
    margin-bottom: 28px;
    padding: 25px;
    border: 1px solid #e6e9ee;
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 10px 30px rgba(31, 41, 55, .045);
}
.services-group-heading {
    display: flex;
    align-items: center;
    gap: 13px;
    margin-bottom: 18px;
}
.services-group-icon {
    display: inline-flex;
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
    align-items: center;
    justify-content: center;
    border-radius: 13px;
    background: #fff5d8;
    color: #986900;
}
.services-group-heading h3 {
    margin: 0;
    color: #263247;
    font-size: 21px;
    font-weight: 700;
}
.services-group-heading p {
    margin: 3px 0 0;
    color: #7b8493;
    font-size: 13px;
}
.services-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
.service-list-item {
    display: grid;
    grid-template-columns: 42px minmax(0, 1fr);
    align-items: center;
    gap: 14px;
    min-height: 104px;
    padding: 16px;
    border: 1px solid #edf0f3;
    border-radius: 13px;
    background: #fff;
    transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
}
.service-list-item:hover {
    transform: translateY(-2px);
    border-color: #edcf78;
    box-shadow: 0 8px 18px rgba(31, 41, 55, .07);
}
.service-list-icon {
    display: inline-flex;
    width: 42px;
    height: 42px;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #f4f6f8;
    color: #6c7584;
}
.service-list-copy h4 {
    margin: 0 0 4px;
    color: #273449;
    font-size: 15px;
    font-weight: 700;
}
.service-list-copy p {
    margin: 0;
    color: #6e7786;
    font-size: 13px;
    line-height: 1.5;
}
.service-list-link {
    display: inline-flex;
    grid-column: 2;
    justify-self: start;
    align-items: center;
    gap: 5px;
    margin-top: -4px;
    color: #8a6200;
    font-size: 12px;
    font-weight: 700;
    text-align: right;
    white-space: nowrap;
}
.service-list-link:hover,
.service-list-link:focus {
    color: #5e4300;
    text-decoration: underline;
}
@media (max-width: 767px) {
    .services-directory { padding: 42px 0 52px; }
    .services-group { padding: 18px; }
    .services-list { grid-template-columns: 1fr; }
}
@media (max-width: 480px) {
    .service-list-item {
        grid-template-columns: 38px minmax(0, 1fr);
        gap: 11px;
        padding: 14px;
    }
    .service-list-icon { width: 38px; height: 38px; }
}
</style>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Library Services</h1>
                <p class="text-white link-nav"><a href="index.php">Home</a> <span class="lnr lnr-arrow-right"></span> <a href="services.php">Services</a></p>
            </div>
        </div>
    </div>
</section>

<main class="services-directory">
    <div class="container">
        <?php if ($page_data): ?>
            <div class="row mb-5">
                <div class="col-lg-12">
                    <?php echo $page_data['content']; ?>
                </div>
            </div>
        <?php endif; ?>

        <header class="services-intro">
            <span class="services-kicker">Mahatma Gandhi University Library</span>
            <h2>Services Offered</h2>
            <p>Explore library resources, research support, learning programmes, and facilities. Choose a service to open its related page or contact the library for assistance.</p>
        </header>

        <?php foreach ($service_groups as $group): ?>
            <section class="services-group" aria-labelledby="service-group-<?php echo htmlspecialchars(strtolower(str_replace([' ', '&'], ['-', 'and'], $group['title']))); ?>">
                <div class="services-group-heading">
                    <span class="services-group-icon material-icons-outlined" aria-hidden="true"><?php echo htmlspecialchars($group['icon']); ?></span>
                    <div>
                        <h3 id="service-group-<?php echo htmlspecialchars(strtolower(str_replace([' ', '&'], ['-', 'and'], $group['title']))); ?>"><?php echo htmlspecialchars($group['title']); ?></h3>
                        <p><?php echo count($group['services']); ?> library services</p>
                    </div>
                </div>
                <div class="services-list">
                    <?php foreach ($group['services'] as $service): ?>
                        <article class="service-list-item">
                            <span class="service-list-icon material-icons-outlined" aria-hidden="true"><?php echo htmlspecialchars($service['icon']); ?></span>
                            <div class="service-list-copy">
                                <h4><?php echo htmlspecialchars($service['title']); ?></h4>
                                <p><?php echo htmlspecialchars($service['description']); ?></p>
                            </div>
                            <a class="service-list-link" href="<?php echo htmlspecialchars($service['url']); ?>"<?php echo !empty($service['external']) ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                                <?php echo htmlspecialchars($service['link']); ?>
                                <span class="material-icons-outlined" aria-hidden="true">arrow_forward</span>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</main>

<?php include 'footer.php'; ?>
