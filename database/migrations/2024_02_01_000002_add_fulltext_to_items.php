<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite（テスト環境）ではFULLTEXTはスキップ
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE items ADD FULLTEXT fulltext_items (name, description)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE items DROP INDEX fulltext_items');
        }
    }
};
