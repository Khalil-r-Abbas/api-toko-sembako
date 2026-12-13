<?php helper('url'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> · Toko Sembako</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/store.css'), 'attr') ?>">
</head>
<body>
<header class="topbar">
    <div class="wrap topbar-inner">
        <a class="brand" href="<?= esc(base_url(), 'attr') ?>">
            <span class="icon" aria-hidden="true">storefront</span>Toko Sembako
        </a>
        <nav aria-label="Menu utama">
            <a id="catalog-link" href="<?= esc(base_url('produk'), 'attr') ?>"
               <?= $page === 'catalog' ? 'aria-current="page"' : '' ?>>Katalog</a>
            <a id="saved-link" href="<?= esc(base_url('produk') . '#tersimpan', 'attr') ?>" aria-label="Tersimpan">
                <span class="icon" aria-hidden="true">bookmark</span><span class="nav-label">Tersimpan</span>
            </a>
            <a class="primary" href="<?= esc(base_url('bikin-makan'), 'attr') ?>"
               <?= $page === 'recipes' ? 'aria-current="page"' : '' ?>>
                <span class="icon" aria-hidden="true">menu_book</span>Cari resep
            </a>
        </nav>
    </div>
</header>
