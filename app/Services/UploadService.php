<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Support\ApiException;
use App\Support\Dates;
use App\Support\Mapper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uploads (contract §10): JPEG/PNG/WebP ≤ 5 MB, magic bytes checked, re-encoded with GD (strips
 * EXIF/GPS and any appended payload), random key under storage/app/private (outside the web root).
 */
final class UploadService
{
    private const MAGIC = ['image/jpeg' => "\xFF\xD8\xFF", 'image/png' => "\x89PNG", 'image/webp' => 'RIFF'];

    private const EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function store(AuthContext $ctx, string $kind, ?UploadedFile $file): array
    {
        if (! $file || ! $file->isValid()) {
            throw ApiException::validation('file', 'Choose an image to upload');
        }
        $mime = (string) $file->getMimeType(); // sniffed from content, not the client header
        $cfg = config('jubicare.uploads');
        if (! in_array($mime, $cfg['mimes'], true)) {
            throw ApiException::validation('file', 'Only JPEG, PNG or WebP images are allowed');
        }
        if ($file->getSize() > $cfg['max_bytes']) {
            throw ApiException::validation('file', 'Image must be 5 MB or smaller');
        }
        $bytes = (string) file_get_contents($file->getRealPath());
        if (! str_starts_with($bytes, self::MAGIC[$mime])) {
            throw ApiException::validation('file', 'The file is not a valid image');
        }
        $clean = $this->reencode($bytes, $mime);
        $key = $cfg['dir'].'/'.date('Y/m').'/'.bin2hex(random_bytes(16)).'.'.self::EXT[$mime];
        Storage::disk($cfg['disk'])->put($key, $clean);

        $id = DB::table('attachments')->insertGetId([
            'partner_id' => $ctx->partnerId(), 'kind' => $kind, 'storage_key' => $key, 'mime' => $mime,
            'size_bytes' => strlen($clean), 'uploaded_by' => $ctx->user->id, 'created_at' => Dates::nowDb(),
        ]);

        return Mapper::fileRef($id);
    }

    /** Streams a file after the partner check (inline, nosniff, private cache). */
    public function download(AuthContext $ctx, int $id): Response
    {
        $row = DB::table('attachments')->where('id', $id)->where('partner_id', $ctx->partnerId())->first();
        $disk = Storage::disk(config('jubicare.uploads.disk'));
        if (! $row || ! $disk->exists($row->storage_key)) {
            throw ApiException::notFound('File');
        }

        return response($disk->get($row->storage_key), 200, [
            'Content-Type' => $row->mime,
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /** Photos referenced by a record must exist, belong to the partner and be uploaded by the caller. */
    public static function claim(AuthContext $ctx, array $ids, string $column, int $ownerId): void
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $found = DB::table('attachments')->whereIn('id', $ids ?: [0])->where('partner_id', $ctx->partnerId())
            ->where('uploaded_by', $ctx->user->id)->count();
        if ($found !== count($ids)) {
            throw ApiException::validation('photoIds', 'One of the photos could not be found. Please retake it.');
        }
        DB::table('attachments')->where($column, $ownerId)->whereNotIn('id', $ids ?: [0])->update([$column => null]);
        DB::table('attachments')->whereIn('id', $ids ?: [0])->update([$column => $ownerId]);
    }

    /** @return list<array{id: string, url: string}> */
    public static function photosOf(string $column, int $ownerId): array
    {
        return DB::table('attachments')->where($column, $ownerId)->orderBy('id')->pluck('id')
            ->map(fn ($id) => Mapper::fileRef($id))->all();
    }

    private function reencode(string $bytes, string $mime): string
    {
        $img = @imagecreatefromstring($bytes);
        if ($img === false) {
            throw ApiException::validation('file', 'The file is not a valid image');
        }
        ob_start();
        match ($mime) {
            'image/png' => (function () use ($img) {
                imagesavealpha($img, true);
                imagepng($img, null, 6);
            })(),
            'image/webp' => imagewebp($img, null, 82),
            default => imagejpeg($img, null, 85),
        };
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}
