<?php

namespace App\Providers;

use App\Models\CourseClass;
use App\Models\QuestionBank;
use App\Models\SchoolClass;
use App\Policies\CourseClassPolicy;
use App\Policies\QuestionBankPolicy;
use App\Policies\SchoolClassPolicy;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext);
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Gate::policy(CourseClass::class, CourseClassPolicy::class);
        Gate::policy(SchoolClass::class, SchoolClassPolicy::class);
        Gate::policy(QuestionBank::class, QuestionBankPolicy::class);
    }
}
