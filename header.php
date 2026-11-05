<?php
// header.php
require_once __DIR__ . '/config/session_helper.php';
require_once __DIR__ . '/config/security.php';

if (session_status() === PHP_SESSION_NONE) {
    mgu_require_session();
}
require_once 'config/database.php';
require_once __DIR__ . '/config/library_hours.php';
mgu_library_hours_ensure_display_columns($pdo);

$library_hours_rows = [];
$library_hours_summary = 'Mon-Fri: 8:30 AM - 12:00 AM | Sat: 10:00 AM - 5:00 PM';
$library_hours_status = ['day_label' => date('l'), 'timing_label' => 'Not available', 'is_open' => false, 'status_label' => 'Closed now', 'closes_at' => null];

try {
	$all_library_hours_rows = $pdo->query('SELECT * FROM library_hours ORDER BY display_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
	$library_hours_banner_rows = mgu_library_hours_for_surface($all_library_hours_rows, 'banner');
	$library_hours_rows = mgu_library_hours_for_surface($all_library_hours_rows, 'contact');
	$library_hours_status = mgu_library_current_status($library_hours_banner_rows);
	if (!empty($library_hours_rows)) {
		$today_full = date('l'); // e.g. Monday
		$today_num = date('N'); // 1 (Mon) - 7 (Sun)

		$day_map = [
			'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
			'thursday' => 4, 'friday' => 5, 'saturday' => 6, 'sunday' => 7
		];

		$abbr_map = [
			'mon' => 'monday','tue' => 'tuesday','wed' => 'wednesday',
			'thu' => 'thursday','fri' => 'friday','sat' => 'saturday','sun' => 'sunday'
		];

		$found_today = false;
		foreach ($library_hours_rows as $hours_row) {
			$day_range = trim((string) ($hours_row['day_range'] ?? ''));
			$time_label = trim((string) ($hours_row['timing'] ?? ''));
			if ($day_range === '' || $time_label === '') {
				continue;
			}
			if (strcasecmp($time_label, 'Closed') === 0) {
				continue;
			}

			$segments = preg_split('/[,;]+/', $day_range);
			foreach ($segments as $seg) {
				$seg = trim($seg);
				if ($seg === '') {
					continue;
				}

				// Range like Monday - Friday
				if (preg_match('/[-–—]/', $seg)) {
					$parts = preg_split('/[-–—]/', $seg);
					if (count($parts) === 2) {
						$start = strtolower(trim($parts[0]));
						$end = strtolower(trim($parts[1]));
						$start_key = strtolower(substr($start,0,3));
						$end_key = strtolower(substr($end,0,3));
						$start_num = $day_map[$abbr_map[$start_key]] ?? ($day_map[$start] ?? null);
						$end_num = $day_map[$abbr_map[$end_key]] ?? ($day_map[$end] ?? null);
						if ($start_num && $end_num) {
							if ($start_num <= $end_num) {
								if ($today_num >= $start_num && $today_num <= $end_num) {
									$library_hours_summary = $day_range . ': ' . $time_label;
									$found_today = true;
									break 2;
								}
							} else {
								// wrap-around (e.g., Friday - Monday)
								if ($today_num >= $start_num || $today_num <= $end_num) {
									$library_hours_summary = $day_range . ': ' . $time_label;
									$found_today = true;
									break 2;
								}
							}
						}
					}
				}

				// Single day or short name
				$seg_key = strtolower(substr($seg,0,3));
				if (isset($abbr_map[$seg_key]) && $day_map[$abbr_map[$seg_key]] === (int)$today_num) {
					$library_hours_summary = $day_range . ': ' . $time_label;
					$found_today = true;
					break 2;
				}

				// Full name contained
				if (stripos($seg, $today_full) !== false) {
					$library_hours_summary = $day_range . ': ' . $time_label;
					$found_today = true;
					break 2;
				}
			}
		}

		// Fallback: if today's entry wasn't found use the previous behaviour (concise summary)
		if (!$found_today) {
			$summary_bits = [];
			foreach ($library_hours_rows as $hours_row) {
				$day_label = trim((string) ($hours_row['day_range'] ?? ''));
				$time_label = trim((string) ($hours_row['timing'] ?? ''));
				if ($day_label === '' || $time_label === '') {
					continue;
				}
				if (strcasecmp($time_label, 'Closed') === 0) {
					continue;
				}
				$summary_bits[] = $day_label . ': ' . $time_label;
			}
			if (!empty($summary_bits)) {
				$library_hours_summary = implode(' | ', $summary_bits);
			}
		}
	}
} catch (PDOException $e) {
	$library_hours_rows = [];
}

$admin_session_valid = false;
if (isset($_SESSION['admin_logged_in'], $_SESSION['admin_id']) && $_SESSION['admin_logged_in'] === true) {
    $stmt = $pdo->prepare('SELECT id, username FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['admin_id']]);
    $admin_row = $stmt->fetch();
    if ($admin_row && isset($_SESSION['admin_username']) && $admin_row['username'] === $_SESSION['admin_username']) {
        $admin_session_valid = true;
    } else {
        unset($_SESSION['admin_logged_in'], $_SESSION['admin_username'], $_SESSION['admin_id']);
    }
}
$base_path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$session_endpoint = $base_path . '/admin/session_status.php';

$resolved_body_class = trim((string) ($body_class ?? ''));
if ($resolved_body_class === '') {
    $script_name = pathinfo(basename($_SERVER['SCRIPT_NAME'] ?? 'index.php'), PATHINFO_FILENAME);
    $script_slug = strtolower(str_replace(['_', ' '], '-', $script_name ?: 'page'));
    $resolved_body_class = 'page-' . $script_slug;
}
$resolved_body_class = trim($resolved_body_class . ' public-site-page');

if (!function_exists('get_page_content')) {
    function get_page_content($slug) {
        global $pdo;
        if (!$pdo) {
            return null;
        }
        $stmt = $pdo->prepare('SELECT title, content FROM pages WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $page = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($page && isset($page['content']) && trim($page['content']) !== '') {
            $page['content'] = mgu_sanitize_rich_html((string) $page['content']);
            return $page;
        }
        return null;
    }
}

// Fetch dynamic menu pages
$dynamic_menus = [
    'about' => [],
    'services' => [],
    'resources' => [],
    'support' => []
];
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM pages LIKE 'menu_location'");
    if ($stmt->rowCount() > 0) {
        $menu_pages = $pdo->query('SELECT slug, title, menu_location FROM pages WHERE menu_location IS NOT NULL AND menu_location != "" ORDER BY menu_order ASC, title ASC')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($menu_pages as $mp) {
            $loc = $mp['menu_location'];
            if (isset($dynamic_menus[$loc])) {
                $dynamic_menus[$loc][] = $mp;
            }
        }
    }
} catch (Exception $e) {
    // Column might not exist yet
}
?>
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800;900&display=swap" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<link rel="shortcut icon" href="img/fav.png">
	<meta name="author" content="MGU Library">
	<meta name="description" content="Official website of Mahatma Gandhi University Library, Kottayam. Access library services, resources, research support, membership, news, and events.">
	<meta name="keywords" content="MGU Library, Mahatma Gandhi University Library, Kottayam library, library resources, research support, membership, academic library">
	<meta charset="UTF-8">
	<title><?php echo htmlspecialchars(isset($page_meta_title) ? $page_meta_title : 'MGU Library - Mahatma Gandhi University, Kottayam'); ?></title>

    <link href="https://fonts.googleapis.com/css2?family=Material+Icons+Outlined" rel="stylesheet">
	<link rel="stylesheet" href="css/linearicons.css">
	<link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
	<link rel="stylesheet" href="css/bootstrap.css">
	<link rel="stylesheet" href="css/magnific-popup.css">
	<link rel="stylesheet" href="css/nice-select.css">
	<link rel="stylesheet" href="css/animate.min.css">
	<link rel="stylesheet" href="css/owl.carousel.css">
	<link rel="stylesheet" href="css/main.css?v=20260916">

</head>
<body class="<?php echo htmlspecialchars($resolved_body_class); ?>">	
	<?php include 'chatbot.php'; ?>
	<?php include_once 'accessibility-toolbar.php'; ?>
	<header id="header">
		<div class="container main-menu">
			<div class="row align-items-center justify-content-between d-flex">
				<div id="logo">
					<div class="site-brand-shell">
						<a href="index.php" class="site-brand-home"><img src="img/logo1.png" alt="Mahatma Gandhi University Library" title="Mahatma Gandhi University Library" class="img-fluid site-brand-logo"/></a>
						<div class="site-brand-text">
							<h4 class="site-brand-eyebrow">MAHATMA GANDHI UNIVERSITY</h4>
							<h1 class="site-brand-title">LIBRARY</h1>
						</div>
					</div>
				</div>
				<nav class="mgu-nav" aria-label="Primary Navigation">
					<button class="mgu-nav-toggle" aria-controls="mgu-nav-list" aria-expanded="false" type="button">
						<span class="sr-only">Toggle navigation</span>
						<i class="fa fa-bars" aria-hidden="true"></i>
					</button>
					<ul class="mgu-nav-list" id="mgu-nav-list">
						<li class="mgu-nav-item"><a class="mgu-nav-link" href="index.php">Home</a></li>

						<li class="mgu-nav-item has-dropdown">
							<a class="mgu-nav-link" href="about.php">About</a>
							<button class="mgu-dropdown-toggle" type="button" aria-expanded="false" aria-label="Toggle About submenu">
								<i class="fa fa-chevron-down" aria-hidden="true"></i>
							</button>
							<ul class="mgu-submenu">
								<li><a href="about.php#about-mgu">About MGU Library</a></li>
								<li><a href="about.php#vision-mission">Vision & Mission</a></li>
								<li><a href="about.php#library-rules">Library Rules</a></li>
								<li><a href="about.php#library-team">Library Team</a></li>
								<li><a href="department-library.php">Department Library</a></li>
								
                                <?php foreach ($dynamic_menus['about'] as $dm): ?>
                                    <li><a href="page.php?slug=<?php echo urlencode($dm['slug']); ?>"><?php echo htmlspecialchars($dm['title']); ?></a></li>
                                <?php endforeach; ?>
							</ul>
						</li>

						<li class="mgu-nav-item has-dropdown">
							<a class="mgu-nav-link" href="services.php">Services</a>
							<button class="mgu-dropdown-toggle" type="button" aria-expanded="false" aria-label="Toggle Services submenu">
								<i class="fa fa-chevron-down" aria-hidden="true"></i>
							</button>
							<ul class="mgu-submenu">
								<li><a href="services.php">All Services</a></li>
								<li><a href="membership.php">Membership</a></li>
								<li><a href="downloads.php">Downloads</a></li>
								<li><a href="delnet.php">DELNET</a></li>
                                <?php foreach ($dynamic_menus['services'] as $dm): ?>
                                    <li><a href="page.php?slug=<?php echo urlencode($dm['slug']); ?>"><?php echo htmlspecialchars($dm['title']); ?></a></li>
                                <?php endforeach; ?>
								

								<li class="mgu-nav-item has-dropdown">
									<a class="mgu-nav-link" href="research-support.php">Research Support</a>
									<button class="mgu-dropdown-toggle" type="button" aria-expanded="false" aria-label="Toggle E-Resources submenu">
										<i class="fa fa-chevron-right" aria-hidden="true"></i>
									</button>
									<ul class="mgu-submenu">
										
								<li><a href="plagiarism_check.php">Plagiarism</a></li>
								<li><a href="quillbot_premium.php">QuillBot Premium</a></li>
								<li><a href="grammarly_premium.php">Grammarly Premium</a></li>
								<li><a href="citation_databases.php">Citation Databases</a></li>
									</ul>
								</li>
                                <?php foreach ($dynamic_menus['support'] as $dm): ?>
                                    <li><a href="page.php?slug=<?php echo urlencode($dm['slug']); ?>"><?php echo htmlspecialchars($dm['title']); ?></a></li>
                                <?php endforeach; ?>
							</ul>
						</li>

						<li class="mgu-nav-item has-dropdown">
							<a class="mgu-nav-link" href="resources.php">Resources</a>
							<button class="mgu-dropdown-toggle" type="button" aria-expanded="false" aria-label="Toggle Resources submenu">
								<i class="fa fa-chevron-down" aria-hidden="true"></i>
							</button>
							<ul class="mgu-submenu">
							
								<li class="mgu-nav-item has-dropdown">
									<a class="mgu-nav-link" href="print_resources.php">Print Resources</a>
									<button class="mgu-dropdown-toggle" type="button" aria-expanded="false" aria-label="Toggle E-Resources submenu">
										<i class="fa fa-chevron-right" aria-hidden="true"></i>
									</button>
									<ul class="mgu-submenu">
										
										<li><a href="printjournals.php">Print Journals</a></li>
									</ul>
								</li>
								<li class="mgu-nav-item has-dropdown">
									<a class="mgu-nav-link" href="resources.php">E-Resources</a>
									<button class="mgu-dropdown-toggle" type="button" aria-expanded="false" aria-label="Toggle E-Resources submenu">
										<i class="fa fa-chevron-right" aria-hidden="true"></i>
									</button>
									<ul class="mgu-submenu">
										<li><a href="onos.php">ONOS</a></li>
										<li><a href="subscribed-databases.php">Subscribed Databases</a></li>
										<li><a href="subscribed-e-books.php">Subscribed E-Books</a></li>
										<li><a href="online-journal-archives.php">Online Journal Archives</a></li>
									</ul>
								</li>
								<li><a href="edzter.php">EDZTER</a></li>
								<li><a href="mgu-theses.php">MGU Theses</a></li>
								<li><a href="open-resources.php">Open Resources</a></li>
                                <?php foreach ($dynamic_menus['resources'] as $dm): ?>
                                    <li><a href="page.php?slug=<?php echo urlencode($dm['slug']); ?>"><?php echo htmlspecialchars($dm['title']); ?></a></li>
                                <?php endforeach; ?>
							</ul>
						</li>
						<li class="mgu-nav-item"><a class="mgu-nav-link" href="gallery.php">Gallery</a></li>
						<li class="mgu-nav-item"><a class="mgu-nav-link" href="contact.php">Contact</a></li>
					</ul>
					<div class="mgu-site-search">
						<form action="search.php" method="get" role="search">
							<label class="sr-only" for="mgu-site-search-input">Search the MGU Library website</label>
							<input id="mgu-site-search-input" type="search" name="q" placeholder="Search the website..." required>
							<button type="submit" aria-label="Search the website" title="Search the website">
								<i class="fa fa-search" aria-hidden="true"></i>
								<span class="sr-only">Search</span>
							</button>
						</form>
					</div>
				</nav>
			</div>
		</div>
		<script>
			(function () {
				function setAdminState(state) {
					var adminLinks = document.querySelector('[data-admin-links]');
					var adminLogin = document.querySelector('[data-admin-login]');
					var adminWelcome = document.querySelector('[data-admin-welcome]');
					if (!adminLinks || !adminLogin) return;
					if (state && state.logged_in) {
						adminLinks.style.display = 'inline-flex';
						adminLogin.style.display = 'none';
						if (adminWelcome) {
							adminWelcome.textContent = state.username || 'Admin';
						}
					} else {
						adminLinks.style.display = 'none';
						adminLogin.style.display = 'inline-flex';
					}
				}

				function fetchAdminState() {
					var endpoint = <?php echo json_encode($session_endpoint); ?>;
					if (window.fetch) {
						fetch(endpoint, { credentials: 'same-origin', cache: 'no-store' })
							.then(function (response) { return response.ok ? response.json() : null; })
							.then(function (data) { if (data) setAdminState(data); })
							.catch(function () {});
					} else {
						var xhr = new XMLHttpRequest();
						xhr.open('GET', endpoint, true);
						xhr.withCredentials = true;
						xhr.onreadystatechange = function () {
							if (xhr.readyState === 4 && xhr.status === 200) {
								try { setAdminState(JSON.parse(xhr.responseText)); } catch (e) {}
							}
						};
						xhr.send();
					}
				}

				if (document.readyState === 'loading') {
					document.addEventListener('DOMContentLoaded', function () {
						fetchAdminState();
						setInterval(fetchAdminState, 2000);
					});
				} else {
					fetchAdminState();
					setInterval(fetchAdminState, 2000);
				}

				document.addEventListener('visibilitychange', function () {
					if (!document.hidden) {
						fetchAdminState();
					}
				});

				window.addEventListener('storage', function (event) {
					if (event.key === 'mgu_admin_session_changed') {
						fetchAdminState();
					}
				});
			})();
		</script>
	</header>
