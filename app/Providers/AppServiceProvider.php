<?php

namespace App\Providers;

use App\Models\DailyNote;
use App\Models\DocumentVersion;
use App\Models\DraftTemplate;
use App\Models\LegalCase;
use App\Models\MessageLog;
use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Route::model('case', LegalCase::class);
        Route::model('template', DraftTemplate::class);
        Route::model('note', DailyNote::class);
        Route::model('message', MessageLog::class);
        Route::model('version', DocumentVersion::class);

        Paginator::defaultView('components.pagination');

        Blade::directive('num', fn ($e) => "<?php echo e(num($e)); ?>");
        Blade::directive('money', fn ($e) => "<?php echo e(money($e)); ?>");
        Blade::directive('bdate', fn ($e) => "<?php echo e(bdate($e)); ?>");

        View::composer('*', function ($view) {
            $shared = [
                    'site' => [
                        'name' => Settings::get('site.name', config('app.name', 'Case Diary')),
                        'tagline' => Settings::get('site.tagline', 'আইনজীবীদের ডিজিটাল মামলার ডায়েরি'),
                        'logo' => Settings::get('site.logo'),
                        'favicon' => Settings::get('site.favicon'),
                        'header_image' => Settings::get('site.header_image'),
                        'address' => Settings::get('site.address'),
                        'phone' => Settings::get('site.phone'),
                        'email' => Settings::get('site.email'),
                        'map_embed' => Settings::get('site.map_embed'),
                        'social' => (array) Settings::get('site.social', []),
                        'payment_info' => Settings::get('site.payment_info'),
                    ],
                    'theme' => Theme::current(),
                ];
            $view->with($shared);
        });
    }
}
