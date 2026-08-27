<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_app_verifications', function (Blueprint $table) {
            $table->string('code_hash', 191)->change();
        });
        Schema::table('mobile_access_codes', function (Blueprint $table) {
            $table->string('code_hash', 191)->change();
        });
    }

    public function down(): void
    {
        // Hashes modernos podem ultrapassar 64 caracteres. O rollback mantém
        // 191 para não truncar credenciais temporárias já emitidas.
    }
};
