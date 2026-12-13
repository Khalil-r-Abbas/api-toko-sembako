(() => {
    const grid = document.querySelector('.product-grid');
    const search = document.querySelector('#q');
    const order = document.querySelector('#sort');
    const filters = document.querySelector('.categories');
    const empty = document.querySelector('#empty');
    const catalogLink = document.querySelector('#catalog-link');
    const savedLink = document.querySelector('#saved-link');
    const storageKey = 'sembako.saved';
    const saved = new Set();
    let category = 'Semua';

    // Pengelompokan tampilan untuk katalog yang belum memiliki kolom kategori.
    const categories = [
        ['Bahan pokok', /^(beras|minyak|garam|gula|tepung|telur|mentega|santan)\b/],
        ['Sayur & buah', /^(asam jawa|asparagus|bawang (bombay|merah segar|putih segar)|bayam|brokoli|buah|buncis|cabai|daun|jagung|jamur|jengkol|jeruk|kangkung|kacang panjang|kelapa|kemangi|kembang kol|kentang segar|kol|labu|nangka|paprika|peterseli|petai|rebung|rosemary|sawi|selada|terong|timun|toge|tomat|wortel|zukini)\b/],
        ['Bumbu', /^(basil|bawang|bubuk cabai|cengkeh|cuka|jahe|kaldu|kapulaga|kayu manis|kecap|kemiri|kencur|ketumbar|kunyit|lengkuas|mayones|merica|oregano|pala|penyedap|saus|serai|terasi|thyme|vanili|wijen)\b/],
        ['Protein', /^(bacon|bakso|buntut|ceker|crab|cumi|daging|filet|hati|iga|ikan|kepala|kepiting|kerang|kornet|nugget|oncom|sarden|smoked|sosis|tahu|tempe|tulang|tuna|udang)\b/],
        ['Minuman', /^(air|cokelat bubuk|kental manis|kopi|minuman|sari|sirup|sruup|susu|teh)\b/],
        ['Makanan', /^(adonan|agar|almond|baking|bihun|biji|biskuit|bubur|choco|cokelat|dumpling|emping|jelly|kacang|keju|kentang|kerupuk|kismis|kuaci|kue|kulit|kurma|kwetiau|makaroni|meses|mie|nata|oatmeal|pangsit|permot|pewarna|ragi|roti|selai|sereal|soda|soun|spageti|wafer)\b/],
    ];

    // Urutan gambar pada lembar ilustrasi bahan.webp, dari kiri ke kanan.
    const illustrations = [
        /^beras /, /^minyak /, /^telur /, /^bawang merah segar/,
        /^tomat /, /^bawang putih segar/, /^cabai .*merah/, /^wortel /,
        /^(gula pasir|garam dapur)/, /^tepung /, /^(kaldu|merica|bubuk cabai|ketumbar|kunyit bubuk|penyedap)/, /^(sawi|bayam|kangkung|selada)/,
        /^ikan /, /^susu /, /^(biskuit|kue )/,
    ];
    // Lima gambar pertama dapur.webp dipakai oleh kartu resep.
    const pantry = [
        /^daging sapi/, /^(kacang (almon|kenari|me[dt]e|tanah|kulit)|almond)/, /^(kecap|saus|cuka)/,
        /^kopi /, /^teh /, /^air mineral/, /^(daun|basil|kemangi|oregano|peterseli|rosemary|thyme)/,
        /^(jahe|lengkuas|kencur|kunyit).*segar/, /bubuk/, /^(pembersih|sabun cuci|deterjen)/, /kaleng/,
    ];
    const featured = [
        'beras ramos', 'minyak goreng 1l', 'telur ayam', 'gula pasir', 'bawang merah segar',
        'cabai keriting merah', 'tepung terigu', 'bawang putih segar', 'tomat merah', 'wortel segar',
        'sawi hijau', 'susu uht plain', 'ikan bandeng', 'biskuit kelapa', 'garam dapur',
    ];

    try {
        const ids = JSON.parse(localStorage.getItem(storageKey));
        if (Array.isArray(ids)) ids.forEach(id => saved.add(id));
    } catch {
        // Penyimpanan tetap tersedia selama halaman ini terbuka.
    }

    const products = Array.from(grid.children, element => {
        const name = element.querySelector('h3').textContent.toLowerCase();
        const barcode = element.querySelector('.barcode')?.textContent.toLowerCase() || '';
        const group = categories.find(([, pattern]) => pattern.test(name))?.[0] || 'Lainnya';
        const rank = featured.findIndex(prefix => name.startsWith(prefix));
        const icon = illustrations.findIndex(pattern => pattern.test(name));
        const extra = pantry.findIndex(pattern => pattern.test(name));
        const picture = element.querySelector('.picture');
        let cell = icon;
        if (icon < 0 && extra >= 0) {
            picture.classList.add('pantry');
            cell = extra + 5;
        }
        if (cell < 0) cell = 15;
        picture.style.setProperty('--column', cell % 4);
        picture.style.setProperty('--row', Math.floor(cell / 4));
        element.querySelector('.save').setAttribute('aria-pressed', saved.has(element.dataset.id));
        return {
            element, name, barcode, group,
            price: Number(element.dataset.price),
            rank: rank < 0 ? featured.length : rank,
        };
    });

    for (const label of ['Semua', ...categories.map(([name]) => name), 'Lainnya']) {
        if (label !== 'Semua' && !products.some(p => p.group === label)) continue;
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = label;
        button.addEventListener('click', () => {
            category = label;
            render();
        });
        filters.append(button);
    }
    filters.hidden = products.length === 0;
    savedLink.href = '#tersimpan';
    catalogLink.href = '#katalog';

    function sortProducts() {
        const compare = {
            default: (a, b) => a.rank - b.rank,
            name: (a, b) => a.name.localeCompare(b.name, 'id'),
            low: (a, b) => a.price - b.price,
            high: (a, b) => b.price - a.price,
        };
        const sorted = [...products].sort(compare[order.value]);
        grid.append(...sorted.map(product => product.element));
    }

    function render() {
        const savedOnly = location.hash === '#tersimpan';
        const term = search.value.toLowerCase().trim();
        const matches = products.filter(p =>
            (category === 'Semua' || p.group === category) &&
            (!savedOnly || saved.has(p.element.dataset.id)) &&
            (p.name.includes(term) || p.barcode.includes(term))
        );
        const visible = new Set(matches);
        for (const p of products) p.element.hidden = !visible.has(p);
        for (const button of filters.children) {
            button.setAttribute('aria-pressed', button.textContent === category);
        }

        catalogLink.setAttribute('aria-current', savedOnly ? 'false' : 'page');
        savedLink.setAttribute('aria-current', savedOnly ? 'page' : 'false');
        const heading = category === 'Semua' ? 'Semua produk' : category;
        document.querySelector('#list-title').textContent = savedOnly ? 'Tersimpan' : term ? 'Hasil pencarian' : heading;
        document.querySelector('#count').textContent = matches.length + ' produk';
        empty.hidden = matches.length > 0;
        if (!matches.length && products.length) {
            const noSaved = savedOnly && !products.some(p => saved.has(p.element.dataset.id));
            empty.querySelector('strong').textContent = noSaved ? 'Belum ada produk tersimpan' : 'Produk tidak ditemukan';
            empty.querySelector('p').textContent = noSaved
                ? 'Tekan ikon penanda pada produk untuk menyimpannya di browser ini.'
                : 'Coba kata kunci atau kategori lain.';
            document.querySelector('#clear').hidden = false;
        }
    }

    function reset() {
        search.value = '';
        category = 'Semua';
        filters.scrollLeft = 0;
        render();
    }

    grid.addEventListener('click', event => {
        const button = event.target.closest('.save');
        if (!button) return;
        const id = button.closest('.product').dataset.id;
        if (saved.has(id)) saved.delete(id);
        else saved.add(id);
        button.setAttribute('aria-pressed', saved.has(id));
        try {
            localStorage.setItem(storageKey, JSON.stringify([...saved]));
        } catch {
            // Mode privat dapat membatasi localStorage.
        }
        render();
    });
    search.addEventListener('input', render);
    order.addEventListener('change', sortProducts);
    document.querySelector('.search').addEventListener('submit', event => {
        event.preventDefault();
        render();
        document.querySelector('#catalog').scrollIntoView({ block: 'start' });
    });
    document.querySelector('#clear').addEventListener('click', () => {
        location.hash = 'katalog';
        reset();
        search.focus();
    });
    window.addEventListener('hashchange', reset);
    catalogLink.addEventListener('click', reset);
    sortProducts();
    render();
})();
