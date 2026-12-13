<?= view('store/header', ['title' => 'Token akses', 'page' => 'token']) ?>
<main class="wrap token">
    <h1>Token akses API</h1>
    <form class="panel" action="<?= esc(base_url('token-manager/generate'), 'attr') ?>" method="post">
        <?php if (isset($error)): ?>
            <p role="alert"><?= esc($error) ?></p>
        <?php endif; ?>
        <label>Nama pengguna
            <input type="text" name="username" autocomplete="username" required>
        </label>
        <label>Kata sandi
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <label>Hak akses
            <select name="role">
                <option value="admin">Admin · Akses penuh · 8 jam</option>
                <option value="resep">Aplikasi resep · Baca produk · 1 tahun</option>
            </select>
        </label>
        <button type="submit" class="primary">Buat token</button>
        <?php if (isset($token)): ?>
            <label>Token <?= esc($role) ?>
                <textarea rows="6" readonly><?= esc($token) ?></textarea>
            </label>
        <?php endif; ?>
    </form>
</main>
</body>
</html>
