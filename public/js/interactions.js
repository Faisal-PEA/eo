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
    let context = { company: 'EventKu', address: '', dp_percent: 30, packages: [], addons: [] };

    try {
        context = Object.assign(context, JSON.parse(widget.dataset.chatContext || '{}'));
    } catch (error) {
        context = { company: 'EventKu', address: '', dp_percent: 30, packages: [], addons: [] };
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
        const company = context.company || 'EventKu';

        if (/makan|catering|menu|hidangan|food|coffee break/.test(value)) {
            const food = items.filter((item) => /makan|catering|menu|hidangan|coffee break/.test((item.deskripsi || '').toLowerCase()));

            if (food.length) {
                const detail = food.slice(0, 2).map((item) => `${item.nama} (${item.kategori}) — ${item.deskripsi}`).join(' ');
                return `Dari katalog kami: ${detail} Detail menu dan jam penyajian bisa disesuaikan; tanyakan lewat WhatsApp.`;
            }

            return 'Belum ada jadwal makan yang tercantum di katalog website. Kami bisa susun menu dan jadwal sesuai paket — lanjut ke WhatsApp untuk detail.';
        }

        if (/paket|harga|biaya|produk|berapa/.test(value)) {
            const named = items.find((item) => (item.nama || '').toLowerCase() && value.includes((item.nama || '').toLowerCase()));

            if (named) {
                return `${named.nama} — ${named.kategori}, ${named.harga}. ${named.deskripsi || ''}`.trim();
            }

            const packages = context.packages || [];

            if (packages.length) {
                const list = packages.slice(0, 3).map((item) => `${item.nama} (${item.harga})`).join(', ');
                return `Paket yang tersedia: ${list}. Lihat halaman Paket untuk detail atau lanjut ke WhatsApp untuk rekomendasi.`;
            }
        }

        if (/add.?on|tambahan|dokumentasi|drone|photobooth|band|mc|sound|efek/.test(value)) {
            const addons = context.addons || [];

            if (addons.length) {
                const list = addons.slice(0, 4).map((item) => `${item.nama} (${item.harga})`).join(', ');
                return `Add-on yang tersedia: ${list}. Semua bisa ditambahkan ke paket melalui WhatsApp.`;
            }
        }

        if (/dp|bayar|pembayaran|transfer|midtrans/.test(value)) {
            return `DP saat ini ${context.dp_percent || 30}% dari total pesanan. Pembayaran bisa melalui transfer atau Midtrans; nominalnya muncul setelah paket dipilih.`;
        }

        if (/lokasi|alamat|dimana|kantor/.test(value)) {
            return context.address
                ? `Kantor ${company} berada di ${context.address}. Buka menu Lokasi untuk peta atau minta petunjuk arah via WhatsApp.`
                : 'Alamat kantor belum tersedia di website.';
        }

        if (/tanggal|jadwal acara|kosong|booking|tersedia/.test(value)) {
            return 'Ketersediaan tanggal tidak ditampilkan otomatis di website. Kirim tanggal rencana Anda lewat WhatsApp agar tim mengecek.';
        }

        return `Saya menjawab berdasarkan data yang tersedia di website ${company}. Untuk detail di luar katalog, lanjut ke WhatsApp, ya.`;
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
