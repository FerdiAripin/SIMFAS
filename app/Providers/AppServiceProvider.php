<?php

namespace App\Providers;

use App\Mail\Transport\BrevoTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['mail.mailers.brevo' => ['transport' => 'brevo']]);
    }

    public function boot(): void
    {
        Mail::extend('brevo', fn() => new BrevoTransport());
    }
}
