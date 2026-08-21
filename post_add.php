<?php
include('includes/database.php');
include('includes/config.inc.php');
include('includes/functions.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title  = trim($_POST['title'] ?? '');
    $blocks = $_POST['blocks'] ?? [];
    $blocks = array_values($blocks); // Genindekser arrayet    
    
    // 1. Hent titlen direkte fra den første blok   
    $title = trim($blocks[0]['text'] ?? '');

    // 2. Generer slug ud fra titlen
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    if (empty($slug)) {
        $slug = 'page-'.time();
    }

    // 3. Gem i MySQL
    $db_connection = $connect ?? $pdo ?? $conn ?? $db ?? $mysqli ?? null;
    if ($db_connection instanceof mysqli) {
        $stmt = $db_connection->prepare("INSERT INTO pages (title, slug, created_at, updated_at) VALUES (?, ?, NOW(), NOW())");
        $stmt->bind_param("ss", $title, $slug);
        $stmt->execute();
    } else if ($db_connection instanceof PDO) {
        $stmt = $db_connection->prepare("INSERT INTO pages (title, slug, created_at, updated_at) VALUES (:title, :slug, NOW(), NOW())");
        $stmt->execute([
            'title' => $title,
            'slug'  => $slug
        ]);
    }

    // 4. Hent navbaren fra pages/components/navbar.php
    $navbar_path = __DIR__ . '/pages/components/navbar.php';
    $navbar_content = '';
    
    if (file_exists($navbar_path)) {
        ob_start();
        include $navbar_path;
        $navbar_content = ob_get_clean();
    }

    // Byg HTML-strukturen til .html-filen    
    $html_content = '<!DOCTYPE html>'."\n";
    $html_content .= '<html lang="da">'."\n";
    $html_content .= '<head>'."\n";
    $html_content .= '<meta charset="UTF-8">'."\n";
    $html_content .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">'."\n";
    $html_content .= '<title>'.htmlspecialchars($title).'</title>'."\n";
    $html_content .= '<link rel="stylesheet" href="custom_theme/styles.css?v='.time().'">'."\n";
    $html_content .= '</head>'."\n";
    $html_content .= '<body class="generated-page">'."\n";
    
    // Indsæt navbaren øverst på siden
    $html_content .= $navbar_content . "\n";
    
    $html_content .= '<main>'."\n";

    // Generer HTML fra blokke    
    foreach ($blocks as $block) {
        $type = $block['type'] ?? '';
        if ($type === 'h1') {
            $html_content .= '<h1>'.htmlspecialchars($block['text'] ?? '').'</h1>'."\n";
        } else if ($type === 'h2') {
            $html_content .= '<h2>'.htmlspecialchars($block['text'] ?? '').'</h2>'."\n";
        } else if ($type === 'h3') {
            $html_content .= '<h3>'.htmlspecialchars($block['text'] ?? '').'</h3>'."\n";
        } else if ($type === 'p') {
            $html_content .= '<p>'.nl2br(htmlspecialchars($block['text'] ?? '')).'</p>'."\n";
        } else if ($type === 'image') {
            $src    = htmlspecialchars($block['src'] ?? '');
            $width  = !empty($block['width']) ? ' width="'.htmlspecialchars($block['width']).'"' : '';
            $height = !empty($block['height']) ? ' height="'.htmlspecialchars($block['height']).'"' : '';
            $html_content .= '<img src="'.$src.'"'.$width.$height.' alt="">'."\n";
        }
    }
    $html_content .= '</main>'."\n";
    $html_content .= '</body>'."\n";
    $html_content .= '</html>';

    // 5. Gem filen i "pages/"    
    $dir = __DIR__.'/pages';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $file_path = $dir.'/'.$slug.'.html';
    file_put_contents($file_path, $html_content);

    // Viderestil til redigeringssiden så man kan arbejde videre med blokkene
    header("Location: post_edit.php?edit=" . urlencode($slug));
    exit;
}

include('includes/header.php');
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
        <h1>Add post</h1>
        <?php if (!empty($message)): ?>
            <div class="alert">
                <?=htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <form action="" method="POST">
            <div class="form-group">
                <div id="blocksContainer">
                    <div class="block-item static-block">
                        <label>Overskrift (H1) - Obligatorisk i toppen</label>
                        <input type="hidden" name="blocks[0][type]" value="h1">
                        <input type="text" name="blocks[0][text]" placeholder="Skriv din H1 overskrift her..." required>
                    </div>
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
            <button type="submit" class="btn-submit">Gem side</button>
        </form>
    </div>
</main>

<script>
let blockCounter = 1;

document.getElementById('addBlockBtn').addEventListener('click', function() {
    const typeSelect = document.getElementById('blockTypeSelect');
    const container = document.getElementById('blocksContainer');
    if (!typeSelect || !container) {
        console.error("Mangler enten #blockTypeSelect eller #blocksContainer i DOM'en.");
        return;
    }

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
</script>

<?php include('includes/footer.php'); ?>