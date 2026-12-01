<?php

namespace App\Providers;

use App\Services\Lookups;
use App\Support\DatabaseFilesystemAdapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Fresh name cache per request.
        $this->app->scoped(Lookups::class);
    }

    public function boot(): void
    {
        // "database" disk: file bytes in the stored_files table (see config/filesystems.php).
        Storage::extend('database', function ($app, array $config) {
            $adapter = new DatabaseFilesystemAdapter($config['connection'] ?? null);

            return new FilesystemAdapter(new Filesystem($adapter, $config), $adapter, $config);
        });
    }
}
