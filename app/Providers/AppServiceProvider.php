<?php

namespace App\Providers;

use App\Matching\DuplicateFinder;
use App\Matching\MatchingConfig;
use App\Matching\Normalizers\EmailNormalizer;
use App\Matching\Normalizers\PhoneNormalizer;
use App\Matching\PairScorer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PhoneNormalizer::class, fn () => PhoneNormalizer::fromConfig());
        $this->app->singleton(EmailNormalizer::class, fn () => EmailNormalizer::fromConfig());
        $this->app->singleton(MatchingConfig::class, fn () => MatchingConfig::fromConfig());
        $this->app->singleton(PairScorer::class, fn ($app) => new PairScorer($app->make(MatchingConfig::class)));
        $this->app->singleton(DuplicateFinder::class, fn ($app) => new DuplicateFinder($app->make(PairScorer::class)));
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('partials.pagination');
    }
}
