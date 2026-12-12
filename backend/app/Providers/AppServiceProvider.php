<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Ai\AiAnalyzer;
use App\Services\Ai\AnthropicLlmClient;
use App\Services\Ai\LlmClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // AI is optional: without AI_API_KEY the app runs on the verified database only.
        $this->app->bind(LlmClient::class, function () {
            $config = config('services.ai');

            return new AnthropicLlmClient(
                apiKey: (string) $config['key'],
                model: $config['model'],
                effort: $config['effort'],
                timeout: $config['timeout'],
                maxRetries: $config['max_retries'],
            );
        });

        $this->app->bind(AiAnalyzer::class, fn ($app) => new AiAnalyzer(
            filled(config('services.ai.key')) ? $app->make(LlmClient::class) : null,
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Only admins may use /api/admin/* (route middleware `can:admin`).
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        $tooMany = fn (Request $request, array $headers) => response()->json(
            ['message' => 'Terlalu banyak permintaan. Silakan tunggu sebentar lalu coba lagi.'],
            429,
            $headers,
        );

        // POST /api/checks: public, so limit per IP to prevent spam.
        RateLimiter::for('checks', fn (Request $request) => Limit::perMinute(10)
            ->by($request->ip())
            ->response($tooMany));

        // Login / register: slow down password guessing per email and per IP.
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip())->response($tooMany),
            Limit::perMinute(20)->by($request->ip())->response($tooMany),
        ]);

        // POST /api/reports: max 10 reports per hour per user.
        RateLimiter::for('reports', fn (Request $request) => Limit::perHour(10)
            ->by($request->user()?->id ?: $request->ip())
            ->response($tooMany));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip())
            ->response($tooMany));
    }
}
