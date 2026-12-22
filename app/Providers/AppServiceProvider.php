<?php

namespace App\Providers;

use App\Models\CourseClass;
use App\Models\QuestionBank;
use App\Models\ReportCard;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Policies\CourseClassPolicy;
use App\Policies\QuestionBankPolicy;
use App\Policies\ReportCardPolicy;
use App\Policies\SchoolClassPolicy;
use App\Policies\StudentPolicy;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Livewire\Mechanisms\FrontendAssets\FrontendAssets;
use Livewire\Mechanisms\HandleRequests\HandleRequests;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext);

        $this->app->booting(function (): void {
            $this->configureLivewireSubdirectoryBooting();
        });
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        $this->configureLivewireSubdirectoryRoutes();

        Gate::policy(CourseClass::class, CourseClassPolicy::class);
        Gate::policy(SchoolClass::class, SchoolClassPolicy::class);
        Gate::policy(QuestionBank::class, QuestionBankPolicy::class);
        Gate::policy(ReportCard::class, ReportCardPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);

        $resetWorkerState = static function (): void {
            School::flushSettingsMemo();
            app(TenantContext::class)->clear();
        };

        Queue::after($resetWorkerState);
        Queue::failing($resetWorkerState);
    }

    private function configureLivewireSubdirectoryBooting(): void
    {
        $basePath = $this->resolveAppSubdirectoryPath();
        if ($basePath === '') {
            return;
        }

        if (! config('livewire.asset_url') && ! file_exists(public_path('vendor/livewire/manifest.json'))) {
            $scriptFile = config('app.debug') ? 'livewire.js' : 'livewire.min.js';
            config([
                'livewire.asset_url' => rtrim((string) config('app.url'), '/')."/livewire/{$scriptFile}",
            ]);
        }

        Livewire::setUpdateRoute(function ($handle) use ($basePath) {
            return Route::post("/{$basePath}/livewire/update", $handle)->middleware('web');
        });
    }

    private function configureLivewireSubdirectoryRoutes(): void
    {
        $basePath = $this->resolveAppSubdirectoryPath();
        if ($basePath === '' || $this->app->routesAreCached()) {
            return;
        }

        foreach (['livewire.js', 'livewire.min.js'] as $scriptFile) {
            Route::get("/livewire/{$scriptFile}", [FrontendAssets::class, 'returnJavaScriptAsFile']);
            Route::get("/{$basePath}/livewire/{$scriptFile}", [FrontendAssets::class, 'returnJavaScriptAsFile']);
        }
        Route::get("/{$basePath}/livewire/livewire.min.js.map", [FrontendAssets::class, 'maps']);

        Route::post('/livewire/update', [HandleRequests::class, 'handleUpdate'])
            ->middleware('web')
            ->name('subpath.livewire.update');
    }

    private function resolveAppSubdirectoryPath(): string
    {
        return trim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
    }
}
