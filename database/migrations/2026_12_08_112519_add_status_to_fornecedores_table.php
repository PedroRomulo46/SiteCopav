<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('fornecedores', function (Blueprint $table) {
            if (! Schema::hasColumn('fornecedores', 'status')) {
                $table->string('status', 20)->default('pendente')->after('descricao');
            }

            if (! Schema::hasColumn('fornecedores', 'motivo_rejeicao')) {
                $table->text('motivo_rejeicao')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fornecedores', function (Blueprint $table) {
            if (Schema::hasColumn('fornecedores', 'motivo_rejeicao')) {
                $table->dropColumn('motivo_rejeicao');
            }
        });
    }
};