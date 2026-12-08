<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_lead_syncs', function (Blueprint $table) {
            $table->id();

            // Conversación que originó la oportunidad
            $table->foreignId('conversation_id')
                ->constrained()
                ->cascadeOnDelete();

            // ID original del proyecto en WordPress
            // No es una FK porque pertenece a WordPress
            $table->unsignedBigInteger('wordpress_project_id');

            // Identificador único enviado a DBHub
            // Se genera una sola vez por oportunidad
            $table->string('external_id', 100)->unique();

            // ID del registro devuelto por DBHub
            $table->unsignedBigInteger('dbhub_lead_id')
                ->nullable();

            // Estado de sincronización
            $table->string('status', 20)
                ->default('pending')
                ->index();

            // Número de intentos de envío
            $table->unsignedInteger('attempts')
                ->default(0);

            // Fecha de sincronización exitosa
            $table->timestamp('synced_at')
                ->nullable();

            // Último error de comunicación
            $table->text('last_error')
                ->nullable();

            $table->timestamps();

            // Una oportunidad por proyecto en cada conversación
            $table->unique(
                ['conversation_id', 'wordpress_project_id'],
                'crm_sync_conversation_project_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_lead_syncs');
    }
};