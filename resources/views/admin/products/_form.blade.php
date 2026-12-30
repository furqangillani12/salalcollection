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
                <label for="gallery_images" class="block text-sm font-medium text-gray-700">More Photos</label>

                @if (count($existingGallery))
                    <p class="text-xs text-gray-500 mt-1 mb-2">Tap a photo to mark it for removal.</p>
                    <div class="grid grid-cols-4 sm:grid-cols-6 gap-3 mb-3">
                        @foreach ($existingGallery as $g)
                            <label class="media-tile relative block rounded-lg overflow-hidden border-2 border-gray-200 cursor-pointer bg-white" style="aspect-ratio:4/5;">
                                <input type="checkbox" name="remove_gallery[]" value="{{ $g }}" class="sr-only peer">
                                <img src="{{ shop_image($g) }}" class="w-full h-full object-cover peer-checked:opacity-30 transition">
                                <span class="absolute inset-0 hidden peer-checked:flex items-center justify-center text-red-600 text-xs font-bold bg-red-50/40">
                                    <i class="fas fa-trash mr-1"></i> Remove
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif

                <input type="file" name="gallery_images[]" id="gallery_images" multiple accept="image/jpeg,image/png,image/webp"
                    class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <div id="gallery-preview" class="grid grid-cols-4 sm:grid-cols-6 gap-3 mt-3"></div>
                <p class="text-xs text-gray-400 mt-1">Select several at once · up to 12 per save · 5 MB each.</p>
                @error('gallery_images') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                @error('gallery_images.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Videos --}}
            <div>
                <label for="videos" class="block text-sm font-medium text-gray-700">Videos</label>

                @if (count($existingVideos))
                    <p class="text-xs text-gray-500 mt-1 mb-2">Tick “Remove” under a video to delete it.</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3">
                        @foreach ($existingVideos as $v)
                            <div class="rounded-lg overflow-hidden border border-gray-200 bg-white">
                                <video src="{{ shop_image($v) }}#t=0.1" class="w-full bg-black" style="aspect-ratio:4/5; object-fit:cover;" controls preload="metadata" playsinline></video>
                                <label class="flex items-center gap-2 px-2 py-1.5 text-xs text-red-600 cursor-pointer">
                                    <input type="checkbox" name="remove_videos[]" value="{{ $v }}" class="h-3.5 w-3.5 text-red-600 border-gray-300 rounded">
                                    <i class="fas fa-trash"></i> Remove
                                </label>
                            </div>
                        @endforeach
                    </div>
                @endif

                <input type="file" name="videos[]" id="videos" multiple accept="video/mp4,video/webm,video/quicktime"
                    class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <div id="video-preview" class="text-xs text-gray-600 mt-2 space-y-1"></div>
                <p class="text-xs text-gray-400 mt-1">MP4 recommended (plays on every phone) · up to 4 per save · 50 MB each. Short clips (10–30 s) load fastest.</p>
                @error('videos') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                @error('videos.*') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <script>
        (function () {
            const mainInput = document.getElementById('image');
            const mainPrev  = document.getElementById('image-preview');
            mainInput?.addEventListener('change', () => {
                const f = mainInput.files[0];
                if (!f) return;
                mainPrev.src = URL.createObjectURL(f);
                mainPrev.classList.remove('hidden');
            });

            const galInput = document.getElementById('gallery_images');
            const galPrev  = document.getElementById('gallery-preview');
            galInput?.addEventListener('change', () => {
                galPrev.innerHTML = '';
                [...galInput.files].forEach(f => {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(f);
                    img.className = 'w-full object-cover rounded-lg border-2 border-green-300';
                    img.style.aspectRatio = '4/5';
                    img.title = 'New: ' + f.name;
                    galPrev.appendChild(img);
                });
            });

            const vidInput = document.getElementById('videos');
            const vidPrev  = document.getElementById('video-preview');
            vidInput?.addEventListener('change', () => {
                vidPrev.innerHTML = '';
                [...vidInput.files].forEach(f => {
                    const mb  = (f.size / 1048576).toFixed(1);
                    const big = f.size > 50 * 1048576;
                    const row = document.createElement('div');
                    row.className = big ? 'text-red-600' : 'text-green-700';
                    row.textContent = (big ? '✕ Too large: ' : '✓ ') + f.name + ' (' + mb + ' MB)';
                    vidPrev.appendChild(row);
                });
            });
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
