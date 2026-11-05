<?php

require_once __DIR__ . '/upload_helper.php';

function department_library_ensure_schema(PDO $pdo) {
    $table_exists = $pdo->query("SHOW TABLES LIKE 'department_library'")->fetchColumn();
    if ($table_exists === false) {
        $pdo->exec("
        CREATE TABLE IF NOT EXISTS department_library (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department VARCHAR(255) NOT NULL,
            staff_name VARCHAR(150) NOT NULL,
            designation VARCHAR(150) NOT NULL,
            description TEXT DEFAULT NULL,
            library_image VARCHAR(255) DEFAULT NULL,
            librarian_image VARCHAR(255) DEFAULT NULL,
            image VARCHAR(255) DEFAULT NULL,
            display_order INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    foreach ([
        'description TEXT DEFAULT NULL',
        'library_image VARCHAR(255) DEFAULT NULL',
        'library_images TEXT DEFAULT NULL',
        'librarian_image VARCHAR(255) DEFAULT NULL',
    ] as $column_definition) {
        $column = strtok($column_definition, ' ');
        try {
            $pdo->exec("ALTER TABLE department_library ADD COLUMN $column_definition");
        } catch (Exception $e) {}
    }

    try {
        $pdo->exec('UPDATE department_library SET librarian_image = image WHERE (librarian_image IS NULL OR librarian_image = "") AND image IS NOT NULL AND image != ""');
    } catch (Exception $e) {}

    try {
        $pdo->exec("UPDATE department_library SET description = CONCAT('The department library of ', department, ' supports students, research scholars, and faculty with subject-focused collections, reading support, and access guidance coordinated with the University Library.') WHERE description IS NULL OR description = ''");
    } catch (Exception $e) {}
}

function department_library_official_data() {
    $image_path = 'uploads/department-library/libraries/';

    return [
        'School of Behavioural Sciences' => [
            'description' => 'The School of Behavioural Sciences Library supports the academic, teaching, learning and research activities of students, research scholars and faculty members. Its collections cover Behavioural Medicine, Rehabilitation Nursing, Disability Studies, Social Work, Special Education, Mental Health, Clinical Psychology, Psychiatry, Counselling and Child Development. The library houses over 4,300 books and provides access to periodicals, theses and dissertations, institutional publications and electronic resources. A separate reading area outside the main premises supports individual study and group discussions.',
            'images' => [$image_path . 'behavioural-sciences.jpg'],
        ],
        'School of Biosciences' => [
            'description' => 'The library holds a total of 3,624 print materials, including 2,831 general and reference books, 38 Book Bank Scheme books, 48 gift books and 707 project reports. It maintains a strong collection of research-oriented reference books from reputable international publishers in Biosciences. Library operations are fully automated using KOHA.',
            'images' => [$image_path . 'biosciences.png'],
        ],
        'School of Chemical Sciences' => [
            'description' => 'The Library of the School of Chemical Sciences at Mahatma Gandhi University, Kottayam, facilitates academic excellence through high-quality resources and modern digital services for teaching, learning and research. It maintains a collection of 4,643 print books in Organic, Inorganic, Polymer and Physical Chemistry. All functions are automated using Koha, providing smooth, user-oriented services to students, researchers and teachers.',
            'images' => [$image_path . 'chemical-sciences.jpg'],
        ],
        'School of Computer Sciences' => [
            'description' => 'The School of Computer Sciences Library supports teaching, learning and research through quality information resources and technology-enabled services. The library houses 4,585 print books and 79 theses, and provides access to IEEE DataPort. Library operations are managed using Koha 22.05, ensuring efficient, user-friendly services for students, scholars and faculty.',
            'images' => [$image_path . 'computer-sciences.jpg'],
        ],
        'School of Environmental Sciences' => [
            'description' => 'The School of Environmental Sciences Library at Mahatma Gandhi University is a specialized academic library for the Departments of Environmental Sciences and Geology. It supports the reading, learning and research needs of students, teachers and research scholars. The library holds over 6,200 books on ecology, disaster management, biodiversity, climate change, pollution control, GIS, mineralogy, petrology, hydrogeology and short-term courses; 10 magazines, 3 newspapers, more than 200 theses, 627 dissertations, rare books, CDs and previous question papers.',
            'images' => [$image_path . 'environmental-sciences.jpg'],
        ],
        'School of Gandhian Thought and Development Studies' => [
            'description' => 'The School of Gandhian Thought and Development Studies Library supports the department’s teaching, learning and research activities. Its rich collection covers Gandhian Studies, Social Science, Development Studies and related disciplines, alongside newspapers, magazines and journals. A major highlight is the 100-volume The Collected Works of Mahatma Gandhi, including Gandhi’s writings, letters, speeches and interviews. The collection also includes bound volumes of Young India, edited by Mahatma Gandhi, and PhD theses submitted by the department’s research scholars.',
            'images' => [$image_path . 'gandhian-thought.jpg'],
        ],
        'School of Indian Legal Thought' => [
            'description' => 'The School of Indian Legal Thought Library provides a rigorous, vibrant and collaborative environment for teaching, learning, research and academic excellence in law. Facilities include a spacious reading room, a separate newspaper reading room and a dedicated research area. Its collection comprises 11,926 books, 44 doctoral theses, 162 postgraduate dissertations, 5 printed journals, 4 newspapers and 9 magazines, with a Book Bank facility for students. Major legal databases include Manupatra, Supreme Court Cases (SCC), CDJ Law Journal and One Nation One Subscription (ONOS). Library operations are automated using Koha.',
            'images' => [$image_path . 'indian-legal-thought.jpg'],
        ],
        'School of Letters' => [
            'description' => 'The Library of the School of Letters, Mahatma Gandhi University, is a premier resource centre for English and Malayalam literature and allied disciplines. With 22,914 print resources comprising books, theses, journals and periodicals, it provides specialized reference services and academic research support, serving as a vital research hub for scholars within and beyond Kerala.',
            'images' => [$image_path . 'letters.jpg'],
        ],
        'School of Management and Business Studies' => [
            'description' => 'The School of Management and Business Studies Library is a valuable resource centre for students, research scholars and faculty. It has an extensive collection of over 8,700 books, 15 periodicals, 7 newspapers and 121 PhD theses. With excellent facilities and an environment conducive to independent study, the library supports academic coursework, projects, research assignments and extracurricular reading.',
            'images' => [$image_path . 'management-and-business-studies.jpg'],
        ],
        'School of Pedagogical Sciences' => [
            'description' => 'The library of the School of Pedagogical Sciences has a total collection of 6,643 books, primarily focused on Education and related disciplines. It serves as an important academic resource centre for students, research scholars and faculty members, providing resources on educational psychology, educational philosophy, teaching methodologies, curriculum development, educational technology, research methodology and teacher education.',
            'images' => [$image_path . 'pedagogical-sciences.png'],
        ],
        'School of Pure and Applied Physics' => [
            'description' => 'The School of Pure and Applied Physics Library has a good collection of 4,344 books. It is mainly used by undergraduate and postgraduate students, research scholars and faculty. The collection includes books on Applied Physics, Astronomy, Mechanics, Material Science, Cosmology, Electrodynamics, Electronics, Optics, Thermodynamics, Spectroscopy, Nanoscience, Mathematical Physics, Nuclear Physics, Photonics, Quantum Mechanics and Statistical Physics.',
            'images' => [$image_path . 'pure-and-applied-physics-1.jpg', $image_path . 'pure-and-applied-physics-2.jpg'],
        ],
        'School of International Relations and Politics' => [
            'description' => 'The School of International Relations and Politics has a collection of 8,057 books covering 66 subjects, along with 1,336 gifted books. Weekly publications and magazines provide current political news, including Samakalika Malayalam, Mathrubhumi, Madhyamam, Pachakuthira, Mathribhumi G.K. & Current Affairs, The Economist, Outlook, Caravan, TIME, EPW, India Today and India’s World. The library also has 75 PhD theses submitted by the department’s students, along with MA and MPhil dissertations.',
            'images' => [$image_path . 'international-relations-and-politics-1.jpg', $image_path . 'international-relations-and-politics-2.jpg'],
        ],
        'School of Social Sciences' => [
            'description' => 'The School of Social Sciences Library, located at Mahatma Gandhi University’s Pullarikkunnu campus, covers 3,950 sq. ft. and holds 13,000 documents. Rare holdings include the Shungoony Menon Collection, featuring the Report on the Administration of Travancore (1862–1916), and the Mathew Kurian Collection of the founder of the Indian Institute for Regional Development Studies. Facilities include an air-conditioned stack room, reading space, Wi-Fi and computer terminals. Open-access articles are indexed in Koha, while academic events are preserved in the Memoria digital video archives collection.',
            'images' => [$image_path . 'social-sciences.jpg'],
        ],
        'School of Tourism Studies' => [
            'description' => 'The Library of the School of Tourism at Mahatma Gandhi University, Kottayam supports teaching, learning and research. It maintains a total collection of 1,856 books and facilitates academic excellence through high-quality learning and research services. All functions are automated through Koha, providing smooth, user-oriented services to students, researchers and teachers.',
            'images' => [$image_path . 'tourism-studies.jpg'],
        ],
    ];
}

function department_library_sync_official_data(PDO $pdo) {
    $version = 'department-library-official-content-2026-10-26';
    $versions_table_exists = $pdo->query("SHOW TABLES LIKE 'site_content_versions'")->fetchColumn();
    if ($versions_table_exists === false) {
        try {
            $pdo->exec('CREATE TABLE site_content_versions (content_key VARCHAR(191) PRIMARY KEY, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        } catch (PDOException $exception) {
            error_log('Department library content versioning unavailable: ' . $exception->getMessage());
            return;
        }
    }

    $version_stmt = $pdo->prepare('SELECT content_key FROM site_content_versions WHERE content_key = ?');
    $version_stmt->execute([$version]);
    if ($version_stmt->fetchColumn()) {
        return;
    }

    $update = $pdo->prepare('UPDATE department_library SET description = ?, library_image = ?, library_images = ? WHERE department = ?');
    foreach (department_library_official_data() as $department => $data) {
        $images = $data['images'];
        $update->execute([$data['description'], $images[0], json_encode($images, JSON_UNESCAPED_SLASHES), $department]);
    }

    $pdo->prepare('INSERT INTO site_content_versions (content_key) VALUES (?)')->execute([$version]);
}

function department_library_seed_if_empty(PDO $pdo) {
    $count = (int) $pdo->query('SELECT COUNT(*) FROM department_library')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $items = [
        ['School of Behavioural Sciences', 'Nisha Raj', 'Professional Assistant Gr.II', 'uploads/department-library/image1.jpeg'],
        ['School of Biosciences', 'Anoop N', 'Reference Assistant', 'uploads/department-library/image2.jpeg'],
        ['School of Chemical Sciences', 'Seema V Madhu', 'Reference Assistant', 'uploads/department-library/image3.png'],
        ['School of Computer Sciences', 'Tintu James', 'Professional Assistant Gr.II', 'uploads/department-library/image4.jpeg'],
        ['School of Environmental Sciences', 'Tudy Johnson', 'Reference Assistant', 'uploads/department-library/image5.jpeg'],
        ['School of Gandhian Thought and Development Studies', 'Sajna K K', 'Professional Assistant Gr.I', 'uploads/department-library/image6.jpeg'],
        ['School of Indian Legal Thought', 'Dr. Prajeesh Bhaskaran', 'Assistant Librarian Gr.II', 'uploads/department-library/image7.jpeg'],
        ['School of Indian Legal Thought', 'Elby T J', 'Professional Assistant Gr.II', 'uploads/department-library/image8.png'],
        ['School of Letters', 'Shijudas C D', 'Assistant Librarian Gr.II', 'uploads/department-library/image9.jpeg'],
        ['School of Letters', 'Aparna Thulaseedharan', 'Professional Assistant Gr.II', 'uploads/department-library/image10.jpeg'],
        ['School of Management and Business Studies', 'Sini E M', 'Reference Assistant', 'uploads/department-library/image11.jpeg'],
        ['School of Pedagogical Sciences', 'Malavika S', 'Professional Assistant Gr.II', 'uploads/department-library/image12.jpeg'],
        ['School of Pure and Applied Physics', 'Vijitha K G', 'Reference Assistant', 'uploads/department-library/image13.jpeg'],
        ['School of International Relations and Politics', 'Nazeem Nizar', 'Professional Assistant Gr.II', 'uploads/department-library/image14.jpeg'],
        ['School of Social Sciences', 'Shibu M P', 'Assistant Librarian Gr.I', 'uploads/department-library/image15.jpeg'],
        ['School of Social Sciences', 'Manu P S', 'Professional Assistant Gr.II', 'uploads/department-library/image16.jpeg'],
        ['School of Tourism Studies', 'Masheeka Salam', 'Professional Assistant Gr.II', 'uploads/department-library/image17.jpeg'],
    ];

    $stmt = $pdo->prepare('
        INSERT INTO department_library (department, staff_name, designation, description, librarian_image, image, display_order)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');

    foreach ($items as $index => $item) {
        $description = department_library_default_description($item[0]);
        $stmt->execute([$item[0], $item[1], $item[2], $description, $item[3], $item[3], ($index + 1) * 10]);
    }
}

function department_library_default_description($department) {
    return 'The department library of ' . $department . ' supports students, research scholars, and faculty with subject-focused collections, reading support, and access guidance coordinated with the University Library.';
}

function department_library_upload_image($file, $current_image = null) {
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $current_image;
    }
    $target_dir = dirname(__DIR__) . '/uploads/department-library/';
    $filename = mgu_upload_image_file($file, $target_dir);
    if ($filename === false || $filename === '') {
        return $current_image;
    }
    return 'uploads/department-library/' . $filename;
}
