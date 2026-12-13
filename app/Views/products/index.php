<?php
/** @var array $products */
$rupiah = static function (float $price): string {
    $decimals = fmod($price, 1) === 0.0 ? 0 : 2;
    return 'Rp' . number_format($price, $decimals, ',', '.');
};
?>
<?= view('store/header', ['title' => 'Katalog', 'page' => 'catalog']) ?>
<main class="wrap catalog">
    <section class="hero" aria-labelledby="headline">
        <div class="hero-content">
            <h1 id="headline">Cek harga sembako</h1>
            <form class="search" role="search">
                <span class="icon" aria-hidden="true">search</span>
                <input type="search" id="q" placeholder="Cari nama produk atau barcode" aria-label="Cari produk" autocomplete="off">
                <button class="primary" type="submit">Cari</button>
            </form>
        </div>
        <img src="<?= esc(base_url('assets/keranjang.webp'), 'attr') ?>" width="960" height="640" alt="">
    </section>

    <div class="categories" role="group" aria-label="Kategori produk" hidden></div>
    <section aria-labelledby="list-title" id="catalog">
        <div class="catalog-toolbar">
            <div>
                <h2 id="list-title">Semua produk</h2>
                <span id="count" aria-live="polite"><?= count($products) ?> produk</span>
            </div>
            <label class="sort">
                <span class="icon" aria-hidden="true">sort</span>
                <select id="sort" aria-label="Urutkan produk">
                    <option value="default">Rekomendasi</option>
                    <option value="name">Nama A–Z</option>
                    <option value="low">Harga terendah</option>
                    <option value="high">Harga tertinggi</option>
                </select>
            </label>
        </div>
        <ul class="product-grid">
            <?php foreach ($products as $product): ?>
                <li class="product" data-id="<?= (int) $product['id'] ?>" data-price="<?= (float) $product['price'] ?>">
                    <div class="picture" aria-hidden="true"></div>
                    <button class="save" type="button" aria-pressed="false"
                            aria-label="Simpan <?= esc($product['name'], 'attr') ?>">
                        <span class="icon" aria-hidden="true">bookmark</span>
                    </button>
                    <div class="product-info">
                        <h3><?= esc($product['name']) ?></h3>
                        <p class="price"><?= esc($rupiah((float) $product['price'])) ?></p>
                        <?php if (!empty($product['barcode'])): ?>
                            <small class="barcode"><?= esc($product['barcode']) ?></small>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="empty" id="empty" <?= $products ? 'hidden' : '' ?>>
            <strong>Belum ada produk</strong>
            <p></p>
            <button class="primary" type="button" id="clear" hidden>Lihat semua produk</button>
        </div>
    </section>
</main>
<script src="<?= esc(base_url('assets/catalog.js'), 'attr') ?>"></script>
</body>
</html>
