<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('series', function (Blueprint $table) {
            $table->char('source_alias', 4)->nullable()->after('serie');
            $table->unique(
                ['company_id', 'document_type', 'source_alias'],
                'series_company_type_source_alias_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('series', function (Blueprint $table) {
            $table->dropUnique('series_company_type_source_alias_unique');
            $table->dropColumn('source_alias');
        });
    }
};
