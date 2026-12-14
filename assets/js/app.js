document.addEventListener('DOMContentLoaded', function () {
    // State Aplikasi
    const state = {
        page: 1,
        limit: 6,
        q: '',
        kategori: '',
        sort: 'terbaru_input',
        booksCache: []
    };

    // Elemen DOM Utama
    const tableBody = document.getElementById('booksTableBody');
    const searchInput = document.getElementById('searchInput');
    const filterKategori = document.getElementById('filterKategori');
    const sortBy = document.getElementById('sortBy');
    const perPageSelect = document.getElementById('perPageSelect');
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationControls = document.getElementById('paginationControls');
    const apiStatusBadge = document.getElementById('apiStatusBadge');

    // Elemen Statistik
    const statTotalBuku = document.getElementById('statTotalBuku');
    const statTotalKategori = document.getElementById('statTotalKategori');
    const statTotalPenulis = document.getElementById('statTotalPenulis');
    const statTahunTerbaru = document.getElementById('statTahunTerbaru');

    // Sidebar Mobile Toggle
    const appSidebar = document.getElementById('appSidebar');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    const btnOpenSidebar = document.getElementById('btnOpenSidebar');
    const btnCloseSidebar = document.getElementById('btnCloseSidebar');

    function toggleSidebar(show) {
        if (!appSidebar || !sidebarBackdrop) return;
        appSidebar.classList.toggle('show', show);
        sidebarBackdrop.classList.toggle('show', show);
    }
    if (btnOpenSidebar) btnOpenSidebar.addEventListener('click', () => toggleSidebar(true));
    if (btnCloseSidebar) btnCloseSidebar.addEventListener('click', () => toggleSidebar(false));
    if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', () => toggleSidebar(false));

    // Active link highlighting pada Sidebar
    document.querySelectorAll('.sidebar-link[href^="#"]').forEach(link => {
        link.addEventListener('click', function () {
            document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
            this.classList.add('active');
            toggleSidebar(false);
        });
    });

    // Dark Mode Toggle
    const btnToggleDarkMode = document.getElementById('btnToggleDarkMode');
    const darkModeIcon = document.getElementById('darkModeIcon');
    const darkModeLabel = document.getElementById('darkModeLabel');

    function applyThemeUI(theme) {
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem('perpus_theme', theme);
        if (darkModeIcon && darkModeLabel) {
            if (theme === 'dark') {
                darkModeIcon.className = 'bi bi-sun-fill text-warning me-1';
                darkModeLabel.textContent = 'Light Mode';
            } else {
                darkModeIcon.className = 'bi bi-moon-stars-fill me-1';
                darkModeLabel.textContent = 'Dark Mode';
            }
        }
    }
    applyThemeUI(localStorage.getItem('perpus_theme') || 'light');

    if (btnToggleDarkMode) {
        btnToggleDarkMode.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-bs-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            applyThemeUI(next);
            updateChartTheme(next);
        });
    }

    // SweetAlert2 Toast Helper
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2800,
        timerProgressBar: true
    });

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Inisialisasi Chart.js (Grafik Kategori & Grafik Tahun Terbit)
    let chartKategori = null;
    let chartTahun = null;

    function getChartGridColor(theme) {
        return theme === 'dark' ? 'rgba(148, 163, 184, 0.14)' : 'rgba(15, 23, 42, 0.08)';
    }
    function getChartTextColor(theme) {
        return theme === 'dark' ? '#cbd5e1' : '#475569';
    }

    function renderCharts(kategoriData, tahunData) {
        const theme = document.documentElement.getAttribute('data-bs-theme') || 'light';
        const gridColor = getChartGridColor(theme);
        const textColor = getChartTextColor(theme);

        const ctxKat = document.getElementById('chartKategoriCanvas');
        if (ctxKat) {
            const labels = kategoriData.map(item => item.kategori);
            const values = kategoriData.map(item => Number(item.jumlah));

            if (chartKategori) chartKategori.destroy();
            chartKategori = new Chart(ctxKat, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Buku',
                        data: values,
                        backgroundColor: [
                            'rgba(37, 99, 235, 0.82)',
                            'rgba(16, 185, 129, 0.82)',
                            'rgba(245, 158, 11, 0.82)',
                            'rgba(139, 92, 246, 0.82)',
                            'rgba(6, 182, 212, 0.82)',
                            'rgba(239, 68, 68, 0.82)',
                            'rgba(236, 72, 153, 0.82)'
                        ],
                        borderRadius: 8,
                        maxBarThickness: 42
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { ticks: { color: textColor, font: { size: 11 } }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { stepSize: 1, color: textColor }, grid: { color: gridColor } }
                    }
                }
            });
        }

        const ctxThn = document.getElementById('chartTahunCanvas');
        if (ctxThn) {
            const labels = tahunData.map(item => item.tahun_terbit);
            const values = tahunData.map(item => Number(item.jumlah));

            if (chartTahun) chartTahun.destroy();
            chartTahun = new Chart(ctxThn, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Jumlah Terbitan',
                        data: values,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.16)',
                        tension: 0.35,
                        fill: true,
                        pointRadius: 4,
                        pointBackgroundColor: '#10b981'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { ticks: { color: textColor, font: { size: 11 } }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { stepSize: 1, color: textColor }, grid: { color: gridColor } }
                    }
                }
            });
        }
    }

    function updateChartTheme(theme) {
        const gridColor = getChartGridColor(theme);
        const textColor = getChartTextColor(theme);
        [chartKategori, chartTahun].forEach(ch => {
            if (!ch) return;
            if (ch.options.scales.x) ch.options.scales.x.ticks.color = textColor;
            if (ch.options.scales.y) {
                ch.options.scales.y.ticks.color = textColor;
                ch.options.scales.y.grid.color = gridColor;
            }
            ch.update();
        });
    }

    // Sinkronkan Dropdown Kategori setelah CRUD
    function syncCategoryDropdowns(kategoriList) {
        if (!Array.isArray(kategoriList)) return;
        const selects = [filterKategori, document.getElementById('selectCetakKategori')];
        selects.forEach(sel => {
            if (!sel) return;
            const currentVal = sel.value;
            const firstOpt = sel.options[0].outerHTML;
            sel.innerHTML = firstOpt + kategoriList.map(k => `<option value="${escapeHtml(k)}">${escapeHtml(k)}</option>`).join('');
            if (kategoriList.includes(currentVal)) sel.value = currentVal;
        });

        const datalist = document.getElementById('datalistKategori');
        if (datalist) {
            datalist.innerHTML = kategoriList.map(k => `<option value="${escapeHtml(k)}">`).join('');
        }
    }

    // Fetch API: Ambil Data JSON Buku
    async function loadBooks() {
        const params = new URLSearchParams({
            page: state.page,
            limit: state.limit,
            q: state.q,
            kategori: state.kategori,
            sort: state.sort
        });

        if (apiStatusBadge) {
            apiStatusBadge.className = 'badge bg-warning-subtle text-warning border d-none d-md-inline-flex';
            apiStatusBadge.textContent = 'Memuat JSON...';
        }

        try {
            const res = await fetch(`${window.BASE_URL}/data_json.php?${params.toString()}`);
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const json = await res.json();

            if (json.status !== 'success') throw new Error(json.message || 'Gagal memuat data');

            state.booksCache = json.data;

            // Update 4 Kartu Statistik
            if (json.statistics) {
                statTotalBuku.textContent = json.statistics.total_buku;
                statTotalKategori.textContent = json.statistics.total_kategori;
                statTotalPenulis.textContent = json.statistics.total_penulis;
                statTahunTerbaru.textContent = json.statistics.tahun_terbaru;
            }

            // Update Grafik
            if (json.chart_kategori && json.chart_tahun) {
                renderCharts(json.chart_kategori, json.chart_tahun);
            }

            if (json.kategori_list) {
                syncCategoryDropdowns(json.kategori_list);
            }

            renderTable(json.data, json.pagination);
            renderPagination(json.pagination);

            if (apiStatusBadge) {
                apiStatusBadge.className = 'badge bg-success-subtle text-success border d-none d-md-inline-flex';
                apiStatusBadge.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i>JSON API Aktif`;
            }
        } catch (err) {
            console.error(err);
            tableBody.innerHTML = `<tr><td colspan="9" class="text-center text-danger py-4">Gagal memuat data: ${escapeHtml(err.message)}</td></tr>`;
        }
    }

    function renderTable(books, pagination) {
        if (!books || books.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="9" class="text-center text-muted py-5">
                        <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-50"></i>
                        Tidak ada buku yang sesuai dengan kriteria pencarian atau filter.
                    </td>
                </tr>`;
            return;
        }

        const startNo = (pagination.current_page - 1) * pagination.per_page;

        tableBody.innerHTML = books.map((b, idx) => {
            const coverHtml = b.sampul
                ? `<img src="${window.BASE_URL}/uploads/covers/${escapeHtml(b.sampul)}" alt="Sampul" class="book-cover-thumb btn-preview-cover" data-src="${window.BASE_URL}/uploads/covers/${escapeHtml(b.sampul)}" data-title="${escapeHtml(b.judul)}">`
                : `<div class="book-cover-thumb d-inline-flex align-items-center justify-content-center bg-secondary-subtle text-muted small"><i class="bi bi-book"></i></div>`;

            return `
            <tr>
                <td class="text-muted">${startNo + idx + 1}</td>
                <td>${coverHtml}</td>
                <td><span class="kode-badge">${escapeHtml(b.kode_buku)}</span></td>
                <td class="fw-semibold">${escapeHtml(b.judul)}</td>
                <td>${escapeHtml(b.penulis)}</td>
                <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle">${escapeHtml(b.kategori)}</span></td>
                <td class="text-center fw-semibold">${escapeHtml(b.tahun_terbit)}</td>
                <td>${escapeHtml(b.penerbit)}</td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-primary btn-edit-book" data-id="${b.id}" title="Edit Buku">
                        <i class="bi bi-pencil-square"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-delete-book" data-id="${b.id}" data-judul="${escapeHtml(b.judul)}" title="Hapus Buku">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');

        // Event Preview Sampul
        document.querySelectorAll('.btn-preview-cover').forEach(img => {
            img.addEventListener('click', function () {
                document.getElementById('previewCoverTitle').textContent = this.dataset.title;
                document.getElementById('previewCoverFullImg').src = this.dataset.src;
                new bootstrap.Modal(document.getElementById('modalPreviewCover')).show();
            });
        });

        // Event Edit Buku (Buka Modal Form terisi)
        document.querySelectorAll('.btn-edit-book').forEach(btn => {
            btn.addEventListener('click', function () {
                const book = state.booksCache.find(item => String(item.id) === String(this.dataset.id));
                if (book) openBookModal(book);
            });
        });

        // Event Hapus Buku (Konfirmasi SweetAlert2)
        document.querySelectorAll('.btn-delete-book').forEach(btn => {
            btn.addEventListener('click', function () {
                const bookId = this.dataset.id;
                const judul = this.dataset.judul;

                Swal.fire({
                    title: 'Hapus Data Buku?',
                    html: `Buku <strong>"${escapeHtml(judul)}"</strong> akan dihapus permanen dari database.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        try {
                            const res = await fetch(`${window.BASE_URL}/api/hapus_buku.php`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ id: bookId, csrf_token: window.CSRF_TOKEN })
                            });
                            const data = await res.json();
                            if (data.status === 'success') {
                                Toast.fire({ icon: 'success', title: data.message });
                                loadBooks();
                            } else {
                                Swal.fire('Gagal', data.message, 'error');
                            }
                        } catch (e) {
                            Swal.fire('Error', 'Gagal menghubungi server.', 'error');
                        }
                    }
                });
            });
        });
    }

    function renderPagination(pg) {
        if (!pg) return;
        const startItem = pg.total_records === 0 ? 0 : (pg.current_page - 1) * pg.per_page + 1;
        const endItem = Math.min(pg.current_page * pg.per_page, pg.total_records);
        paginationInfo.textContent = `Menampilkan ${startItem}–${endItem} dari ${pg.total_records} buku (Halaman ${pg.current_page} dari ${pg.total_pages})`;

        if (pg.total_pages <= 1) {
            paginationControls.innerHTML = '';
            return;
        }

        let html = `
            <li class="page-item ${pg.current_page === 1 ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${pg.current_page - 1}">&laquo;</a>
            </li>`;

        for (let p = 1; p <= pg.total_pages; p++) {
            html += `
            <li class="page-item ${p === pg.current_page ? 'active' : ''}">
                <a class="page-link" href="#" data-page="${p}">${p}</a>
            </li>`;
        }

        html += `
            <li class="page-item ${pg.current_page === pg.total_pages ? 'disabled' : ''}">
                <a class="page-link" href="#" data-page="${pg.current_page + 1}">&raquo;</a>
            </li>`;

        paginationControls.innerHTML = html;
        paginationControls.querySelectorAll('a.page-link').forEach(a => {
            a.addEventListener('click', function (e) {
                e.preventDefault();
                const targetPage = Number(this.dataset.page);
                if (targetPage >= 1 && targetPage <= pg.total_pages && targetPage !== state.page) {
                    state.page = targetPage;
                    loadBooks();
                }
            });
        });
    }

    // Event Pencarian, Filter Kategori, Sorting Tahun, & Per Page
    let debounceTimer = null;
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                state.q = this.value.trim();
                state.page = 1;
                loadBooks();
            }, 250);
        });
    }

    if (filterKategori) {
        filterKategori.addEventListener('change', function () {
            state.kategori = this.value;
            state.page = 1;
            loadBooks();
        });
    }

    if (sortBy) {
        sortBy.addEventListener('change', function () {
            state.sort = this.value;
            state.page = 1;
            loadBooks();
        });
    }

    if (perPageSelect) {
        perPageSelect.addEventListener('change', function () {
            state.limit = Number(this.value);
            state.page = 1;
            loadBooks();
        });
    }

    // Modal Form Tambah / Edit Buku & Validasi Input
    const modalFormEl = document.getElementById('modalFormBuku');
    const modalForm = modalFormEl ? new bootstrap.Modal(modalFormEl) : null;
    const formBuku = document.getElementById('formBuku');
    const sampulInput = document.getElementById('sampulInput');
    const coverPreviewImg = document.getElementById('coverPreviewImg');
    const coverPlaceholder = document.getElementById('coverPlaceholder');

    function resetValidationUI() {
        if (!formBuku) return;
        formBuku.classList.remove('was-validated');
        formBuku.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    }

    function openBookModal(book = null) {
        if (!formBuku || !modalForm) return;
        formBuku.reset();
        resetValidationUI();

        if (book) {
            document.getElementById('modalFormTitle').textContent = `Edit Data Buku (${book.kode_buku})`;
            document.getElementById('bookId').value = book.id;
            document.getElementById('kodeBuku').value = book.kode_buku;
            document.getElementById('judulBuku').value = book.judul;
            document.getElementById('penulisBuku').value = book.penulis;
            document.getElementById('kategoriBuku').value = book.kategori;
            document.getElementById('tahunTerbit').value = book.tahun_terbit;
            document.getElementById('penerbitBuku').value = book.penerbit;

            if (book.sampul) {
                coverPreviewImg.src = `${window.BASE_URL}/uploads/covers/${book.sampul}`;
                coverPreviewImg.classList.remove('d-none');
                coverPlaceholder.classList.add('d-none');
            } else {
                coverPreviewImg.classList.add('d-none');
                coverPlaceholder.classList.remove('d-none');
            }
        } else {
            document.getElementById('modalFormTitle').textContent = 'Tambah Data Buku Baru';
            document.getElementById('bookId').value = '';
            document.getElementById('tahunTerbit').value = new Date().getFullYear();
            coverPreviewImg.classList.add('d-none');
            coverPlaceholder.classList.remove('d-none');
        }

        toggleSidebar(false);
        modalForm.show();
    }

    document.getElementById('btnOpenTambahModal')?.addEventListener('click', () => openBookModal(null));
    document.getElementById('sidebarBtnTambahBuku')?.addEventListener('click', () => openBookModal(null));

    // Preview langsung foto sampul saat dipilih
    if (sampulInput) {
        sampulInput.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            if (file.size > 2 * 1024 * 1024) {
                this.classList.add('is-invalid');
                document.getElementById('err_sampul').textContent = 'Ukuran file melebihi 2MB.';
                this.value = '';
                return;
            }
            this.classList.remove('is-invalid');
            const reader = new FileReader();
            reader.onload = e => {
                coverPreviewImg.src = e.target.result;
                coverPreviewImg.classList.remove('d-none');
                coverPlaceholder.classList.add('d-none');
            };
            reader.readAsDataURL(file);
        });
    }

    // Submit Modal Form via Fetch API
    if (formBuku) {
        formBuku.addEventListener('submit', async function (e) {
            e.preventDefault();
            resetValidationUI();

            // Validasi Client-side Bootstrap 5
            if (!formBuku.checkValidity()) {
                formBuku.classList.add('was-validated');
                return;
            }

            const btnSubmit = document.getElementById('btnSimpanBuku');
            const origHtml = btnSubmit.innerHTML;
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';

            try {
                const formData = new FormData(formBuku);
                const res = await fetch(`${window.BASE_URL}/api/simpan_buku.php`, {
                    method: 'POST',
                    body: formData
                });
                const result = await res.json();

                if (res.ok && result.status === 'success') {
                    modalForm.hide();
                    Toast.fire({ icon: 'success', title: result.message });
                    loadBooks();
                } else {
                    if (result.errors) {
                        const fieldMap = {
                            kode_buku: 'kodeBuku',
                            judul: 'judulBuku',
                            penulis: 'penulisBuku',
                            kategori: 'kategoriBuku',
                            tahun_terbit: 'tahunTerbit',
                            penerbit: 'penerbitBuku',
                            sampul: 'sampulInput'
                        };
                        Object.entries(result.errors).forEach(([key, msg]) => {
                            const inputEl = document.getElementById(fieldMap[key]);
                            const errEl = document.getElementById(`err_${key}`);
                            if (inputEl) inputEl.classList.add('is-invalid');
                            if (errEl) errEl.textContent = msg;
                        });
                    }
                    Swal.fire('Validasi Gagal', result.message || 'Periksa kembali input Anda.', 'warning');
                }
            } catch (err) {
                Swal.fire('Error', 'Gagal mengirim data ke server.', 'error');
            } finally {
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = origHtml;
            }
        });
    }

    // Export berdasarkan hasil pencarian & filter aktif
    function triggerFilteredExport(type) {
        const params = new URLSearchParams({
            q: state.q,
            kategori: state.kategori,
            sort: state.sort
        });
        const file = type === 'excel' ? 'export_excel.php' : 'export_pdf.php';
        window.location.href = `${window.BASE_URL}/export/${file}?${params.toString()}`;
    }

    document.getElementById('btnExportFilteredExcel')?.addEventListener('click', () => triggerFilteredExport('excel'));
    document.getElementById('sidebarBtnExportExcel')?.addEventListener('click', () => { toggleSidebar(false); triggerFilteredExport('excel'); });
    document.getElementById('btnExportFilteredPdf')?.addEventListener('click', () => triggerFilteredExport('pdf'));
    document.getElementById('sidebarBtnExportPdf')?.addEventListener('click', () => { toggleSidebar(false); triggerFilteredExport('pdf'); });

    // Cetak Laporan Berdasarkan Kategori
    const modalCetakEl = document.getElementById('modalCetakKategori');
    const modalCetak = modalCetakEl ? new bootstrap.Modal(modalCetakEl) : null;

    function openCetakModal() {
        toggleSidebar(false);
        const sel = document.getElementById('selectCetakKategori');
        if (sel) sel.value = state.kategori || '';
        modalCetak?.show();
    }

    document.getElementById('btnOpenCetakKategoriModal')?.addEventListener('click', openCetakModal);
    document.getElementById('sidebarBtnCetakKategori')?.addEventListener('click', openCetakModal);

    document.getElementById('btnPrintPdfKategori')?.addEventListener('click', function () {
        const kat = document.getElementById('selectCetakKategori').value;
        const params = new URLSearchParams({ kategori: kat, mode: 'inline' });
        window.open(`${window.BASE_URL}/export/export_pdf.php?${params.toString()}`, '_blank');
    });

    document.getElementById('btnDownloadPdfKategori')?.addEventListener('click', function () {
        const kat = document.getElementById('selectCetakKategori').value;
        const params = new URLSearchParams({ kategori: kat, mode: 'download' });
        window.location.href = `${window.BASE_URL}/export/export_pdf.php?${params.toString()}`;
    });

    // Konfirmasi Logout dengan SweetAlert2
    document.getElementById('btnLogout')?.addEventListener('click', function (e) {
        e.preventDefault();
        const href = this.getAttribute('href');
        Swal.fire({
            title: 'Keluar dari Sistem?',
            text: 'Sesi admin Anda akan diakhiri.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Logout',
            cancelButtonText: 'Batal'
        }).then(res => {
            if (res.isConfirmed) window.location.href = href;
        });
    });

    // Muat data awal
    if (tableBody) {
        loadBooks();
    }
});
