@php
    $reviewItems = collect();
    $orderReviews = collect($order['reviews'] ?? []);

    if (!empty($order['items']) && count($order['items']) > 0) {
        foreach ($order['items'] as $idx => $it) {
            $prodId = $it['product_id'] ?? null;
            $itemId = $it['order_item_id'] ?? null;
            $matched = $it['review'] ?? $orderReviews->first(function ($rev) use ($prodId, $itemId) {
                if ($itemId !== null && ($rev['order_item_id'] ?? null) !== null) {
                    return (int) $rev['order_item_id'] === (int) $itemId;
                }
                if ($prodId !== null) {
                    return (int) ($rev['product_id'] ?? 0) === (int) $prodId;
                }
                return true;
            });

            $reviewItems->push([
                'key' => 'item-' . $idx,
                'order_item_id' => $itemId,
                'product_id' => $prodId,
                'name' => $it['name'] ?? 'Produk Kriya',
                'image' => $it['image'] ?? null,
                'quantity' => $it['quantity'] ?? 1,
                'unit_price' => $it['unit_price'] ?? 0,
                'fair_trade_percent' => $it['fair_trade_percent'] ?? 90,
                'review' => $matched,
            ]);
        }
    } else {
        $reviewItems->push([
            'key' => 'order-0',
            'order_item_id' => null,
            'product_id' => null,
            'name' => 'Pesanan Kriya #' . $order['order_number'],
            'image' => null,
            'quantity' => 1,
            'unit_price' => $order['amounts']['total_amount'] ?? ($order['total_amount'] ?? 0),
            'fair_trade_percent' => 90,
            'review' => $orderReviews->first(),
        ]);
    }

    $redirectTarget = $redirectTo ?? 'detail';
    $storeReviewUrl = $order['urls']['store_review'] ?? route('buyer.orders.reviews.store', $order['id']);
    $isOrderCompleted = (bool) ($order['is_completed'] ?? false);
@endphp

<section id="section-review" dusk="section-review" class="bg-surface-container-lowest rounded-2xl p-6 shadow-[0_4px_20px_-2px_rgba(19,78,72,0.04)] border border-outline-variant/30 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-surface-container text-primary-container font-label-sm text-label-sm tracking-wide uppercase mb-1.5">
                <span class="material-symbols-outlined text-[14px]">rate_review</span>
                Ulasan Produk • PBI #28
            </span>
            <h2 class="font-headline-md text-headline-md text-primary">Beri Rating &amp; Ulasan Karya Pengrajin</h2>
        </div>
        @if ($isOrderCompleted)
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-tertiary-fixed text-tertiary font-label-sm text-label-sm font-bold">
                <span class="w-2 h-2 rounded-full bg-tertiary"></span>
                Pesanan Selesai
            </span>
        @endif
    </div>

    @if (!$isOrderCompleted && $orderReviews->isEmpty())
        <div class="p-4 rounded-xl bg-surface-container-low border border-outline-variant/30 font-body-md text-body-md text-on-surface-variant">
            Rating &amp; ulasan produk akan terbuka otomatis setelah Anda mengonfirmasi pesanan selesai diterima.
        </div>
    @else
        <div class="space-y-5">
            @foreach ($reviewItems as $rIdx => $rItem)
                @php
                    $rev = $rItem['review'];
                    $formKey = $rItem['key'];
                    $oldRating = (int) old('rating', 5);
                    $isThisFormOld = old('review_form_key') === $formKey;
                    $initialRating = $isThisFormOld ? max(1, min(5, $oldRating)) : 5;
                @endphp

                <div class="rounded-2xl border border-outline-variant/40 p-5 bg-surface/50" dusk="review-item-{{ $rIdx }}">
                    {{-- Product Mini Header --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-surface-container-high">
                        <div class="flex items-center gap-3.5 min-w-0">
                            @if (!empty($rItem['image']))
                                <img src="{{ $rItem['image'] }}" alt="{{ $rItem['name'] }}" class="w-14 h-14 rounded-xl object-cover shrink-0 bg-surface-container border border-outline-variant/25">
                            @else
                                <div class="w-14 h-14 rounded-xl bg-surface-container flex items-center justify-center text-primary-container shrink-0">
                                    <span class="material-symbols-outlined text-[24px]">local_mall</span>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <h3 class="font-headline-sm text-headline-sm text-on-surface font-bold truncate">{{ $rItem['name'] }}</h3>
                                <p class="font-body-sm text-body-sm text-on-surface-variant">
                                    {{ $rItem['quantity'] }} pcs • Rp {{ number_format($rItem['unit_price'], 0, ',', '.') }}
                                </p>
                            </div>
                        </div>

                        @if ($rev)
                            <span dusk="review-submitted-badge-{{ $rIdx }}" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-tertiary-fixed text-tertiary font-label-md text-label-md font-bold">
                                <span class="material-symbols-outlined text-[15px]">check_circle</span>
                                Ulasan Terkirim
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-fixed text-on-secondary-fixed-variant font-label-md text-label-md font-semibold">
                                <span class="material-symbols-outlined text-[15px]">edit_note</span>
                                Belum Diulas
                            </span>
                        @endif
                    </div>

                    @if ($rev)
                        {{-- READ-ONLY SUBMITTED REVIEW CARD --}}
                        <div dusk="review-readonly-card" class="mt-4 rounded-xl bg-surface-container-low p-5 border border-outline-variant/30 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <div class="flex items-center gap-0.5 text-secondary" aria-label="Rating {{ $rev['rating'] }} dari 5 bintang">
                                        @for ($s = 1; $s <= 5; $s++)
                                            <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' {{ $s <= $rev['rating'] ? 1 : 0 }};">
                                                star
                                            </span>
                                        @endfor
                                    </div>
                                    <span dusk="review-readonly-rating" class="font-label-lg text-label-lg text-on-surface font-bold">
                                        {{ number_format($rev['rating'], 1) }} / 5
                                    </span>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container-lowest text-primary font-label-sm text-label-sm border border-primary/20">
                                        <span class="material-symbols-outlined text-[13px]">verified</span>
                                        Pembeli Terverifikasi
                                    </span>
                                </div>

                                @if (!empty($rev['created_at']))
                                    <span class="font-body-sm text-body-sm text-on-surface-variant">
                                        Diulas pada {{ $rev['created_at']->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-col sm:flex-row items-start justify-between gap-4">
                                <p dusk="review-readonly-comment" class="font-body-md text-body-md text-on-surface leading-relaxed flex-1">
                                    "{{ $rev['comment'] }}"
                                </p>
                                @if (!empty($rev['photo_url']))
                                    <a href="{{ $rev['photo_url'] }}" target="_blank" rel="noopener" class="shrink-0 block w-24 h-20 rounded-xl overflow-hidden border border-outline-variant/40 bg-surface-container hover:opacity-90 transition-opacity" title="Lihat foto ulasan">
                                        <img src="{{ $rev['photo_url'] }}" alt="Foto ulasan pembeli" class="w-full h-full object-cover">
                                    </a>
                                @endif
                            </div>

                            <p class="pt-3 border-t border-outline-variant/30 font-body-sm text-body-sm text-on-surface-variant flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[15px] text-primary-container">volunteer_activism</span>
                                Ulasan telah dipublikasikan dan membantu reputasi pengrajin lokal.
                            </p>
                        </div>
                    @elseif ($isOrderCompleted)
                        {{-- INTERACTIVE RATE & REVIEW FORM --}}
                        <form
                            method="POST"
                            action="{{ $storeReviewUrl }}"
                            enctype="multipart/form-data"
                            dusk="review-form"
                            class="mt-4 space-y-4"
                        >
                            @csrf
                            <input type="hidden" name="redirect_to" value="{{ $redirectTarget }}">
                            <input type="hidden" name="review_form_key" value="{{ $formKey }}">
                            @if ($rItem['product_id'] !== null)
                                <input type="hidden" name="product_id" value="{{ $rItem['product_id'] }}">
                            @endif
                            @if ($rItem['order_item_id'] !== null)
                                <input type="hidden" name="order_item_id" value="{{ $rItem['order_item_id'] }}">
                            @endif

                            {{-- 1-5 Star Interactive Picker --}}
                            <div class="review-star-group" data-initial-rating="{{ $initialRating }}">
                                <label class="block font-label-lg text-label-lg text-on-surface mb-2">
                                    Kualitas Karya &amp; Pengalaman Anda
                                </label>
                                <input type="hidden" name="rating" value="{{ $initialRating }}" class="review-rating-input" dusk="review-rating-input">
                                <div class="flex flex-wrap items-center gap-3">
                                    <div class="inline-flex items-center gap-1" role="radiogroup" aria-label="Pilih rating 1 sampai 5 bintang">
                                        @for ($star = 1; $star <= 5; $star++)
                                            <button
                                                type="button"
                                                data-star="{{ $star }}"
                                                dusk="review-star-{{ $star }}"
                                                aria-label="{{ $star }} bintang"
                                                class="review-star-btn p-1 rounded-lg text-secondary hover:scale-110 transition-transform focus:outline-none"
                                            >
                                                <span class="material-symbols-outlined text-[30px]" style="font-variation-settings: 'FILL' {{ $star <= $initialRating ? 1 : 0 }};">
                                                    star
                                                </span>
                                            </button>
                                        @endfor
                                    </div>
                                    <span class="review-rating-label px-3 py-1 rounded-full bg-surface-container text-primary font-label-md text-label-md font-semibold">
                                        Sangat Memuaskan (5/5)
                                    </span>
                                </div>
                                @if ($isThisFormOld && $errors->has('rating'))
                                    <p class="mt-1.5 font-body-sm text-body-sm text-error">{{ $errors->first('rating') }}</p>
                                @endif
                            </div>

                            {{-- Comment Textarea --}}
                            <div>
                                <label for="review-comment-{{ $formKey }}" class="block font-label-lg text-label-lg text-on-surface mb-2">
                                    Tulis Ulasan Anda
                                </label>
                                <textarea
                                    id="review-comment-{{ $formKey }}"
                                    name="comment"
                                    rows="4"
                                    required
                                    minlength="10"
                                    maxlength="1000"
                                    dusk="review-comment"
                                    placeholder="Ceritakan kualitas bahan, kerapian tenun/ukiran, dan pengalaman menerima karya pengrajin (minimal 10 karakter)..."
                                    class="w-full bg-surface-container rounded-xl px-4 py-3 font-body-md text-body-md text-on-surface placeholder:text-outline border border-transparent focus:border-primary focus:bg-surface-container-lowest focus:outline-none transition-colors"
                                >{{ $isThisFormOld ? old('comment') : '' }}</textarea>
                                @if ($isThisFormOld && $errors->has('comment'))
                                    <p class="mt-1.5 font-body-sm text-body-sm text-error">{{ $errors->first('comment') }}</p>
                                @endif
                            </div>

                            {{-- Optional Photo Upload --}}
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <label for="review-photo-{{ $formKey }}" class="font-label-lg text-label-lg text-on-surface">
                                        Unggah Foto Ulasan <span class="text-on-surface-variant font-normal">(Opsional)</span>
                                    </label>
                                    <span class="font-body-sm text-body-sm text-on-surface-variant">JPG, PNG, WEBP • Maks. 2MB</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 p-3.5 rounded-xl border border-dashed border-outline-variant bg-surface-container-lowest">
                                    <label
                                        for="review-photo-{{ $formKey }}"
                                        class="px-4 py-2 rounded-xl bg-surface-container hover:bg-surface-container-high text-primary font-label-md text-label-md font-semibold cursor-pointer inline-flex items-center gap-2 transition-colors"
                                    >
                                        <span class="material-symbols-outlined text-[18px]">add_a_photo</span>
                                        <span>Pilih Foto</span>
                                    </label>
                                    <input
                                        id="review-photo-{{ $formKey }}"
                                        type="file"
                                        name="photo"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        class="hidden review-photo-input"
                                        data-preview-target="review-photo-preview-{{ $formKey }}"
                                    >
                                    <span id="review-photo-preview-{{ $formKey }}" class="font-body-sm text-body-sm text-on-surface-variant">
                                        Belum ada foto dipilih
                                    </span>
                                </div>
                                @if ($isThisFormOld && $errors->has('photo'))
                                    <p class="mt-1.5 font-body-sm text-body-sm text-error">{{ $errors->first('photo') }}</p>
                                @endif
                            </div>

                            <div class="flex justify-end pt-2">
                                <button
                                    type="submit"
                                    dusk="review-submit"
                                    class="px-6 py-3 rounded-xl bg-primary-container hover:bg-primary text-on-primary font-label-lg text-label-lg font-bold inline-flex items-center gap-2 shadow-sm transition-colors"
                                >
                                    <span class="material-symbols-outlined text-[18px]">send</span>
                                    <span>Kirim Ulasan</span>
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</section>

<script>
    (function () {
        if (window.__uemReviewInitialized) return;
        window.__uemReviewInitialized = true;

        const ratingLabels = {
            1: 'Kurang Memuaskan (1/5)',
            2: 'Cukup Baik (2/5)',
            3: 'Baik (3/5)',
            4: 'Memuaskan (4/5)',
            5: 'Sangat Memuaskan (5/5)'
        };

        document.querySelectorAll('.review-star-group').forEach(function (group) {
            const input = group.querySelector('.review-rating-input');
            const label = group.querySelector('.review-rating-label');
            const buttons = group.querySelectorAll('.review-star-btn');

            function renderStars(val) {
                buttons.forEach(function (btn) {
                    const s = parseInt(btn.dataset.star, 10);
                    const icon = btn.querySelector('.material-symbols-outlined');
                    if (icon) {
                        icon.style.fontVariationSettings = "'FILL' " + (s <= val ? 1 : 0);
                    }
                });
                if (label) {
                    label.textContent = ratingLabels[val] || (val + '/5');
                }
            }

            const initial = parseInt(group.dataset.initialRating || '5', 10);
            renderStars(initial);

            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const val = parseInt(btn.dataset.star, 10);
                    if (input) input.value = String(val);
                    renderStars(val);
                });
                btn.addEventListener('mouseenter', function () {
                    renderStars(parseInt(btn.dataset.star, 10));
                });
            });

            group.addEventListener('mouseleave', function () {
                const current = parseInt(input?.value || '5', 10);
                renderStars(current);
            });
        });

        document.querySelectorAll('.review-photo-input').forEach(function (fileInput) {
            fileInput.addEventListener('change', function () {
                const target = document.getElementById(fileInput.dataset.previewTarget);
                if (!target) return;
                const file = fileInput.files && fileInput.files[0];
                if (!file) {
                    target.textContent = 'Belum ada foto dipilih';
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    target.innerHTML = '<span class="text-error font-semibold">Ukuran file melebihi 2MB. Silakan pilih file lebih kecil.</span>';
                    fileInput.value = '';
                    return;
                }
                const kb = Math.max(1, Math.round(file.size / 1024));
                target.innerHTML = '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-on-surface font-label-sm">' +
                    file.name.replace(/</g, '&lt;') + ' (' + kb + ' KB)</span>';
            });
        });
    })();
</script>
