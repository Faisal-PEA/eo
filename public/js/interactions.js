(function () {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!reduceMotion && 'IntersectionObserver' in window) {
        const targets = document.querySelectorAll('.section-head, .paket-card, .gallery-item, .step, .testi-card, .proof-stat, .hero-media');

        targets.forEach((el) => el.classList.add('reveal'));

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

        targets.forEach((el) => observer.observe(el));
    }

    const widget = document.getElementById('chatWidget');
    if (!widget) return;

    const panel = document.getElementById('chatPanel');
    const body = document.getElementById('chatBody');
    const form = document.getElementById('chatForm');
    const input = document.getElementById('chatInput');
    const waLink = document.getElementById('chatWaLink');
    const launcher = widget.querySelector('.chat-launcher');
    const baseUrl = (widget.dataset.waUrl || '').split('?')[0];
    let context = { company: 'AKTIVAEO', address: '', dp_percent: 30, packages: [], addons: [] };

    try {
        context = Object.assign(context, JSON.parse(widget.dataset.chatContext || '{}'));
    } catch (error) {
        context = { company: 'AKTIVAEO', address: '', dp_percent: 30, packages: [], addons: [] };
    }

    const items = [...(context.packages || []), ...(context.addons || [])];
    let open = false;

    const scrollBottom = () => {
        body.scrollTop = body.scrollHeight;
    };

    const setOpen = (next) => {
        open = next;
        widget.classList.toggle('is-open', open);
        panel.setAttribute('aria-hidden', String(!open));
        if ('inert' in panel) panel.inert = !open;
        launcher.setAttribute('aria-expanded', String(open));

        if (open) {
            window.setTimeout(() => {
                input.focus();
                scrollBottom();
            }, 180);
        }
    };

    const addBubble = (text, type) => {
        const bubble = document.createElement('div');
        bubble.className = 'chat-bubble ' + type;
        bubble.textContent = text;
        body.appendChild(bubble);
        scrollBottom();
    };

    const answerFor = (text) => {
        const value = text.toLowerCase();
        const company = context.company || 'AKTIVAEO';
        const packages = context.packages || [];
        const addons = context.addons || [];
        const items = [...packages, ...addons];
        const wa = context.wa_url || baseUrl || '';
        const joinItems = (arr) => arr.map((item) => `${item.nama} (${item.harga})`).join(', ');

        if (/testimoni|ulasan|review|pengalaman klien/.test(value)) {
            const testimonis = context.testimonis || [];
            if (!testimonis.length) {
                return `Belum ada testimoni aktif yang ditampilkan di website ${company}.`;
            }
            const sample = testimonis.slice(0, 2)
                .map((item) => `${item.nama}${item.peran ? ' — '+item.peran : ''}: "${item.isi}"`)
                .join(' ');
            return `${testimonis.length} testimoni ditampilkan di website. Contoh: ${sample}`;
        }

        if (/galeri|foto|portofolio|dokumentasi acara/.test(value)) {
            const count = Number(context.gallery_count || 0);
            return count
                ? `Galeri website berisi ${count} foto. Lihat: ${context.gallery_url || ''}`.trim()
                : 'Galeri website belum berisi foto.';
        }

        if (/makan|catering|menu|hidangan|food|coffee break/.test(value)) {
            const food = items.filter((item) => /makan|catering|menu|hidangan|coffee break/
                .test(`${item.nama} ${item.kategori || ''} ${item.deskripsi || ''}`.toLowerCase()));

            if (!food.length) {
                return 'Belum ada paket atau add-on yang menyebut catering, menu makan, atau coffee break di katalog website.';
            }

            return `Yang tercantum di katalog: ${food.slice(0, 2)
                .map((item) => `${item.nama} — ${item.deskripsi || item.kategori || ''}`).join(' ')}`.trim();
        }

        if (/dp|bayar|pembayaran|transfer|midtrans|rekening/.test(value)) {
            let reply = `DP ${context.dp_percent || 30}% dari total pesanan.`;
            const banks = (context.bank_accounts || '').replace(/\r?\n/g, '; ').trim();
            if (banks) {
                reply += ` Transfer ke ${banks}.`;
            }
            if (context.midtrans_enabled) {
                reply += ' Pembayaran Midtrans tersedia saat checkout.';
            }
            return reply;
        }

        if (!/add.?on|tambahan/.test(value) && /paket|harga|biaya|produk|apa saja|berapa/.test(value)) {
            const named = items.find((item) => (item.nama || '').toLowerCase() && value.includes((item.nama || '').toLowerCase()));
            if (named) {
                return `${named.nama} — ${named.kategori || 'Katalog'}, ${named.harga}. ${named.deskripsi || ''}`.trim();
            }
            const categoryMatches = packages.filter((item) => {
                const category = (item.kategori || '').toLowerCase();
                return category && value.includes(category);
            });
            if (categoryMatches.length) {
                return `${categoryMatches.length} paket ${categoryMatches[0].kategori}: ${joinItems(categoryMatches)}. Detail: ${context.packages_url || ''}`.trim();
            }
            const nameMatches = packages.filter((item) => (item.nama || '').toLowerCase()
                .split(/\s+/).some((word) => word.length > 3 && value.includes(word)));
            if (nameMatches.length) {
                return `Paket yang cocok: ${joinItems(nameMatches)}. Detail: ${context.packages_url || ''}`.trim();
            }
            if (packages.length) {
                return `${packages.length} paket tersedia: ${joinItems(packages)}. Detail: ${context.packages_url || ''}`.trim();
            }
        }

        if (/add.?on|tambahan|dokumentasi|drone|photobooth|band|mc|sound|efek/.test(value)) {
            const tokens = ['dokumentasi', 'drone', 'photobooth', 'band', 'mc', 'sound', 'efek']
                .filter((token) => value.includes(token));
            const source = tokens.length
                ? addons.filter((item) => tokens.some((token) =>
                    `${item.nama} ${item.kategori || ''}`.toLowerCase().includes(token)))
                : addons;
            if (source.length) {
                return `Add-on yang tersedia: ${joinItems(source)}. Tambahkan lewat form kontak: ${context.contact_url || ''}`.trim();
            }
        }

        if (/lokasi|alamat|dimana|kantor|maps/.test(value)) {
            return context.address
                ? `Alamat ${company}: ${context.address}. Peta: ${context.map_url || context.location_url || ''}`.trim()
                : `Alamat ${company} belum tersedia di website.`;
        }

        if (/tanggal|jadwal|kosong|booking|tersedia|kalender/.test(value)) {
            let reply = `Cek kalender ketersediaan website: ${context.calendar_url || ''}. Tanggal terbooked ditandai di sana.`.trim();
            if (wa) {
                reply += ` Konfirmasi via WhatsApp: ${wa}`;
            }
            return reply;
        }

        if (/kontak|hubungi|form|pertanyaan/.test(value)) {
            return `Form konsultasi: ${context.contact_url || ''}. WhatsApp: ${wa || 'belum tersedia'}`.trim();
        }

        if (/acara|event|tamu|klien/.test(value)) {
            const stats = context.stats || {};
            return `Data di website: ${stats.events || 0} acara selesai, ${stats.guests || 0} tamu, ${stats.clients || 0} klien.`;
        }

        return `Saya hanya menjawab dari data yang ditampilkan di website ${company}. Untuk detail lain, pakai form kontak: ${context.contact_url || ''}`.trim();
    };

    const send = (text) => {
        const message = text.trim();
        if (!message) return;

        addBubble(message, 'user');

        if (baseUrl) {
            waLink.href = baseUrl + '?text=' + encodeURIComponent(message);
            waLink.classList.add('is-active');
        }

        window.setTimeout(() => addBubble(answerFor(message), 'bot'), 320);
    };

    widget.querySelectorAll('[data-chat-toggle]').forEach((button) => {
        button.addEventListener('click', () => setOpen(!open));
    });

    widget.querySelectorAll('[data-chat-reply]').forEach((button) => {
        button.addEventListener('click', () => {
            send(button.dataset.chatReply || '');
            button.remove();
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        send(input.value);
        input.value = '';
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && open) setOpen(false);
    });

    scrollBottom();
})();
