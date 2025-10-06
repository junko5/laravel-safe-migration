<?php

namespace junko5\SafeMigration;

use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;
use junko5\SafeMigration\Servers\SafeMigrationServer;

class SafeMigrationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // MCPサーバーを自動登録
        Mcp::local('safe-migration', SafeMigrationServer::class);
    }
}
