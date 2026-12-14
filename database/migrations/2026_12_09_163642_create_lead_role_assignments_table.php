<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_role_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('lead_id')
                ->constrained('leads')
                ->cascadeOnDelete();

            $table->foreignId('lead_role_id')
                ->constrained('lead_roles')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(
                ['lead_id', 'lead_role_id'],
                'lead_role_assignments_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_role_assignments');
    }
};
