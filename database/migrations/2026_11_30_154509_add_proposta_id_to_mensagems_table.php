<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mensagems') || Schema::hasColumn('mensagems', 'proposta_id')) {
            return;
        }

        Schema::table('mensagems', function (Blueprint $table) {
            $table->foreignId('proposta_id')
                ->nullable()
                ->after('assunto_chat_id')
                ->constrained('propostas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('mensagems') || ! Schema::hasColumn('mensagems', 'proposta_id')) {
            return;
        }

        Schema::table('mensagems', function (Blueprint $table) {
            $table->dropForeign(['proposta_id']);
            $table->dropColumn('proposta_id');
        });
    }
};