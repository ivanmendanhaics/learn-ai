<?php

namespace App\Providers;

use App\Actions\Patients\Domain\Repositories\PatientRepository;
use App\Actions\Patients\Infrastructure\EloquentPatientRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PatientRepository::class, EloquentPatientRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
