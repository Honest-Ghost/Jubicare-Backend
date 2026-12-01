<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToSetVisibility;

/**
 * Stores file bytes in the `stored_files` table (the "database" disk).
 *
 * For hosts with an ephemeral filesystem (Render's free tier wipes the disk on every restart,
 * redeploy and spin-down), so uploads and the demo placeholders survive. Fine for a test
 * environment's small, re-encoded photos; use object storage (S3/R2) for real volumes.
 * Directories are virtual: a path prefix, nothing is stored for them.
 */
final class DatabaseFilesystemAdapter implements FilesystemAdapter
{
    public function __construct(private readonly ?string $connection = null, private readonly string $table = 'stored_files') {}

    private function q()
    {
        return DB::connection($this->connection)->table($this->table);
    }

    public function fileExists(string $path): bool
    {
        return $this->q()->where('path', $path)->exists();
    }

    public function directoryExists(string $path): bool
    {
        return $this->q()->where('path', 'like', $this->like($path))->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        $now = Dates::nowDb();
        $this->q()->upsert(
            [['path' => $path, 'contents' => $contents, 'size_bytes' => strlen($contents), 'created_at' => $now, 'updated_at' => $now]],
            ['path'],
            ['contents', 'size_bytes', 'updated_at'],
        );
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        $bytes = $this->q()->where('path', $path)->value('contents');
        if ($bytes === null) {
            throw UnableToReadFile::fromLocation($path, 'not found');
        }

        return is_resource($bytes) ? (string) stream_get_contents($bytes) : (string) $bytes;
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $this->q()->where('path', $path)->delete();
    }

    public function deleteDirectory(string $path): void
    {
        $this->q()->where('path', 'like', $this->like($path))->delete();
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Virtual directories: nothing to create.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        throw UnableToSetVisibility::atLocation($path, 'The database disk is private only');
    }

    public function visibility(string $path): FileAttributes
    {
        return new FileAttributes($path, null, 'private');
    }

    public function mimeType(string $path): FileAttributes
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'svg' => 'image/svg+xml'][$ext] ?? 'application/octet-stream';

        return new FileAttributes($path, null, null, null, $mime);
    }

    public function lastModified(string $path): FileAttributes
    {
        $row = $this->meta($path);

        return new FileAttributes($path, null, null, strtotime($row->updated_at.' UTC'));
    }

    public function fileSize(string $path): FileAttributes
    {
        return new FileAttributes($path, (int) $this->meta($path)->size_bytes);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = $this->prefix($path);
        $dirs = [];
        foreach ($this->q()->where('path', 'like', $this->like($path))->orderBy('path')->cursor(['path', 'size_bytes', 'updated_at']) as $row) {
            $rest = substr($row->path, strlen($prefix));
            if (! $deep && str_contains($rest, '/')) {
                $dir = $prefix.strstr($rest, '/', true);
                if (! isset($dirs[$dir])) {
                    $dirs[$dir] = true;
                    yield new DirectoryAttributes($dir);
                }

                continue;
            }
            yield new FileAttributes($row->path, (int) $row->size_bytes, 'private', strtotime($row->updated_at.' UTC'));
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        $this->copy($source, $destination, $config);
        $this->delete($source);
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        $this->write($destination, $this->read($source), $config);
    }

    private function meta(string $path): object
    {
        return $this->q()->where('path', $path)->first(['size_bytes', 'updated_at'])
            ?? throw UnableToReadFile::fromLocation($path, 'not found');
    }

    private function prefix(string $path): string
    {
        $path = trim($path, '/');

        return $path === '' ? '' : $path.'/';
    }

    /** LIKE pattern for everything under a directory (wildcards in the name escaped). */
    private function like(string $path): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $this->prefix($path)).'%';
    }
}
