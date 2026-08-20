<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('google_id', 191)->nullable()->unique('users_google_id_unique')->after('email_verified_at');
            $table->string('google_avatar_url', 500)->nullable()->after('google_id');
            $table->timestamp('google_linked_at')->nullable()->after('google_avatar_url');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_google_id_unique');
            $table->dropColumn(['google_id', 'google_avatar_url', 'google_linked_at']);
        });
    }
};
