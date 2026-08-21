<?php
include('includes/database.php');
include('includes/config.inc.php');
include('includes/functions.php');
include('includes/header.php');
$db_connection = $connect ?? $pdo ?? $conn ?? $db ?? $mysqli ?? null;

$slug_to_edit = $_GET['edit'] ?? '';
$page_data = null;

// 1. Hent sidens information fra MySQL
if (!empty($slug_to_edit)) {
 if ($db_connection instanceof mysqli) {
 $stmt = $db_connection->prepare("SELECT id, title, slug FROM pages WHERE slug = ?");
 $stmt->bind_param("s", $slug_to_edit);
 $stmt->execute();
 $res = $stmt->get_result();
 $page_data = $res->fetch_assoc();
 } elseif ($db_connection instanceof PDO) {
 $stmt = $db_connection->prepare("SELECT id, title, slug FROM pages WHERE slug = :slug");
 $stmt->execute(['slug' => $slug_to_edit]);
 $page_data = $stmt->fetch(PDO::FETCH_ASSOC);
 }
}

if (!$page_data) {
 echo '<main><div class="form-container"><h1>Siden blev ikke fundet!</h1><p><a href="pages.php">Gå tilbage til oversigt</a></p></div></main>';
 include('includes/footer.php');
 exit;
}

// 2. Håndter Opdatering (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 $blocks = $_POST['blocks'] ?? [];
 $blocks = array_values($blocks); 

 // Hent titlen fra den første blok (H1)
 $title = trim($blocks[0]['text'] ?? '');

 // Generer nyt slug ud fra titlen
 $new_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
 if (empty($new_slug)) {
 $new_slug = 'page-' . time();
 }

 // Opdater MySQL
 if ($db_connection instanceof mysqli) {
 $stmt = $db_connection->prepare("UPDATE pages SET title = ?, slug = ?, updated_at = NOW() WHERE id = ?");
 $stmt->bind_param("ssi", $title, $new_slug, $page_data['id']);
 $stmt->execute();
 } elseif ($db_connection instanceof PDO) {
 $stmt = $db_connection->prepare("UPDATE pages SET title = :title, slug = :slug, updated_at = NOW() WHERE id = :id");
 $stmt->execute([
 'title' => $title,
 'slug' => $new_slug,
 'id' => $page_data['id']
 ]);
 }

 // Byg HTML-indholdet til .html-filen
 $html_content = '<!DOCTYPE html>' . "\n";
 $html_content .= '<html lang="dk">' . "\n";
 $html_content .= '<head>' . "\n";
 $html_content .= '<meta charset="UTF-8">' . "\n";
 $html_content .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">' . "\n";
 $html_content .= '<title>' . htmlspecialchars($title) . '</title>' . "\n";
 $html_content .= '<link rel="stylesheet" href="custom_theme/styles.css?v='.time().'">'."\n"; $html_content .= '</head>' . "\n";
 $html_content .= '<body class="generated-page">'."\n";
 $html_content .= '<main>' . "\n";

 foreach ($blocks as $block) {
 $type = $block['type'] ?? '';
 if ($type === 'h1') {
 $html_content .= '<h1>' . htmlspecialchars($block['text'] ?? '') . '</h1>' . "\n";
 } elseif ($type === 'h2') {
 $html_content .= '<h2>' . htmlspecialchars($block['text'] ?? '') . '</h2>' . "\n";
 } elseif ($type === 'h3') {
 $html_content .= '<h3>' . htmlspecialchars($block['text'] ?? '') . '</h3>' . "\n";
 } elseif ($type === 'p') {
 $html_content .= '<p>' . nl2br(htmlspecialchars($block['text'] ?? '')) . '</p>' . "\n";
 } elseif ($type === 'image') {
 $src = htmlspecialchars($block['src'] ?? '');
 $width = !empty($block['width']) ? ' width="' . htmlspecialchars($block['width']) . '"' : '';
 $height = !empty($block['height']) ? ' height="' . htmlspecialchars($block['height']) . '"' : '';
 $html_content .= '<img src="' . $src . '"' . $width . $height . ' alt="">' . "\n";
 }
 }

 $html_content .= '</main>' . "\n";
 $html_content .= '<footer class="gen-footer">' . "\n";
 $html_content .= '<p>' . nl2br(htmlspecialchars($block['text'] ?? '')) . '</p>' . "\n";
 $html_content .= '</footer>' . "\n";
 $html_content .= '</body>' . "\n";
 $html_content .= '</html>';

 // Gem/Overskriv .html-filen
 $dir = __DIR__ . '/pages';
 $old_file = $dir . '/' . $page_data['slug'] . '.html';
 $new_file = $dir . '/' . $new_slug . '.html';

 // Hvis slugget er ændret, sletter vi den gamle fil
 if ($old_file !== $new_file && file_exists($old_file)) {
 unlink($old_file);
 }

 file_put_contents($new_file, $html_content);

 // Opdater lokalt data og vis besked
 $page_data['slug'] = $new_slug;
 $page_data['title'] = $title;
 $parsed_blocks = $blocks;
 $message = "Siden blev opdateret succesfuldt!";
}

// 3. Indlæs og parse eksisterende .html-fil
if (!isset($parsed_blocks)) {
	$file_path = __DIR__ . '/pages/' . $page_data['slug'] . '.html';
	$parsed_blocks = [];

	if (file_exists($file_path)) {
    $raw_html = file_get_contents($file_path);

 // Brug DOMDocument til at udtrække tag-elementer fra <main>
 libxml_use_internal_errors(true);
 $dom = new DOMDocument();
 $dom->loadHTML(mb_convert_encoding($raw_html, 'HTML-ENTITIES', 'UTF-8'));
 libxml_clear_errors();

 $main_node = $dom->getElementsByTagName('main')->item(0);

 if ($main_node) {
 foreach ($main_node->childNodes as $node) {
 if ($node->nodeType !== XML_ELEMENT_NODE) continue;

 $tag = strtolower($node->nodeName);

 if (in_array($tag, ['h1', 'h2', 'h3'])) {
 $parsed_blocks[] = [
 'type' => $tag,
 'text' => $node->nodeValue
 ];
 } elseif ($tag === 'p') {
 // Erstat <br> med linjeskift i editoren
 $text = '';
 foreach ($node->childNodes as $child) {
 if ($child->nodeName === 'br') {
 $text .= "\n";
 } else {
 $text .= $child->nodeValue;
 }
 }
 $parsed_blocks[] = [
 'type' => 'p',
 'text' => trim($text)
 ];
 } elseif ($tag === 'img') {
 $parsed_blocks[] = [
 'type' => 'image',
 'src' => $node->getAttribute('src'),
 'width' => $node->getAttribute('width'),
 'height' => $node->getAttribute('height')
 ];
 }
 }
 }}
}

// Hvis ingen blokke blev fundet i filen, opret en standard H1-blok
if (empty($parsed_blocks)) {
 $parsed_blocks[] = ['type' => 'h1', 'text' => $page_data['title']];
}
?>

<style>
.form-container { max-width: 650px; margin: 0 auto; }
.form-group { margin-bottom: 20px; }

.block-item {
 border: 1px solid #dcdcdc;
 background: #ffffff;
 padding: 15px;
 border-radius: 6px;
 margin-bottom: 12px; 
 display: flex;
 flex-direction: column;
 gap: 8px;
 box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.block-item.static-block {
 border-left: 4px solid #3b73ce;
 background-color: #fcfdfe;
}

.block-item label {
 font-size: 13px;
 font-weight: 600;
 color: #4a4a4a;
 display: block;
}

.block-item input[type="text"],
.block-item input[type="url"],
.block-item input[type="number"],
.block-item textarea {
 width: 100% !important;
 padding: 10px 12px;
 font-size: 14px;
 font-family: inherit;
 border: 1px solid #dcdcdc;
 border-radius: 4px;
 box-sizing: border-box;
 outline: none;
}

.block-item textarea {
 min-height: 100px;
 resize: vertical;
}

.image-dimensions {
 display: flex;
 gap: 10px;
}
.image-dimensions input {
 width: 50% !important;
}

.add-block-toolbar {
 display: flex;
 align-items: center;
 gap: 10px;
 padding: 12px;
 background-color: #f9f9f9;
 border: 1px dashed #cccccc;
 border-radius: 6px;
 margin-top: 15px;
}
.add-block-toolbar select {
 flex-grow: 1;
 padding: 8px;
 border-radius: 4px;
 border: 1px solid #ccc;
 background: #fff;
}

.block-controls {
 display: flex;
 gap: 8px;
 margin-top: 8px;
 align-items: center;
}

.btn-add {
 background-color: #243947;
 color: #ffffff;
 border: none;
 padding: 8px 16px;
 font-size: 13px;
 font-weight: 600;
 border-radius: 4px;
 cursor: pointer;
}

.btn-move {
 background-color: #677986;
 color: #ffffff;
 border: none;
 padding: 6px 12px;
 font-size: 12px;
 border-radius: 4px;
 cursor: pointer;
}

.btn-delete {
 background-color: #e74c3c;
 color: #ffffff;
 border: none;
 padding: 6px 12px;
 font-size: 12px;
 border-radius: 4px;
 cursor: pointer;
 margin-left: auto;
}

.btn-submit {
 width: 100%;
 background-color: #3b73ce;
 color: white;
 border: none;
 padding: 12px;
 font-size: 13px;
 font-weight: bold;
 border-radius: 4px;
 cursor: pointer;
 text-transform: uppercase;
}

.alert {
 padding: 10px 15px;
 background-color: #e3f2fd;
 color: #0d47a1;
 border-radius: 4px;
 margin-bottom: 15px;
 font-size: 14px;
}
</style>

<main>
 <div class="form-container">
 <h1>Rediger side: <?= htmlspecialchars($page_data['title']); ?></h1>
 
 <?php if (!empty($message)): ?>
 <div class="alert">
 <?= htmlspecialchars($message); ?>
 </div>
 <?php endif; ?>

 <form action="" method="POST">
 <div class="form-group">
 <div id="blocksContainer">
 <?php foreach ($parsed_blocks as $index => $block): ?>
 <?php if ($index === 0 && $block['type'] === 'h1'): ?>
 <!-- H1 blok i toppen -->
 <div class="block-item static-block">
 <label>Overskrift (H1) - Obligatorisk i toppen</label>
 <input type="hidden" name="blocks[0][type]" value="h1">
 <input type="text" name="blocks[0][text]" value="<?= htmlspecialchars($block['text'] ?? ''); ?>" placeholder="Skriv din H1 overskrift her..." required>
 </div>
 <?php else: ?>
 <div class="block-item moveable-block">
 <?php if ($block['type'] === 'h2' || $block['type'] === 'h3'): ?>
 <label><?= strtoupper($block['type']); ?></label>
 <input type="hidden" name="blocks[<?= $index; ?>][type]" value="<?= $block['type']; ?>">
 <input type="text" name="blocks[<?= $index; ?>][text]" value="<?= htmlspecialchars($block['text'] ?? ''); ?>" required>

 <?php elseif ($block['type'] === 'p'): ?>
 <label>Afsnit (P)</label>
 <input type="hidden" name="blocks[<?= $index; ?>][type]" value="p">
 <textarea name="blocks[<?= $index; ?>][text]" rows="4" required><?= htmlspecialchars($block['text'] ?? ''); ?></textarea>
 <?php elseif ($block['type'] === 'image'): ?>
 <label>Billede</label>
 <input type="hidden" name="blocks[<?= $index; ?>][type]" value="image">
 <input type="url" name="blocks[<?= $index; ?>][src]" value="<?= htmlspecialchars($block['src'] ?? ''); ?>" placeholder="Billede URL" required>
 <div class="image-dimensions">
 <input type="number" name="blocks[<?= $index; ?>][width]" value="<?= htmlspecialchars($block['width'] ?? ''); ?>" placeholder="Bredde (px)">
 <input type="number" name="blocks[<?= $index; ?>][height]" value="<?= htmlspecialchars($block['height'] ?? ''); ?>" placeholder="Højde (px)">
 </div>
 <?php endif; ?>

 <div class="block-controls">
 <button type="button" onclick="moveUp(this)" class="btn-move btn-up" title="Flyt op">▲ Op</button>
 <button type="button" onclick="moveDown(this)" class="btn-move btn-down" title="Flyt ned">▼ Ned</button>
 <button type="button" onclick="removeBlock(this)" class="btn-delete">Slet blok</button>
 </div>
 </div>
 <?php endif; ?>
 <?php endforeach; ?>
 </div>

 <div class="add-block-toolbar">
 <select id="blockTypeSelect">
 <option value="h2">Overskrift 2</option>
 <option value="h3">Overskrift 3</option>
 <option value="p">Brødtekst</option>
 <option value="image">Billede</option>
 </select>
 <button type="button" id="addBlockBtn" class="btn-add">+ Tilføj element</button>
 </div>
 </div>

 <button type="submit" class="btn-submit">Gem ændringer</button>
 </form>
 </div>
</main>

<script>
let blockCounter = <?= count($parsed_blocks); ?>;

document.getElementById('addBlockBtn').addEventListener('click', function() {
 const typeSelect = document.getElementById('blockTypeSelect');
 const container = document.getElementById('blocksContainer');

 if (!typeSelect || !container) return;

 const selectedType = typeSelect.value;
 const blockDiv = document.createElement('div');
 blockDiv.className = 'block-item moveable-block';
 let html = '';

    if (selectedType === 'h2' || selectedType === 'h3') {
    const labelText = selectedType.toUpperCase();
    html = `<label>${labelText}</label>
        <input type="hidden" name="blocks[${blockCounter}][type]" value="${selectedType}">
        <input type="text" name="blocks[${blockCounter}][text]" placeholder="Skriv ${labelText} tekst her..." required>`;
    } else if (selectedType === 'p') {
    html = `<label>Afsnit (P)</label> 
        <input type="hidden" name="blocks[${blockCounter}][type]" value="p">
        <textarea name="blocks[${blockCounter}][text]" placeholder="Skriv din brødtekst her..." rows="4" required></textarea>`;
    } else if (selectedType === 'image') {
    html = `<label>Billede</label>
        <input type="hidden" name="blocks[${blockCounter}][type]" value="image">
        <input type="url" name="blocks[${blockCounter}][src]" placeholder="Billede URL (https://...)" required>
    <div class="image-dimensions">
        <input type="number" name="blocks[${blockCounter}][width]" placeholder="Bredde (px)">
        <input type="number" name="blocks[${blockCounter}][height]" placeholder="Højde (px)">
    </div>`;
    }

    html += `<div class="block-controls">
        <button type="button" onclick="moveUp(this)" class="btn-move btn-up" title="Flyt op">▲ Op</button>
        <button type="button" onclick="moveDown(this)" class="btn-move btn-down" title="Flyt ned">▼ Ned</button>
        <button type="button" onclick="removeBlock(this)" class="btn-delete">Slet blok</button>
    </div>`;

    blockDiv.innerHTML = html;
    container.appendChild(blockDiv);
    blockCounter++;
    updateMoveButtons();
});

function removeBlock(button) {
    button.closest('.block-item').remove();
    updateMoveButtons();
}

function moveUp(button) {
    const currentBlock = button.closest('.block-item');
    const previousBlock = currentBlock.previousElementSibling;
    if (previousBlock && !previousBlock.classList.contains('static-block')) {
    currentBlock.parentNode.insertBefore(currentBlock, previousBlock);
    updateMoveButtons();
 }
}

function moveDown(button) {
    const currentBlock = button.closest('.block-item');
    const nextBlock = currentBlock.nextElementSibling;
    if (nextBlock) {
    currentBlock.parentNode.insertBefore(nextBlock, currentBlock);
    updateMoveButtons();
 }
}

function updateMoveButtons() {
    const blocks = document.querySelectorAll('.moveable-block');
    blocks.forEach((block, index) => {
    const upBtn = block.querySelector('.btn-up');
    const downBtn = block.querySelector('.btn-down');
    if (upBtn) upBtn.style.visibility = (index === 0) ? 'hidden' : 'visible';
    if (downBtn) downBtn.style.visibility = (index === blocks.length - 1) ? 'hidden' : 'visible';
 });
}

// Kør ved indlæsning for at indstille flyt-knapperne korrekt
updateMoveButtons();
</script>

<?php
include('includes/footer.php');
?>