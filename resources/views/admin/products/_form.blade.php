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
                    <input type="file" name="image" id="image" accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG or WebP · up to 5 MB · portrait (4:5) looks best.</p>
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
                <input type="file" name="gallery_images[]" id="gallery_images" multiple accept="image/jpeg,image/png,image/webp" class="hidden">
                <p class="text-xs text-gray-400 mt-2">JPG, PNG or WebP · 5 MB each · up to 20 new photos per save.</p>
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
                <input type="file" name="videos[]" id="videos" multiple accept="video/mp4,video/webm,video/quicktime" class="hidden">
                <p class="text-xs text-gray-400 mt-2">MP4 recommended (plays on every phone) · 50 MB each · up to 5 new videos per save. Short clips (10–30 s) load fastest.</p>
                <p class="text-xs text-red-600 mt-1 hidden" id="media-warning"></p>
                @error('videos') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                @error('videos.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <script>
        (function () {
            // Main photo preview
            const mainInput = document.getElementById('image');
            const mainPrev  = document.getElementById('image-preview');
            mainInput?.addEventListener('change', () => {
                const f = mainInput.files[0];
                if (!f) return;
                mainPrev.src = URL.createObjectURL(f);
                mainPrev.classList.remove('hidden');
            });

            // Existing media: × toggles "remove on save" (click again to undo)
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

            const warn = document.getElementById('media-warning');
            function showWarning(msg) {
                warn.textContent = msg;
                warn.classList.toggle('hidden', !msg);
            }

            // Accumulating picker: every "+" click ADDS files instead of replacing.
            function picker({ input, grid, addBtn, kind, maxMB, maxCount }) {
                let files = [];

                function sync() {
                    const dt = new DataTransfer();
                    files.forEach(f => dt.items.add(f));
                    input.files = dt.files;
                }

                function render() {
                    grid.querySelectorAll('.media-tile.new').forEach(el => el.remove());
                    files.forEach((f, i) => {
                        const tile = document.createElement('div');
                        tile.className = 'media-tile new relative rounded-lg overflow-hidden border-2 border-green-400 ' + (kind === 'video' ? 'bg-black' : 'bg-white');
                        tile.style.aspectRatio = '4/5';
                        const url = URL.createObjectURL(f);
                        tile.innerHTML = (kind === 'video'
                                ? `<video src="${url}#t=0.1" class="w-full h-full object-cover" muted playsinline preload="metadata"></video>`
                                : `<img src="${url}" class="w-full h-full object-cover" alt="">`)
                            + `<span class="absolute bottom-0 inset-x-0 bg-green-600/90 text-white text-[10px] font-semibold px-1.5 py-0.5 truncate">NEW · ${(f.size / 1048576).toFixed(1)} MB</span>`
                            + `<button type="button" class="absolute top-1 right-1 z-10 w-7 h-7 rounded-full bg-white shadow text-gray-700 hover:text-red-600 flex items-center justify-center text-sm" title="Remove"><i class="fas fa-times"></i></button>`;
                        tile.querySelector('button').addEventListener('click', () => {
                            files.splice(i, 1);
                            sync(); render();
                        });
                        grid.insertBefore(tile, addBtn);
                    });
                    refreshCounts();
                }

                addBtn.addEventListener('click', () => {
                    // Use a throwaway input so picking again never clears earlier picks.
                    const tmp = document.createElement('input');
                    tmp.type = 'file';
                    tmp.multiple = true;
                    tmp.accept = input.accept;
                    tmp.addEventListener('change', () => {
                        const skipped = [];
                        [...tmp.files].forEach(f => {
                            if (f.size > maxMB * 1048576) { skipped.push(`${f.name} is larger than ${maxMB} MB`); return; }
                            if (files.length >= maxCount) { skipped.push(`max ${maxCount} new ${kind}s per save`); return; }
                            if (files.some(x => x.name === f.name && x.size === f.size)) return; // same file picked twice
                            files.push(f);
                        });
                        showWarning(skipped.length ? 'Not added: ' + [...new Set(skipped)].join('; ') + '.' : '');
                        sync(); render();
                    });
                    tmp.click();
                });

                return { count: () => files.length };
            }

            const gal = picker({
                input: document.getElementById('gallery_images'), grid: document.getElementById('gallery-grid'),
                addBtn: document.getElementById('gallery-add'), kind: 'photo', maxMB: 5, maxCount: 20,
            });
            const vid = picker({
                input: document.getElementById('videos'), grid: document.getElementById('video-grid'),
                addBtn: document.getElementById('video-add'), kind: 'video', maxMB: 50, maxCount: 5,
            });

            function refreshCounts() {
                const count = (gridId, picker) => {
                    const grid = document.getElementById(gridId);
                    const kept = [...grid.querySelectorAll('.media-tile.existing .remove-box')].filter(b => !b.checked).length;
                    return kept + (picker ? picker.count() : 0);
                };
                document.getElementById('gallery-count').textContent = count('gallery-grid', typeof gal !== 'undefined' ? gal : null) + ' photo(s)';
                document.getElementById('video-count').textContent   = count('video-grid',   typeof vid !== 'undefined' ? vid : null) + ' video(s)';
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
                photoInput.addEventListener('change', () => {
                    const f = photoInput.files[0];
                    if (!f) return;
                    if (f.size > 5 * 1048576) { alert('Variant photo must be 5 MB or smaller.'); photoInput.value = ''; return; }
                    const img = row.querySelector('.color-photo');
                    img.src = URL.createObjectURL(f);
                    img.classList.remove('hidden');
                    row.querySelector('.color-photo-icon').classList.add('hidden');
                });
                const avail = row.querySelector('.avail');
                avail.addEventListener('change', () => {
                    const l = row.querySelector('.avail-label');
                    l.textContent = avail.checked ? 'In stock' : 'Sold out';
                    l.className = 'avail-label font-medium w-14 ' + (avail.checked ? 'text-emerald-700' : 'text-red-600');
                });
                row.querySelector('input[type=text]').addEventListener('input', refresh);
                row.querySelector('.color-remove').addEventListener('click', () => {
                    if (row.classList.contains('new')) { row.remove(); refresh(); return; }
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
