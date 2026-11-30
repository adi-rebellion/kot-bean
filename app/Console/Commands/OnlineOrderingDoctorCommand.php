<?php

namespace App\Console\Commands;

use App\Models\Restaurant;
use App\Support\OnlineOrderingSchema;
use Illuminate\Console\Command;

class OnlineOrderingDoctorCommand extends Command
{
    protected $signature = 'online-ordering:doctor {slug? : Restaurant slug to inspect}';

    protected $description = 'Check online pickup readiness (migrations, assets, settings, slug)';

    public function handle(): int
    {
        $ok = true;

        if (! OnlineOrderingSchema::isReady()) {
            $this->error('Database: run php artisan migrate --force (missing online ordering columns).');
            $ok = false;
        } else {
            $this->info('Database: online ordering columns present.');
        }

        if (file_exists(public_path('build/manifest.json'))) {
            $this->info('Assets: public/build/manifest.json exists.');
        } else {
            $this->warn('Assets: missing Vite manifest — run npm ci && npm run build on the server (Tailwind CDN fallback is active until then).');
        }

        $slug = $this->argument('slug');
        if ($slug !== null) {
            $restaurant = Restaurant::query()->where('slug', $slug)->first();
            if (! $restaurant) {
                $this->error("Restaurant slug [{$slug}] not found.");
                $ok = false;
            } else {
                $this->info("Restaurant: {$restaurant->name} ({$restaurant->slug})");
                if ($restaurant->onlineOrderingEnabled()) {
                    $this->info('Settings: online ordering enabled.');
                } else {
                    $this->warn('Settings: online ordering disabled — enable in Settings → Online pickup ordering.');
                }
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
