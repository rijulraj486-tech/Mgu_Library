<?php
$body_class = 'page-about';
include 'header.php';
require_once __DIR__ . '/config/team_module.php';
$page_about = get_page_content('about');
$page_vision = get_page_content('vision-mission');
$page_rules = get_page_content('library-rules');
team_module_ensure_schema($pdo);
team_module_seed_if_empty($pdo);

$default_team_image = team_module_default_image();
$team_members = $pdo->query('SELECT * FROM team ORDER BY display_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
$team_directory = [];

foreach ($team_members as $member) {
    $section_name = !empty($member['section']) ? $member['section'] : 'Other';
    if (!isset($team_directory[$section_name])) {
        $team_directory[$section_name] = ['members' => []];
    }

    $member_image = !empty($member['image']) ? ltrim((string) $member['image'], '/') : '';
    if ($member_image === '' || !is_file(__DIR__ . '/' . $member_image)) {
        $member_image = team_module_staff_image($member['name']) ?: $default_team_image;
    }

    $team_directory[$section_name]['members'][] = [
        'name' => $member['name'],
        'title' => $member['title'],
        'email' => $member['email'] ?? null,
        'image' => $member_image,
    ];
}

if (empty($team_directory)) {
    $team_directory = [
    'University Librarian' => [
        'members' => [
            [
                'name' => 'Letha Aravind',
                'title' => 'Deputy Librarian i/c of University Librarian',
                'email' => 'library@mgu.ac.in',
                'image' => $default_team_image ,
            ],
        ],
    ],
    'Acquisition Section I' => [
        'members' => [
            [
                'name' => 'Susan Chacko',
                'title' => 'Assistant Librarian Gr.I',
                'email' => 'mguacqn@gmail.com',
                'image' => $member_image,
            ],
            [
                'name' => 'Aparna Ramkumar',
                'title' => 'Professional Assistant Gr.I',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Acquisition Section II' => [
        'members' => [
            [
                'name' => 'Dr. Deepa R',
                'title' => 'Assistant Librarian (UGC)',
                'email' => 'mgulacq2@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Ashitha K',
                'title' => 'Professional Assistant Gr. I',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Technical Section' => [
        'members' => [
            [
                'name' => 'Dr. Savithry T K',
                'title' => 'Assistant Librarian (UGC)',
                'email' => 'technicalmgul@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Geetha M P',
                'title' => 'Reference Assistant',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Circulation Section' => [
        'members' => [
            [
                'name' => 'Dr. Gireesh Kumar V',
                'title' => 'Assistant Librarian Gr.II',
                'email' => 'mgcirculation@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Sreeja P S',
                'title' => 'Reference Assistant',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Salini P N',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Pushpalatha R Sathyan',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Asha K J',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Anila K Sukumaran',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Maintenance Section' => [
        'members' => [
            [
                'name' => 'Dr. Sabu K',
                'title' => 'Assistant Librarian Gr.I',
                'email' => 'mainmgul@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Anchana A R',
                'title' => 'Reference Assistant',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Dr. Ancy Jacob',
                'title' => 'Reference Assistant',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Bincy Pakkulathil',
                'title' => 'Professional Assistant Gr.I',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Sruthi N',
                'title' => 'Professional Assistant Gr.I',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Dr. Deepa P K',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Periodical Section' => [
        'members' => [
            [
                'name' => 'Saritha R',
                'title' => 'Assistant Librarian Gr.I',
                'email' => 'mgulperd@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Nikhitha Nixon',
                'title' => 'Professional Assistant Gr. I',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Reference Section' => [
        'members' => [
            [
                'name' => 'Dr. Shaini Gopinath A',
                'title' => 'Assistant Librarian Gr.I',
                'email' => 'mgulreference3@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Dr. Sumana K P',
                'title' => 'Professional Assistant Gr.I',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Documentation Section' => [
        'members' => [
            [
                'name' => 'Siju Jose M',
                'title' => 'Assistant Librarian Gr.II',
                'email' => 'mgulds19@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Soumya K S',
                'title' => 'Reference Assistant',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Meera R',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Electronic Thesis and Dissertations' => [
        'members' => [
            [
                'name' => 'Dr. Vimal Kumar V',
                'title' => 'Assistant Librarian Gr.II',
                'email' => 'mguetdlab@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Dr. Indira B',
                'title' => 'Assistant Librarian Gr.II',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Study Centre Collection' => [
        'members' => [
            [
                'name' => 'Viju V',
                'title' => 'Assistant Librarian Gr.II',
                'email' => 'studycentrecollection@gmail.com',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Aswathy Ajayan',
                'title' => 'Professional Assistant Gr.I',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Sanish Sathyan',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Neenamol M G',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Mary Antony',
                'title' => 'Professional Assistant Gr.II',
                'image' => $default_team_image,
            ],
        ],
    ],
    'Administrative Staff' => [
        'members' => [
            [
                'name' => 'Joy Mathew',
                'title' => 'Administrative Officer',
                'email' => 'mguloffice@mgu.ac.in',
                'image' => $default_team_image,
            ],
            [
                'name' => 'Vishnu R',
                'title' => 'Assistant Section Officer',
                'image' => $default_team_image,
            ],
        ],
    ],
    ];
}

$ordered_team_directory = [];
foreach (team_module_sections() as $section_name) {
    if (isset($team_directory[$section_name])) {
        $ordered_team_directory[$section_name] = $team_directory[$section_name];
    }
}
foreach ($team_directory as $section_name => $section_data) {
    if (!isset($ordered_team_directory[$section_name])) {
        $ordered_team_directory[$section_name] = $section_data;
    }
}

$team_directory = $ordered_team_directory;
$flow_sections = array_keys($team_directory);
$first_active = !empty($flow_sections) ? $flow_sections[0] : null;
?>
<style>
/* Scoped styles for about page */
.about-hero {
    background-image: url('img/new1.jpg');
    background-size: cover;
    background-position: center center;
    position: relative;
    padding: 20px 0;
}
.about-hero .overlay-bg { background: rgba(0,0,0,0.6); }

.page-section { padding: 80px 0; }
.section-heading { text-align: center; margin-bottom: 50px; }
.section-heading h2 { font-size: 36px; font-weight: 700; color: #1d2433; margin-bottom: 15px; }
.section-heading p { font-size: 18px; color: #667085; max-width: 700px; margin: 0 auto; }

.modern-card {
    background: #fff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
    padding: 40px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}
.modern-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 40px rgba(0,0,0,0.08);
}

/* About MGU layout */
.about-mgu-grid { display: block; }
.about-mgu-grid::after { display: table; clear: both; content: ''; }
.about-image-card {
    float: left; width: 48%; aspect-ratio: 16 / 9; margin: 0 40px 24px 0; overflow: hidden; position: relative; border-radius: 30px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.08);
    display: flex;
}
.about-image-card video { 
    width: 100%; 
    height: auto; 
    aspect-ratio: 16 / 9; 
    object-fit: contain; 
    display: block; 
    border-radius: 30px; 
    transform: translateZ(0); 
    filter: contrast(1.05) saturate(1.05); 
}
.about-card.modern-about-card { 
    width: auto;
    padding: 36px 42px;
    border-radius: 30px; 
    background: #ffffff; 
    box-shadow: 0 15px 40px rgba(0,0,0,0.08); 
    display: block;
}

.about-badge {
    display: inline-flex; align-items: center; gap: 10px; padding: 8px 16px;
    border-radius: 50px; background: #eef4ff; color: #1f4fff; font-size: 13px; font-weight: 600; margin-bottom: 20px;
}
.about-title { font-size: 32px; font-weight: 700; line-height: 1.3; margin-bottom: 15px; color: #1d2433; }
.about-subtitle { font-size: 16px; color: #667085; margin-bottom: 20px; line-height: 1.6; }
.about-description { display: block; }
.about-description p { font-size: 15px; line-height: 1.7; color: #555; margin-bottom: 15px; }

.feature-grid { margin-top: 25px; display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; }
.feature-item { display: flex; align-items: center; gap: 12px; padding: 15px; background: #f8fafc; border-radius: 12px; transition: 0.3s; }
.feature-item:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.05); background: #fff; }
.feature-item i { width: 40px; height: 40px; border-radius: 50%; background: #eef4ff; color: #2b62ff; display: flex; align-items: center; justify-content: center; font-size: 18px; }
.feature-item span { font-weight: 600; color: #1d2433; font-size: 15px; }

/* Stats */
.stats-wrapper { background: #f8fafc; padding: 60px 0; }
.stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px; max-width: 1200px; margin: 0 auto; padding: 0 20px; }
.stats-card { background: #fff; padding: 30px; border-radius: 20px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.03); transition: 0.3s; }
.stats-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.06); }
.stats-card strong { display: block; font-size: 36px; font-weight: 800; color: #2b62ff; margin-bottom: 10px; }
.stats-card span { color: #667085; font-size: 16px; font-weight: 500; }

/* Vision & Mission */
.vision-mission-card { background: #fff; border-radius: 20px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); height: 100%; border: 1px solid #f1f5f9; transition: 0.3s; }
.vision-mission-card:hover { box-shadow: 0 15px 40px rgba(0,0,0,0.08); border-color: #e2e8f0; }
.vision-mission-card .icon { width: 60px; height: 60px; background: #eef4ff; color: #2b62ff; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 25px; }
.vision-mission-card h3 { font-size: 24px; font-weight: 700; color: #1d2433; margin-bottom: 15px; }
.vision-mission-card p { color: #555; line-height: 1.8; font-size: 16px; margin: 0; }

/* Library Collection */
.collection-section { background: #f8fafc; }
.collection-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; }
.collection-item { background: #fff; border-radius: 15px; padding: 25px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 5px 20px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; transition: 0.3s; }
.collection-item:hover { transform: translateX(5px); box-shadow: 0 8px 25px rgba(0,0,0,0.06); border-color: #e2e8f0; }
.collection-info { display: flex; align-items: center; gap: 15px; }
.collection-icon { width: 45px; height: 45px; background: #f8fafc; color: #2b62ff; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
.collection-name { font-weight: 600; color: #1d2433; font-size: 16px; }
.collection-count { font-weight: 700; color: #2b62ff; font-size: 20px; background: #eef4ff; padding: 5px 15px; border-radius: 20px; }

/* Membership Accordion */
.modern-accordion .card { border: none; border-radius: 15px; margin-bottom: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.03); overflow: hidden; background: #fff; border: 1px solid #f1f5f9; }
.modern-accordion .card-header { background: #fff; border-bottom: none; padding: 0; }
.modern-accordion .btn-link { width: 100%; text-align: left; padding: 20px 25px; color: #1d2433; font-weight: 600; font-size: 18px; text-decoration: none; display: flex; justify-content: space-between; align-items: center; }
.modern-accordion .btn-link:hover, .modern-accordion .btn-link:focus { text-decoration: none; background: #f8fafc; }
.modern-accordion .btn-link::after { content: '\f107'; font-family: 'FontAwesome'; transition: 0.3s; }
.modern-accordion .btn-link[aria-expanded="true"]::after { transform: rotate(180deg); }
.modern-accordion .card-body { padding: 25px; background: #fff; color: #555; line-height: 1.8; border-top: 1px solid #f1f5f9; }
.modern-accordion .card-body ul { padding-left: 20px; margin-top: 15px; }
.modern-accordion .card-body ul li { margin-bottom: 10px; }

/* Library Rules */
.rules-section { background: #f8fafc; }
.rules-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
.rule-item { background: #fff; padding: 20px 25px; border-radius: 15px; display: flex; align-items: flex-start; gap: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.03); border: 1px solid #f1f5f9; }
.rule-icon { color: #ef4444; font-size: 20px; margin-top: 3px; }
.rule-text { color: #475569; font-size: 16px; line-height: 1.6; }

/* Library Team */
#library-team {
    padding: 46px 0 60px;
}
#library-team .section-heading {
    margin-bottom: 24px;
}
#library-team .section-heading h2 {
    margin-bottom: 8px;
    font-size: 30px;
}
#library-team .section-heading p {
    font-size: 15px;
}
.team-flow-shell {
    background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
    border: 1px solid #dbe8ff;
    border-radius: 32px;
    padding: 32px;
}
.flowchart-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
    margin-bottom: 40px;
}
.flow-node {
    background: #ffffff;
    border: 1px solid #b9d0ff;
    color: #1f3f8f;
    padding: 14px 20px;
    border-radius: 18px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s ease;
    box-shadow: 0 10px 25px rgba(31, 63, 143, 0.08);
    user-select: none;
    text-align: center;
    min-width: 210px;
}
.flow-node:hover,
.flow-node.active {
    background: #2b62ff;
    color: #fff;
    border-color: #2b62ff;
    transform: translateY(-2px);
    box-shadow: 0 14px 35px rgba(43, 98, 255, 0.22);
}
.flow-line-vertical {
    width: 2px;
    height: 28px;
    background: linear-gradient(180deg, #2b62ff 0%, #b9d0ff 100%);
    margin: 0 auto;
}
.flow-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 14px;
    width: 100%;
}
.team-section-content {
    display: none;
    animation: fadeIn 0.35s ease forwards;
}
.team-section-content.active {
    display: block;
}
.team-panel {
    background: #fff;
    border-radius: 28px;
    border: 1px solid #e6eefc;
    box-shadow: 0 18px 45px rgba(15, 23, 42, 0.06);
    overflow: hidden;
}
.team-panel-header {
    padding: 28px 30px 22px;
    background: linear-gradient(135deg, #f4f8ff 0%, #eef4ff 100%);
    border-bottom: 1px solid #dbe8ff;
}
.team-panel-header h3 {
    margin: 0 0 8px;
    font-size: 28px;
    color: #16357a;
}
.team-panel-header p {
    margin: 0;
    color: #5f6f93;
    font-size: 15px;
}
.team-members-list {
    display: grid;
    grid-template-columns: 1fr;
    gap: 18px;
    padding: 28px;
}
.staff-detail-card {
    display: grid;
    grid-template-columns: 240px minmax(0, 1fr);
    align-items: stretch;
    gap: 0;
    border: 1px solid #e8eef9;
    border-radius: 22px;
    background: #fff;
    overflow: hidden;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
}
.staff-detail-card:hover {
    transform: translateY(-4px);
    border-color: #cfe0ff;
    box-shadow: 0 14px 30px rgba(43, 98, 255, 0.08);
}
.staff-photo-wrap {
    min-height: 240px;
    background: #edf4ff;
}
.staff-detail-card h4 {
    margin: 0 0 8px;
    font-size: 20px;
    color: #1d2433;
}
.staff-avatar {
    width: 100%;
    height: 100%;
    min-height: 240px;
    border-radius: 0;
    object-fit: cover;
    display: block;
    background: #f8fbff;
}
.staff-content {
    padding: 28px 30px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.staff-role {
    margin: 0 0 14px;
    color: #45608f;
    font-size: 15px;
    font-weight: 600;
}
.staff-email {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 999px;
    background: #eef4ff;
    color: #1f4fff;
    font-size: 14px;
    font-weight: 600;
    word-break: break-all;
}
.staff-email:hover {
    color: #163dc9;
    text-decoration: none;
}

/* Staff directory layout */
.team-directory-shell {
    display: flex;
    flex-direction: column;
    gap: 34px;
    padding: 34px;
    border: 1px solid #eadfca;
    border-radius: 28px;
    background: #fbfaf7;
}
.team-directory-section {
    overflow: hidden;
    border: 1px solid #e8e1d5;
    border-radius: 20px;
    background: #ffffff;
    box-shadow: 0 14px 34px rgba(57, 39, 20, 0.07);
}
.team-directory-section.team-directory-featured {
    border-color: rgba(184, 126, 0, 0.35);
    box-shadow: 0 20px 46px rgba(80, 52, 14, 0.12);
}
.team-directory-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 18px;
    padding: 24px 28px 20px;
    border-bottom: 1px solid #eee8df;
    background: linear-gradient(135deg, #fffdf8 0%, #f7f1e5 100%);
}
.team-directory-kicker {
    display: block;
    margin-bottom: 6px;
    color: #a56a00;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.13em;
    text-transform: uppercase;
}
.team-directory-heading h3 {
    margin: 0;
    color: #241b14;
    font-size: 25px;
    font-weight: 800;
}
.team-directory-count {
    flex: 0 0 auto;
    padding: 7px 12px;
    border: 1px solid #ead8b3;
    border-radius: 999px;
    color: #8b5c08;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}
.team-directory-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    padding: 24px;
}
.team-directory-card {
    display: grid;
    grid-template-columns: 132px minmax(0, 1fr);
    min-width: 0;
    overflow: hidden;
    border: 1px solid #eee9e1;
    border-radius: 16px;
    background: #fff;
    transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
}
.team-directory-card:hover {
    transform: translateY(-3px);
    border-color: #e2c98f;
    box-shadow: 0 12px 24px rgba(80, 52, 14, 0.1);
}
.team-directory-featured .team-directory-grid {
    grid-template-columns: 1fr;
    padding: 26px;
}
.team-directory-featured .team-directory-card {
    grid-template-columns: minmax(260px, 42%) minmax(0, 1fr);
}
.team-directory-photo {
    min-height: 170px;
    background: #eee6d8;
}
.team-directory-featured .team-directory-photo {
    min-height: 330px;
}
.team-directory-photo img {
    display: block;
    width: 100%;
    height: 100%;
    min-height: 170px;
    object-fit: cover;
    object-position: center top;
}
.team-directory-featured .team-directory-photo img {
    min-height: 330px;
}
.team-directory-details {
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-width: 0;
    padding: 22px 24px;
}
.team-directory-details h4 {
    margin: 0 0 8px;
    color: #211a15;
    font-size: 19px;
    font-weight: 800;
}
.team-directory-featured .team-directory-details h4 {
    font-size: 30px;
}
.team-directory-role {
    margin: 0;
    color: #775d3d;
    font-size: 14px;
    font-weight: 700;
    line-height: 1.5;
}
.team-directory-featured .team-directory-role {
    color: #a56a00;
    font-size: 17px;
}
.team-directory-address {
    margin: 18px 0 0;
    color: #665b50;
    font-size: 14px;
    line-height: 1.7;
}
.team-directory-email {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: 8px;
    margin-top: 16px;
    padding: 8px 11px;
    border-radius: 8px;
    background: #fff7e4;
    color: #936000;
    font-size: 13px;
    font-weight: 700;
    word-break: break-word;
}
.team-directory-email:hover {
    color: #684200;
    text-decoration: none;
    background: #f8e8bd;
}
.title-row {
    display: flex;
    align-items: center;
    gap: 15px;
    margin-bottom: 15px;
}

.title-row .icon {
    flex-shrink: 0;
}

.title-row h3 {
    margin: 0;
}

/* Responsive */
@media (max-width: 991px) {
    .about-mgu-grid { display: flex; flex-direction: column; gap: 22px; }
    .about-image-card { float: none; margin: 0; }
    .about-image-card, .about-card.modern-about-card { min-width: 100%; width: 100%; }
    .about-card.modern-about-card { padding: 28px 24px; }
    .about-description { grid-template-columns: 1fr; }
    .page-section { padding: 60px 0; }
    .about-title { font-size: 32px; }
    .feature-grid { grid-template-columns: 1fr; }
    .team-flow-shell { padding: 24px; }
    .team-panel-header { padding: 24px 22px 18px; }
    .team-panel-header h3 { font-size: 24px; }
    .team-members-list { padding: 22px; }
    .staff-detail-card { grid-template-columns: 200px minmax(0, 1fr); }
    .staff-photo-wrap,
    .staff-avatar { min-height: 220px; }
    .staff-content { padding: 24px; }
    .team-directory-shell { padding: 22px; }
    .team-directory-featured .team-directory-card { grid-template-columns: 220px minmax(0, 1fr); }
    .team-directory-featured .team-directory-photo,
    .team-directory-featured .team-directory-photo img { min-height: 260px; }
}
@media (max-width: 767px) {
    .staff-detail-card { grid-template-columns: 1fr; }
    .staff-photo-wrap,
    .staff-avatar { min-height: 260px; }
    .team-directory-shell { padding: 14px; gap: 22px; border-radius: 20px; }
    .team-directory-heading { align-items: flex-start; flex-direction: column; padding: 20px; }
    .team-directory-heading h3 { font-size: 21px; }
    .team-directory-grid,
    .team-directory-featured .team-directory-grid { grid-template-columns: 1fr; padding: 14px; }
    .team-directory-card,
    .team-directory-featured .team-directory-card { grid-template-columns: 112px minmax(0, 1fr); }
    .team-directory-featured .team-directory-photo,
    .team-directory-featured .team-directory-photo img,
    .team-directory-photo,
    .team-directory-photo img { min-height: 170px; }
    .team-directory-details,
    .team-directory-featured .team-directory-details { padding: 18px; }
    .team-directory-featured .team-directory-details h4 { font-size: 23px; }
    .team-directory-featured .team-directory-role { font-size: 14px; }
}
</style>

<section class="banner-area relative about-hero" id="home">
    <div class="overlay overlay-bg"></div>
    <div class="container">
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-10 text-center text-white">
                <h1 class="text-white">About The Library</h1>
                <p class="text-white link-nav"><a href="index.php">Home</a> <span class="lnr lnr-arrow-right"></span> <a href="about.php">About Us</a></p>
            </div>
        </div>
    </div>
</section>

<section id="about-mgu" class="page-section">
    <div class="container">
        <?php if ($page_about): ?>
            <div class="row">
                <div class="col-md-12">
                    <?php echo $page_about['content']; ?>
                </div>
            </div>
        <?php else: ?>
        <div class="about-mgu-grid">
            <div class="about-image-card">
                <video src="video/mgu_video.mp4" autoplay muted loop playsinline></video>
            </div>
            <div class="about-card modern-about-card">
                <!-- <div class="about-badge">
                    <i class="fa fa-book"></i>
                    About MGU Library
                </div> -->
                <h2 class="about-title">
                    Knowledge Hub of Mahatma Gandhi University
                </h2>
                
                <div class="about-description">
                    <p align="justify">
                        The Mahatma Gandhi University Library is situated on the University’s main campus at Athirampuzha, 13 km away from Kottayam town, on the top of the Priyadarshini hills. The University Library was started in 1989 under the supervision of a Special Officer, Prof. K A Isaac, former University Librarian and Prof. & Head, Dept of Library & Information Science, University of Kerala. The Library, from its infancy, has taken keen initiatives and attention to develop in modern lines, including the application of ICT in its activities and services. MGU Library and Information System consist of the University Central Library and the libraries of 21 schools/ departments.
     </p>
                    <p align="justify">
                    The Library is a member of the INFLIBNET Centre, Ahmedabad (INFormation and LIBrary NETwork), an Inter-University Centre of the University Grants Commission. INFLIBNET Centre support has improved the quality and relevance of University Information Services. The University Library is a fully automated system using the Open Source Software Koha for in-house Management. It is also an Institutional member of the DELNET (Developing Library Network, New Delhi). As a member of these networks, the library provides access to the resources of other major libraries in the nation to its users. </p>
                <p align="justify">The Mahatma Gandhi University was one of the first fifty Universities under the UGC-Infonet Programme. Through One Nation One Subscription (ONOS) initiated by Government of India, Central sector Scheme of Ministry of Education  (MoE) provides access  to 13000+ journals from 30 Publishers from January 2025 onwards. The INFLIBNET Centre, An IUC of UGC, Gandhinagar is  entrusted an Implementing Agency for the Scheme.  The library also has back volumes of the journals published by major publishers like Sage Online, Wiley International, Cambridge online and Springer online.</p>
                <p align="justify">The Mahatma Gandhi University (MGU) won the State IT award in 2009 in the e-learning category for its University Online Theses Digital Library. With the launching of the Mahatma Gandhi University Online Theses Digital Library, it has become the first Indian university to adopt open access to its doctoral research theses to academics worldwide through www.mgutheses.in. The university library also bagged the Library Technology Conclave (LTC) 2019 Koha Library Award for the best Koha implementation at the national level.</p>
            </div>
                <!-- <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fa fa-graduation-cap"></i>
                        <span>Academic Excellence</span>
                    </div>
                    <div class="feature-item">
                        <i class="fa fa-search"></i>
                        <span>Research Support</span>
                    </div>
                    <div class="feature-item">
                        <i class="fa fa-database"></i>
                        <span>Digital Resources</span>
                    </div>
                    <div class="feature-item">
                        <i class="fa fa-users"></i>
                        <span>Student Services</span>
                    </div>
                </div> -->
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<div class="stats-wrapper">
    <div class="stats-row">
        <div class="stats-card">
            <strong>1,34,313+</strong>
            <span>Books Collection</span>
        </div>
        <div class="stats-card">
            <strong>13,000+</strong>
            <span>Online Journals</span>
        </div>
        <div class="stats-card">
            <strong>21</strong>
            <span>Department Libraries</span>
        </div>
        <div class="stats-card">
            <strong>24/7</strong>
            <span>Digital Access</span>
        </div>
    </div>
</div>

<section id="vision-mission" class="page-section">
    <div class="container">
        <?php if ($page_vision): ?>
            <div class="row">
                <div class="col-md-12">
                    <?php echo $page_vision['content']; ?>
                </div>
            </div>
        <?php else: ?>
            <!-- <div class="section-heading">
                <h2>Vision & Mission</h2>
                <p>Our commitment to excellence, service, and knowledge dissemination.</p>
            </div> -->
          <div class="row">
    <div class="col-md-6 mb-4 mb-md-0">
        <div class="vision-mission-card">
            <div class="title-row">
                <div class="icon"><i class="fa fa-eye"></i></div>
                <h3>Our Vision</h3>
            </div>
            <p align="justify">
                   &nbsp;  &nbsp;  &nbsp;  &nbsp;  &nbsp;To be a center of excellence for academic and research information,
                empowering our community with knowledge and fostering a culture of
                lifelong learning and innovation.
            </p>
        </div>
    </div>

    <div class="col-md-6">
        <div class="vision-mission-card">
            <div class="title-row">
                <div class="icon"><i class="fa fa-bullseye"></i></div>
                <h3>Our Mission</h3>
            </div>
            <p align="justify">
              &nbsp;  &nbsp;  &nbsp;  &nbsp;  &nbsp;To provide comprehensive and high-quality information resources and
                services. We aim to support the university's teaching, learning, and
                research activities by creating an intellectually stimulating
                environment and promoting information literacy.
            </p>
        </div>
    </div>
</div>
        <?php endif; ?>
    </div>
</section>
<!-- 
<section id="library-collection" class="page-section collection-section">
    <div class="container">
        <div class="section-heading">
            <h2>Library Collection</h2>
            <p>Explore our diverse and extensive academic resources carefully curated for your needs.</p>
        </div>
        <div class="collection-grid">
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-book"></i></div>
                    <span class="collection-name">Books</span>
                </div>
                <span class="collection-count">1,34,313</span>
            </div>
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-tablet"></i></div>
                    <span class="collection-name">E-books</span>
                </div>
                <span class="collection-count">8,076</span>
            </div>
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-newspaper-o"></i></div>
                    <span class="collection-name">Popular magazines</span>
                </div>
                <span class="collection-count">29</span>
            </div>
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-bookmark"></i></div>
                    <span class="collection-name">Bound Journals</span>
                </div>
                <span class="collection-count">9,356</span>
            </div>
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-archive"></i></div>
                    <span class="collection-name">Online Journal Archives</span>
                </div>
                <span class="collection-count">320</span>
            </div>
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-database"></i></div>
                    <span class="collection-name">Online Databases</span>
                </div>
                <span class="collection-count">02</span>
            </div>
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-globe"></i></div>
                    <span class="collection-name">E-Journal collection (ONOS)</span>
                </div>
                <span class="collection-count">13,000+</span>
            </div>
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-file-text-o"></i></div>
                    <span class="collection-name">Theses</span>
                </div>
                <span class="collection-count">3,852</span>
            </div>
            <div class="collection-item">
                <div class="collection-info">
                    <div class="collection-icon"><i class="fa fa-dot-circle-o"></i></div>
                    <span class="collection-name">CD/DVD</span>
                </div>
                <span class="collection-count">392</span>
            </div>
        </div>
    </div>
</section> -->

<!-- <section id="membership" class="page-section">
    <div class="container">
        <div class="section-heading">
            <h2>Membership</h2>
            <p>Details on how to become a part of the MGU Library community.</p>
        </div>
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="accordion modern-accordion" id="membershipAccordion">
                    <div class="card">
                        <div class="card-header" id="headingOne">
                            <h3 class="mb-0">
                                <button class="btn btn-link" type="button" data-toggle="collapse" data-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                    Library Membership
                                </button>
                            </h3>
                        </div>
                        <div id="collapseOne" class="collapse show" aria-labelledby="headingOne" data-parent="#membershipAccordion">
                            <div class="card-body">
                                <p>Membership of the library is open to the following categories:</p>
                                <ul>
                                    <li>Teachers, students, research scholars, post-doctoral fellows and non-teaching staff of the university</li>
                                    <li>Teachers, research scholars and postgraduate students of aided affiliated colleges</li>
                                    <li>Membership to any other user category can be given only with the approval of the Library Advisory Committee.</li>
                                </ul>
                                <p>Applications for membership are available on the website <a href="http://library.mgu.ac.in" target="_blank" class="text-primary">http://library.mgu.ac.in</a>. To join, one must submit the required application form, which has been duly approved by the relevant Head of the institution, along with a caution deposit and mail a soft copy of their photo to <a href="mailto:mgcirculation@gmail.com" class="text-primary">mgcirculation@gmail.com</a></p>
                                <p>The application of a research scholar should be recommended both by the respective research guide, and the head of the research centre & the applicant should submit a copy of the registration order. Provisional registration will not be considered for library membership.</p>
                                <p>Non-teaching staff of the university should have their membership applications recommended by the concerned Assistant Registrar and above.</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header" id="headingTwo">
                            <h3 class="mb-0">
                                <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                    Membership Fee
                                </button>
                            </h3>
                        </div>
                        <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-parent="#membershipAccordion">
                            <div class="card-body">
                                <p>At the time of admission, students, research scholars, post-doctoral fellows, and non-teaching staff will have to pay  ₹200 as a caution deposit, whereas teachers will have to pay  ₹500. </p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header" id="headingThree">
                            <h3 class="mb-0">
                                <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                    Graduate Membership
                                </button>
                            </h3>
                        </div>
                        <div id="collapseThree" class="collapse" aria-labelledby="headingThree" data-parent="#membershipAccordion">
                            <div class="card-body">
                                <p>Graduates in any discipline from a recognised university can apply for this membership. A caution deposit of Rs.1000/- and an annual subscription of Rs.250/-will be collected from them. The applicant should produce the degree certificate in original for verification at the time of membership. The application form, photo and copy of the degree certificate should be attested by a gazetted officer with at least three years of service remaining. The membership is valid for one year and must be renewed yearly.</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header" id="headingFour">
                            <h3 class="mb-0">
                                <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                                    Temporary Membership
                                </button>
                            </h3>
                        </div>
                        <div id="collapseFour" class="collapse" aria-labelledby="headingFour" data-parent="#membershipAccordion">
                            <div class="card-body">
                                <p>Non-members who are desirous of using library resources will be provided temporary membership on the application in the prescribed format for a fee of Rs.50/-. Temporary membership is valid for seven consecutive working days and all library services excluding the lending of books can be availed. The duration of temporary membership will be three months in the case of research scholars who have filed their synopses and are awaiting registration orders, principal investigators, people working on UGC/CSIR research projects, and guest lecturers in university departments.</p>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header" id="headingFive">
                            <h3 class="mb-0">
                                <button class="btn btn-link collapsed" type="button" data-toggle="collapse" data-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                                    Institutional Membership
                                </button>
                            </h3>
                        </div>
                        <div id="collapseFive" class="collapse" aria-labelledby="headingFive" data-parent="#membershipAccordion">
                            <div class="card-body">
                                <p>The library issues institutional membership to affiliated colleges against a caution deposit of  Rs. 5000/- and an annual subscription of Rs.2000/-. The member institutes are eligible for ten library books as per library rules. The membership has to be renewed annually.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section> -->

<section id="library-rules" class="page-section rules-section">
    <div class="container">
        <?php if ($page_rules): ?>
            <div class="row">
                <div class="col-md-12">
                    <?php echo $page_rules['content']; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="section-heading">
                <h2>Library Rules</h2>
                <p>Guidelines to ensure a conducive environment for everyone to learn and grow.</p>
            </div>
            <div class="rules-grid">
                <div class="rule-item">
                    <div class="rule-icon"><i class="fa fa-volume-off"></i></div>
                    <div class="rule-text">Maintain strict silence inside the library premises to respect others' study time.</div>
                </div>
                <div class="rule-item">
                    <div class="rule-icon"><i class="fa fa-id-card-o"></i></div>
                    <div class="rule-text">Identity cards are compulsory for entry and for borrowing any materials.</div>
                </div>
                <div class="rule-item">
                    <div class="rule-icon"><i class="fa fa-briefcase"></i></div>
                    <div class="rule-text">Personal belongings like bags and personal books must be kept at the property counter.</div>
                </div>
                <div class="rule-item">
                    <div class="rule-icon"><i class="fa fa-cutlery"></i></div>
                    <div class="rule-text">Food, drinks, and snacks are strictly prohibited inside the library.</div>
                </div>
                <div class="rule-item">
                    <div class="rule-icon"><i class="fa fa-mobile"></i></div>
                    <div class="rule-text">Mobile phones should be switched off or put on silent mode upon entering.</div>
                </div>
                <div class="rule-item">
                    <div class="rule-icon"><i class="fa fa-calendar-check-o"></i></div>
                    <div class="rule-text">Return all borrowed materials on or before the due date to avoid late fines.</div>
                </div>
                <div class="rule-item">
                    <div class="rule-icon"><i class="fa fa-shield"></i></div>
                    <div class="rule-text">Handle all library materials, books, and property with utmost care and respect.</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<section id="library-team" class="page-section">
    <div class="container">
        <div class="section-heading">
            <h2>Meet the Library Team</h2>
            <p>Staff Data 2026, organized by library section.</p>
        </div>
        
        <?php if (!empty($team_directory)): ?>
            <div class="team-directory-shell">
                <?php foreach ($team_directory as $section_name => $section_data): ?>
                    <?php $is_university_librarian = $section_name === 'University Librarian'; ?>
                    <section class="team-directory-section<?php echo $is_university_librarian ? ' team-directory-featured' : ''; ?>">
                        <div class="team-directory-heading">
                            <div>
                                <h3><?php echo htmlspecialchars($section_name); ?></h3>
                            </div>
                        </div>
                        <div class="team-directory-grid">
                            <?php foreach ($section_data['members'] as $member): ?>
                                <article class="team-directory-card">
                                    <div class="team-directory-photo">
                                        <img src="<?php echo htmlspecialchars(!empty($member['image']) ? $member['image'] : $default_team_image); ?>" alt="<?php echo htmlspecialchars($member['name']); ?>">
                                    </div>
                                    <div class="team-directory-details">
                                        <h4><?php echo htmlspecialchars($member['name']); ?></h4>
                                        <p class="team-directory-role"><?php echo htmlspecialchars($member['title']); ?></p>
                                        <?php if ($is_university_librarian): ?>
                                            <p class="team-directory-address">Mahatma Gandhi University Library<br>Priyadarsini Hills (P.O.)<br>Athirampuzha, Kerala - 686560<br><strong>Office:</strong> 0481 273 3244</p>
                                        <?php endif; ?>
                                        <?php if (!empty($member['email'])): ?>
                                            <a class="team-directory-email" href="mailto:<?php echo htmlspecialchars($member['email']); ?>">
                                                <i class="fa fa-envelope" aria-hidden="true"></i>
                                                <?php echo htmlspecialchars($member['email']); ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="col-12 text-center text-muted">
                <p>Team member information is currently being updated.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'footer.php'; ?>
