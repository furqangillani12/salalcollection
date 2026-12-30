<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Background, chunked uploads for the product form (photos + videos).
 *
 * On a slow connection one big request (the whole form with its files) runs
 * past the host's time limit and Apache answers with a bare 500. So the
 * browser uploads every file on its own, in small pieces with retries, as soon
 * as it is picked. Saving the product then only sends the resulting paths.
 */
class ProductMediaController extends Controller
{
    public const CHUNK_MB     = 1;
    public const MAX_VIDEO_MB = 100;
    public const MAX_IMAGE_MB = 8;

    private const KINDS = [
        'video' => [
            'dir'  => 'products/videos',
            'ext'  => ['mp4', 'webm', 'mov', 'm4v'],
            'mime' => ['video/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v', 'application/octet-stream'],
        ],
        'image' => [
            'dir'  => 'products/gallery',
            'ext'  => ['jpg', 'jpeg', 'png', 'webp'],
            'mime' => ['image/jpeg', 'image/png', 'image/webp'],
        ],
    ];

    public function chunk(Request $request)
    {
        $data = $request->validate([
            'kind'      => 'required|in:video,image',
            'upload_id' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
            'index'     => 'required|integer|min:0',
            'total'     => 'required|integer|min:1|max:' . (int) ceil(self::MAX_VIDEO_MB / self::CHUNK_MB),
            'filename'  => 'required|string|max:200',
            'chunk'     => 'required|file|max:' . (self::CHUNK_MB * 1024 + 64),
        ]);
        $kind  = self::KINDS[$data['kind']];
        $maxMb = $data['kind'] === 'video' ? self::MAX_VIDEO_MB : self::MAX_IMAGE_MB;
        $label = $data['kind'] === 'video' ? 'Videos must be MP4, WebM or MOV.' : 'Photos must be JPG, PNG or WebP.';

        $ext = strtolower(pathinfo($data['filename'], PATHINFO_EXTENSION));
        if (!in_array($ext, $kind['ext'], true)) {
            return response()->json(['ok' => false, 'message' => $label], 422);
        }
        if ($data['index'] >= $data['total'] || $data['total'] > ceil($maxMb / self::CHUNK_MB)) {
            return response()->json(['ok' => false, 'message' => "File must be {$maxMb} MB or smaller."], 422);
        }

        $dir = storage_path('app/chunks/' . $data['upload_id']);
        File::ensureDirectoryExists($dir);
        $request->file('chunk')->move($dir, sprintf('%05d.part', $data['index']));   // re-sent piece simply overwrites

        $parts = glob($dir . '/*.part') ?: [];
        if (count($parts) < $data['total']) {
            return response()->json(['ok' => true, 'done' => false, 'received' => count($parts)]);
        }

        // Every piece is here: stitch them together in order.
        sort($parts);
        $relative = $kind['dir'] . '/' . Str::random(40) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
        $target   = Storage::disk('public')->path($relative);
        File::ensureDirectoryExists(dirname($target));
        $out = fopen($target, 'wb');
        foreach ($parts as $part) {
            $in = fopen($part, 'rb');
            stream_copy_to_stream($in, $out);
            fclose($in);
        }
        fclose($out);
        File::deleteDirectory($dir);

        $size = filesize($target);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($target) ?: '';
        $isImageOk = $data['kind'] !== 'image' || @getimagesize($target) !== false;
        if ($size > $maxMb * 1048576 || !in_array($mime, $kind['mime'], true) || !$isImageOk) {
            @unlink($target);
            return response()->json(['ok' => false, 'message' => $size > $maxMb * 1048576
                ? "File must be {$maxMb} MB or smaller." : $label], 422);
        }

        self::cleanupStaleChunks();

        return response()->json(['ok' => true, 'done' => true, 'path' => $relative, 'url' => asset('storage/' . $relative)]);
    }

    /** Drop a fresh upload the admin removed before saving (only if nothing uses it). */
    public function discard(Request $request)
    {
        $path = (string) $request->input('path');
        if (!self::isUploadedPath($path) || self::inUse($path)) {
            return response()->json(['ok' => true]);
        }
        Storage::disk('public')->delete($path);
        return response()->json(['ok' => true]);
    }

    /** A path produced by chunk(): products/(videos|gallery)/<40 chars>.<ext>, nothing else. */
    public static function isUploadedPath(string $path, ?string $kind = null): bool
    {
        $dirs = $kind ? preg_quote(basename(self::KINDS[$kind]['dir']), '#') : 'videos|gallery';
        return (bool) preg_match('#^products/(' . $dirs . ')/[A-Za-z0-9]{40}\.(mp4|webm|mov|m4v|jpg|png|webp)$#', $path);
    }

    /** Valid uploaded path that really exists on disk. */
    public static function acceptable(?string $path, string $kind): bool
    {
        return $path && self::isUploadedPath($path, $kind) && Storage::disk('public')->exists($path);
    }

    private static function inUse(string $path): bool
    {
        if (Product::where('image', $path)->exists() || ProductVariant::where('image', $path)->exists()) return true;
        return Product::where(fn ($q) => $q->whereNotNull('gallery')->orWhereNotNull('videos'))
            ->get(['gallery', 'videos'])
            ->contains(fn ($p) => in_array($path, (array) $p->gallery, true) || in_array($path, (array) $p->videos, true));
    }

    /** Pieces of uploads abandoned mid-way (tab closed) are removed after a day. */
    private static function cleanupStaleChunks(): void
    {
        foreach (glob(storage_path('app/chunks/*'), GLOB_ONLYDIR) ?: [] as $dir) {
            if (filemtime($dir) < time() - 86400) File::deleteDirectory($dir);
        }
    }
}
