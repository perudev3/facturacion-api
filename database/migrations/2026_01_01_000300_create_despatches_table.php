<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guía de remisión electrónica - remitente (09), versión 2022 vía API REST de SUNAT
        Schema::create('despatches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->char('document_type', 2)->default('09');
            $table->char('serie', 4);
            $table->unsignedInteger('correlativo');
            $table->date('issue_date');
            $table->time('issue_time');
            $table->string('external_id', 100)->nullable();

            $table->string('recipient_doc_type', 1);
            $table->string('recipient_doc_number', 15);
            $table->string('recipient_name');

            $table->char('transfer_reason', 2);
            $table->string('transfer_description')->nullable();
            $table->char('transport_mode', 2);
            $table->date('transfer_date');
            $table->decimal('gross_weight', 14, 3);
            $table->string('weight_unit', 5)->default('KGM');
            $table->unsignedInteger('packages')->nullable();

            $table->json('origin');            // punto de partida
            $table->json('destination');       // punto de llegada
            $table->json('carrier')->nullable();  // transportista (transporte público)
            $table->json('vehicle')->nullable();  // vehículo (transporte privado)
            $table->json('drivers')->nullable();  // conductores (transporte privado)
            $table->json('related_document')->nullable();
            $table->text('observations')->nullable();

            $table->string('status', 20)->default('registered')->index();
            $table->string('ticket', 100)->nullable();
            $table->string('sunat_code', 10)->nullable();
            $table->text('sunat_description')->nullable();
            $table->json('sunat_notes')->nullable();
            $table->string('hash', 100)->nullable();
            $table->string('xml_path')->nullable();
            $table->string('cdr_path')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'serie', 'correlativo']);
        });

        Schema::create('despatch_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('despatch_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('line');
            $table->string('code', 30)->nullable();
            $table->string('sunat_code', 20)->nullable();
            $table->text('description');
            $table->string('unit', 5)->default('NIU');
            $table->decimal('quantity', 18, 6);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('despatch_items');
        Schema::dropIfExists('despatches');
    }
};
