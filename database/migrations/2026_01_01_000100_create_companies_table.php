<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('ruc', 11)->unique();
            $table->string('razon_social');
            $table->string('nombre_comercial')->nullable();

            // Domicilio fiscal
            $table->char('ubigeo', 6);
            $table->string('departamento', 60);
            $table->string('provincia', 60);
            $table->string('distrito', 60);
            $table->string('urbanizacion', 100)->nullable();
            $table->string('direccion');
            $table->string('telefono', 30)->nullable();
            $table->string('email')->nullable();

            // Credenciales SUNAT (todas cifradas con APP_KEY)
            $table->enum('environment', ['beta', 'production'])->default('beta');
            $table->string('sol_user', 30)->nullable();
            $table->text('sol_pass')->nullable();
            $table->longText('certificate')->nullable();
            $table->timestamp('certificate_expires_at')->nullable();
            $table->string('gre_client_id')->nullable();
            $table->text('gre_client_secret')->nullable();

            $table->string('logo_path')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->char('code', 4)->default('0000'); // código de establecimiento anexo SUNAT
            $table->string('name');
            $table->char('ubigeo', 6);
            $table->string('departamento', 60);
            $table->string('provincia', 60);
            $table->string('distrito', 60);
            $table->string('urbanizacion', 100)->nullable();
            $table->string('direccion');
            $table->timestamps();

            $table->unique(['company_id', 'code']);
        });

        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->char('document_type', 2);
            $table->char('serie', 4);
            $table->unsignedInteger('correlativo')->default(0); // último número emitido
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'document_type', 'serie']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('companies');
    }
};
