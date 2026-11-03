<?php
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

    // Make the titles already displayed on the homepage manageable on the
    // first upgrade. They can be updated with their real cover photos in Admin.
    if (!$exists) {
        $seed = [
            ['Contemporary Urdu Short Stories from Kolkata', 'Samara Kothari'],
            ['ME: Destination to Destination', 'Neena Prabhakar'],
            ["Harness AI's Creative Power to Drive Innovation", 'miniTech Series'],
            ['NCERT Compendium: Indian & World Geography', 'Suresh Chandra'],
            ['The Politics: A Treatise on Government', 'Aristotle'],
            ['A Journey Through Timeless Heritage of Suriname', 'Dr. Gaurav Gupta'],
            ['NEET Biology Class XI', 'Princeton'],
        ];
        $statement = $pdo->prepare('INSERT INTO new_arrivals (title, author, display_order) VALUES (?, ?, ?)');
        foreach ($seed as $position => $book) {
            $statement->execute([$book[0], $book[1], $position + 1]);
        }
    }

    $ready = true;
}

function new_arrivals_upload_cover(?array $file)
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return false;
    }

    $image_info = @getimagesize($file['tmp_name']);
    $mime = $image_info['mime'] ?? '';
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        return false;
    }

    $directory = dirname(__DIR__) . '/img/new-arrivals';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        return false;
    }

    $filename = 'cover_' . bin2hex(random_bytes(12)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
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
