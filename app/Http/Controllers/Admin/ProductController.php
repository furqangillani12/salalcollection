<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;
use App\Models\BranchProductStock;
use App\Traits\BranchScoped;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Imports\ProductsImport;
use App\Exports\ProductsExport;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    use BranchScoped;
    public function index()
    {
        $products = $this->scopeBranch(Product::query())
            ->with(['category', 'unit'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Attach branch stock for display
        $branchId = $this->branchId();
        foreach ($products as $product) {
            $product->branch_stock = $product->getStockForBranch($branchId);
        }

        return view('admin.products.index', compact('products'));
    }


    public function create()
    {
        $categories = $this->scopeBranch(Category::query())->get();
        $units = Unit::where('is_active', true)->get();
        return view('admin.products.create', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'category_id'      => 'required|exists:categories,id',
            'unit_id'          => 'nullable|exists:units,id',
            'description'      => 'nullable|string',
            'rank'             => 'nullable|string|max:50',
            'sale_price'       => 'required|numeric|min:0',
            'cost_price'       => 'required|numeric|min:0',
            'stock_quantity'   => 'required|numeric|min:0',
            'reorder_level'    => 'required|numeric|min:0',
            'image'            => 'nullable|image|max:5120',
            'is_active'        => 'boolean',
            ...$this->mediaRules(),
            'track_inventory'  => 'boolean',
            'show_on_website'  => 'boolean',
        ], $this->mediaMessages());

        // Checkbox: present only when ticked, so resolve explicitly.
        $validated['show_on_website'] = $request->boolean('show_on_website');

        // One "Retail Price" now drives every price column so nothing downstream breaks.
        $validated['price']           = $validated['sale_price'];
        $validated['resale_price']    = $validated['sale_price'];
        $validated['wholesale_price'] = $validated['sale_price'];
        $validated['weight']          = 0;

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        } elseif (\App\Http\Controllers\Admin\ProductMediaController::acceptable($request->input('uploaded_image'), 'image')) {
            $validated['image'] = $request->input('uploaded_image');
        }

        $validated = array_merge($this->withoutMediaInputs($validated), $this->syncMedia($request));

        // Assign to current branch
        $branchId = $this->branchId();
        if ($branchId && $branchId !== 'all') {
            $validated['branch_id'] = $branchId;
        }

        $product = Product::create($validated);
        $this->syncColors($request, $product);

        // Create branch stock entry
        if ($branchId && $branchId !== 'all') {
            BranchProductStock::create([
                'branch_id'      => $branchId,
                'product_id'     => $product->id,
                'stock_quantity' => $validated['stock_quantity'],
                'reorder_level'  => $validated['reorder_level'],
            ]);
        }

        // Log inventory change
        $product->inventoryLogs()->create([
            'action'          => 'initial',
            'quantity_change' => $validated['stock_quantity'],
            'branch_id'       => $branchId !== 'all' ? $branchId : null,
            'notes'           => 'Initial stock entry',
            'user_id'         => auth()->id(),
        ]);

        return redirect()->route('products.index')->with('success', 'Product created successfully');
    }

    public function edit(Product $product)
    {
        $categories = $this->scopeBranch(Category::query())->get();
        $units = Unit::where('is_active', true)->get();
        $product->branch_stock = $product->getStockForBranch($this->branchId());
        return view('admin.products.edit', compact('product', 'categories', 'units'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'category_id'      => 'required|exists:categories,id',
            'unit_id'          => 'nullable|exists:units,id',
            'description'      => 'nullable|string',
            'rank'             => 'nullable|string|max:50',
            'sale_price'       => 'required|numeric|min:0',
            'cost_price'       => 'required|numeric|min:0',
            'stock_quantity'   => 'required|numeric|min:0',
            'reorder_level'    => 'required|numeric|min:0',
            'image'            => 'nullable|image|max:5120',
            'is_active'        => 'boolean',
            ...$this->mediaRules(),
            'track_inventory'  => 'boolean',
            'show_on_website'  => 'boolean',
        ], $this->mediaMessages());

        // Checkbox: present only when ticked, so resolve explicitly.
        $validated['show_on_website'] = $request->boolean('show_on_website');

        // One "Retail Price" drives every price column.
        $validated['price']           = $validated['sale_price'];
        $validated['resale_price']    = $validated['sale_price'];
        $validated['wholesale_price'] = $validated['sale_price'];

        $newCover = null;
        if ($request->hasFile('image')) {
            $newCover = $request->file('image')->store('products', 'public');
        } elseif (\App\Http\Controllers\Admin\ProductMediaController::acceptable($request->input('uploaded_image'), 'image')) {
            $newCover = $request->input('uploaded_image');
        }
        if ($newCover && $newCover !== $product->image) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $newCover;
        }

        $validated = array_merge($this->withoutMediaInputs($validated), $this->syncMedia($request, $product));

        $product->update($validated);
        $this->syncColors($request, $product);

        // Sync branch stock if editing from a specific branch
        $branchId = $this->branchId();
        if ($branchId && $branchId !== 'all') {
            BranchProductStock::updateOrCreate(
                ['branch_id' => $branchId, 'product_id' => $product->id],
                ['stock_quantity' => $validated['stock_quantity'], 'reorder_level' => $validated['reorder_level']]
            );
        }

        return redirect()->route('products.index')->with('success', 'Product updated successfully');
    }

    /** Quick toggle of website visibility from the products list. */
    public function toggleWebsite(Product $product)
    {
        $product->update(['show_on_website' => ! $product->show_on_website]);

        return back()->with('success', $product->show_on_website
            ? "\"{$product->name}\" is now visible on the website."
            : "\"{$product->name}\" is now hidden from the website.");
    }

    public function destroy(Product $product)
    {
        $files = array_merge(
            [$product->image],
            $product->variants()->pluck('image')->all(),
            is_array($product->gallery) ? $product->gallery : [],
            is_array($product->videos) ? $product->videos : []
        );
        foreach (array_filter($files) as $file) {
            if (! str_starts_with($file, 'http')) {
                Storage::disk('public')->delete($file);
            }
        }
        $product->delete();
        return redirect()->back()->with('success', 'Product deleted successfully');
    }

    // Import form
    public function showImportForm()
    {
        return view('admin.products.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv'
        ]);

        try {
            Log::info('Starting product import');
            $import = new ProductsImport();
            Excel::import($import, $request->file('file'));

            return back()->with('success', 'Imported '.$import->getRowCount().' products');
        } catch (\Exception $e) {
            Log::error('Import failed: '.$e->getMessage());
            return back()->with('error', 'Import failed: '.$e->getMessage());
        }
    }

    public function export()
    {
        return Excel::download(new ProductsExport, 'products_'.now()->format('Ymd_His').'.xlsx');
    }

    // ── Extra photos + videos ───────────────────────────────────────────────

    private const MAX_GALLERY_IMAGES = 20;
    private const MAX_VIDEOS         = 5;

    private function mediaRules(): array
    {
        return [
            'gallery_images'   => 'nullable|array|max:' . self::MAX_GALLERY_IMAGES,
            'gallery_images.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_gallery'   => 'nullable|array',
            'remove_gallery.*' => 'string',
            'videos'           => 'nullable|array|max:' . self::MAX_VIDEOS,
            'videos.*'         => 'file|mimes:mp4,webm,mov,m4v|max:51200',
            'uploaded_image'    => 'nullable|string|max:255',
            'uploaded_gallery'  => 'nullable|array|max:' . self::MAX_GALLERY_IMAGES,
            'uploaded_gallery.*'=> 'string|max:255',
            'colors.*.uploaded_image' => 'nullable|string|max:255',
            'uploaded_videos'   => 'nullable|array|max:' . self::MAX_VIDEOS,
            'uploaded_videos.*' => 'string|max:255',
            'remove_videos'    => 'nullable|array',
            'remove_videos.*'  => 'string',
            'variant_type'          => 'nullable|string|max:30',
            'colors'                => 'nullable|array|max:40',
            'colors.*.id'           => 'nullable|integer',
            'colors.*.name'         => 'nullable|string|max:50',
            'colors.*.hex'          => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'colors.*.image'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'colors.*.available'    => 'nullable|boolean',
            'colors.*.remove'       => 'nullable|boolean',
            'colors.*.remove_image' => 'nullable|boolean',
        ];
    }

    private function mediaMessages(): array
    {
        return [
            'gallery_images.max'     => 'You can upload up to ' . self::MAX_GALLERY_IMAGES . ' extra photos at a time.',
            'gallery_images.*.image' => 'Each extra photo must be an image (JPG, PNG or WebP).',
            'gallery_images.*.mimes' => 'Each extra photo must be JPG, PNG or WebP.',
            'gallery_images.*.max'   => 'Each extra photo must be 5 MB or smaller.',
            'videos.max'             => 'You can upload up to ' . self::MAX_VIDEOS . ' videos at a time.',
            'videos.*.mimes'         => 'Videos must be MP4, WebM or MOV.',
            'videos.*.max'           => 'Each video must be 50 MB or smaller.',
            'videos.*.uploaded'      => 'A video failed to upload — it may be larger than the server allows.',
            'gallery_images.*.uploaded' => 'A photo failed to upload — it may be larger than the server allows.',
            'colors.*.image.image'   => 'Each variant photo must be an image (JPG, PNG or WebP).',
            'colors.*.image.mimes'   => 'Each variant photo must be JPG, PNG or WebP.',
            'colors.*.image.max'     => 'Each variant photo must be 5 MB or smaller.',
            'colors.*.hex.regex'     => 'Pick the swatch colour with the colour picker.',
            'colors.*.name.max'      => 'Variant names must be 50 characters or fewer.',
        ];
    }

    /** Strip the raw media inputs so they never reach Product::create/update. */
    private function withoutMediaInputs(array $validated): array
    {
        unset($validated['gallery_images'], $validated['remove_gallery'], $validated['remove_videos']);
        unset($validated['videos'], $validated['colors'], $validated['variant_type'], $validated['uploaded_videos'],
              $validated['uploaded_image'], $validated['uploaded_gallery']);
        return $validated;
    }

    /**
     * Work out the product's new gallery + videos lists: drop the ones ticked
     * for removal (deleting their files), then append fresh uploads.
     */
    private function syncMedia(Request $request, ?Product $product = null): array
    {
        $result = [];

        foreach ([
            'gallery' => ['upload' => 'gallery_images', 'remove' => 'remove_gallery', 'dir' => 'products/gallery', 'max' => self::MAX_GALLERY_IMAGES],
            'videos'  => ['upload' => 'videos',         'remove' => 'remove_videos',  'dir' => 'products/videos',  'max' => self::MAX_VIDEOS],
        ] as $column => $cfg) {
            $current = $product && is_array($product->{$column}) ? $product->{$column} : [];
            $remove  = (array) $request->input($cfg['remove'], []);

            $kept = [];
            foreach ($current as $path) {
                if (in_array($path, $remove, true)) {
                    if (! str_starts_with($path, 'http')) {
                        Storage::disk('public')->delete($path);
                    }
                } else {
                    $kept[] = $path;
                }
            }

            foreach ((array) $request->file($cfg['upload'], []) as $file) {
                $kept[] = $file->store($cfg['dir'], 'public');
            }

            // Files the browser already uploaded in pieces (see ProductMediaController).
            $field = $column === 'videos' ? 'uploaded_videos' : 'uploaded_gallery';
            $kind  = $column === 'videos' ? 'video' : 'image';
            foreach ((array) $request->input($field, []) as $path) {
                if (\App\Http\Controllers\Admin\ProductMediaController::acceptable((string) $path, $kind) && !in_array($path, $kept, true)) {
                    $kept[] = $path;
                }
            }

            $result[$column] = array_values($kept) ?: null;
        }

        return $result;
    }

    /**
     * Save the product's colour options from the form rows: update / remove the
     * existing ones (by id), create new ones, keep their order as listed.
     */
    private function syncColors(Request $request, Product $product): void
    {
        $rows     = (array) $request->input('colors', []);
        $type     = trim((string) $request->input('variant_type', '')) ?: \App\Models\ProductVariant::COLOR;
        $existing = $product->variants()->get()->keyBy('id');
        $seen     = [];
        $order    = 0;

        foreach ($rows as $key => $row) {
            $name    = trim((string) ($row['name'] ?? ''));
            $id      = isset($row['id']) ? (int) $row['id'] : null;
            $variant = $id ? $existing->get($id) : null;
            $upload  = $request->file("colors.$key.image");

            if ($variant && ! empty($row['remove'])) {
                if ($variant->image) Storage::disk('public')->delete($variant->image);
                $variant->delete();
                continue;
            }

            // Skip blank rows and repeated names (case-insensitive).
            $norm = mb_strtolower($name);
            if ($name === '' || isset($seen[$norm])) {
                continue;
            }
            $seen[$norm] = true;

            $data = [
                'variant_name'  => $type,
                'variant_value' => $name,
                'hex'           => $row['hex'] ?? null,
                'is_available'  => ! empty($row['available']),
                'sort_order'    => $order++,
            ];

            if ($variant && ! empty($row['remove_image']) && $variant->image) {
                Storage::disk('public')->delete($variant->image);
                $data['image'] = null;
            }
            $uploadedPath = $row['uploaded_image'] ?? null;
            if ($upload || \App\Http\Controllers\Admin\ProductMediaController::acceptable($uploadedPath, 'image')) {
                if ($variant && $variant->image) Storage::disk('public')->delete($variant->image);
                $data['image'] = $upload ? $upload->store('products/colors', 'public') : $uploadedPath;
            }

            if ($variant) {
                $variant->update($data);
            } else {
                $product->variants()->create($data);
            }
        }
    }
}
