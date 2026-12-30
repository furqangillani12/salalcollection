@extends('shop.layouts.app')

@section('title', $product->meta_title ?: $product->name)
@section('description', $product->meta_description ?: ($product->summary ?: \Str::limit(strip_tags($product->description), 150)))

{{-- Share preview = the product image (not the company logo). --}}
@section('og_type', 'product')
@section('og_image', shop_image($product->image))

@section('content')
@php
    $price    = shop_product_price($product);
    $strike   = shop_strike_price($product);
    $hasSale  = $strike !== null;
    $cover    = shop_image($product->image);
    $gallery  = collect([$product->image])
        ->merge(is_array($product->gallery) ? $product->gallery : [])
        ->filter()->unique()->values();
    // Unified gallery: photos first, then videos.
    $media = $gallery->map(fn ($g) => ['type' => 'image', 'src' => shop_image($g)])
        ->merge(collect(is_array($product->videos) ? $product->videos : [])->filter()
            ->map(fn ($v) => ['type' => 'video', 'src' => shop_image($v)]))
        ->values();
    if ($media->isEmpty()) $media = collect([['type' => 'image', 'src' => shop_image(null)]]);

    // Variants (colour / size …): each may carry its own photo, which joins the
    // gallery so picking the variant can jump straight to it.
    $variants     = $product->variants;
    $variantType  = $variants->first()?->variant_name ?: 'Color';
    $variantIndex = [];
    foreach ($variants as $v) {
        if (!$v->image) continue;
        $src = shop_image($v->image);
        $idx = $media->search(fn ($m) => $m['src'] === $src);
        if ($idx === false) { $media->push(['type' => 'image', 'src' => $src]); $idx = $media->count() - 1; }
        $variantIndex[$v->variant_value] = $idx;
    }
    $variantTiles = $variants->contains(fn ($v) => $v->image);           // photo tiles
    $variantDots  = !$variantTiles && $variants->contains(fn ($v) => $v->hex); // colour circles
    $onlyChoice   = $variants->where('is_available', true)->count() === 1 && $variants->count() === 1
        ? $variants->first()->variant_value : null;
    $stock    = method_exists($product, 'getStockForBranch') && $product->branch_id
        ? $product->getStockForBranch($product->branch_id)
        : ($product->stock_quantity ?? 0);
    $inWishlist = auth('customer')->check()
        && $product->wishlists()->where('customer_id', auth('customer')->id())->exists();
@endphp

<section class="py-10 sm:py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Breadcrumb --}}
        <nav class="text-xs text-gray-500 mb-6 flex items-center gap-2 reveal">
            <a href="{{ route('shop.home') }}" class="hover:text-blue-700">Home</a> /
            @if ($product->category) <a href="{{ route('shop.category', $product->category->slug ?? '#') }}" class="hover:text-blue-700">{{ $product->category->name }}</a> / @endif
            <span class="text-gray-700">{{ $product->name }}</span>
        </nav>

        <div class="grid lg:grid-cols-2 gap-10">
            {{-- Gallery (photos + videos) --}}
            <div class="reveal min-w-0 lg:sticky lg:top-24 self-start"
                 x-data="productGallery({{ $media->toJson() }})"
                 @gallery-go.window="go($event.detail)"
                 @keydown.window.escape="zoom = false"
                 @keydown.window.arrow-right="zoom && next()"
                 @keydown.window.arrow-left="zoom && prev()">

                {{-- Main viewer --}}
                <div class="group rounded-3xl overflow-hidden bg-gray-100 relative select-none" style="aspect-ratio:4/5;"
                     @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)">
                    <template x-for="(m, i) in items" :key="i">
                        <div class="absolute inset-0 transition-opacity duration-500"
                             :class="active === i ? 'opacity-100 z-10' : 'opacity-0 pointer-events-none'">
                            <template x-if="m.type === 'image'">
                                <img :src="m.src" alt="{{ e($product->name) }}" @click="zoom = true"
                                     class="w-full h-full object-cover cursor-zoom-in" :loading="i === 0 ? 'eager' : 'lazy'">
                            </template>
                            <template x-if="m.type === 'video'">
                                <video :src="m.src + '#t=0.1'" class="pg-inline w-full h-full object-cover bg-black"
                                       controls playsinline preload="metadata" controlslist="nodownload"></video>
                            </template>
                        </div>
                    </template>

                    <template x-if="items.length > 1">
                        <div>
                            <button type="button" @click="prev()" aria-label="Previous"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-white/90 shadow-md flex items-center justify-center text-gray-800 hover:bg-white transition sm:opacity-0 sm:group-hover:opacity-100">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button type="button" @click="next()" aria-label="Next"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 rounded-full bg-white/90 shadow-md flex items-center justify-center text-gray-800 hover:bg-white transition sm:opacity-0 sm:group-hover:opacity-100">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                            <div class="absolute top-3 right-3 z-20 px-2.5 py-1 rounded-full bg-black/55 text-white text-xs font-medium tabular-nums"
                                 x-text="(active + 1) + ' / ' + items.length"></div>
                        </div>
                    </template>

                    <button type="button" x-show="items[active].type === 'image'" @click="zoom = true" aria-label="View full screen"
                            class="absolute bottom-3 right-3 z-20 w-9 h-9 rounded-full bg-white/90 shadow flex items-center justify-center text-gray-700 hover:bg-white transition">
                        <i class="fas fa-expand"></i>
                    </button>
                </div>

                {{-- Thumbnails --}}
                <template x-if="items.length > 1">
                    <div class="flex gap-2 mt-4 overflow-x-auto pb-1 snap-x" style="scrollbar-width:thin;">
                        <template x-for="(m, i) in items" :key="'t' + i">
                            <button type="button" @click="go(i)"
                                    class="relative shrink-0 w-16 sm:w-20 rounded-xl overflow-hidden border-2 transition snap-start bg-gray-100"
                                    style="aspect-ratio:4/5;"
                                    :class="active === i ? 'border-blue-600 ring-2 ring-blue-100' : 'border-transparent opacity-70 hover:opacity-100'">
                                <template x-if="m.type === 'image'">
                                    <img :src="m.src" class="w-full h-full object-cover" loading="lazy" alt="">
                                </template>
                                <template x-if="m.type === 'video'">
                                    <div class="w-full h-full relative bg-black">
                                        <video :src="m.src + '#t=0.1'" class="w-full h-full object-cover opacity-80" muted playsinline preload="metadata"></video>
                                        <span class="absolute inset-0 flex items-center justify-center">
                                            <span class="w-7 h-7 rounded-full bg-white/90 flex items-center justify-center text-gray-900 text-[10px] shadow">
                                                <i class="fas fa-play ml-0.5"></i>
                                            </span>
                                        </span>
                                    </div>
                                </template>
                            </button>
                        </template>
                    </div>
                </template>

                {{-- Full-screen photo viewer --}}
                <template x-teleport="body">
                <div x-show="zoom" x-transition.opacity x-cloak @click.self="zoom = false"
                     class="fixed inset-0 z-[100] bg-black/90 flex items-center justify-center p-4"
                     @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)">
                    <button type="button" @click="zoom = false" aria-label="Close"
                            class="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/15 text-white text-xl hover:bg-white/25 flex items-center justify-center">
                        <i class="fas fa-times"></i>
                    </button>
                    <template x-if="zoom && items[active].type === 'image'">
                        <img :src="items[active].src" alt="{{ e($product->name) }}" class="max-w-full max-h-[88vh] object-contain rounded-lg">
                    </template>
                    <template x-if="zoom && items[active].type === 'video'">
                        <video :src="items[active].src" class="max-w-full max-h-[88vh] rounded-lg" controls autoplay playsinline></video>
                    </template>
                    <template x-if="items.length > 1">
                        <div>
                            <button type="button" @click="prev()" aria-label="Previous"
                                    class="absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/15 text-white hover:bg-white/25 flex items-center justify-center">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                            <button type="button" @click="next()" aria-label="Next"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/15 text-white hover:bg-white/25 flex items-center justify-center">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                            <div class="absolute bottom-5 left-1/2 -translate-x-1/2 text-white/80 text-sm tabular-nums"
                                 x-text="(active + 1) + ' / ' + items.length"></div>
                        </div>
                    </template>
                </div>
                </template>
            </div>

            {{-- Details --}}
            <div x-data="{ qty: 1, variant: @js($onlyChoice), variantError: false, needsVariant: {{ $variants->isNotEmpty() ? 'true' : 'false' }} }" class="reveal">
                @if ($product->brand)
                    <a href="{{ route('shop.brand', $product->brand->slug) }}" class="text-xs uppercase tracking-widest font-semibold hover:underline" style="color:var(--brand-cyan);">{{ $product->brand->name }}</a>
                @endif
                <h1 class="display text-3xl sm:text-4xl font-bold mt-2 leading-tight">{{ $product->name }}</h1>

                @if ($product->barcode)
                    <div class="flex items-center gap-2 mt-2 text-xs text-gray-500">
                        <span>Item code: <span class="font-mono font-semibold text-gray-700">{{ $product->barcode }}</span></span>
                        <button type="button" onclick="copyText('{{ $product->barcode }}', 'Item code copied')" class="text-gray-400 hover:text-blue-600" title="Copy code"><i class="far fa-copy"></i></button>
                    </div>
                @endif

                @if ((float) $product->avg_rating > 0)
                    <div class="flex items-center gap-2 mt-3 text-sm">
                        <div class="text-amber-500">
                            @for ($i = 1; $i <= 5; $i++)<i class="fas fa-star {{ $i <= round($product->avg_rating) ? '' : 'text-gray-200' }}"></i>@endfor
                        </div>
                        <span class="text-gray-600">{{ number_format($product->avg_rating, 1) }} · {{ $product->review_count }} reviews</span>
                    </div>
                @endif

                <div class="flex items-baseline flex-wrap gap-x-3 gap-y-1 mt-6">
                    <span class="text-3xl font-extrabold" style="color:var(--brand-navy);">{{ shop_price($price) }}</span>
                    @if ($hasSale)
                        <span class="text-lg text-gray-400 line-through">{{ shop_price($strike) }}</span>
                        @if (shop_is_reseller())
                            <span class="chip" style="background:#dcfce7;color:#047857;">Retail price · you save {{ shop_price($strike - $price) }}</span>
                        @else
                            <span class="chip" style="background:#fee2e2;color:#b91c1c;">SAVE {{ shop_price($strike - $price) }}</span>
                        @endif
                    @endif
                </div>

                @if ($product->summary)
                    <p class="text-gray-600 mt-5 leading-relaxed">{{ $product->summary }}</p>
                @endif

                <div class="mt-6 inline-flex items-center gap-2 text-sm">
                    @if ($stock > 0)
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="text-emerald-700 font-semibold">In stock</span>
                    @else
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                        <span class="text-red-600 font-semibold">Out of stock</span>
                    @endif
                </div>

                {{-- Variant picker --}}
                @if ($variants->isNotEmpty())
                    <div class="mt-7">
                        <div class="flex items-center gap-2 text-sm">
                            <span class="font-semibold text-gray-900">{{ $variantType }}:</span>
                            <span class="text-gray-700" x-text="variant || 'Please choose'" :class="variant ? '' : 'text-gray-400'"></span>
                        </div>
                        <div class="flex flex-wrap gap-2.5 mt-3" :class="variantError ? 'animate-pulse' : ''">
                            @foreach ($variants as $v)
                                @php
                                    $vName = $v->variant_value;
                                    $vIdx  = $variantIndex[$vName] ?? null;
                                    $click = "variant = " . \Illuminate\Support\Js::from($vName) . "; variantError = false;" . ($vIdx !== null ? " \$dispatch('gallery-go', {$vIdx})" : '');
                                @endphp
                                @if ($variantTiles)
                                    <button type="button" @click="{{ $click }}" {{ $v->is_available ? '' : 'disabled' }}
                                            title="{{ $vName }}{{ $v->is_available ? '' : ' — sold out' }}"
                                            class="group/v relative w-16 sm:w-[4.5rem] text-center disabled:cursor-not-allowed">
                                        <span class="block rounded-xl overflow-hidden border-2 transition relative"
                                              style="aspect-ratio:4/5;"
                                              :class="variant === @js($vName) ? 'border-blue-600 ring-2 ring-blue-100' : 'border-gray-200 group-hover/v:border-gray-400'">
                                            @if ($v->image)
                                                <img src="{{ shop_image($v->image) }}" alt="{{ $vName }}" class="w-full h-full object-cover {{ $v->is_available ? '' : 'opacity-40 grayscale' }}" loading="lazy">
                                            @else
                                                <span class="absolute inset-0 {{ $v->is_available ? '' : 'opacity-40' }}" style="background:{{ $v->hex ?: '#f3f4f6' }}"></span>
                                            @endif
                                            @unless ($v->is_available)
                                                <span class="absolute inset-0 flex items-center justify-center"><span class="text-[9px] font-bold uppercase bg-white/90 text-red-600 rounded px-1">Sold out</span></span>
                                            @endunless
                                        </span>
                                        <span class="block text-[11px] mt-1 leading-tight truncate {{ $v->is_available ? 'text-gray-700' : 'text-gray-400 line-through' }}">{{ $vName }}</span>
                                    </button>
                                @elseif ($variantDots)
                                    <button type="button" @click="{{ $click }}" {{ $v->is_available ? '' : 'disabled' }}
                                            title="{{ $vName }}{{ $v->is_available ? '' : ' — sold out' }}" aria-label="{{ $vName }}"
                                            class="relative w-10 h-10 rounded-full p-0.5 border-2 transition disabled:cursor-not-allowed"
                                            :class="variant === @js($vName) ? 'border-blue-600' : 'border-transparent hover:border-gray-300'">
                                        <span class="block w-full h-full rounded-full border border-black/10 {{ $v->is_available ? '' : 'opacity-35' }}"
                                              style="background:{{ $v->hex ?: 'conic-gradient(#e63946,#f6d743,#2a9d4b,#1d4ed8,#6b2fa0,#e63946)' }}"></span>
                                        @unless ($v->is_available)
                                            <span class="absolute left-1 right-1 top-1/2 h-0.5 bg-red-500 -rotate-45 rounded"></span>
                                        @endunless
                                    </button>
                                @else
                                    <button type="button" @click="{{ $click }}" {{ $v->is_available ? '' : 'disabled' }}
                                            class="min-w-[3rem] px-4 py-2 rounded-xl border-2 text-sm font-medium transition disabled:cursor-not-allowed {{ $v->is_available ? '' : 'line-through text-gray-400 bg-gray-50' }}"
                                            :class="variant === @js($vName) ? 'border-blue-600 bg-blue-50 text-blue-800' : 'border-gray-200 hover:border-gray-400 text-gray-800'">
                                        {{ $vName }}
                                    </button>
                                @endif
                            @endforeach
                        </div>
                        <p x-show="variantError" x-cloak class="text-sm text-red-600 mt-2"><i class="fas fa-circle-exclamation mr-1"></i> Please choose a {{ strtolower($variantType) }}.</p>
                    </div>
                @endif

                {{-- Add to cart / Buy now --}}
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <div class="inline-flex items-center bg-gray-100 rounded-xl">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" class="px-4 py-3 text-gray-600 hover:text-gray-900"><i class="fas fa-minus text-xs"></i></button>
                        <input type="number" min="1" x-model.number="qty" class="w-14 bg-transparent text-center font-bold border-0 focus:ring-0">
                        <button type="button" @click="qty = qty + 1" class="px-4 py-3 text-gray-600 hover:text-gray-900"><i class="fas fa-plus text-xs"></i></button>
                    </div>
                    <button type="button" @click="if (needsVariant && !variant) { variantError = true; return; } addToCart({{ $product->id }}, qty, { color: variant })"
                            class="btn btn-ghost flex-1 sm:flex-none whitespace-nowrap" {{ $stock <= 0 ? 'disabled' : '' }}>
                        <i class="fas fa-cart-plus"></i> Add to cart
                    </button>
                    <button type="button" @click="if (needsVariant && !variant) { variantError = true; return; } buyNow({{ $product->id }}, qty, { color: variant })"
                            class="btn btn-primary flex-1 sm:flex-none whitespace-nowrap" {{ $stock <= 0 ? 'disabled' : '' }}>
                        <i class="fas fa-bolt"></i> Buy now
                    </button>
                    @auth('customer')
                        <button type="button" onclick="toggleWishlist({{ $product->id }}, this)"
                                class="w-12 h-12 rounded-xl border border-gray-200 hover:border-blue-300 transition flex items-center justify-center {{ $inWishlist ? 'text-blue-500' : 'text-gray-500' }}">
                            <i class="{{ $inWishlist ? 'fas' : 'far' }} fa-heart"></i>
                        </button>
                    @endauth
                </div>

                {{-- Share / copy --}}
                @php
                    $shareUrl  = route('shop.product', $product->slug ?? $product->id);
                    // Copy/share layout (client request): name → code → price → full detail.
                    $rawDetail = $product->description ?: $product->summary ?: '';
                    $rawDetail = preg_replace('/<\s*br\s*\/?>/i', "\n", $rawDetail);
                    $rawDetail = preg_replace('#</\s*(p|div|li|h[1-6])\s*>#i', "\n", $rawDetail);
                    $detail    = trim(preg_replace("/[ \t]*\n{3,}/", "\n\n", strip_tags($rawDetail)));
                    $shareLines = [$product->name];
                    if ($product->barcode) $shareLines[] = 'Item code: ' . $product->barcode;
                    $shareLines[] = shop_price($price);
                    if ($detail !== '') { $shareLines[] = ''; $shareLines[] = $detail; }
                    $shareText = implode("\n", $shareLines);
                @endphp
                <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-gray-500 mr-1">Share:</span>
                    <a href="https://wa.me/?text={{ rawurlencode($shareText . "\n" . $shareUrl) }}"
                       target="_blank" rel="noopener"
                       class="w-9 h-9 rounded-full border border-gray-200 hover:bg-green-50 hover:border-green-300 flex items-center justify-center text-green-600" title="Share on WhatsApp"><i class="fab fa-whatsapp"></i></a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shareUrl) }}" target="_blank" rel="noopener"
                       class="w-9 h-9 rounded-full border border-gray-200 hover:bg-blue-50 hover:border-blue-300 flex items-center justify-center text-blue-600" title="Share on Facebook"><i class="fab fa-facebook-f"></i></a>
                    <button type="button" onclick="shareProduct('{{ $shareUrl }}', '{{ addslashes($product->name) }}')"
                            class="w-9 h-9 rounded-full border border-gray-200 hover:bg-gray-50 flex items-center justify-center text-gray-600" title="Share / more"><i class="fas fa-share-nodes"></i></button>
                    <button type="button" onclick="copyText('{{ $shareUrl }}', 'Product link copied')"
                            class="w-9 h-9 rounded-full border border-gray-200 hover:bg-gray-50 flex items-center justify-center text-gray-600" title="Copy link"><i class="fas fa-link"></i></button>
                    <button type="button" onclick="copyText(@js($shareText), 'Name & details copied')"
                            class="inline-flex items-center gap-1.5 h-9 px-3 rounded-full border border-gray-200 hover:bg-gray-50 text-gray-600 text-xs" title="Copy name & details"><i class="far fa-copy"></i> Copy details</button>
                </div>

                {{-- Trust strip --}}
                <div class="grid grid-cols-3 gap-3 mt-8 pt-6 border-t border-gray-100 text-xs text-gray-600">
                    <div class="flex items-center gap-2"><i class="fas fa-truck" style="color:var(--brand-cyan);"></i> Fast delivery</div>
                    <div class="flex items-center gap-2"><i class="fas fa-shield-halved" style="color:var(--brand-cyan);"></i> Authentic</div>
                    <div class="flex items-center gap-2"><i class="fas fa-rotate-left" style="color:var(--brand-cyan);"></i> 7-day returns</div>
                </div>

                @if ($product->description)
                    <div class="mt-8 prose max-w-none text-gray-700">
                        <h3 class="display text-xl font-bold mb-3 text-gray-900">About this product</h3>
                        <div>{!! nl2br(e($product->description)) !!}</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Reviews --}}
        <div class="mt-16 grid lg:grid-cols-[1fr_320px] gap-10 reveal">
            <div>
                <h2 class="display text-2xl font-bold mb-6">Customer reviews</h2>
                @forelse ($reviews as $r)
                    <div class="border-t border-gray-100 py-5">
                        <div class="flex items-center gap-2 mb-1">
                            <div class="text-amber-500 text-sm">
                                @for ($i = 1; $i <= 5; $i++)<i class="fas fa-star {{ $i <= $r->rating ? '' : 'text-gray-200' }}"></i>@endfor
                            </div>
                            <span class="text-sm font-semibold">{{ $r->customer?->name ?? 'Customer' }}</span>
                            <span class="text-xs text-gray-400">{{ $r->created_at->diffForHumans() }}</span>
                        </div>
                        @if ($r->title)<div class="font-semibold text-gray-800">{{ $r->title }}</div>@endif
                        @if ($r->body)<p class="text-gray-600 mt-1">{{ $r->body }}</p>@endif
                        @if (count($r->mediaItems()))
                            <div class="flex flex-wrap gap-2 mt-2">
                                @foreach ($r->mediaItems() as $m)
                                    <a href="{{ asset('storage/'.$m['path']) }}" target="_blank" rel="noopener" class="block">
                                        @if ($m['type'] === 'video')
                                            <video src="{{ asset('storage/'.$m['path']) }}" class="w-16 h-16 object-cover rounded-lg border border-gray-200" muted></video>
                                        @else
                                            <img src="{{ asset('storage/'.$m['path']) }}" class="w-16 h-16 object-cover rounded-lg border border-gray-200" alt="review photo">
                                        @endif
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-gray-500 italic">No reviews yet — be the first!</p>
                @endforelse
            </div>

            @auth('customer')
                <form method="POST" action="{{ route('shop.review.store', $product->slug) }}" enctype="multipart/form-data"
                      class="bg-white rounded-2xl border border-gray-100 p-5 sticky top-24 self-start"
                      x-data="{ rating: 5 }">
                    @csrf
                    <h3 class="font-bold text-gray-900 mb-3">Write a review</h3>
                    <div class="flex gap-1 text-2xl text-amber-400 mb-4">
                        @for ($i = 1; $i <= 5; $i++)
                            <button type="button" @click="rating = {{ $i }}" :class="rating >= {{ $i }} ? '' : 'text-gray-200'">
                                <i class="fas fa-star"></i>
                            </button>
                        @endfor
                        <input type="hidden" name="rating" :value="rating">
                    </div>
                    <input type="text" name="title" placeholder="Headline (optional)" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm mb-2">
                    <textarea name="body" rows="3" placeholder="Tell others what you think..." class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm"></textarea>
                    <label class="block text-xs font-semibold text-gray-600 mt-3 mb-1"><i class="fas fa-camera"></i> Add photos / video (optional)</label>
                    <input type="file" name="media[]" multiple accept="image/png,image/jpeg,image/webp,video/mp4,video/webm,video/quicktime"
                           class="w-full text-xs text-gray-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:bg-blue-50 file:text-blue-700">
                    <p class="text-[11px] text-gray-400 mt-1">Up to 5 files, 20 MB each. Your review appears after our team approves it.</p>
                    @error('media.*')<p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>@enderror
                    <button type="submit" class="btn btn-dark btn-block mt-3 !text-xs">Submit review</button>
                </form>
            @else
                <div class="bg-white rounded-2xl border border-gray-100 p-5 text-center self-start">
                    <p class="text-sm text-gray-600 mb-3">Want to share your thoughts?</p>
                    <a href="{{ route('shop.login') }}" class="btn btn-dark btn-block !text-xs">Sign in to review</a>
                </div>
            @endauth
        </div>

        {{-- Packages / deals that include this product --}}
        @if (($packages ?? collect())->isNotEmpty())
            <div class="mt-16 reveal">
                <div class="flex items-center gap-2 mb-6">
                    <i class="fas fa-box-open text-emerald-500"></i>
                    <h2 class="display text-2xl sm:text-3xl font-bold">Save more with a package</h2>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($packages as $package)
                        @include('shop.partials.package-card', ['package' => $package])
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Related --}}
        @if ($related->isNotEmpty())
            <div class="mt-16 reveal">
                <h2 class="display text-2xl sm:text-3xl font-bold mb-6">You might also like</h2>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($related as $relatedProduct)
                        @include('shop.partials.product-card', ['product' => $relatedProduct])
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Popular --}}
        @if (($popular ?? collect())->isNotEmpty())
            <div class="mt-16 reveal">
                <h2 class="display text-2xl sm:text-3xl font-bold mb-6">Popular right now</h2>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach ($popular as $popularProduct)
                        @include('shop.partials.product-card', ['product' => $popularProduct])
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
    window.productGallery = function (items) {
        return {
            items: items,
            active: 0,
            zoom: false,
            _x: null,
            init() {
                this.$watch('active', () => this.pauseVideos());
                this.$watch('zoom', (open) => {
                    document.documentElement.style.overflow = open ? 'hidden' : '';
                    this.pauseVideos();
                });
            },
            go(i) { this.active = (i + this.items.length) % this.items.length; },
            next() { this.go(this.active + 1); },
            prev() { this.go(this.active - 1); },
            pauseVideos() { document.querySelectorAll('video.pg-inline').forEach(v => { if (!v.paused) v.pause(); }); },
            touchStart(e) { this._x = e.changedTouches[0].clientX; },
            touchEnd(e) {
                if (this._x === null) return;
                const dx = e.changedTouches[0].clientX - this._x;
                this._x = null;
                if (Math.abs(dx) > 40) dx < 0 ? this.next() : this.prev();
            },
        };
    };
</script>
@endpush
