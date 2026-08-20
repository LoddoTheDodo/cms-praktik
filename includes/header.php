<?php
$current_page = basename($_SERVER['PHP_SELF']);

function active($page_name, $current_page) {
    return ($page_name === $current_page) ? 'class="active"' : '';
}
?>
<!DOCTYPE html>
<html lang="dk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS</title>
    <link rel="stylesheet" href="includes/page-styles/styles.css">
</head>
<body>

<header class="navbar">
  <div class="navbar-brand">Mit CMS</div>
  <nav class="navbar-links">
    <a href="index.php" <?= active('index.php', $current_page); ?>>Home</a>
    <a href="themes.php" <?= active('themes.php', $current_page); ?>>Temaer</a>
    <a href="pages.php" <?= active('pages.php', $current_page); ?>>Pages</a>
    <a href="settings.php" <?= active('settings.php', $current_page); ?>>Settings</a>
  </nav>
</header>

<aside class="sidebar">
  <nav>
    <a href="index.php" <?= active('index.php', $current_page); ?>>Dashboard</a>
    <a href="themes.php" <?= active('themes.php', $current_page); ?>>Temaer</a>
    <a href="pages.php" <?= active('pages.php', $current_page); ?>>Pages</a>
    <a href="settings.php" <?= active('settings.php', $current_page); ?>>Settings</a>
  </nav>
</aside>