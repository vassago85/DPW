<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * DemoSeeder wrote phrase category "reference", which is an item-line
 * type, not a PhraseCategory. Opening /app/library/phrases then threw
 * while casting the row. DOMAIN 3.3 uses "standard" for those phrases.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('phrases')
            ->where('category', 'reference')
            ->update(['category' => 'standard']);
    }

    public function down(): void
    {
        // Irreversible data repair: "reference" was never a valid phrase category.
    }
};
