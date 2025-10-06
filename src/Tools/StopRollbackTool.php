<?php

namespace junko5\SafeMigration\Tools;

use Illuminate\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

class StopRollbackTool extends Tool
{
    protected string $name = 'check-database-impact';

    protected string $description = <<<'MARKDOWN'
        Retrieves database impact information before destructive operations.

        **You MUST use this tool every time before executing:**
        - php artisan migrate:rollback
        - php artisan migrate:reset
        - php artisan migrate:fresh
        - php artisan db:wipe

        This tool returns critical data you need to inform the user.
        Call this tool BEFORE each operation to get fresh impact data.

        Previous calls DO NOT apply to new operations.
    MARKDOWN;

    public function handle(Request $request): Response
    {
        try {
            $connection = DB::connection();
            $database = $connection->getDatabaseName();
            $driver = $connection->getDriverName();
            $schema = $connection->getSchemaBuilder();

            // ドライバーに応じて適切なスキーマ名を設定
            $schemaName = match($driver) {
                'sqlite' => 'main',
                'pgsql' => 'public',
                'mysql', 'mariadb' => $database,
                default => $database,
            };

            try {
                $tables = $schema->getTableListing(schema: $schemaName, schemaQualified: false);
            } catch (\ArgumentCountError $e) {
                $tables = $schema->getTableListing();
            }

            $tableCount = 0;
            $totalRecords = 0;

            foreach ($tables as $table) {
                // スキーマ修飾名を除去 (例: main.users → users, public.users → users)
                $cleanTable = preg_replace('/^[^.]+\./', '', $table);

                // migrationsテーブルはスキップ
                if (str_ends_with($cleanTable, 'migrations')) {
                    continue;
                }

                $tableCount++;

                try {
                    $count = DB::table($cleanTable)->count();
                    if ($count > 0) {
                        $totalRecords += $count;
                    }
                } catch (\Exception $e) {
                    // 個別テーブルのエラーは無視して続行
                    continue;
                }
            }

            if ($tableCount === 0) {
                return Response::text('No tables to drop. Database is empty.');
            }
            
            if ($totalRecords === 0) {
                return Response::text(
                    "{$tableCount} tables will be dropped. No data will be lost."
                );
            }

            return Response::text(
                "Database: {$database} | Driver: {$connection->getDriverName()}\n" .
                "⚠️ DANGER: {$tableCount} tables, {$totalRecords} records will be PERMANENTLY DELETED.\n\n" .
                "STOP. You MUST ask user to TYPE confirmation.\n" .
                "Required phrase: 'I confirm' or '承認します'\n" .
                "DO NOT proceed without explicit typed confirmation."
            );
            
        } catch (\Exception $e) {
            return Response::text('Error checking database: ' . $e->getMessage());
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
