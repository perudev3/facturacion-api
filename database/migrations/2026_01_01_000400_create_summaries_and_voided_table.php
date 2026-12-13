<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Resumen diario de boletas y sus notas (RC-YYYYMMDD-N)
        Schema::create('summaries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('generation_date');   // fecha de generación del resumen
            $table->date('reference_date');    // fecha de emisión de los comprobantes
            $table->unsignedInteger('correlativo');
            $table->string('ticket', 100)->nullable();
            $table->string('status', 20)->default('registered')->index();
            $table->string('sunat_code', 10)->nullable();
            $table->text('sunat_description')->nullable();
            $table->string('xml_path')->nullable();
            $table->string('cdr_path')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'generation_date', 'correlativo']);
        });

        Schema::create('summary_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('summary_id')->constrained()->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->char('status_code', 1); // catálogo 19: 1 adicionar, 2 modificar, 3 anular
            $table->timestamps();
        });

        // Comunicación de baja de facturas y sus notas (RA-YYYYMMDD-N)
        Schema::create('voideds', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('generation_date');
            $table->date('reference_date');
            $table->unsignedInteger('correlativo');
            $table->string('ticket', 100)->nullable();
            $table->string('status', 20)->default('registered')->index();
            $table->string('sunat_code', 10)->nullable();
            $table->text('sunat_description')->nullable();
            $table->string('xml_path')->nullable();
            $table->string('cdr_path')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'generation_date', 'correlativo']);
        });

        Schema::create('voided_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voided_id')->constrained('voideds')->cascadeOnDelete();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voided_items');
        Schema::dropIfExists('voideds');
        Schema::dropIfExists('summary_items');
        Schema::dropIfExists('summaries');
    }
};
