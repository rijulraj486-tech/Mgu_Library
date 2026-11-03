<?php
$body_class = 'page-downloads';
include 'header.php';
$page_data = get_page_content('downloads');

$download_items = [
    [
        'category' => 'Question Papers',
        'icon' => 'lnr lnr-book',
        'documents' => [
            [
                'name' => 'PhD course work previous question papers',
                'file_path' => '#',
                'type' => 'PDF',
                'size' => 'Available for download',
                'date' => '',
            ],
            [
                'name' => 'PhD entrance previous year’s question papers',
                'file_path' => '#',
                'type' => 'PDF',
                'size' => 'Available for download',
                'date' => '',
            ],
        ],
    ],
    [
        'category' => 'Membership Forms',
        'icon' => 'lnr lnr-license',
        'documents' => [
            [
                'name' => 'Recommendation by the Head of Department',
                'file_path' => 'downloads/hod-recommendation-form.pdf',
                'type' => 'PDF',
                'size' => 'Available for download',
                'date' => 'For membership applications',
            ],
        ],
    ],
    [
        'category' => 'Other Applications & Forms',
        'icon' => 'lnr lnr-file-empty',
        'documents' => [
            [
                'name' => 'Application for No Dues Certificate for all kinds of members',
                'file_path' => '#',
                'type' => 'PDF',
                'size' => 'Available for download',
                'date' => '',
            ],
            [
                'name' => 'Application for Plagiarism check',
                'file_path' => '#',
                'type' => 'PDF',
                'size' => 'Available for download',
                'date' => '',
            ],
            [
                'name' => 'Application for Remote access to e-resources',
                'file_path' => '#',
                'type' => 'PDF',
                'size' => 'Available for download',
                'date' => '',
            ],
            [
                'name' => 'Application for access to QuillBot software',
                'file_path' => '#',
                'type' => 'PDF',
                'size' => 'Available for download',
                'date' => '',
            ],
            [
                'name' => 'Application for Grammarly Software Service – Students & Research Scholars',
                'file_path' => '#',
                'type' => 'PDF',
                'size' => 'Available for download',
                'date' => '',
            ],
        ],
    ],
];

$library_links = [
    [
        'title' => 'Online Membership Application',
        'description' => 'Apply for permanent or temporary library membership through the website.',
        'url' => 'membership_form.php',
    ],
    [
        'title' => 'Library Membership Details',
        'description' => 'Read eligibility, caution deposit, and membership category details before applying.',
        'url' => 'membership.php',
    ],
    [
        'title' => 'Library Rules and Regulations',
        'description' => 'Review the rules, borrowing norms, and user guidelines before visiting the library.',
        'url' => 'library-rules.php',
    ],
    [
        'title' => 'Research Support Services',
        'description' => 'Reach plagiarism guidance, citation tools, and writing support services from one place.',
        'url' => 'research-support.php',
    ],
];
?>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">Downloads</h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="downloads.php">Downloads</a></p>
            </div>
        </div>
    </div>
</section>

<section class="section-gap">
    <div class="container">
        <?php if ($page_data): ?>
            <div class="row mb-5">
                <div class="col-lg-12">
                    <?php echo $page_data['content']; ?>
                </div>
            </div>
        <?php else: ?>
        <div class="row d-flex justify-content-center">
            <div class="menu-content pb-60 col-lg-9">
                <div class="title text-center">
                    <h1 class="mb-10">Library Forms and Quick Access Documents</h1>
                    <p>Download official library forms and move quickly to the most relevant membership, rules, and support pages.</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php foreach ($download_items as $category): ?>
            <div class="card my-3 shadow-sm border-0">
                <div class="card-header bg-white border-0 py-4 px-4">
                    <h3 class="mb-0">
                        <span class="mr-3 text-warning"><i class="<?php echo htmlspecialchars($category['icon']); ?>"></i></span>
                        <?php echo htmlspecialchars($category['category']); ?>
                    </h3>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        <?php foreach ($category['documents'] as $document): ?>
                            <li class="list-group-item py-3">
                                <div class="row align-items-center">
                                    <div class="col-md-7">
                                        <i class="fa fa-file-pdf-o mr-2 text-danger"></i>
                                        <strong><?php echo htmlspecialchars($document['name']); ?></strong>
                                        <small class="text-muted ml-3 d-block d-md-inline-block">
                                            (<?php echo htmlspecialchars($document['type']); ?> | <?php echo htmlspecialchars($document['size']); ?>)
                                        </small>
                                    </div>
                                    <div class="col-md-3 text-md-right text-left my-2 my-md-0">
                                        <small class="text-muted"><?php echo htmlspecialchars($document['date']); ?></small>
                                    </div>
                                    <div class="col-md-2 text-md-right">
                                        <a href="<?php echo htmlspecialchars($document['file_path']); ?>" class="btn btn-sm btn-outline-primary" download>
                                            <i class="fa fa-download mr-1"></i> Download
                                        </a>
                                    </div>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="row mt-5">
            <div class="col-lg-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="mb-4">Helpful Library Links</h3>
                        <div class="row">
                            <?php foreach ($library_links as $link): ?>
                                <div class="col-lg-6 mb-4 d-flex">
                                    <a href="<?php echo htmlspecialchars($link['url']); ?>" class="w-100 text-decoration-none">
                                        <div class="card h-100 border-light shadow-sm">
                                            <div class="card-body">
                                                <h4 class="h5 mb-2"><?php echo htmlspecialchars($link['title']); ?></h4>
                                                <p class="text-muted mb-0"><?php echo htmlspecialchars($link['description']); ?></p>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
