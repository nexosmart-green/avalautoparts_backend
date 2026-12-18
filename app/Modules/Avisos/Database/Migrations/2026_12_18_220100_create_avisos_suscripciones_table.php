<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A quién le llega cada tipo de aviso interno (modelo de datos §4.3): a una persona, a todas las de un rol o a
 * todas las que tienen un permiso. Cubre "a quién se avisa un intento fuera de horario" (§5.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos_suscripciones', function (Blueprint $table): void {
            $table->id();
            $table->uuid()->unique();
            $table->string('tipo_aviso', 48);
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('rol_id')->nullable()->constrained('roles')->cascadeOnDelete()->restrictOnUpdate();
            $table->foreignId('permiso_id')->nullable()->constrained('permisos')->restrictOnDelete()->restrictOnUpdate();
            $table->datetimes();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->unique(['tipo_aviso', 'user_id']);
            $table->unique(['tipo_aviso', 'rol_id']);
            $table->unique(['tipo_aviso', 'permiso_id']);
        });

        DB::statement('ALTER TABLE avisos_suscripciones ADD CONSTRAINT chk_aviso_suscripcion_uno CHECK ((user_id IS NOT NULL) + (rol_id IS NOT NULL) + (permiso_id IS NOT NULL) = 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_suscripciones');
    }
};
