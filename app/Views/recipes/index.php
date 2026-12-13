<?php
/** @var array $products */
/** @var array $recipes */
$names = array_values(array_unique(array_column($products, 'name')));
?>
<?= view('store/header', ['title' => 'Cari resep', 'page' => 'recipes']) ?>
<main class="wrap recipes">
    <h1>Cari resep</h1>
    <p class="intro">Pilih produk untuk menemukan resep yang memakai semua bahan pilihanmu.</p>
    <div class="recipe-layout">
        <aside class="panel side" aria-label="Pilih produk">
            <label class="search">
                <span class="icon" aria-hidden="true">search</span>
                <input id="q" type="search" placeholder="Cari bahan" aria-label="Cari bahan" autocomplete="off">
            </label>
            <h2 class="sec"><span>Dipilih (<span id="sel-count">0</span>/30)</span>
                <button id="reset" type="button" hidden>Hapus semua</button>
            </h2>
            <ul class="tags" id="selected"></ul>
            <h2 class="sec">Produk</h2>
            <ul id="products"></ul>
        </aside>
        <section class="results" aria-label="Daftar resep">
            <p class="sub" id="res-count" aria-live="polite"></p>
            <div id="results"></div>
        </section>
    </div>
</main>

<dialog id="modal" aria-labelledby="m-title">
    <div class="dh">
        <div>
            <h3 id="m-title"></h3>
            <div class="meta" id="m-meta"></div>
        </div>
        <button class="x" type="button" id="m-close" aria-label="Tutup"><span class="icon" aria-hidden="true">close</span></button>
    </div>
    <div class="db" id="m-body"></div>
</dialog>

<script>
(() => {
    const API = <?= json_encode(base_url('bikin-makan/cari')) ?>;
    const NAMES = <?= json_encode($names, JSON_UNESCAPED_UNICODE) ?>;
    const examples = <?= json_encode($recipes, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>;

    const $ = id => document.getElementById(id);
    const q = $('q'), selEl = $('selected'), prodEl = $('products'), selCount = $('sel-count'),
          resetBtn = $('reset'), results = $('results'), resCount = $('res-count'), modal = $('modal');

    const sel = new Set();
    let recipes = [], seq = 0;

    const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const hint = (t, d) => `<div class="empty"><strong>${esc(t)}</strong>${esc(d)}</div>`;

    function renderLists() {
        selCount.textContent = sel.size;
        resetBtn.hidden = !sel.size;
        selEl.innerHTML = sel.size
            ? [...sel].map(n => `<li><button class="tag" type="button" data-n="${esc(n)}" aria-label="Hapus ${esc(n)}"><span>${esc(n)}</span><span aria-hidden="true">✕</span></button></li>`).join('')
            : '<li class="hint">Belum ada produk dipilih</li>';

        const t = q.value.trim().toLowerCase();
        if (sel.size >= 30) {
            prodEl.innerHTML = '<li class="hint">Hapus salah satu pilihan untuk menambah produk.</li>';
            return;
        }
        const list = NAMES.filter(n => !sel.has(n) && (!t || n.toLowerCase().includes(t)));
        prodEl.innerHTML = list.length
            ? list.map(n => `<li><button class="pill" type="button" data-n="${esc(n)}">${esc(n)}</button></li>`).join('')
            : `<li class="hint">${NAMES.length ? 'Tidak ada produk yang cocok' : 'Belum ada produk'}</li>`;
    }

    // Setelah item pindah list, fokus tetap di posisi yang sama (aman untuk keyboard).
    function toggle(btn, container) {
        const idx = [...container.querySelectorAll('button')].indexOf(btn);
        const n = btn.dataset.n;
        sel.has(n) ? sel.delete(n) : sel.add(n);
        renderLists();
        const next = container.querySelectorAll('button')[idx] || q;
        next.focus({ preventScroll: true });
        update();
    }

    selEl.addEventListener('click', e => { const b = e.target.closest('.tag'); if (b) toggle(b, selEl); });
    prodEl.addEventListener('click', e => { const b = e.target.closest('.pill'); if (b) toggle(b, prodEl); });
    resetBtn.addEventListener('click', () => { sel.clear(); renderLists(); q.focus(); update(); });
    q.addEventListener('input', renderLists);

    function update() {
        if (!sel.size) {
            seq++;
            recipes = examples;
            render();
            return;
        }
        load();
    }

    // Hasil lama tetap tampil sampai hasil baru tiba; respons usang diabaikan.
    async function load() {
        const id = ++seq;
        const qs = new URLSearchParams();
        sel.forEach(n => qs.append('names[]', n));
        try {
            const r = await fetch(API + '?' + qs);
            if (!r.ok) throw new Error(r.status);
            const d = await r.json();
            if (id !== seq) return;
            recipes = d.data;
            render();
        } catch {
            if (id !== seq) return;
            resCount.textContent = '';
            results.innerHTML = hint('Gagal memuat resep', 'Periksa koneksi lalu coba lagi.');
        }
    }

    const ingLi = i => `<li class="${i.selected ? 'on' : ''}"><span>${esc(i.name)}</span><span class="qty">${esc(i.qty || '')}</span></li>`;
    function meta(recipe) {
        const duration = `<span class="icon" aria-hidden="true">schedule</span>${esc(recipe.minutes)} menit`;
        const status = recipe.missing
            ? (recipe.complete ? 'Bahan lengkap' : `Kurang ${recipe.missing.length} bahan`)
            : `${recipe.ingredients.length} bahan`;
        return `${duration}<span class="badge">${status}</span>`;
    }

    function render() {
        resCount.textContent = sel.size ? `${recipes.length} resep cocok` : 'Semua resep';
        if (!recipes.length) {
            results.innerHTML = hint('Belum ada resep yang cocok', 'Coba kurangi atau ganti produk yang dipilih.');
            return;
        }
        results.innerHTML = '<ul class="recipe-grid">' + recipes.map(r => `<li class="panel">
            <div class="picture pantry" aria-hidden="true" style="--column:${(r.id - 1) % 4};--row:${Math.floor((r.id - 1) / 4)}"></div>
            <div class="recipe-info">
                <h3>${esc(r.name)}</h3>
                <div class="meta">${meta(r)}</div>
                <button class="more" type="button" data-id="${esc(r.id)}" aria-label="Lihat resep ${esc(r.name)}">
                    Lihat resep <span class="icon" aria-hidden="true">arrow_forward</span>
                </button>
            </div>
        </li>`).join('') + '</ul>';
    }

    // Modal detail
    results.addEventListener('click', e => {
        const b = e.target.closest('.more');
        const r = b && recipes.find(x => String(x.id) === b.dataset.id);
        if (!r) return;
        $('m-title').textContent = r.name;
        $('m-meta').innerHTML = meta(r);
        $('m-body').innerHTML =
            `<h4>Bahan</h4><ul class="ing">${r.ingredients.map(ingLi).join('')}</ul>` +
            (r.missing?.length ? `<p class="sub">Belum dipilih: ${esc(r.missing.join(', '))}</p>` : '') +
            `<h4>Langkah</h4><ol>${r.steps.map(s => `<li>${esc(s)}</li>`).join('')}</ol>`;
        modal.showModal();
        $('m-body').scrollTop = 0;
    });
    $('m-close').addEventListener('click', () => modal.close());
    modal.addEventListener('click', e => { if (e.target === modal) modal.close(); });

    renderLists();
    update();
})();
</script>
</body>
</html>
