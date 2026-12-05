<?php
/**
 * Partial pembuka halaman.
 * Variabel opsional: $pageTitle (string), $bodyClass (string), $pageStyles (array).
 */
$pageTitle  = $pageTitle ?? 'Dagangin';
$bodyClass  = $bodyClass ?? 'auth-body';
$pageStyles = $pageStyles ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2f7d32">
    <title><?= e($pageTitle) ?> &middot; Dagangin</title>

    <link rel="icon" type="image/png" href="img/logo-dagangin.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php
    $styleVersion = static function (string $relativePath): string {
        $fullPath = __DIR__ . '/../' . ltrim($relativePath, '/');
        $mtime    = is_file($fullPath) ? filemtime($fullPath) : false;

        return $mtime !== false ? $relativePath . '?v=' . $mtime : $relativePath;
    };
    ?>
    <link rel="stylesheet" href="<?= e($styleVersion('assets/css/style.css')) ?>">
    <?php foreach ($pageStyles as $style): ?>
        <link rel="stylesheet" href="<?= e($styleVersion((string) $style)) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
