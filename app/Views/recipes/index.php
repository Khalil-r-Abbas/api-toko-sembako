<?php /** @var string[] $names */ ?>
<?= view('store/header', ['title' => 'Cari resep', 'page' => 'recipes']) ?>
<main class="wrap recipes">
    <h1>Cari resep</h1>
    <p class="intro">Pilih produk untuk melihat rekomendasi dari RacikRasa.</p>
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
    const API = <?= json_encode(base_url('bikin-makan')) ?>;
    const NAMES = <?= json_encode($names, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;

    const $ = id => document.getElementById(id);
    const q = $('q'), selEl = $('selected'), prodEl = $('products'), selCount = $('sel-count'),
          resetBtn = $('reset'), results = $('results'), resCount = $('res-count'), modal = $('modal');

    const sel = new Set();
    let recipes = [];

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
    resetBtn.addEventListener('click', () => {
        sel.clear();
        q.value = '';
        renderLists();
        q.focus();
        update();
    });
    q.addEventListener('input', renderLists);

    function query() {
        const params = new URLSearchParams();
        sel.forEach(name => params.append('names[]', name));
        return params.size ? '?' + params : '';
    }

    async function request(path, signal) {
        const response = await fetch(API + '/' + path + query(), { signal });
        if (!response.ok) throw new Error(response.status);
        const json = await response.json();
        return json.data;
    }

    let searchRequest;
    async function update() {
        searchRequest?.abort();
        searchRequest = new AbortController();
        const { signal } = searchRequest;
        resCount.textContent = 'Mencari resep…';
        results.replaceChildren();
        try {
            const data = await request('cari', signal);
            if (signal.aborted) return;
            recipes = data;
            render();
        } catch (error) {
            if (signal.aborted) return;
            resCount.textContent = '';
            results.innerHTML = hint('Layanan resep sedang tidak tersedia', 'Coba lagi beberapa saat lagi.') +
                '<button type="button" class="primary retry">Coba lagi</button>';
        }
    }

    // Urutan ilustrasi pada resep.webp, dari kiri ke kanan.
    function illustration(name) {
        const types = [
            /balado|sambal|pedas|rica|asam manis/i, /bakso|sup|sop|kuah/i, /tumis|oseng|cah|buncis|sayur/i,
            /tepung|krispi|crispy|rempeyek|perkedel/i, /s[iy]omay|dimsum|siomai/i, /gulai|santan|kari/i,
            /bakar|panggang|mentega|kecap/i, /nasi/i, /mie|bihun|kwetiau/i,
        ];
        const index = types.findIndex(pattern => pattern.test(name));
        return index < 0 ? 6 : index;
    }

    function render() {
        resCount.textContent = sel.size ? `${recipes.length} rekomendasi resep` : `${recipes.length} resep dari RacikRasa`;
        if (!recipes.length) {
            results.innerHTML = hint('Belum ada resep yang cocok', 'Coba kurangi atau ganti produk yang dipilih.');
            return;
        }
        const cards = recipes.map(recipe => {
            const cell = illustration(recipe.name);
            return `<li class="panel">
                <div class="picture dish" aria-hidden="true" style="--column:${cell % 3};--row:${Math.floor(cell / 3)}"></div>
                <div class="recipe-info">
                    <h3>${esc(recipe.name)}</h3>
                    <div class="meta">${esc(recipe.likes)} suka</div>
                    <button class="more" type="button" data-id="${esc(recipe.id)}" aria-label="Lihat resep ${esc(recipe.name)}">
                        Lihat resep <span class="icon" aria-hidden="true">arrow_forward</span>
                    </button>
                </div>
            </li>`;
        });
        results.innerHTML = '<ul class="recipe-grid">' + cards.join('') + '</ul>';
    }

    function renderDetail(recipe) {
        const items = recipe.ingredients.map(item => {
            const group = item.group === 'Bahan Utama' ? '' : item.group;
            const notes = [group, item.note].filter(Boolean).join(' · ');
            const note = notes ? `<small>${esc(notes)}</small>` : '';
            return `<li class="${item.selected ? 'on' : ''}">
                <span>${esc(item.name)}${note}</span><span class="qty">${esc(item.qty)}</span>
            </li>`;
        });
        const missing = sel.size && recipe.missing.length
            ? `<p class="sub">Belum dipilih: ${esc(recipe.missing.join(', '))}</p>` : '';
        const steps = recipe.steps.map(step => `<li>${esc(step)}</li>`).join('');
        $('m-meta').textContent = `${items.length} bahan · ${recipe.steps.length} langkah`;
        $('m-body').innerHTML =
            '<h4>Bahan</h4>' + (items.length ? '<ul class="ing">' + items.join('') + '</ul>' : 'Bahan belum tersedia.') +
            missing + '<h4>Langkah</h4>' + (steps ? '<ol>' + steps + '</ol>' : 'Langkah belum tersedia.');
        $('m-body').scrollTop = 0;
    }

    let detailRequest;
    async function openDetail(recipe) {
        detailRequest?.abort();
        detailRequest = new AbortController();
        const { signal } = detailRequest;
        $('m-title').textContent = recipe.name;
        $('m-meta').textContent = '';
        $('m-body').textContent = 'Memuat detail resep…';
        modal.showModal();
        try {
            const detail = await request('resep/' + recipe.id, signal);
            if (!signal.aborted) renderDetail(detail);
        } catch (error) {
            if (signal.aborted) return;
            $('m-body').textContent = error.message === '404' ? 'Resep tidak ditemukan.' : 'Detail resep gagal dimuat. Coba lagi.';
        }
    }

    results.addEventListener('click', event => {
        if (event.target.closest('.retry')) return update();
        const button = event.target.closest('.more');
        if (!button) return;
        const recipe = recipes.find(item => String(item.id) === button.dataset.id);
        if (recipe) openDetail(recipe);
    });
    modal.addEventListener('close', () => detailRequest?.abort());
    $('m-close').addEventListener('click', () => modal.close());
    modal.addEventListener('click', event => { if (event.target === modal) modal.close(); });

    renderLists();
    update();
})();
</script>
</body>
</html>
