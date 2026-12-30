<form action="{{ isset($product) ? route('products.update', $product->id) : route('products.store') }}" method="POST"
    enctype="multipart/form-data">
    @csrf
    @if (isset($product))
        @method('PUT')
    @endif

    <div class="space-y-6">
        <!-- Product Name -->
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700">Product Name *</label>
            <input type="text" name="name" id="name" value="{{ old('name', $product->name ?? '') }}"
                required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm">
        </div>

        <!-- Category -->
        <div>
            <label for="category_id" class="block text-sm font-medium text-gray-700">Category *</label>
            <select name="category_id" id="category_id" required
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm">
                <option value="">Select Category</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}"
                        {{ old('category_id', $product->category_id ?? '') == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="unit_id" class="block text-sm font-medium text-gray-700">Unit</label>
            <select name="unit_id" id="unit_id"
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm">
                <option value="">Select Unit</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}"
                        {{ old('unit_id', $product->unit_id ?? '') == $unit->id ? 'selected' : '' }}>
                        {{ $unit->name }} ({{ $unit->abbreviation }})
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-sm text-gray-500">Select the unit of measurement for this product</p>
        </div>

        <!-- Description -->
        <div>
            <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
            <textarea name="description" id="description" rows="3"
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm">{{ old('description', $product->description ?? '') }}</textarea>
        </div>

        <!-- Rank/Box Placement -->
        <div>
            <label for="rank" class="block text-sm font-medium text-gray-700">Box Placement / Rank</label>
            <input type="text" name="rank" id="rank" value="{{ old('rank', $product->rank ?? '') }}"
                placeholder="e.g., A1, B2, Shelf3-Box5"
                class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm">
            <p class="mt-1 text-sm text-gray-500">Enter the box/shelf location where this product is stored in the shop
            </p>
        </div>

        <!-- Cost Price -->
        <div class="bg-gray-50 p-4 rounded-lg">
            <label for="cost_price" class="block text-sm font-medium text-gray-700 mb-2">Cost Price *</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <span class="text-gray-500 sm:text-sm">Rs</span>
                </div>
                <input type="number" step="0.01" min="0" name="cost_price" id="cost_price"
                    value="{{ old('cost_price', $product->cost_price ?? 0) }}" required
                    class="mt-1 pl-12 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm focus:ring-blue-500 focus:border-blue-500">
            </div>
        </div>

        <!-- Retail Price -->
        <div class="bg-gray-50 p-4 rounded-lg">
            <label for="sale_price" class="block text-sm font-medium text-gray-700 mb-2">Retail Price *</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <span class="text-gray-500 sm:text-sm">Rs</span>
                </div>
                <input type="number" step="0.01" min="0" name="sale_price" id="sale_price"
                    value="{{ old('sale_price', $product->sale_price ?? 0) }}" required
                    class="mt-1 pl-12 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm focus:ring-green-500 focus:border-green-500">
            </div>
            <div class="text-xs text-gray-500 mt-1">The price customers pay on the website.</div>
        </div>

        <!-- Stock & Reorder -->
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div>
                <label for="stock_quantity" class="block text-sm font-medium text-gray-700">Initial Stock *</label>
                <input type="number" min="0" step="0.01" name="stock_quantity" id="stock_quantity"
                    value="{{ old('stock_quantity', (int)($product->branch_stock ?? $product->stock_quantity ?? 0)) }}" required
                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm">
            </div>

            <div>
                <label for="reorder_level" class="block text-sm font-medium text-gray-700">Reorder Level *</label>
                <input type="number" min="0" name="reorder_level" id="reorder_level"
                    value="{{ old('reorder_level', $product->reorder_level ?? 0) }}" required
                    class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm py-2 px-3 sm:text-sm">
            </div>
        </div>

        <!-- Photos & Videos -->
        @php
            $existingGallery = isset($product) && is_array($product->gallery) ? array_values(array_filter($product->gallery)) : [];
            $existingVideos  = isset($product) && is_array($product->videos)  ? array_values(array_filter($product->videos))  : [];
        @endphp
        <div class="border border-gray-200 rounded-xl p-5 space-y-6 bg-gray-50/50">
            <div>
                <h3 class="text-base font-semibold text-gray-800"><i class="fas fa-images text-blue-600 mr-1"></i> Photos &amp; Videos</h3>
                <p class="text-xs text-gray-500 mt-1">The main photo is shown on product cards. Extra photos and videos appear in the gallery on the product page.</p>
            </div>

            {{-- Main photo --}}
            <div>
                <label for="image" class="block text-sm font-medium text-gray-700">Main Photo</label>
                <div class="mt-2 flex items-center gap-4">
                    <img id="image-preview"
                         src="{{ isset($product) && $product->image ? asset('storage/' . $product->image) : '' }}"
                         alt="" class="h-24 w-20 object-cover rounded-lg border border-gray-200 bg-white {{ isset($product) && $product->image ? '' : 'hidden' }}">
                    <input type="hidden" name="uploaded_image" id="uploaded_image" value="">
                    <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>
                <p id="image-status" class="text-xs font-medium mt-1 hidden"></p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or WebP · portrait (4:5) looks best · large photos are shrunk automatically.</p>
                @error('image') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Extra photos --}}
            <div>
                <div class="flex items-baseline justify-between">
                    <label class="block text-sm font-medium text-gray-700">More Photos</label>
                    <span class="text-xs text-gray-400" id="gallery-count"></span>
                </div>
                <p class="text-xs text-gray-500 mt-1 mb-3">Click <b>+</b> to add photos — you can add more as many times as you like. Click <b>×</b> to remove one.</p>

                <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-6 gap-3" id="gallery-grid">
                    @foreach ($existingGallery as $g)
                        <div class="media-tile existing relative rounded-lg overflow-hidden border border-gray-200 bg-white" style="aspect-ratio:4/5;">
                            <input type="checkbox" name="remove_gallery[]" value="{{ $g }}" class="hidden remove-box">
                            <img src="{{ shop_image($g) }}" class="w-full h-full object-cover transition" alt="">
                            <div class="removed-label absolute inset-0 hidden items-center justify-center bg-white/75 text-red-600 text-xs font-semibold text-center px-1">
                                Will be removed<br>on save
                            </div>
                            <button type="button" class="tile-toggle absolute top-1 right-1 w-7 h-7 rounded-full bg-white shadow text-gray-700 hover:text-red-600 flex items-center justify-center text-sm" title="Remove">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    @endforeach

                    <button type="button" id="gallery-add"
                            class="add-tile rounded-lg border-2 border-dashed border-gray-300 hover:border-blue-500 hover:bg-blue-50 text-gray-400 hover:text-blue-600 flex flex-col items-center justify-center gap-1 transition"
                            style="aspect-ratio:4/5;">
                        <i class="fas fa-plus text-xl"></i>
                        <span class="text-xs font-medium">Add photos</span>
                    </button>
                </div>
                <input type="file" id="gallery_images" multiple accept="image/jpeg,image/png,image/webp" class="hidden">
                <p class="text-xs text-gray-400 mt-2">JPG, PNG or WebP · up to 20 new photos per save · photos are shrunk and uploaded right away in small pieces (safe on slow internet).</p>
                @error('gallery_images') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                @error('gallery_images.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Videos --}}
            <div>
                <div class="flex items-baseline justify-between">
                    <label class="block text-sm font-medium text-gray-700">Videos</label>
                    <span class="text-xs text-gray-400" id="video-count"></span>
                </div>
                <p class="text-xs text-gray-500 mt-1 mb-3">Click <b>+</b> to add videos. Click <b>×</b> to remove one.</p>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-3" id="video-grid">
                    @foreach ($existingVideos as $v)
                        <div class="media-tile existing relative rounded-lg overflow-hidden border border-gray-200 bg-black" style="aspect-ratio:4/5;">
                            <input type="checkbox" name="remove_videos[]" value="{{ $v }}" class="hidden remove-box">
                            <video src="{{ shop_image($v) }}#t=0.1" class="w-full h-full object-cover" controls preload="metadata" playsinline></video>
                            <div class="removed-label absolute inset-0 hidden items-center justify-center bg-white/75 text-red-600 text-xs font-semibold text-center px-1">
                                Will be removed<br>on save
                            </div>
                            <button type="button" class="tile-toggle absolute top-1 right-1 z-10 w-7 h-7 rounded-full bg-white shadow text-gray-700 hover:text-red-600 flex items-center justify-center text-sm" title="Remove">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    @endforeach

                    <button type="button" id="video-add"
                            class="add-tile rounded-lg border-2 border-dashed border-gray-300 hover:border-blue-500 hover:bg-blue-50 text-gray-400 hover:text-blue-600 flex flex-col items-center justify-center gap-1 transition"
                            style="aspect-ratio:4/5;">
                        <i class="fas fa-plus text-xl"></i>
                        <span class="text-xs font-medium">Add videos</span>
                    </button>
                </div>
                <input type="file" id="videos" multiple accept="video/mp4,video/webm,video/quicktime" class="hidden">
                <p class="text-xs text-gray-400 mt-2">MP4 recommended (plays on every phone) · up to {{ \App\Http\Controllers\Admin\ProductMediaController::MAX_VIDEO_MB }} MB each · up to 5 per save. Videos upload right away in small pieces (works on slow internet) — wait for ✓ before saving.</p>
                <p class="text-xs text-red-600 mt-1 hidden" id="media-warning"></p>
                @error('videos') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                @error('videos.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <script>
        (function () {
            const form = document.getElementById('image').closest('form');
            const csrf = document.querySelector('meta[name=csrf-token]')?.content
                      || form.querySelector('input[name=_token]')?.value;
            const warn = document.getElementById('media-warning');
            function showWarning(msg) { warn.textContent = msg; warn.classList.toggle('hidden', !msg); }
            const sleep = ms => new Promise(r => setTimeout(r, ms));

            // ── 1. Shrink photos in the browser (phone photos 3–8 MB → ~300 KB) ──
            const MAX_SIDE = 1600, QUALITY = 0.85;
            async function compress(file) {
                if (!file || !file.type.startsWith('image/') || file.size < 300 * 1024) return file;
                try {
                    const bmp = await createImageBitmap(file);
                    const k = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height));
                    const c = document.createElement('canvas');
                    c.width = Math.round(bmp.width * k); c.height = Math.round(bmp.height * k);
                    const ctx = c.getContext('2d');
                    ctx.drawImage(bmp, 0, 0, c.width, c.height);
                    let blob = await new Promise(r => c.toBlob(r, 'image/webp', QUALITY));
                    if (!blob || blob.type !== 'image/webp') {            // browser without WebP encoder → JPEG on white
                        ctx.globalCompositeOperation = 'destination-over';
                        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
                        blob = await new Promise(r => c.toBlob(r, 'image/jpeg', QUALITY));
                    }
                    if (!blob || blob.size >= file.size) return file;
                    const ext = blob.type === 'image/webp' ? 'webp' : 'jpg';
                    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.' + ext, { type: blob.type });
                } catch (e) { return file; }
            }

            // ── 2. Background uploader: 1 MB pieces, retries, waits when offline ──
            //     Nothing big is ever sent with "Save", so slow internet can't break it.
            const CHUNK      = {{ \App\Http\Controllers\Admin\ProductMediaController::CHUNK_MB }} * 1048576;
            const chunkUrl   = @json(route('products.media.chunk'));
            const discardUrl = @json(route('products.media.discard'));
            const queue = [];
            let running = false;
            const uid = () => (window.crypto?.randomUUID ? crypto.randomUUID() : Date.now().toString(36) + Math.random().toString(36).slice(2, 12));
            const waitOnline = () => navigator.onLine ? Promise.resolve() : new Promise(r => window.addEventListener('online', r, { once: true }));

            async function sendPiece(item, id, index, total) {
                const blob = item.file.slice(index * CHUNK, (index + 1) * CHUNK);
                for (let attempt = 1; ; attempt++) {
                    if (item.state === 'removed') throw Object.assign(new Error('removed'), { fatal: true });
                    if (!navigator.onLine) { item.on.progress(null, 'Offline — will continue when internet is back…'); await waitOnline(); }
                    const fd = new FormData();
                    fd.append('kind', item.kind); fd.append('upload_id', id);
                    fd.append('index', index); fd.append('total', total);
                    fd.append('filename', item.file.name); fd.append('chunk', blob, 'part');
                    const ctrl = new AbortController();
                    const timer = setTimeout(() => ctrl.abort(), 120000);
                    try {
                        const res = await fetch(chunkUrl, { method: 'POST', body: fd, credentials: 'same-origin', signal: ctrl.signal,
                            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } });
                        const data = await res.json().catch(() => ({}));
                        if (res.status === 422) throw Object.assign(new Error(data.message || 'File not accepted'), { fatal: true });
                        if (res.status === 419 || res.status === 401) throw Object.assign(new Error('Session expired — reload the page and log in again'), { fatal: true });
                        if (res.ok && data.ok) return data;
                    } catch (e) {
                        if (e.fatal) throw e;
                    } finally { clearTimeout(timer); }
                    if (attempt >= 8) throw new Error('Upload failed');
                    item.on.progress(null, `Slow connection — retrying (${attempt})…`);
                    await sleep(Math.min(15000, 1500 * attempt));
                }
            }
            async function run() {
                if (running) return;
                running = true;
                let item;
                while ((item = queue.find(x => x.state === 'queued'))) {
                    item.state = 'uploading';
                    const id = uid(), total = Math.max(1, Math.ceil(item.file.size / CHUNK));
                    try {
                        let res;
                        for (let i = 0; i < total; i++) {
                            res = await sendPiece(item, id, i, total);
                            const pct = Math.round(((i + 1) / total) * 100);
                            item.on.progress(pct, `Uploading ${pct}%`);
                        }
                        if (item.state === 'removed') { discard(res.path); continue; }
                        item.state = 'done'; item.path = res.path;
                        item.on.done(res.path);
                    } catch (e) {
                        if (item.state === 'removed') continue;
                        item.state = 'failed';
                        item.on.failed(e.message);
                    }
                    refreshCounts();
                }
                running = false;
                refreshCounts();
            }
            function upload(file, kind, on) {
                const item = { file, kind, on, state: 'queued', path: null };
                item.retry  = () => { item.state = 'queued'; item.on.progress(0, 'Waiting…'); run(); };
                item.cancel = () => { const was = item.state; item.state = 'removed'; if (was === 'done' && item.path) discard(item.path); refreshCounts(); };
                queue.push(item); run();
                return item;
            }
            function discard(path) {
                if (!path) return;
                const fd = new FormData(); fd.append('path', path);
                fetch(discardUrl, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' } }).catch(() => {});
            }
            const busy = () => queue.some(x => x.state === 'queued' || x.state === 'uploading');
            const failedCount = () => queue.filter(x => x.state === 'failed').length;
            window.productUpload = { upload, compress };

            // ── Tile helpers (photos + videos) ───────────────────────────────────
            const removeBtn = '<button type="button" class="tile-x absolute top-1 right-1 z-10 w-7 h-7 rounded-full bg-white shadow text-gray-700 hover:text-red-600 flex items-center justify-center text-sm" title="Remove"><i class="fas fa-times"></i></button>';
            function makeTile(grid, before, previewHtml, file, kind, hiddenName) {
                const tile = document.createElement('div');
                tile.className = 'media-tile new relative rounded-lg overflow-hidden border-2 border-amber-400 ' + (kind === 'video' ? 'bg-black' : 'bg-white');
                tile.style.aspectRatio = '4/5';
                tile.innerHTML = previewHtml
                    + `<div class="absolute inset-x-0 bottom-0 bg-black/70 text-white text-[10px] font-semibold px-1.5 py-1">
                           <div class="status truncate">Waiting…</div>
                           <div class="h-1.5 bg-white/20 rounded mt-1 overflow-hidden"><div class="bar h-full bg-amber-400 transition-all" style="width:0%"></div></div>
                       </div>` + removeBtn;
                grid.insertBefore(tile, before);
                const status = tile.querySelector('.status'), bar = tile.querySelector('.bar');
                const paint = (cls, border) => { bar.className = 'bar h-full transition-all ' + cls;
                    tile.classList.remove('border-amber-400', 'border-green-400', 'border-red-400'); tile.classList.add(border); };
                const item = upload(file, kind, {
                    progress: (pct, text) => { if (pct !== null) bar.style.width = pct + '%'; status.textContent = text; paint('bg-amber-400', 'border-amber-400'); },
                    done: (path) => {
                        const h = document.createElement('input'); h.type = 'hidden'; h.name = hiddenName; h.value = path; tile.appendChild(h);
                        bar.style.width = '100%'; status.textContent = '✓ Uploaded'; paint('bg-green-500', 'border-green-400');
                        tile.querySelector('img,video')?.classList.remove('opacity-60');
                    },
                    failed: (msg) => {
                        status.innerHTML = '✕ ' + msg + ' · <u class="cursor-pointer retry">Retry</u>'; paint('bg-red-500', 'border-red-400');
                        status.querySelector('.retry').addEventListener('click', () => item.retry());
                    },
                });
                tile.querySelector('.tile-x').addEventListener('click', () => { item.cancel(); tile.remove(); refreshCounts(); });
                item.tile = tile;
                return item;
            }

            // ── 3. Main photo ────────────────────────────────────────────────────
            const mainInput  = document.getElementById('image');
            const mainPrev   = document.getElementById('image-preview');
            const mainHidden = document.getElementById('uploaded_image');
            const mainStatus = document.getElementById('image-status');
            let mainItem = null;
            mainInput.addEventListener('change', async () => {
                const picked = mainInput.files[0];
                mainInput.value = '';                       // never sent with Save
                if (!picked) return;
                if (mainItem) mainItem.cancel();
                mainHidden.value = '';
                mainStatus.className = 'text-xs font-medium mt-1 text-amber-600';
                mainStatus.textContent = 'Preparing photo…';
                const f = await compress(picked);
                mainPrev.src = URL.createObjectURL(f); mainPrev.classList.remove('hidden');
                mainItem = upload(f, 'image', {
                    progress: (pct, text) => { mainStatus.className = 'text-xs font-medium mt-1 text-amber-600'; mainStatus.textContent = text; },
                    done: (path) => { mainHidden.value = path; mainStatus.className = 'text-xs font-medium mt-1 text-emerald-600'; mainStatus.textContent = '✓ Main photo uploaded'; },
                    failed: (msg) => { mainStatus.className = 'text-xs font-medium mt-1 text-red-600';
                        mainStatus.innerHTML = '✕ ' + msg + ' · <u class="cursor-pointer retry">Retry</u>';
                        mainStatus.querySelector('.retry').addEventListener('click', () => mainItem.retry()); },
                });
            });

            // ── 4. Existing media: × toggles "remove on save" ───────────────────
            document.querySelectorAll('.media-tile.existing .tile-toggle').forEach(btn => {
                btn.addEventListener('click', () => {
                    const tile = btn.closest('.media-tile');
                    const box  = tile.querySelector('.remove-box');
                    box.checked = !box.checked;
                    tile.querySelector('.removed-label').classList.toggle('hidden', !box.checked);
                    tile.querySelector('.removed-label').classList.toggle('flex', box.checked);
                    tile.classList.toggle('border-red-400', box.checked);
                    btn.innerHTML = box.checked ? '<i class="fas fa-undo"></i>' : '<i class="fas fa-times"></i>';
                    btn.title = box.checked ? 'Keep' : 'Remove';
                    refreshCounts();
                });
            });

            // ── 5. More photos (+ adds, never replaces) ──────────────────────────
            const galGrid = document.getElementById('gallery-grid');
            const galAdd  = document.getElementById('gallery-add');
            const galItems = [];
            galAdd.addEventListener('click', () => {
                const tmp = document.createElement('input');
                tmp.type = 'file'; tmp.multiple = true; tmp.accept = 'image/jpeg,image/png,image/webp';
                tmp.addEventListener('change', async () => {
                    const skipped = [];
                    for (const original of [...tmp.files]) {
                        const active = galItems.filter(x => x.state !== 'removed');
                        if (active.length >= 20) { skipped.push('max 20 new photos per save'); break; }
                        if (active.some(x => x.src === original.name + original.size)) continue;
                        const f = await compress(original);
                        const it = makeTile(galGrid, galAdd, `<img src="${URL.createObjectURL(f)}" class="w-full h-full object-cover opacity-60" alt="">`, f, 'image', 'uploaded_gallery[]');
                        it.src = original.name + original.size;
                        galItems.push(it);
                        refreshCounts();
                    }
                    showWarning(skipped.length ? 'Not added: ' + [...new Set(skipped)].join('; ') + '.' : '');
                });
                tmp.click();
            });

            // ── 6. Videos ────────────────────────────────────────────────────────
            const MAX_VIDEO_MB = {{ \App\Http\Controllers\Admin\ProductMediaController::MAX_VIDEO_MB }};
            const vidGrid = document.getElementById('video-grid');
            const vidAdd  = document.getElementById('video-add');
            const vidItems = [];
            vidAdd.addEventListener('click', () => {
                const tmp = document.createElement('input');
                tmp.type = 'file'; tmp.multiple = true; tmp.accept = 'video/mp4,video/webm,video/quicktime';
                tmp.addEventListener('change', () => {
                    const skipped = [];
                    [...tmp.files].forEach(f => {
                        const active = vidItems.filter(x => x.state !== 'removed');
                        if (active.length >= 5) { skipped.push('max 5 new videos per save'); return; }
                        if (f.size > MAX_VIDEO_MB * 1048576) { skipped.push(`${f.name} is larger than ${MAX_VIDEO_MB} MB`); return; }
                        if (!/\.(mp4|webm|mov|m4v)$/i.test(f.name)) { skipped.push(`${f.name} is not MP4/WebM/MOV`); return; }
                        if (active.some(x => x.file.name === f.name && x.file.size === f.size)) return;
                        vidItems.push(makeTile(vidGrid, vidAdd, `<video src="${URL.createObjectURL(f)}#t=0.1" class="w-full h-full object-cover opacity-60" muted playsinline preload="metadata"></video>`, f, 'video', 'uploaded_videos[]'));
                    });
                    showWarning(skipped.length ? 'Not added: ' + [...new Set(skipped)].join('; ') + '.' : '');
                    refreshCounts();
                });
                tmp.click();
            });

            // ── 7. Save: only when every upload has finished ─────────────────────
            form.addEventListener('submit', (e) => {
                if (busy()) {
                    e.preventDefault();
                    showWarning('Please wait — photos/videos are still uploading. Save when everything shows ✓.');
                    warn.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                if (failedCount()) {
                    e.preventDefault();
                    showWarning('Some uploads failed. Tap “Retry” on them, or remove them with ×, then save.');
                    warn.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                const btn = form.querySelector('button[type=submit]');
                if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving…'; }
            });
            window.addEventListener('beforeunload', (e) => { if (busy()) { e.preventDefault(); e.returnValue = ''; } });

            function refreshCounts() {
                const kept = id => [...document.getElementById(id).querySelectorAll('.media-tile.existing .remove-box')].filter(b => !b.checked).length;
                const live = arr => arr.filter(x => x.state !== 'removed' && x.state !== 'failed').length;
                const up = queue.filter(x => x.state === 'queued' || x.state === 'uploading').length;
                document.getElementById('gallery-count').textContent = (kept('gallery-grid') + live(galItems)) + ' photo(s)';
                document.getElementById('video-count').textContent   = (kept('video-grid') + live(vidItems)) + ' video(s)';
                if (!up && warn.textContent.startsWith('Please wait')) showWarning('');
            }
            refreshCounts();
        })();
        </script>

        <!-- Variants -->
        @php
            $existingColors = isset($product) && $product->exists ? $product->variants()->get() : collect();
            $variantType    = old('variant_type', $existingColors->first()?->variant_name ?: 'Color');
            $presetColors = [
                'Black' => '#111111', 'White' => '#ffffff', 'Off White' => '#f5f1e6', 'Beige' => '#d9c7a7',
                'Skin' => '#e8c4a2', 'Peach' => '#f6b99b', 'Pink' => '#f4a6c1', 'Tea Pink' => '#e7a3a3',
                'Red' => '#d62828', 'Maroon' => '#800020', 'Orange' => '#f77f00', 'Mustard' => '#d4a017',
                'Yellow' => '#f6d743', 'Lemon' => '#e9f075', 'Green' => '#2a9d4b', 'Bottle Green' => '#0b4d2c',
                'Mint' => '#a8e6cf', 'Sea Green' => '#2e8b57', 'Sky Blue' => '#87ceeb', 'Blue' => '#1d4ed8',
                'Navy Blue' => '#1b2a49', 'Purple' => '#6b2fa0', 'Lilac' => '#c8a2c8', 'Grey' => '#8d8d8d',
                'Brown' => '#6f4e37', 'Golden' => '#c9a227', 'Silver' => '#c0c0c0', 'Multi' => '',
            ];
        @endphp
        <div class="border border-gray-200 rounded-xl p-5 space-y-4 bg-gray-50/50">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-semibold text-gray-800"><i class="fas fa-palette text-pink-600 mr-1"></i> Variants <span class="text-gray-400 font-normal text-sm">(colours, sizes, designs…)</span></h3>
                    <p class="text-xs text-gray-500 mt-1">Optional. Add each variant with its own photo. Customers must choose one before adding to cart, and the photo is shown when they pick it.</p>
                </div>
                <span class="text-xs text-gray-400 whitespace-nowrap" id="color-count"></span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label for="variant_type" class="text-sm font-medium text-gray-700">Variant name</label>
                <input type="text" name="variant_type" id="variant_type" value="{{ $variantType }}" maxlength="30" list="variant-type-options"
                       class="w-40 border border-gray-300 rounded-md py-1.5 px-3 text-sm" placeholder="Color">
                <datalist id="variant-type-options">
                    <option value="Color"><option value="Size"><option value="Design"><option value="Shade"><option value="Style"><option value="Pack">
                </datalist>
                <span class="text-xs text-gray-400">Shown to customers, e.g. “Choose Color”.</span>
            </div>

            <div>
                <p class="text-xs font-medium text-gray-600 mb-2">Quick add colours:</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($presetColors as $cName => $cHex)
                        <button type="button" class="color-preset inline-flex items-center gap-1.5 pl-1 pr-2.5 py-1 rounded-full border border-gray-200 bg-white hover:border-blue-400 hover:bg-blue-50 text-xs text-gray-700 transition"
                                data-name="{{ $cName }}" data-hex="{{ $cHex }}">
                            <span class="w-4 h-4 rounded-full border border-gray-300"
                                  style="{{ $cHex ? 'background:'.$cHex : 'background:conic-gradient(#e63946,#f6d743,#2a9d4b,#1d4ed8,#6b2fa0,#e63946)' }}"></span>
                            {{ $cName }}
                        </button>
                    @endforeach
                    <button type="button" id="color-add-custom"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border-2 border-dashed border-gray-300 hover:border-blue-500 hover:text-blue-600 text-xs font-medium text-gray-500 transition">
                        <i class="fas fa-plus"></i> Add variant
                    </button>
                </div>
            </div>

            <div id="color-rows" class="space-y-2">
                @foreach ($existingColors as $c)
                    @php $k = 'e' . $c->id; @endphp
                    <div class="color-row existing flex flex-wrap sm:flex-nowrap items-center gap-3 bg-white border border-gray-200 rounded-lg p-2.5">
                        <input type="hidden" name="colors[{{ $k }}][id]" value="{{ $c->id }}">
                        <input type="hidden" name="colors[{{ $k }}][remove]" value="0" class="remove-flag">
                        <input type="color" name="colors[{{ $k }}][hex]" value="{{ $c->hex ?: '#cccccc' }}" class="w-10 h-10 rounded-md border border-gray-300 cursor-pointer p-0.5 shrink-0" title="Swatch colour (for colour variants)">
                        <input type="text" name="colors[{{ $k }}][name]" value="{{ $c->variant_value }}" maxlength="50" placeholder="Name, e.g. Maroon or Large"
                               class="flex-1 min-w-[8rem] border border-gray-300 rounded-md py-2 px-3 text-sm">
                        <label class="relative shrink-0 w-12 h-14 rounded-md border border-dashed border-gray-300 overflow-hidden cursor-pointer bg-gray-50 flex items-center justify-center text-gray-400 hover:border-blue-400" title="Photo of this variant (optional)">
                            <img src="{{ $c->image ? shop_image($c->image) : '' }}" class="color-photo absolute inset-0 w-full h-full object-cover {{ $c->image ? '' : 'hidden' }}" alt="">
                            <i class="fas fa-camera text-sm color-photo-icon {{ $c->image ? 'hidden' : '' }}"></i>
                            <input type="file" name="colors[{{ $k }}][image]" accept="image/jpeg,image/png,image/webp" class="hidden color-photo-input">
                        </label>
                        @if ($c->image)
                            <label class="text-[11px] text-gray-500 flex items-center gap-1 shrink-0" title="Remove this colour's photo">
                                <input type="checkbox" name="colors[{{ $k }}][remove_image]" value="1" class="h-3.5 w-3.5 rounded border-gray-300"> no photo
                            </label>
                        @endif
                        <label class="inline-flex items-center gap-2 text-xs shrink-0 cursor-pointer select-none">
                            <input type="hidden" name="colors[{{ $k }}][available]" value="0">
                            <input type="checkbox" name="colors[{{ $k }}][available]" value="1" {{ $c->is_available ? 'checked' : '' }} class="avail h-4 w-4 rounded border-gray-300 text-emerald-600">
                            <span class="avail-label {{ $c->is_available ? 'text-emerald-700' : 'text-red-600' }} font-medium w-14">{{ $c->is_available ? 'In stock' : 'Sold out' }}</span>
                        </label>
                        <button type="button" class="color-remove shrink-0 w-8 h-8 rounded-full hover:bg-red-50 text-gray-400 hover:text-red-600 flex items-center justify-center" title="Remove variant">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                @endforeach
            </div>
            <p id="color-empty" class="text-xs text-gray-400 italic {{ $existingColors->count() ? 'hidden' : '' }}">No variants yet — this product is sold without a choice.</p>
            @error('colors') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @error('colors.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            @foreach ($errors->getMessages() as $field => $msgs)
                @if (str_starts_with($field, 'colors.')) <p class="text-xs text-red-600">{{ $msgs[0] }}</p> @endif
            @endforeach
        </div>

        <template id="color-row-template">
            <div class="color-row new flex flex-wrap sm:flex-nowrap items-center gap-3 bg-white border-2 border-green-300 rounded-lg p-2.5">
                <input type="color" data-name="hex" value="#cccccc" class="w-10 h-10 rounded-md border border-gray-300 cursor-pointer p-0.5 shrink-0" title="Swatch colour (for colour variants)">
                <input type="text" data-name="name" maxlength="50" placeholder="Name, e.g. Maroon or Large"
                       class="flex-1 min-w-[8rem] border border-gray-300 rounded-md py-2 px-3 text-sm">
                <label class="relative shrink-0 w-12 h-14 rounded-md border border-dashed border-gray-300 overflow-hidden cursor-pointer bg-gray-50 flex items-center justify-center text-gray-400 hover:border-blue-400" title="Photo of this variant (optional)">
                    <img src="" class="color-photo absolute inset-0 w-full h-full object-cover hidden" alt="">
                    <i class="fas fa-camera text-sm color-photo-icon"></i>
                    <input type="file" data-name="image" accept="image/jpeg,image/png,image/webp" class="hidden color-photo-input">
                </label>
                <label class="inline-flex items-center gap-2 text-xs shrink-0 cursor-pointer select-none">
                    <input type="hidden" data-name="available" value="0">
                    <input type="checkbox" data-name="available" value="1" checked class="avail h-4 w-4 rounded border-gray-300 text-emerald-600">
                    <span class="avail-label text-emerald-700 font-medium w-14">In stock</span>
                </label>
                <button type="button" class="color-remove shrink-0 w-8 h-8 rounded-full hover:bg-red-50 text-gray-400 hover:text-red-600 flex items-center justify-center" title="Remove variant">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </template>

        <script>
        (function () {
            const rows   = document.getElementById('color-rows');
            const tpl    = document.getElementById('color-row-template');
            const empty  = document.getElementById('color-empty');
            const label  = document.getElementById('color-count');
            let n = 0;

            function refresh() {
                const active = [...rows.querySelectorAll('.color-row')].filter(r => !r.classList.contains('is-removed'));
                label.textContent = active.length ? active.length + ' variant(s)' : '';
                empty.classList.toggle('hidden', rows.children.length > 0);
                document.querySelectorAll('.color-preset').forEach(b => {
                    const taken = names().includes(b.dataset.name.toLowerCase());
                    b.classList.toggle('opacity-40', taken);
                    b.classList.toggle('pointer-events-none', taken);
                });
            }
            function names() {
                return [...rows.querySelectorAll('.color-row:not(.is-removed) input[type=text]')].map(i => i.value.trim().toLowerCase()).filter(Boolean);
            }

            function wire(row) {
                const photoInput = row.querySelector('.color-photo-input');
                photoInput.addEventListener('change', async () => {
                    const picked = photoInput.files[0];
                    photoInput.value = '';                          // never sent with Save
                    if (!picked || !window.productUpload) return;
                    const box  = photoInput.closest('label');
                    const img  = row.querySelector('.color-photo');
                    let hidden = row.querySelector('.color-photo-path');
                    if (!hidden) {
                        hidden = document.createElement('input'); hidden.type = 'hidden'; hidden.className = 'color-photo-path';
                        hidden.name = photoInput.name.replace(/\[image\]$/, '[uploaded_image]');
                        row.appendChild(hidden);
                    }
                    hidden.value = '';
                    row._photoItem?.cancel();
                    const f = await window.productUpload.compress(picked);
                    img.src = URL.createObjectURL(f); img.classList.remove('hidden'); img.classList.add('opacity-50');
                    row.querySelector('.color-photo-icon').classList.add('hidden');
                    box.classList.remove('border-red-500', 'border-green-500'); box.classList.add('border-amber-400');
                    box.title = 'Uploading…';
                    row._photoItem = window.productUpload.upload(f, 'image', {
                        progress: (pct, text) => { box.title = text; },
                        done: (path) => { hidden.value = path; img.classList.remove('opacity-50');
                            box.classList.remove('border-amber-400'); box.classList.add('border-green-500'); box.title = 'Photo uploaded ✓'; },
                        failed: (msg) => { box.classList.remove('border-amber-400'); box.classList.add('border-red-500');
                            box.title = msg + ' — pick the photo again to retry'; },
                    });
                });
                const avail = row.querySelector('.avail');
                avail.addEventListener('change', () => {
                    const l = row.querySelector('.avail-label');
                    l.textContent = avail.checked ? 'In stock' : 'Sold out';
                    l.className = 'avail-label font-medium w-14 ' + (avail.checked ? 'text-emerald-700' : 'text-red-600');
                });
                row.querySelector('input[type=text]').addEventListener('input', refresh);
                row.querySelector('.color-remove').addEventListener('click', () => {
                    if (row.classList.contains('new')) { row._photoItem?.cancel(); row.remove(); refresh(); return; }
                    // Existing colour: mark for removal (click again to undo).
                    const flag = row.querySelector('.remove-flag');
                    const removing = flag.value !== '1';
                    flag.value = removing ? '1' : '0';
                    row.classList.toggle('is-removed', removing);
                    row.classList.toggle('opacity-40', removing);
                    row.classList.toggle('line-through', removing);
                    row.querySelector('.color-remove').innerHTML = removing ? '<i class="fas fa-undo"></i>' : '<i class="fas fa-times"></i>';
                    refresh();
                });
            }

            function addRow(name = '', hex = '') {
                if (name && names().includes(name.toLowerCase())) return;
                const key = 'n' + (++n);
                const row = tpl.content.firstElementChild.cloneNode(true);
                row.querySelectorAll('[data-name]').forEach(el => el.name = `colors[${key}][${el.dataset.name}]`);
                row.querySelector('input[type=text]').value = name;
                if (hex) row.querySelector('input[type=color]').value = hex;
                rows.appendChild(row);
                wire(row);
                refresh();
                if (!name) row.querySelector('input[type=text]').focus();
            }

            rows.querySelectorAll('.color-row').forEach(wire);
            document.querySelectorAll('.color-preset').forEach(b => b.addEventListener('click', () => addRow(b.dataset.name, b.dataset.hex)));
            document.getElementById('color-add-custom').addEventListener('click', () => addRow());
            refresh();
        })();
        </script>

        <!-- Active and Track Inventory -->
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
            <div class="flex items-center">
                <input type="checkbox" name="is_active" id="is_active" value="1"
                    {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}
                    class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <label for="is_active" class="ml-2 block text-sm text-gray-700">Active Product</label>
            </div>

            <div class="flex items-center">
                <input type="checkbox" name="track_inventory" id="track_inventory" value="1"
                    {{ old('track_inventory', $product->track_inventory ?? true) ? 'checked' : '' }}
                    class="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                <label for="track_inventory" class="ml-2 block text-sm text-gray-700">Track Inventory</label>
            </div>

            <div class="flex items-center sm:col-span-2 bg-cyan-50/60 border border-cyan-100 rounded-lg p-3">
                <input type="checkbox" name="show_on_website" id="show_on_website" value="1"
                    {{ old('show_on_website', $product->show_on_website ?? true) ? 'checked' : '' }}
                    class="h-4 w-4 text-cyan-600 border-gray-300 rounded focus:ring-cyan-500">
                <label for="show_on_website" class="ml-2 block text-sm text-gray-700">
                    <i class="fas fa-globe text-cyan-600 mr-1"></i> Show on website
                    <span class="text-gray-400">— when on, this product is visible on the online store</span>
                </label>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end pt-6 border-t border-gray-200">
            <button type="submit"
                class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium shadow-md transition-colors">
                {{ isset($product) ? 'Update Product' : 'Create Product' }}
            </button>
        </div>
    </div>
</form>
