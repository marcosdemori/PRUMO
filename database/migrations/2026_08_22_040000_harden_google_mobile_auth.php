<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_app_accounts', function (Blueprint $table) {
            $table->dropUnique('client_app_accounts_google_id_unique');
            $table->unique(['company_id', 'google_id'], 'client_app_company_google_unique');
        });

        Schema::table('mobile_access_codes', function (Blueprint $table) {
            $table->index('code_hash', 'mobile_access_code_hash_idx');
        });
    }

    public function down(): void
    {
        Schema::table('mobile_access_codes', function (Blueprint $table) {
            $table->dropIndex('mobile_access_code_hash_idx');
        });

        Schema::table('client_app_accounts', function (Blueprint $table) {
            $table->dropUnique('client_app_company_google_unique');
            $table->unique('google_id', 'client_app_accounts_google_id_unique');
        });
    }
};
