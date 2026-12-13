<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Facturas (01), boletas (03), notas de crédito (07) y notas de débito (08)
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->char('document_type', 2);
            $table->char('serie', 4);
            $table->unsignedInteger('correlativo');
            $table->char('operation_type', 4)->default('0101');
            $table->date('issue_date');
            $table->time('issue_time');
            $table->date('due_date')->nullable();
            $table->char('currency', 3)->default('PEN');
            $table->string('external_id', 100)->nullable(); // id del sistema que consume la API

            // Cliente / adquiriente
            $table->string('client_doc_type', 1);
            $table->string('client_doc_number', 15);
            $table->string('client_name');
            $table->string('client_address')->nullable();
            $table->string('client_email')->nullable();

            // Forma de pago
            $table->string('payment_method', 10)->default('Contado'); // Contado | Credito
            $table->json('installments')->nullable();

            // Totales
            $table->decimal('op_gravadas', 14, 2)->default(0);
            $table->decimal('op_exoneradas', 14, 2)->default(0);
            $table->decimal('op_inafectas', 14, 2)->default(0);
            $table->decimal('op_exportacion', 14, 2)->default(0);
            $table->decimal('op_gratuitas', 14, 2)->default(0);
            $table->decimal('igv_gratuitas', 14, 2)->default(0);
            $table->decimal('igv', 14, 2)->default(0);
            $table->decimal('icbper', 14, 2)->default(0);
            $table->decimal('total_taxes', 14, 2)->default(0);
            $table->decimal('sale_value', 14, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);

            $table->json('detraction')->nullable();
            $table->json('legends')->nullable();
            $table->json('related_documents')->nullable(); // guías u otros relacionados
            $table->text('observations')->nullable();

            // Notas de crédito / débito
            $table->foreignId('affected_document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->char('affected_document_type', 2)->nullable();
            $table->string('affected_document_number', 13)->nullable();
            $table->char('note_reason_code', 2)->nullable();
            $table->string('note_reason_description')->nullable();

            // Estado SUNAT
            $table->string('status', 20)->default('registered')->index();
            $table->string('sunat_code', 10)->nullable();
            $table->text('sunat_description')->nullable();
            $table->json('sunat_notes')->nullable();
            $table->string('hash', 100)->nullable();
            $table->string('xml_path')->nullable();
            $table->string('cdr_path')->nullable();
            $table->unsignedSmallInteger('send_attempts')->default(0);
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            $table->unique(['company_id', 'document_type', 'serie', 'correlativo'], 'documents_number_unique');
            $table->index(['company_id', 'issue_date']);
            $table->index(['company_id', 'external_id']);
        });

        Schema::create('document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('line');
            $table->string('code', 30)->nullable();
            $table->string('sunat_code', 20)->nullable();
            $table->text('description');
            $table->string('unit', 5)->default('NIU');
            $table->decimal('quantity', 18, 6);
            $table->decimal('unit_value', 22, 10);   // valor unitario sin impuestos
            $table->decimal('unit_price', 22, 10);   // precio unitario con impuestos
            $table->decimal('free_value', 22, 10)->default(0); // valor referencial (gratuitos)
            $table->decimal('discount', 14, 2)->default(0);
            $table->char('igv_affectation', 2)->default('10');
            $table->decimal('igv_percent', 5, 2)->default(18);
            $table->decimal('base_igv', 14, 2)->default(0);
            $table->decimal('igv', 14, 2)->default(0);
            $table->decimal('icbper', 14, 2)->default(0);
            $table->decimal('icbper_factor', 8, 2)->default(0);
            $table->decimal('total_taxes', 14, 2)->default(0);
            $table->decimal('sale_value', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_items');
        Schema::dropIfExists('documents');
    }
};
