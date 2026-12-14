<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_submissions', function (Blueprint $table) {
            $table->id();

            // Contacto relacionado
            $table->foreignId('lead_id')
                ->constrained('leads')
                ->restrictOnDelete();

            // Información del formulario
            $table->string('source', 100);
            $table->string('form_id', 100)->nullable();

            // Interés comercial
            $table->string('intent', 100);
            $table->string('project_code', 100)->nullable();
            $table->string('property_type', 100)->nullable();

            // Respuestas dinámicas del tour
            $table->json('answers')->nullable();

            // Consentimientos
            $table->boolean('privacy_policy')->default(false);
            $table->boolean('terms_and_conditions')->default(false);
            $table->timestamp('accepted_at')->nullable();

            // Procedencia y campañas
            $table->text('landing_page')->nullable();
            $table->json('utm')->nullable();

            // Identificación en DBHub
            $table->string('external_id', 100)->unique();
            $table->string('dbhub_lead_id', 100)->nullable();

            // Estado de sincronización
            $table->string('sync_status', 20)->default('pending');
            $table->unsignedInteger('sync_attempts')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->text('last_sync_error')->nullable();

            $table->timestamps();

            // Índices de consulta
            $table->index(['lead_id', 'created_at']);
            $table->index('sync_status');
            $table->index(['source', 'intent']);
            $table->index('project_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_submissions');
    }
};
