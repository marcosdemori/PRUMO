<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automation_settings', function (Blueprint $table) {
            $table->string('connector_type', 30)->default('standard_webhook')->after('delivery_mode');
            $table->string('api_auth_type', 20)->default('bearer')->after('webhook_token');
            $table->string('api_auth_header', 80)->nullable()->after('api_auth_type');
            $table->string('api_instance_id', 190)->nullable()->after('api_auth_header');
            $table->string('api_instance_field', 80)->nullable()->after('api_instance_id');
            $table->string('api_send_path', 255)->nullable()->after('api_instance_field');
            $table->string('api_status_path', 255)->nullable()->after('api_send_path');
            $table->string('api_phone_field', 80)->default('number')->after('api_status_path');
            $table->string('api_message_field', 80)->default('body')->after('api_phone_field');
            $table->string('api_reference_field', 80)->default('externalKey')->after('api_message_field');
            $table->string('official_phone_number_id', 190)->nullable()->after('api_reference_field');
            $table->string('official_api_version', 20)->default('v23.0')->after('official_phone_number_id');
            $table->string('official_template_language', 15)->default('pt_BR')->after('official_api_version');
            $table->json('official_templates')->nullable()->after('official_template_language');
        });
    }

    public function down(): void
    {
        Schema::table('automation_settings', function (Blueprint $table) {
            $table->dropColumn([
                'connector_type', 'api_auth_type', 'api_auth_header', 'api_instance_id', 'api_instance_field',
                'api_send_path', 'api_status_path', 'api_phone_field', 'api_message_field', 'api_reference_field',
                'official_phone_number_id', 'official_api_version', 'official_template_language', 'official_templates',
            ]);
        });
    }
};
