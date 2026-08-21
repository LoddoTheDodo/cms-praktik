<?php 
include('includes/database.php');
include('includes/config.inc.php');
include('includes/functions.php');

// Sti til den isolerede CSS-fil i custom_theme
$css_file = __DIR__ . '/pages/custom_theme/styles.css';
$message = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bg_color = $_POST['bg_color'] ?? $bg_color;
    $primary_color = $_POST['primary_color'] ?? $primary_color;
    $text_color = $_POST['text_color'] ?? $text_color;
    $top_bottom_color = $_POST['top_bottom_color'] ?? $top_bottom_color;

    $font_family = $_POST['font_family'] ?? 'Arial, sans-serif';
    
    $base_font_size = intval($_POST['base_font_size'] ?? 16);
    $h1_font_size = intval($_POST['h1_font_size'] ?? 32);
    $h2_font_size = intval($_POST['h2_font_size'] ?? 24);
    $h3_font_size = intval($_POST['h3_font_size'] ?? 20);
    

    // CSS til genererede HTML-sider
    $generated_css = "/* Sidens tema */\n";
    $generated_css .= "body.generated-page {\n";
    $generated_css .= "    background-color: {$bg_color} !important;\n";
    $generated_css .= "    color: {$text_color} !important;\n";
    $generated_css .= "    font-family: {$font_family} !important;\n";
    $generated_css .= "    font-size: {$base_font_size}px !important;\n";
    $generated_css .= "    line-height: 1.6;\n";
    $generated_css .= "    margin: 0;\n";
    $generated_css .= "    padding: 0px;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page main {\n";
    $generated_css .= "    margin: 0 auto;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page h1 {\n";
    $generated_css .= "    color: {$primary_color} !important;\n";
    $generated_css .= "    font-size: {$h1_font_size}px !important;\n";
    $generated_css .= "    margin-bottom: 20px;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page h2 {\n";
    $generated_css .= "    color: {$primary_color} !important;\n";
    $generated_css .= "    font-size: {$h2_font_size}px !important;\n";
    $generated_css .= "    margin-bottom: 20px;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page h3 {\n";
    $generated_css .= "    color: {$primary_color} !important;\n";
    $generated_css .= "    font-size: {$h3_font_size}px !important;\n";
    $generated_css .= "    margin-bottom: 20px;\n";
    $generated_css .= "}\n\n";
/* Sørg for at hele siden fylder 100% af skærmhøjden */
    $generated_css .= "html, body.generated-page {\n";
    $generated_css .= "    height: 100% !important;\n";
    $generated_css .= "    margin: 0 !important;\n";
    $generated_css .= "}\n\n";

    /* Flexbox layout der skubber footer ned i bunden */
    $generated_css .= "body.generated-page {\n";
    $generated_css .= "    display: flex !important;\n";
    $generated_css .= "    flex-direction: column !important;\n";
    $generated_css .= "    min-height: 100vh !important;\n";
    $generated_css .= "}\n\n";

    $generated_css .= "body.generated-page main {\n";
    $generated_css .= "    flex: 1 0 auto !important;\n";
    $generated_css .= "    width: 100% !important;\n";
    $generated_css .= "    max-width: 800px !important;\n";
    $generated_css .= "    margin: 0 auto !important;\n";
    $generated_css .= "}\n\n";

    /* Footer går hele vejen fra kant til kant (100% bredde) */
    $generated_css .= "body.generated-page footer {\n";
    $generated_css .= "    width: 100% !important;\n";
    $generated_css .= "    background-color: {$top_bottom_color} !important;\n";
    $generated_css .= "    color: #ffffff !important;\n";
    $generated_css .= "    padding: 20px 0 !important;\n";
    $generated_css .= "    margin-top: auto !important;\n";
    $generated_css .= "}\n\n";

    /* Indholdet inde i footeren holdes pænt centreret */
    $generated_css .= "body.generated-page footer .footer-container {\n";
    $generated_css .= "    max-width: 800px !important;\n";
    $generated_css .= "    margin: 0 auto !important;\n";
    $generated_css .= "    padding: 0 20px !important;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "    body.generated-page img {\n";
    $generated_css .= "    max-width: 100%;\n";
    $generated_css .= "    height: auto;\n";
    $generated_css .= "    border-radius: 4px;\n";
    $generated_css .= "    display: block;\n";
    $generated_css .= "    margin: 15px 0;\n";
    $generated_css .= "}\n";

    $dir = dirname($css_file);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    if (file_put_contents($css_file, $generated_css) !== false) {
        $message = "Temaet er gemt i pages/custom_theme/styles.css og påvirker KUN genererede sider!";
    } else {
        $message = "Kunne ikke gemme CSS-filen.";
    }
}

// Hent HTML-filerne i "pages/" til preview-listen
$pages_dir = __DIR__ . '/pages';
$html_files = [];
if (is_dir($pages_dir)) {
    $files = scandir($pages_dir);
    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'html') {
            $html_files[] = $file;
        }
    }
}

include('includes/header.php');
?>

<style>
.color-container { max-width: 900px; margin: 0 auto; }
.alert-success { padding: 12px 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px; }
.color-grid { display: flex; gap: 20px; margin-bottom: 30px; }
.color-grid .form-group { flex: 1; }
.color-card { border: 2px solid #e0e0e0; border-radius: 8px; padding: 15px; cursor: pointer; text-align: center; background: #fff; display: block; }
.color-card:hover { border-color: #999; }
.color-card input[type="radio"] { display: none; }
.color-card.selected { border-color: #3b73ce; box-shadow: 0 0 8px rgba(59, 115, 206, 0.4); }
.color-preview { height: 100px; border-radius: 4px; padding: 10px; margin-bottom: 10px; display: flex; flex-direction: column; justify-content: center; align-items: center; border: 1px solid rgba(0,0,0,0.1); }
.color-preview .preview-h1 { font-weight: bold; font-size: 14px; margin-bottom: 6px; }
.color-preview .preview-p { font-size: 10px; width: 80%; height: 8px; opacity: 0.7; border-radius: 2px; }
.settings-panel { background: #fcfdfe; padding: 20px; border-radius: 8px; border: 1px solid #e0e0e0; margin-bottom: 25px; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; }
.form-group select, .form-group input { width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
.btn-apply { background-color: #3b73ce; color: white; border: none; padding: 12px 24px; font-size: 15px; font-weight: bold; border-radius: 4px; cursor: pointer; width: 100%; text-transform: uppercase; }
.preview-list { margin-top: 40px; border-top: 2px dashed #ddd; padding-top: 20px; }
.preview-list ul { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; }
.preview-list a { display: flex; justify-content: space-between; align-items: center; padding: 12px 20px; background: #ffffff; border: 1px solid #dcdcdc; border-left: 4px solid #28a745; border-radius: 4px; text-decoration: none; color: #333; font-weight: bold; }
.color-container {
    width: 100%;
    margin: 0 auto;
    box-sizing: border-box;
}
/* Modificeret color-grid layout */
.color-grid {
    display: grid;
    grid-template-columns: 200px 1fr; /* Venstre spalte til kort, højre til inputs */
    gap: 15px;
    align-items: start;
}

/* Forhåndsvisningskortet strækker sig over rækkerne til venstre */
.preview-card {
    grid-row: span 4; /* Strækker sig over de 4 input-rækker */
    padding: 0 !important; /* Ophæver evt. standard padding på .color-card */
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.preview-header, 
.preview-footer {
    padding: 6px 10px;
    font-size: 0.7rem;
    font-weight: 600;
    color: #ffffff;
    text-align: center;
    text-transform: uppercase;
}

.preview-body {
    padding: 10px;
    flex-grow: 1; /* Udfylder pladsen mellem header og footer */
}

.preview-body h1 {
    font-size: 16px;
    font-weight: 700;
    margin: 0 0 4px 0;
    line-height: 1.2;
}

.preview-body p {
    font-size: 12px;
    margin: 0;
    line-height: 1.3;
}

/* Præcis 4 kolonner pr. række i fuld bredde */
.color-grid {
    display: grid !important;
    grid-template-columns: repeat(5, 1fr) !important;
    gap: 15px;
    width: 100% !important;
    margin-bottom: 30px;
    box-sizing: border-box;
}

/* Enkelt kort til hver farve */
.color-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 15px;
    display: flex;
    flex-direction: column;
    align-items: stretch;
    justify-content: space-between;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    box-sizing: border-box;
    width: 100%;
}

/* Tekst/Label øverst med LÅST højde */
.color-card label {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    text-align: center;
    height: 38px; /* Låser højden uanset tekstens længde */
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 10px;
    line-height: 1.2;
}

/* Farve-input i fast størrelse */
.color-card input[type="color"] {
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    width: 100% !important;
    height: 45px !important;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    background: transparent;
    padding: 0;
    margin: 0;
}

.color-card input[type="color"]::-webkit-color-swatch-wrapper {
    padding: 0;
}

.color-card input[type="color"]::-webkit-color-swatch {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}

.color-card input[type="color"]::-moz-color-swatch {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
}
</style>

<main>
    <div class="color-container">
        <h1>Temaer & Design</h1>

        <?php if (!empty($message)): ?>
            <div class="alert-success"><?= htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <h3>1. Vælg farver</h3>
            <div class="color-grid">
                <?php
                    if (file_exists($css_file)) {
                        $existing_css = file_get_contents($css_file);
                        
                        if (preg_match('/background-color:\s*(#[a-fA-F0-9]{6})/i', $existing_css, $m)) { $bg_color = $m[1]; };
                        if (preg_match('/h1\b[^}]*color:\s*(#[a-fA-F0-9]{6})/i', $existing_css, $m)) { 
                                $primary_color = $m[1];
                            }
                        if (preg_match('/body\.generated-page\s*\{\s*[^}]*color:\s*(#[a-fA-F0-9]{6})/i',  $existing_css, $m)) { $text_color = $m[1]; };
                        if (preg_match('/footer\s*\{\s*[^}]*background-color:\s*(#[a-fA-F0-9]{6})/i',  $existing_css, $m)) { $top_bottom_color = $m[1]; };

                    }
                
                ?>
                <div class="color-card preview-card" id="preview_card">
                    <div class="preview-header" id="preview_header">
                        <span>Navigation</span>
                    </div>
                    <div class="preview-body" id="preview_body">
                        <h1 id="preview_title">Overskrift</h1>
                        <p id="preview_text">Brødtekst forhåndsvisning</p>
                    </div>
                    <div class="preview-footer" id="preview_footer">
                        <span>Footer</span>
                    </div>
                </div>
                <div class="color-card">
                    <label for="bg_color">Baggrund:</label>
                    <input type="color" name="bg_color" id="bg_color" value="<?= htmlspecialchars($bg_color); ?>">
                </div>
                <div class="color-card">
                    <label for="primary_color">Titlers:</label>
                    <input type="color" name="primary_color" id="primary_color" value="<?= htmlspecialchars($primary_color); ?>">
                </div>
                <div class="color-card">
                    <label for="text_color">Brødtekst:</label>
                    <input type="color" name="text_color" id="text_color" value="<?= htmlspecialchars($text_color); ?>">
                </div>
                <div class="color-card">
                    <label for="top_bottom_color">Navigationsbar og Footer:</label>
                    <input type="color" name="top_bottom_color" id="top_bottom_color" value="<?= htmlspecialchars($top_bottom_color); ?>">
                </div>
            </div>
            

            </div>

            <div class="settings-panel">
                <h3>2. Skrifttyper og størrelser</h3>
                <div class="form-group">
                    <label for="font_family">Skrifttype:</label>
                    <select name="font_family" id="font_family" onchange="this.style.fontFamily= this.value;">
                        <option value="Arial, sans-serif" style="font-family: Arial, Helvetica, sans-serif">Arial (Standard)</option>
                        <option value="'Segoe UI', Tahoma, sans-serif" style="font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif">Segoe UI (Moderne)</option>
                        <option value="Georgia, serif" style="font-family: Georgia, 'Times New Roman', Times, serif">Georgia (Klassisk)</option>
                        <option value="'Trebuchet MS', sans-serif" style="font-family: 'Trebuchet MS', 'Lucida Sans Unicode', 'Lucida Grande', 'Lucida Sans', Arial, sans-serif">Trebuchet MS</option>
                        <option value="'Courier New', monospace" style="font-family: 'Courier New', Courier, monospace">Courier New</option>
                    </select>
                </div>

                <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const select = document.getElementById('font_family');
                    select.style.fontFamily = select.value;
                });
                </script>

                <div style="display: flex; gap: 20px;">
                    <div class="form-group" style="flex: 1;">
                        <label for="h1_font_size">H1 Overskrift (px):</label>
                        <input type="number" name="h1_font_size" id="h1_font_size" value="32" min="20" max="60">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label for="h2_font_size">H2 Overskrift (px):</label>
                        <input type="number" name="h2_font_size" id="h2_font_size" value="24" min="20" max="60">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label for="h3_font_size">H3 Overskrift (px):</label>
                        <input type="number" name="h3_font_size" id="h3_font_size" value="20" min="20" max="60">
                    </div>
                    <div class="form-group" style="flex: 1;">
                        <label for="base_font_size">Brødtekst (px):</label>
                        <input type="number" name="base_font_size" id="base_font_size" value="16" min="12" max="24">
                    </div>
                    
                </div>
            </div>

            <button type="submit" class="btn-apply">Gem tema</button>
        </form>

        <div class="preview-list">
            <h3>3. Se dine oprettede sider</h3>
            <p>Klik på en side for at åbne den i en ny fane.</p>
            <?php if (empty($html_files)): ?>
                <p style="color: #666; font-style: italic;">Ingen sider fundet i mappen <code>pages/</code>.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($html_files as $file): ?>
                        <li>
                            <a href="pages/<?= htmlspecialchars($file); ?>" target="_blank">
                                📄 <?= htmlspecialchars($file); ?>
                                <span>Åbn i ny fane ↗</span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
function selectColor(selectedKey) {
    document.querySelectorAll('.color-card').forEach(card => card.classList.remove('selected'));
    const activeCard = document.getElementById('card-' + selectedKey);
    if (activeCard) activeCard.classList.add('selected');
}

document.addEventListener('DOMContentLoaded', function() {

    const bgColorInput = document.getElementById('bg_color');
    const primaryColorInput = document.getElementById('primary_color');
    const textColorInput = document.getElementById('text_color');
    const topBottomColorInput = document.getElementById('top_bottom_color');
    const previewBody = document.getElementById('preview_body');
    const previewTitle = document.getElementById('preview_title');
    const previewText = document.getElementById('preview_text');
    const previewHeader = document.getElementById('preview_header');
    const previewFooter = document.getElementById('preview_footer');

    function updatePreview() {
        previewBody.style.backgroundColor = bgColorInput.value;
        previewTitle.style.color = primaryColorInput.value;
        previewText.style.color = textColorInput.value;
        previewHeader.style.backgroundColor = topBottomColorInput.value;
        previewFooter.style.backgroundColor = topBottomColorInput.value;
    }

    [bgColorInput, primaryColorInput, textColorInput, topBottomColorInput].forEach(input => {
        input.addEventListener('input', updatePreview);
        input.addEventListener('change', updatePreview);
    });

    updatePreview();
});

</script>

<?php include('includes/footer.php'); ?>