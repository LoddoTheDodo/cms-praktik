<?php
// 1. Hent top_bottom farven fra styles.css
$top_bottom_color = '#1f2937'; // Standard
$css_file = __DIR__ . '/../custom_theme/styles.css';

if (file_exists($css_file)) {
    $css_content = file_get_contents($css_file);
    if (preg_match('/footer\s*\{\s*[^}]*background-color:\s*(#[a-fA-F0-9]{6})/i', $css_content, $m)) {
        $top_bottom_color = $m[1];
    }
}

// 2. Scan pages/-mappen for alle .html-filer til menuen
$pages_dir = __DIR__ . '/..';
$html_files = glob($pages_dir . '/*.html');
?>

<nav class="navbar" style="background-color: <?= $top_bottom_color; ?> !important;">
    <div class="navbar-container">
        <a href="forside.html" class="logo">MinHjemmeside</a>
        <ul class="nav-links">
            <?php foreach ($html_files as $file): 
                $filename = basename($file);
                // Laver f.eks. "om-os.html" om til "Om os"
                $titleName = ucfirst(str_replace(['-', '_'], ' ', pathinfo($filename, PATHINFO_FILENAME)));
            ?>
                <li><a href="<?= $filename; ?>"><?= htmlspecialchars($titleName); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>
<style>
.navbar {
    width: 100%;
    padding: 12px 20px;
    box-sizing: border-box;
}

.navbar-container {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar .logo {
    color: #ffffff !important;
    font-weight: bold;
    text-decoration: none;
    font-size: 1.1rem;
}

.navbar .nav-links {
    list-style: none;
    display: flex;
    gap: 15px;
    margin: 0;
    padding: 0;
}

.navbar .nav-links a {
    color: #ffffff !important;
    text-decoration: none;
    font-size: 0.9rem;
    opacity: 0.9;
    transition: opacity 0.2s;
}

.navbar .nav-links a:hover {
    opacity: 1;
    text-decoration: underline;
}
</style>