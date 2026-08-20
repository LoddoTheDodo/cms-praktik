<?php 
include('includes/database.php');
include('includes/config.inc.php');
include('includes/functions.php');

// Sti til den isolerede CSS-fil i custom_theme
$css_file = __DIR__ . '/pages/custom_theme/styles.css';
$message = '';

$themes = [
    'light' => ['name' => 'Klassisk Lys', 'bg' => '#ffffff', 'text' => '#333333', 'primary' => '#3b73ce', 'font' => 'Arial, sans-serif'],
    'dark' => ['name' => 'Mørkt Tema', 'bg' => '#1e1e1e', 'text' => '#f1f1f1', 'primary' => '#4da6ff', 'font' => 'Segoe UI, sans-serif'],
    'nature' => ['name' => 'Natur & Grøn', 'bg' => '#f4f7f4', 'text' => '#2d3b2d', 'primary' => '#4a7c59', 'font' => 'Georgia, serif'],
    'warm' => ['name' => 'Varm Elegance', 'bg' => '#faf6f0', 'text' => '#4a3b32', 'primary' => '#c86d51', 'font' => 'Trebuchet MS, sans-serif']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_theme_key = $_POST['theme'] ?? 'light';
    $selected_theme = $themes[$selected_theme_key] ?? $themes['light'];
    
    $font_family = $_POST['font_family'] ?? $selected_theme['font'];
    $base_font_size = intval($_POST['base_font_size'] ?? 16);
    $h1_font_size = intval($_POST['h1_font_size'] ?? 32);
    $h2_font_size = intval($_POST['h2_font_size'] ?? 24);
    $h3_font_size = intval($_POST['h3_font_size'] ?? 20);

    // CSS til genererede HTML-sider
    $generated_css = "/* Sidens tema */\n";
    $generated_css .= "body.generated-page {\n";
    $generated_css .= "    background-color: {$selected_theme['bg']} !important;\n";
    $generated_css .= "    color: {$selected_theme['text']} !important;\n";
    $generated_css .= "    font-family: {$font_family} !important;\n";
    $generated_css .= "    font-size: {$base_font_size}px !important;\n";
    $generated_css .= "    line-height: 1.6;\n";
    $generated_css .= "    margin: 0;\n";
    $generated_css .= "    padding: 20px;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page main {\n";
    $generated_css .= "    max-width: 800px;\n";
    $generated_css .= "    margin: 0 auto;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page h1 {\n";
    $generated_css .= "    color: {$selected_theme['primary']} !important;\n";
    $generated_css .= "    font-size: {$h1_font_size}px !important;\n";
    $generated_css .= "    margin-bottom: 20px;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page h2 {\n";
    $generated_css .= "    color: {$selected_theme['primary']} !important;\n";
    $generated_css .= "    font-size: {$h2_font_size}px !important;\n";
    $generated_css .= "    margin-bottom: 20px;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page h3 {\n";
    $generated_css .= "    color: {$selected_theme['primary']} !important;\n";
    $generated_css .= "    font-size: {$h3_font_size}px !important;\n";
    $generated_css .= "    margin-bottom: 20px;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page footer {\n";
    $generated_css .= "    background-color: pink !important;\n";
    $generated_css .= "    margin-bottom: 0px;\n";
    $generated_css .= "}\n\n";
    $generated_css .= "body.generated-page img {\n";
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
.themes-container { max-width: 900px; margin: 0 auto; }
.alert-success { padding: 12px 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; border-radius: 4px; margin-bottom: 20px; }
.theme-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
.theme-card { border: 2px solid #e0e0e0; border-radius: 8px; padding: 15px; cursor: pointer; text-align: center; background: #fff; display: block; }
.theme-card:hover { border-color: #999; }
.theme-card input[type="radio"] { display: none; }
.theme-card.selected { border-color: #3b73ce; box-shadow: 0 0 8px rgba(59, 115, 206, 0.4); }
.theme-preview { height: 100px; border-radius: 4px; padding: 10px; margin-bottom: 10px; display: flex; flex-direction: column; justify-content: center; align-items: center; border: 1px solid rgba(0,0,0,0.1); }
.theme-preview .preview-h1 { font-weight: bold; font-size: 14px; margin-bottom: 6px; }
.theme-preview .preview-p { font-size: 10px; width: 80%; height: 8px; opacity: 0.7; border-radius: 2px; }
.settings-panel { background: #fcfdfe; padding: 20px; border-radius: 8px; border: 1px solid #e0e0e0; margin-bottom: 25px; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; }
.form-group select, .form-group input { width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
.btn-apply { background-color: #3b73ce; color: white; border: none; padding: 12px 24px; font-size: 15px; font-weight: bold; border-radius: 4px; cursor: pointer; width: 100%; text-transform: uppercase; }
.preview-list { margin-top: 40px; border-top: 2px dashed #ddd; padding-top: 20px; }
.preview-list ul { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; }
.preview-list a { display: flex; justify-content: space-between; align-items: center; padding: 12px 20px; background: #ffffff; border: 1px solid #dcdcdc; border-left: 4px solid #28a745; border-radius: 4px; text-decoration: none; color: #333; font-weight: bold; }
</style>

<main>
    <div class="themes-container">
        <h1>Temaer & Design</h1>

        <?php if (!empty($message)): ?>
            <div class="alert-success"><?= htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form action="" method="POST">
            <h3>1. Vælg et tema</h3>
            <div class="theme-grid">
                <?php foreach ($themes as $key => $theme): ?>
                    <label class="theme-card <?= ($key === 'light') ? 'selected' : ''; ?>" id="card-<?= $key; ?>">
                        <input type="radio" name="theme" value="<?= $key; ?>" <?= ($key === 'light') ? 'checked' : ''; ?> onchange="selectTheme('<?= $key; ?>')">
                        <div class="theme-preview" style="background-color: <?= $theme['bg']; ?>; color: <?= $theme['text']; ?>; font-family: <?= $theme['font']; ?>;">
                            <div class="preview-h1" style="color: <?= $theme['primary']; ?>;">Overskrift</div>
                            <div class="preview-p" style="background-color: <?= $theme['text']; ?>;"></div>
                        </div>
                        <strong><?= htmlspecialchars($theme['name']); ?></strong>
                    </label>
                <?php endforeach; ?>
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
function selectTheme(selectedKey) {
    document.querySelectorAll('.theme-card').forEach(card => card.classList.remove('selected'));
    const activeCard = document.getElementById('card-' + selectedKey);
    if (activeCard) activeCard.classList.add('selected');
}
</script>

<?php include('includes/footer.php'); ?>