@php
    $dispute = $order['dispute'] ?? ($latestDispute ?? null);
    $canDispute = (bool) ($order['can_submit_dispute'] ?? ($canSubmitDispute ?? false));
    $reasonMap = $disputeReasons ?? ($reasons ?? \App\Models\Dispute::REASON_LABELS);
    $reasonDescriptions = [
        'damaged_item' => 'Sobek, pecah, noda permanen, atau cacat fungsi',
        'not_as_described' => 'Motif, warna, material, atau ukuran berbeda jauh',
        'missing_item' => 'Kuantitas atau kelengkapan barang tidak sesuai',
        'damaged_packaging' => 'Paket basah, penyok parah, atau terbuka saat tiba',
        'other' => 'Kendala lain di luar kategori di atas',
    ];
    $storeDisputeUrl = $order['urls']['store_dispute'] ?? route('buyer.orders.dispute.store', $order['id']);
    $redirectTarget = $redirectTo ?? 'detail';
    $hasDisputeErrors = $errors->has('reason') || $errors->has('description') || $errors->has('evidences') || $errors->has('evidences.*') || $errors->has('evidence');
    $selectedReason = old('reason', 'damaged_item');
@endphp

<section id="section-dispute" dusk="section-dispute" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-tertiary-fixed/70 text-tertiary font-label-sm text-label-sm tracking-wide uppercase mb-1.5">
                <span class="material-symbols-outlined text-[14px]">gavel</span>
                Pusat Resolusi Adil • PBI #28
            </span>
            <h2 class="font-headline-md text-headline-md text-primary">Pengajuan &amp; Status Sengketa (Dispute)</h2>
        </div>

        @if ($dispute)
            @php
                $dBadgeStyle = match ($dispute['badge']) {
                    'success' => 'bg-tertiary-fixed text-tertiary',
                    'info' => 'bg-primary-fixed text-on-primary-fixed',
                    'danger' => 'bg-error-container text-on-error-container',
                    default => 'bg-secondary-fixed text-on-secondary-fixed-variant',
                };
            @endphp
            <span dusk="dispute-status-badge" class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full {{ $dBadgeStyle }} font-label-md text-label-md font-bold">
                <span class="w-2 h-2 rounded-full bg-current"></span>
                {{ $dispute['status_label'] }}
            </span>
        @endif
    </div>

    {{-- STATE 1: SUDAH ADA DISPUTE TERKIRIM -> TAMPILKAN KARTU STATUS LENGKAP (SEMBUNYIKAN FORM) --}}
    @if ($dispute)
        <div dusk="dispute-status-card" class="space-y-5">
            {{-- Ticket & Outcome Legend --}}
            <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/30 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-label-lg text-label-lg text-primary font-bold">
                        Tiket Sengketa: <span dusk="dispute-ticket-code">#{{ $dispute['ticket_code'] }}</span>
                    </span>
                    @if (!empty($dispute['created_at']))
                        <span class="font-body-sm text-body-sm text-on-surface-variant">
                            Diajukan {{ $dispute['created_at']->translatedFormat('d M Y, H:i') }} WIB
                        </span>
                    @endif
                </div>

                <div>
                    <p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider mb-2">Tahapan &amp; Kemungkinan Keputusan</p>
                    <div class="flex flex-wrap gap-2">
                        @php
                            $outcomes = [
                                'pending_review' => ['Menunggu Tinjauan Admin', 'bg-secondary-fixed text-on-secondary-fixed-variant'],
                                'full_refund' => ['Full Refund', 'bg-tertiary-fixed text-tertiary'],
                                'partial_refund' => ['Partial Refund', 'bg-primary-fixed text-on-primary-fixed'],
                                'rejected' => ['Ditolak', 'bg-error-container text-on-error-container'],
                            ];
                            $activeOutcome = in_array($dispute['status'], ['open', 'pending_review'], true) ? 'pending_review' : $dispute['status'];
                        @endphp
                        @foreach ($outcomes as $oKey => [$oLabel, $oStyle])
                            <span class="px-3 py-1 rounded-full font-label-sm text-label-sm {{ $activeOutcome === $oKey ? ($oStyle . ' font-bold ring-2 ring-primary/25') : 'bg-surface-container text-on-surface-variant opacity-60' }}">
                                {{ $oLabel }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Claim Details --}}
            <div class="p-5 rounded-xl bg-surface-container-lowest border border-outline-variant/40 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-surface-container-high">
                    <span class="font-body-sm text-body-sm text-on-surface-variant">Kategori Masalah</span>
                    <span dusk="dispute-reason-label" class="font-label-lg text-label-lg text-on-surface font-bold">{{ $dispute['reason_label'] }}</span>
                </div>
                <div>
                    <span class="block font-body-sm text-body-sm text-on-surface-variant mb-1">Kronologi &amp; Detail Masalah</span>
                    <p dusk="dispute-description-text" class="font-body-md text-body-md text-on-surface leading-relaxed">
                        {{ $dispute['description'] }}
                    </p>
                </div>
            </div>

            {{-- Supporting Evidence Previews --}}
            @if (!empty($dispute['evidences']))
                <div class="space-y-2.5" dusk="dispute-evidences-list">
                    <p class="font-label-sm text-label-sm text-on-surface-variant uppercase tracking-wider">
                        Bukti Pendukung Terkirim ({{ count($dispute['evidences']) }} File)
                    </p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($dispute['evidences'] as $ev)
                            <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-surface-container-low border border-outline-variant/40">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($ev['is_image'] && !empty($ev['preview_url']))
                                        <a href="{{ $ev['preview_url'] }}" target="_blank" rel="noopener" class="w-12 h-12 rounded-lg overflow-hidden shrink-0 bg-surface-container border border-outline-variant/30 block">
                                            <img src="{{ $ev['preview_url'] }}" alt="{{ $ev['original_name'] }}" class="w-full h-full object-cover">
                                        </a>
                                    @else
                                        <div class="w-12 h-12 rounded-lg bg-error-container/50 text-on-error-container flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-[22px]">picture_as_pdf</span>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-label-md text-label-md text-on-surface font-semibold truncate">{{ $ev['original_name'] }}</p>
                                        <p class="font-body-sm text-body-sm text-on-surface-variant">
                                            {{ !empty($ev['size']) ? (number_format($ev['size'] / 1024, 0) . ' KB • ') : '' }}{{ $ev['is_image'] ? 'Foto Bukti' : 'Dokumen PDF' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    @if (!empty($ev['preview_url']))
                                        <a href="{{ $ev['preview_url'] }}" target="_blank" rel="noopener" class="w-8 h-8 rounded-lg hover:bg-surface-container flex items-center justify-center text-primary" title="Pratinjau bukti">
                                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                                        </a>
                                    @endif
                                    @if (!empty($ev['download_url']))
                                        <a href="{{ $ev['download_url'] }}" class="w-8 h-8 rounded-lg hover:bg-surface-container flex items-center justify-center text-primary" title="Unduh bukti">
                                            <span class="material-symbols-outlined text-[18px]">download</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Admin Decision Notes Panel (PBI #42 ready) --}}
            <div dusk="dispute-admin-notes" class="p-5 rounded-xl bg-surface-container border border-outline-variant/40 space-y-3">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-tertiary-fixed/70 text-tertiary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">verified_user</span>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-headline-sm text-headline-sm text-primary font-bold">Catatan Keputusan Admin</h3>
                        <p class="font-body-md text-body-md text-on-surface-variant mt-1 leading-relaxed">
                            {{ !empty($dispute['resolution_note'])
                                ? $dispute['resolution_note']
                                : 'Tim kurasi & mediasi UEMKAEM sedang memeriksa bukti Anda dan berkoordinasi dengan pengrajin. Estimasi keputusan 1–3 hari kerja.' }}
                        </p>
                    </div>
                </div>

                <div class="pt-3 border-t border-outline-variant/40 flex flex-wrap items-center justify-between gap-2 font-body-sm text-body-sm">
                    <span class="text-on-surface-variant">Nominal Pengembalian (Refund)</span>
                    <strong class="text-primary font-label-lg">
                        @if ($dispute['refund_amount'] !== null)
                            Rp {{ number_format($dispute['refund_amount'], 0, ',', '.') }}
                        @elseif ($dispute['status'] === 'rejected')
                            Rp 0 (Ditolak)
                        @else
                            Menunggu Keputusan
                        @endif
                    </strong>
                </div>
            </div>
        </div>

    {{-- STATE 2: MEMENUHI SYARAT & BELUM ADA DISPUTE AKTIF -> FORM PENGAJUAN DISPUTE --}}
    @elseif ($canDispute)
        <form
            method="POST"
            action="{{ $storeDisputeUrl }}"
            enctype="multipart/form-data"
            dusk="dispute-form"
            class="space-y-5"
            id="buyer-dispute-form"
        >
            @csrf
            <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">

            {{-- Step 1: Reason Category Radio Cards --}}
            <div>
                <p class="font-label-lg text-label-lg text-on-surface mb-1">1. Pilih Alasan / Kategori Masalah</p>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-3">Pilih kategori yang paling sesuai dengan kendala yang Anda alami.</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" role="radiogroup" aria-label="Pilih alasan dispute">
                    @foreach ($reasonMap as $reasonKey => $reasonLabel)
                        @php $isChecked = $selectedReason === $reasonKey; @endphp
                        <label class="dispute-reason-card {{ $reasonKey === 'other' ? 'sm:col-span-2' : '' }} relative flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all {{ $isChecked ? 'border-secondary bg-secondary-fixed/20 ring-1 ring-secondary' : 'border-outline-variant/60 bg-surface-container-lowest hover:border-primary' }}">
                            <input
                                type="radio"
                                name="reason"
                                value="{{ $reasonKey }}"
                                @checked($isChecked)
                                class="mt-1 accent-[#a53c19] dispute-reason-radio"
                            >
                            <div>
                                <span class="block font-label-lg text-label-lg text-on-surface font-bold">{{ $reasonLabel }}</span>
                                <span class="block font-body-sm text-body-sm text-on-surface-variant mt-0.5">
                                    {{ $reasonDescriptions[$reasonKey] ?? '' }}
                                </span>
                            </div>
                        </label>
                    @endforeach
                </div>
                @error('reason')
                    <p class="mt-1.5 font-body-sm text-body-sm text-error">{{ $message }}</p>
                @enderror
            </div>

            {{-- Step 2: Chronology / Description --}}
            <div>
                <label for="dispute-description" class="block font-label-lg text-label-lg text-on-surface mb-1">
                    2. Kronologi &amp; Detail Masalah
                </label>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-2">
                    Ceritakan detail kejadian (minimal 15 karakter) agar tim mediasi dapat menilai secara objektif.
                </p>
                <textarea
                    id="dispute-description"
                    name="description"
                    rows="4"
                    required
                    minlength="15"
                    maxlength="2000"
                    dusk="dispute-description"
                    placeholder="Jelaskan kondisi paket saat diterima, bagian produk yang bermasalah, dan solusi yang diharapkan..."
                    class="w-full bg-surface-container rounded-xl px-4 py-3 font-body-md text-body-md text-on-surface placeholder:text-outline border border-transparent focus:border-primary focus:bg-surface-container-lowest focus:outline-none transition-colors"
                >{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1.5 font-body-sm text-body-sm text-error">{{ $message }}</p>
                @enderror
            </div>

            {{-- Step 3: Drag & Drop Supporting Evidence Upload --}}
            <div>
                <label for="dispute-evidences" class="block font-label-lg text-label-lg text-on-surface mb-1">
                    3. Unggah Bukti Pendukung (Foto / PDF) <span class="text-error">*</span>
                </label>
                <p class="font-body-sm text-body-sm text-on-surface-variant mb-2">
                    Sertakan foto kerusakan produk/kemasan atau dokumen invoice untuk mempercepat verifikasi (maks. 5 file, 5MB/file).
                </p>

                <div
                    id="dispute-dropzone"
                    class="p-6 rounded-xl border-2 border-dashed border-outline-variant bg-surface-container-low hover:border-primary transition-colors text-center cursor-pointer"
                >
                    <span class="material-symbols-outlined text-[32px] text-primary-container mb-1">cloud_upload</span>
                    <p class="font-label-lg text-label-lg text-on-surface font-semibold">
                        Tarik &amp; letakkan file di sini atau klik untuk memilih
                    </p>
                    <p class="font-body-sm text-body-sm text-on-surface-variant mt-1">
                        Format: JPG, JPEG, PNG, WEBP, PDF • Maks. 5MB per file
                    </p>
                </div>
                <input
                    id="dispute-evidences"
                    type="file"
                    name="evidences[]"
                    multiple
                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                    dusk="dispute-evidences"
                    class="hidden"
                >

                <div id="dispute-file-chips" class="flex flex-wrap gap-2 mt-3"></div>
                <p id="dispute-client-error" class="mt-1.5 font-body-sm text-body-sm text-error hidden"></p>

                @if ($errors->has('evidences') || $errors->has('evidences.*') || $errors->has('evidence'))
                    <p class="mt-1.5 font-body-sm text-body-sm text-error">
                        {{ $errors->first('evidences') ?: ($errors->first('evidences.*') ?: $errors->first('evidence')) }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-surface-container-high">
                <button
                    type="submit"
                    dusk="dispute-submit"
                    class="px-6 py-3 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold inline-flex items-center gap-2 shadow-sm transition-colors"
                >
                    <span class="material-symbols-outlined text-[18px]">gavel</span>
                    <span>Ajukan Dispute</span>
                </button>
            </div>
        </form>
    @else
        {{-- STATE 3: PESANAN BELUM MEMENUHI SYARAT DISPUTE --}}
        <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/30 font-body-md text-body-md text-on-surface-variant">
            Pengajuan dispute hanya tersedia untuk pesanan yang sudah tiba (<em>delivered</em>) atau selesai (<em>completed</em>).
        </div>
    @endif
</section>

<script>
    (function () {
        if (window.__uemDisputeInitialized) return;
        window.__uemDisputeInitialized = true;

        // Highlight kartu kategori alasan saat dipilih
        const radios = document.querySelectorAll('.dispute-reason-radio');
        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                document.querySelectorAll('.dispute-reason-card').forEach(function (card) {
                    const checked = card.querySelector('.dispute-reason-radio')?.checked;
                    card.classList.toggle('border-secondary', Boolean(checked));
                    card.classList.toggle('bg-secondary-fixed/20', Boolean(checked));
                    card.classList.toggle('ring-1', Boolean(checked));
                    card.classList.toggle('ring-secondary', Boolean(checked));
                    card.classList.toggle('border-outline-variant/60', !checked);
                    card.classList.toggle('bg-surface-container-lowest', !checked);
                });
            });
        });

        const dropzone = document.getElementById('dispute-dropzone');
        const fileInput = document.getElementById('dispute-evidences');
        const chipsWrap = document.getElementById('dispute-file-chips');
        const errEl = document.getElementById('dispute-client-error');
        const form = document.getElementById('buyer-dispute-form');

        if (!dropzone || !fileInput || !chipsWrap) return;

        const allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        const maxSizeBytes = 5 * 1024 * 1024;
        let selectedFiles = [];

        function showError(msg) {
            if (!errEl) return;
            if (!msg) {
                errEl.classList.add('hidden');
                errEl.textContent = '';
            } else {
                errEl.classList.remove('hidden');
                errEl.textContent = msg;
            }
        }

        function syncInputFiles() {
            const dt = new DataTransfer();
            selectedFiles.forEach(f => dt.items.add(f));
            fileInput.files = dt.files;
        }

        function renderChips() {
            chipsWrap.innerHTML = '';
            selectedFiles.forEach(function (file, idx) {
                const sizeText = file.size >= 1024 * 1024
                    ? (file.size / (1024 * 1024)).toFixed(1) + ' MB'
                    : Math.max(1, Math.round(file.size / 1024)) + ' KB';
                const chip = document.createElement('span');
                chip.className = 'inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-surface-container text-on-surface font-label-sm text-label-sm border border-outline-variant/50';
                chip.innerHTML =
                    '<span class="material-symbols-outlined text-[15px] text-primary-container">' +
                    (file.name.toLowerCase().endsWith('.pdf') ? 'picture_as_pdf' : 'image') +
                    '</span>' +
                    '<span>' + file.name.replace(/</g, '&lt;') + ' — ' + sizeText + '</span>' +
                    '<button type="button" aria-label="Hapus file" class="text-on-surface-variant hover:text-error ml-1 font-bold">&times;</button>';
                chip.querySelector('button').addEventListener('click', function () {
                    selectedFiles.splice(idx, 1);
                    syncInputFiles();
                    renderChips();
                });
                chipsWrap.appendChild(chip);
            });
        }

        function addFiles(fileList) {
            showError('');
            for (const file of Array.from(fileList)) {
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (!allowedExt.includes(ext)) {
                    showError('Format file "' + file.name + '" tidak didukung. Gunakan JPG, PNG, WEBP, atau PDF.');
                    continue;
                }
                if (file.size > maxSizeBytes) {
                    showError('Ukuran file "' + file.name + '" melebihi batas 5MB.');
                    continue;
                }
                if (selectedFiles.length >= 5) {
                    showError('Maksimal 5 file bukti pendukung per pengajuan.');
                    break;
                }
                selectedFiles.push(file);
            }
            syncInputFiles();
            renderChips();
        }

        dropzone.addEventListener('click', function (e) {
            if (e.target !== fileInput) {
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', function () {
            if (fileInput.files && fileInput.files.length > 0) {
                addFiles(fileInput.files);
            }
        });

        ['dragenter', 'dragover'].forEach(function (evName) {
            dropzone.addEventListener(evName, function (e) {
                e.preventDefault();
                dropzone.classList.add('border-primary', 'bg-surface-container');
            });
        });

        ['dragleave', 'drop'].forEach(function (evName) {
            dropzone.addEventListener(evName, function (e) {
                e.preventDefault();
                dropzone.classList.remove('border-primary', 'bg-surface-container');
            });
        });

        dropzone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files) {
                addFiles(e.dataTransfer.files);
            }
        });

        if (form) {
            form.addEventListener('submit', function (e) {
                if (!fileInput.files || fileInput.files.length === 0) {
                    e.preventDefault();
                    showError('Minimal 1 file bukti pendukung (foto atau PDF) wajib diunggah sebelum mengajukan dispute.');
                }
            });
        }
    })();
</script>
