<?php 
include('includes/database.php');
include('includes/config.inc.php');
include('includes/functions.php');

$db_connection = $connect ?? $pdo ?? $conn ?? $db ?? $mysqli ?? null;

// 1. Håndtering af sletning
if (isset($_GET['delete'])) {
    $id_to_delete = (int)$_GET['delete'];

    // Hent slug så vi kan slette den tilhørende fil
    $slug = null;
    if ($db_connection instanceof mysqli) {
        $stmt = $db_connection->prepare("SELECT slug FROM pages WHERE id = ?");
        $stmt->bind_param("i", $id_to_delete);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $slug = $res['slug'] ?? null;
    } elseif ($db_connection instanceof PDO) {
        $stmt = $db_connection->prepare("SELECT slug FROM pages WHERE id = :id");
        $stmt->execute(['id' => $id_to_delete]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        $slug = $res['slug'] ?? null;
    }

    if ($slug) {
        // Slet filerne i pages/ undermappen
        $file_html = __DIR__ . '/pages/' . $slug . '.html';
        $file_txt  = __DIR__ . '/pages/' . $slug . '.txt';
        if (file_exists($file_html)) unlink($file_html);
        if (file_exists($file_txt)) unlink($file_txt);

        // Slet fra databasen
        if ($db_connection instanceof mysqli) {
            $stmt = $db_connection->prepare("DELETE FROM pages WHERE id = ?");
            $stmt->bind_param("i", $id_to_delete);
            $stmt->execute();
        } elseif ($db_connection instanceof PDO) {
            $stmt = $db_connection->prepare("DELETE FROM pages WHERE id = :id");
            $stmt->execute(['id' => $id_to_delete]);
        }
    }

    // Omdiriger for at fjerne GET-parameteren fra URL'en
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// 2. Hent alle sider til listen
$pages = [];
if ($db_connection instanceof mysqli) {
    $result = $db_connection->query("SELECT id, title, slug, updated_at, created_at FROM pages ORDER BY created_at DESC");
    if ($result) {
        $pages = $result->fetch_all(MYSQLI_ASSOC);
    }
} elseif ($db_connection instanceof PDO){
    $stmt = $db_connection->query("SELECT id, title, slug, updated_at, created_at FROM pages ORDER BY created_at DESC");
    $pages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include('includes/header.php');
?>

<style>
/* Layout container */
.list-container {
    max-width: 900px;
    margin: 30px auto;
    font-family: Arial, sans-serif;
}

.header-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.header-actions h1 {
    margin-bottom: 0;
    font-size: 28px;
    color: #2c3e50;
}

/* Knapper */
.btn-action {
    display: inline-block;
    padding: 7px 12px;
    text-decoration: none;
    border-radius: 4px;
    font-size: 13px;
    font-weight: 600;
    transition: background-color 0.2s ease;
    margin-right: 4px;
}

.btn-view-link {
    background-color: #28a745;
    color: #ffffff;
}

.btn-view-link:hover {
    background-color: #218838;
}

.btn-edit-link {
    background-color: #3b73ce;
    color: #ffffff;
}

.btn-edit-link:hover {
    background-color: #2b57a0;
}

.btn-delete-link {
    background-color: #e74c3c;
    color: #ffffff;
}

.btn-delete-link:hover {
    background-color: #c0392b;
}

/* Tabel opbygning */
.page-table {
    width: 100%;
    border-collapse: collapse;
    background-color: #ffffff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.page-table th, 
.page-table td {
    padding: 14px 18px;
    text-align: left;
}

.page-table th {
    background-color: #243947;
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.page-table tbody tr {
    border-bottom: 1px solid #eef2f5;
    transition: background-color 0.2s ease;
}

.page-table tbody tr:last-child {
    border-bottom: none;
}

.page-table tbody tr:hover {
    background-color: #f8fafc;
}

.page-table td {
    font-size: 14px;
    color: #4a5568;
}

.page-table td strong {
    color: #1a202c;
}

.empty-state {
    background: #ffffff;
    padding: 20px;
    border-radius: 8px;
    text-align: center;
    color: #666;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}
</style>

<main>
    <div class="list-container"> 
        <div class="header-actions">
            <h1>Dine sider</h1>
            <a href="post_add.php" class="btn-action btn-edit-link">+ Opret side</a>
        </div>

        <?php if (!empty($pages)): ?>
            <table class="page-table">
                <thead>
                    <tr>
                        <th>Titel</th>
                        <th>Oprettet</th>
                        <th>Opdateret</th>
                        <th>Handling</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pages as $page): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($page['title']); ?></strong></td>
                            <td><?= date('d/m/Y - H:i', strtotime($page['created_at'])); ?></td>
                            <td><?= date('d/m/Y - H:i', strtotime($page['updated_at'])); ?></td>
                            <td>
                                <a href="pages/<?= urlencode($page['slug']); ?>.html" target="_blank" class="btn-action btn-view-link">Vis ↗</a>
                                <a href="post_edit.php?edit=<?= urlencode($page['slug']); ?>" class="btn-action btn-edit-link">Rediger</a>
                                <a href="?delete=<?= $page['id']; ?>" 
                                   class="btn-action btn-delete-link" 
                                   onclick="return confirm('Er du sikker på at du vil slette denne side: <?= htmlspecialchars($page['title'], ENT_QUOTES); ?>?');">
                                   Slet
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <p>Ingen sider fundet.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
include('includes/footer.php');
?>