<?php

namespace RatoGuras\MediaLibrary\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class InstallCommand extends Command
{
    protected $signature = 'media-library:install {--force : Overwrite any existing published files}';

    protected $description = 'Install the Rato Guras Media Library package assets';

    public function handle(): int
    {
        $this->info('Installing rato-guras/media-library...');

        $publishParams = ['--provider' => 'RatoGuras\\MediaLibrary\\MediaLibraryServiceProvider'];
        if ($this->option('force')) {
            $publishParams['--force'] = true;
        }

        Artisan::call('vendor:publish', array_merge($publishParams, ['--tag' => 'media-library-config']));
        $this->line(Artisan::output());

        Artisan::call('vendor:publish', array_merge($publishParams, ['--tag' => 'media-library-views']));
        $this->line(Artisan::output());

        Artisan::call('vendor:publish', array_merge($publishParams, ['--tag' => 'media-library-migrations']));
        $this->line(Artisan::output());

        $publicStorage = public_path('storage');
        if (!File::exists($publicStorage)) {
            Artisan::call('storage:link');
            $this->line(Artisan::output());
        } else {
            $this->line('Storage symlink already exists.');
        }

        $this->newLine();
        $this->info('Media Library installed successfully.');
        $this->line('Next steps:');
        $this->line('1. Review config/media-library.php and update disk, middleware, and limits.');
        $this->line('2. Run php artisan migrate to create the media table.');
        $this->line('3. Use <x-media-picker> in forms and visit /' . trim(config('media-library.route_prefix', 'media-library'), '/'));

        return self::SUCCESS;
    }
}
