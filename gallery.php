<?php
// gallery.php
$body_class = 'page-gallery';
include 'header.php';
$page_data = get_page_content('gallery');

$album_id = isset($_GET['album']) ? (int)$_GET['album'] : 0;
$album_name = 'Image Gallery'; // Default title

if ($album_id > 0) {
    // If an album is selected, fetch images for that album
    $stmt = $pdo->prepare("SELECT * FROM gallery WHERE album_id = ? ORDER BY uploaded_at DESC");
    $stmt->execute([$album_id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch album name for the title
    $stmt = $pdo->prepare("SELECT name FROM gallery_albums WHERE id = ?");
    $stmt->execute([$album_id]);
    $album = $stmt->fetch();
    if ($album) {
        $album_name = $album['name'];
    }

} else {
    // If no album is selected, fetch all albums to display as folders
    $albums = $pdo->query('SELECT * FROM gallery_albums ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!-- start banner Area -->
<section class="about-banner relative">
    <div class="overlay overlay-bg"></div>
    <div class="container">                 
        <div class="row d-flex align-items-center justify-content-center">
            <div class="about-content col-lg-12">
                <h1 class="text-white"><?php echo htmlspecialchars($album_name); ?></h1>   
                <p class="text-white link-nav"><a href="index.php">Home </a>  <span class="lnr lnr-arrow-right"></span>  <a href="gallery.php"> Gallery</a></p>
            </div>  
        </div>
    </div>
</section>
<!-- End banner Area -->

<!-- Start gallery Area -->
<section class="gallery-v2-area section-gap">
    <div class="container">
        <div class="row d-flex justify-content-center">
            <div class="menu-content pb-60 col-lg-9">
                <div class="title text-center">
                    <h1 class="mb-10"><?php echo ($album_id > 0) ? htmlspecialchars($album_name) : "Our Library's Moments"; ?></h1>
                    <p><?php echo ($album_id > 0) ? 'Images from this collection.' : 'A collection of photos from our events, facilities, and community.'; ?></p>
                    <?php if ($album_id > 0): ?>
                        <a href="gallery.php" class="genric-btn primary-border small mt-3"><i class="fa fa-arrow-left"></i> Back to Albums</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($album_id > 0): ?>
            <!-- Display Images in the selected album -->
            <div class="gallery-grid">
                <?php if (!empty($images)): ?>
                    <?php foreach ($images as $image): ?>
                        <a href="<?php echo htmlspecialchars($image['image_path']); ?>" class="img-pop-up gallery-grid-link">
                            <div class="gallery-item">
                                <img src="<?php echo htmlspecialchars($image['image_path']); ?>" alt="<?php echo htmlspecialchars($image['caption']); ?>">
                                <div class="caption-overlay">
                                    <h4><?php echo htmlspecialchars($image['caption']); ?></h4>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center gallery-empty-state">No images have been uploaded to this album yet.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Display Album Folders -->
            <div class="album-grid">
                <?php if (!empty($albums)): ?>
                    <?php foreach ($albums as $album): ?>
                        <div class="album-grid-item">
                            <a href="gallery.php?album=<?php echo $album['id']; ?>" class="album-card">
                                <div class="album-thumb">
                                    <img src="<?php echo htmlspecialchars($album['cover_image']); ?>" alt="<?php echo htmlspecialchars($album['name']); ?>">
                                </div>
                                <div class="album-details">
                                    <h4><?php echo htmlspecialchars($album['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($album['description']); ?></p>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center gallery-empty-state">No albums have been created yet.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>  
</section>
<!-- End gallery Area -->

<?php include 'footer.php'; ?>
