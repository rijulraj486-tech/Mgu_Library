<?php
// citation_databases.php
include 'header.php';
?>

<section class="banner-area relative" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white">
                    Citation Databases
                </h1>
                <p class="text-white link-nav"><a href="index.php">Home </a> <span class="lnr lnr-arrow-right"></span> <a href="citation_databases.php"> Citation Databases</a></p>
            </div>
        </div>
    </div>
</section>
<style>
    .citation-page {
        background: #f7f9fb;
    }
    .citation-intro,
    .citation-panel,
    .citation-card,
    .citation-access-card {
        background: #fff;
        border: 1px solid #e5e9ef;
        box-shadow: 0 8px 24px rgba(31, 41, 55, .05);
    }
    .citation-intro,
    .citation-panel {
        padding: 30px;
        border-radius: 12px;
    }
    .citation-intro h2,
    .citation-panel h2 {
        margin: 0 0 12px;
        color: #1f2937;
        font-size: 2rem;
        font-weight: 700;
    }
    .citation-intro p,
    .citation-panel p,
    .citation-card p,
    .citation-access-card p,
    .citation-panel li {
        color: #596579;
        line-height: 1.7;
    }
    .citation-tool-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }
    .citation-card {
        display: flex;
        flex-direction: column;
        height: 100%;
        padding: 24px;
        border-radius: 10px;
        border-top: 4px solid #f8b600;
    }
    .citation-card h3 {
        min-height: 54px;
        margin: 0 0 12px;
        color: #253247;
        font-size: 1.35rem;
    }
    .citation-card p {
        flex: 1;
        margin-bottom: 18px;
    }
    .citation-card ul {
        min-height: 106px;
        margin: 0 0 20px;
        padding-left: 20px;
    }
    .citation-card li + li {
        margin-top: 7px;
    }
    .citation-card .citation-link {
        align-self: flex-start;
        color: #8a6100;
        font-weight: 700;
        text-decoration: underline;
    }
    .citation-bottom-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(280px, .85fr);
        gap: 20px;
        align-items: stretch;
    }
    .citation-access-card {
        height: 100%;
        padding: 28px;
        border-radius: 12px;
        border-top: 4px solid #f8b600;
    }
    .citation-access-card h3 {
        margin: 0 0 14px;
        color: #253247;
        font-size: 1.35rem;
    }
    .citation-access-card .btn {
        white-space: normal;
    }
    @media (max-width: 767px) {
        .citation-intro,
        .citation-panel,
        .citation-access-card {
            padding: 22px;
        }
        .citation-tool-grid,
        .citation-bottom-grid {
            grid-template-columns: 1fr;
        }
        .citation-card h3,
        .citation-card ul {
            min-height: 0;
        }
    }
</style>

<section class="elements-area section-gap citation-page">
    <div class="container">
        <div class="citation-intro mb-5">
            <h2><span class="lnr lnr-bookmark mr-2"></span>Research Discovery and Citation Tools</h2>
            <p class="mb-0">Citation databases help researchers find scholarly literature, follow references, identify related studies, and understand how research is being used. Access conditions differ: some services are freely available, while subscribed resources may require campus access or an authorised library login.</p>
        </div>
        <div class="citation-panel mb-5">
            <h2><span class="lnr lnr-star mr-2"></span>Key Citation Databases and Tools</h2>
            <p class="mb-4">Use each service for the type of research discovery or citation analysis it supports best. Selecting a tool below opens its official website in a new tab.</p>
            <div class="citation-tool-grid">
                <div class="citation-card">
                    <h3><span class="lnr lnr-layers mr-2"></span>Scopus</h3>
                    <p>Elsevier's abstract and citation database covering peer-reviewed journals, books, and conference proceedings across many disciplines.</p>
                    <strong>Useful for:</strong>
                    <ul><li>Author and citation profiles</li><li>Research impact and collaboration analysis</li><li>Source and subject-area discovery</li></ul>
                    <a class="citation-link" href="https://www.scopus.com/" target="_blank" rel="noopener">Visit Scopus <span class="lnr lnr-arrow-right"></span></a>
                </div>
                <div class="citation-card">
                    <h3><span class="lnr lnr-earth mr-2"></span>Web of Science</h3>
                    <p>A multidisciplinary citation index used to discover scholarly literature and track references across indexed journals and conference proceedings.</p>
                    <strong>Useful for:</strong>
                    <ul><li>Citation and reference tracking</li><li>Author, journal, and research analysis</li><li>Literature reviews across disciplines</li></ul>
                    <a class="citation-link" href="https://www.webofscience.com/" target="_blank" rel="noopener">Visit Web of Science <span class="lnr lnr-arrow-right"></span></a>
                </div>
                <div class="citation-card">
                    <h3><span class="lnr lnr-magnifier mr-2"></span>Google Scholar</h3>
                    <p>A free search engine for scholarly articles, theses, books, conference papers, and other academic materials available online.</p>
                    <strong>Useful for:</strong>
                    <ul><li>Broad academic searching</li><li>Citation export in common formats</li><li>Related articles and citation counts</li></ul>
                    <a class="citation-link" href="https://scholar.google.com/" target="_blank" rel="noopener">Visit Google Scholar <span class="lnr lnr-arrow-right"></span></a>
                </div>
                <div class="citation-card">
                    <h3><span class="lnr lnr-heart-pulse mr-2"></span>PubMed</h3>
                    <p>A free biomedical literature database maintained by the U.S. National Library of Medicine, with records from MEDLINE and other sources.</p>
                    <strong>Useful for:</strong>
                    <ul><li>Medicine and life-sciences literature</li><li>MEDLINE-indexed research</li><li>Abstracts and available full-text links</li></ul>
                    <a class="citation-link" href="https://pubmed.ncbi.nlm.nih.gov/" target="_blank" rel="noopener">Visit PubMed <span class="lnr lnr-arrow-right"></span></a>
                </div>
            </div>
        </div>
        <div class="citation-bottom-grid">
            <div class="citation-access-card">
                <h3><span class="lnr lnr-chart-bars mr-2"></span>How These Tools Support Research</h3>
                <ul class="pl-3 mb-0">
                    <li>Find relevant and influential publications for literature reviews.</li>
                    <li>Follow references and measure how research is being cited.</li>
                    <li>Identify authors, journals, subject areas, and emerging topics.</li>
                    <li>Export citations and organise sources for academic writing.</li>
                </ul>
            </div>
            <div class="citation-access-card">
                <h3><span class="lnr lnr-enter mr-2"></span>Access Through the Library</h3>
                <p>For subscribed resources, access may depend on campus connectivity or an authorised account. Visit the library resource portal for current subscriptions and access instructions.</p>
                <a href="resources.php" class="btn btn-warning btn-block">Open Library Resources</a>
                <p class="mt-3 mb-0">For database training or access support, contact the Library Information Desk.</p>
            </div>
        </div>
        
    </div>
</section>
<?php include 'footer.php'; ?>
