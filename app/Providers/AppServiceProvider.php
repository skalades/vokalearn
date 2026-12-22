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
        Gate::policy(ReportCard::class, ReportCardPolicy::class);
        Gate::policy(Student::class, StudentPolicy::class);

        $resetWorkerState = static function (): void {
            School::flushSettingsMemo();
            app(TenantContext::class)->clear();
        };

        Queue::after($resetWorkerState);
        Queue::failing($resetWorkerState);
    }
}
