<?php

require_once __DIR__ . '/upload_helper.php';
/**
 * New arrivals storage shared by the public homepage and the admin area.
 * The table is created automatically for existing installations; the SQL dump
 * also contains this schema for clean installations.
 */
function ensure_new_arrivals_table(PDO $pdo): void
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $exists = (bool) $pdo->query("SHOW TABLES LIKE 'new_arrivals'")->fetchColumn();
    $pdo->exec("CREATE TABLE IF NOT EXISTS new_arrivals (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        title VARCHAR(255) NOT NULL,
        author VARCHAR(255) NOT NULL DEFAULT '',
        publisher VARCHAR(255) NOT NULL DEFAULT '',
        isbn VARCHAR(50) NOT NULL DEFAULT '',
        description TEXT NULL,
        image_path VARCHAR(255) NOT NULL DEFAULT '',
        catalogue_url VARCHAR(500) NOT NULL DEFAULT '',
        arrival_date DATE NULL,
        display_order INT NOT NULL DEFAULT 0,
        is_visible TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_new_arrivals_display (is_visible, display_order, arrival_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    new_arrivals_seed_catalogue($pdo, !$exists);

    $ready = true;
}

/** Supplied covers and their matching catalogue details. */
function new_arrivals_catalogue(): array
{
    return [
        ['പുസ്തകങ്ങളെ പ്രണയിക്കുന്നവർക്കും കഥികാനവർക്കും', 'ജെ. പ്രകാശ്', '', 'A Malayalam literary work for readers who love books and stories.', '67409.jpeg'],
        ['ഇന്ത്യൻ റെയിൻബോ: ഒരു പട്ടാളക്കാരിയുടെ ഓർമ്മക്കുറിപ്പുകൾ', 'ലഫ്റ്റനന്റ് കേണൽ ഡോ. സോണിയ ചെറിയാൻ', 'Mathrubhumi Books', 'A retired Indian Army officer recalls her experiences of service, travel and life in the forces.', '67412.jpg'],
        ['General Studies 2026: Paper 2', '', 'McGraw Hill', 'CSAT preparation for Civil Services and State Services examinations, covering comprehension, reasoning, data interpretation and more.', '67508.jpg'],
        ['Gods, Guns and Missionaries: The Making of the Modern Hindu Identity', 'Manu S. Pillai', '', 'An exploration of the forces that shaped modern Hindu identity.', '67510.jpg'],
        ['The Golden Road: How Ancient India Transformed the World', 'William Dalrymple', 'Bloomsbury', 'A history of ancient India’s influence on the wider world through ideas, trade and culture.', '67542.jpeg'],
        ['Trust', 'Hernan Diaz', '', 'A Booker Prize-winning novel that examines wealth, power, truth and competing versions of a story.', '67549.jpeg'],
        ['Artificial Intelligence in Forensic Science', 'Kavita Saini; Swaroop S. S.; Mahipal Singh Sanchika; Naveen Kumar (eds.)', 'CRC Press', 'An introduction to emerging artificial-intelligence applications in crime and criminal investigation systems.', '67553.jpg'],
        ['Game-Based Approaches in Physical Education: International Applications', 'Cláudio Farias; Shane Pill; Linda Griffin (eds.)', 'Routledge', 'International perspectives on using games as a teaching and learning approach in physical education.', '67613.jpg'],
        ['അനന്തപുരിയും ഏടുപുറങ്ങളും', 'ഡോ. എം. കെ. ജോർജുകുട്ടി', '', 'A Malayalam study of places, heritage and cultural memory.', '67620.jpg'],
        ['Developing an Outstanding Curriculum', 'Jayne Bartlett; Emma Housden', 'David Fulton Books', 'Practical guidance for designing a coherent, engaging and effective curriculum.', '67701.jpeg'],
        ['Case Study Research in the Digital Age', 'John R. Gallagher', 'Routledge', 'A guide to carrying out case-study research in digitally connected contexts.', '67703.jpg'],
        ['Ecosocial Work in Community Practice: Embracing Ecosocial Worldviews and Promoting Sustainability', 'Komalsingh Rambaree; Meredith C. E. Powers; Richard J. Smith (eds.)', 'Routledge', 'Community-practice perspectives that connect social work, ecological thinking and sustainability.', '67709.jpg'],
        ['Essentials of Geomorphology', 'Randall Schaeztl; Richard Marston', '', 'An introduction to landforms and the physical processes that shape Earth’s surface.', '67734.jpeg'],
        ['Emotional AI and Human-AI Interactions in Social Networking', 'Muskan Garg; Deepika Koundal (eds.)', 'Academic Press', 'An examination of emotional artificial intelligence and human-AI interaction in social-networking environments.', '67746.jpeg'],
        ['Carbon-Based Nanomaterials: Synthesis, Agricultural, Biomedical, and Environmental Interventions', 'Archana (Joshi) Bachheti; Rakkan Kumar Bachheti; Azamal Husen (eds.)', 'Springer', 'Research on carbon-based nanomaterials and their agricultural, biomedical and environmental applications.', '67756.jpeg'],
        ['Digital Constitutionalism: The Role of Internet Bills of Rights', 'Edoardo Celeste', '', 'An analysis of internet bills of rights and their role in protecting rights in the digital sphere.', '67782.jpg'],
        ['Dyslexia in Higher Education: Anxiety and Coping Skills', 'Amanda T. Abbott-Jones', '', 'A guide to understanding dyslexia in higher education, with attention to anxiety and coping skills.', '67820.jpeg'],
    ];
}

function new_arrivals_seed_catalogue(PDO $pdo, bool $is_new_install): void
{
    $catalogue = new_arrivals_catalogue();
    $legacy_titles = [
        'Contemporary Urdu Short Stories from Kolkata', 'ME: Destination to Destination',
        "Harness AI's Creative Power to Drive Innovation", 'NCERT Compendium: Indian & World Geography',
        'The Politics: A Treatise on Government', 'A Journey Through Timeless Heritage of Suriname', 'NEET Biology Class XI',
    ];

    if (!$is_new_install) {
        $legacy_rows = $pdo->query('SELECT id, title FROM new_arrivals WHERE image_path = "" ORDER BY display_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
        if (count($legacy_rows) !== count($legacy_titles) || array_column($legacy_rows, 'title') !== $legacy_titles) {
            return;
        }
    }

    $save = $pdo->prepare('INSERT INTO new_arrivals (title, author, publisher, description, image_path, catalogue_url, display_order, is_visible) VALUES (?, ?, ?, ?, ?, ?, ?, 1)');
    $update = $pdo->prepare('UPDATE new_arrivals SET title = ?, author = ?, publisher = ?, isbn = "", description = ?, image_path = ?, catalogue_url = ?, display_order = ?, is_visible = 1 WHERE id = ?');
    foreach ($catalogue as $position => $book) {
        [$title, $author, $publisher, $description, $cover] = $book;
        $values = [$title, $author, $publisher, $description, 'img/new-arrivals/' . $cover, 'https://mgucat.mgu.ac.in/', $position + 1];
        if (!$is_new_install && $position < count($legacy_rows)) {
            $update->execute([...$values, $legacy_rows[$position]['id']]);
        } else {
            $save->execute($values);
        }
    }
}

function new_arrivals_upload_cover(?array $file)
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    $directory = dirname(__DIR__) . '/img/new-arrivals';
    $filename = mgu_upload_image_file($file, $directory, 2 * 1024 * 1024);
    if ($filename === false || $filename === '') {
        return false;
    }
    return 'img/new-arrivals/' . $filename;
}

function new_arrivals_catalogue_url(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return filter_var($url, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true) ? $url : null;
}

function new_arrivals_remove_cover(string $path): void
{
    if (strpos($path, 'img/new-arrivals/') !== 0) {
        return;
    }
    $file = realpath(dirname(__DIR__) . '/' . $path);
    $directory = realpath(dirname(__DIR__) . '/img/new-arrivals');
    if ($file && $directory && strpos($file, $directory . DIRECTORY_SEPARATOR) === 0 && is_file($file)) {
        @unlink($file);
    }
}
