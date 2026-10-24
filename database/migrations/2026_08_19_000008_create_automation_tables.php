<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CLIENT_MARKETING_INDEX = 'clients_company_marketing_idx';
    private const LEGACY_CLIENT_MARKETING_INDEX = 'clients_company_id_marketing_opt_in_index';
    private const WAITLIST_STATUS_DATES_INDEX = 'waitlist_company_status_dates_idx';
    private const OUTBOX_COMPANY_STATUS_INDEX = 'message_outbox_company_status_schedule_idx';
    private const OUTBOX_APPOINTMENT_TYPE_INDEX = 'message_outbox_appointment_type_idx';

    public function up(): void
    {
        $this->ensureClientMarketingFields();
        $this->ensureAutomationSettingsTable();
        $this->ensureWaitlistTable();
        $this->seedAutomationSettings();
        $this->ensureMessageOutboxTable();
    }

    private function ensureClientMarketingFields(): void
    {
        if (! Schema::hasColumn('clients', 'marketing_opt_in')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->boolean('marketing_opt_in')->default(false)->after('notes');
            });
        }

        if (! Schema::hasColumn('clients', 'marketing_opt_in_at')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->timestamp('marketing_opt_in_at')->nullable()->after('marketing_opt_in');
            });
        }

        if (! Schema::hasColumn('clients', 'marketing_opt_out_at')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->timestamp('marketing_opt_out_at')->nullable()->after('marketing_opt_in_at');
            });
        }

        if (! $this->indexExists('clients', self::CLIENT_MARKETING_INDEX)
            && ! $this->indexExists('clients', self::LEGACY_CLIENT_MARKETING_INDEX)) {
            Schema::table('clients', function (Blueprint $table) {
                $table->index(['company_id', 'marketing_opt_in'], self::CLIENT_MARKETING_INDEX);
            });
        }
    }

    private function ensureAutomationSettingsTable(): void
    {
        if (Schema::hasTable('automation_settings')) {
            return;
        }

        Schema::create('automation_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(true);
            $table->boolean('confirmation_enabled')->default(true);
            $table->boolean('reminder_24h_enabled')->default(true);
            $table->boolean('reminder_2h_enabled')->default(true);
            $table->boolean('recovery_enabled')->default(true);
            $table->boolean('birthday_enabled')->default(true);
            $table->boolean('waitlist_enabled')->default(true);
            $table->unsignedSmallInteger('client_cancel_min_hours')->default(2);
            $table->enum('delivery_mode', ['manual', 'webhook'])->default('manual');
            $table->string('webhook_url', 500)->nullable();
            $table->text('webhook_token')->nullable();
            $table->text('confirmation_template')->nullable();
            $table->text('reminder_template')->nullable();
            $table->text('recovery_template')->nullable();
            $table->text('birthday_template')->nullable();
            $table->text('waitlist_template')->nullable();
            $table->timestamps();
        });
    }

    private function ensureWaitlistTable(): void
    {
        if (! Schema::hasTable('waitlist_entries')) {
            Schema::create('waitlist_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('client_id')->constrained()->cascadeOnDelete();
                $table->foreignId('service_id')->constrained()->restrictOnDelete();
                $table->foreignId('professional_id')->nullable()->constrained()->nullOnDelete();
                $table->date('desired_from');
                $table->date('desired_until');
                $table->enum('day_period', ['any', 'morning', 'afternoon', 'evening'])->default('any');
                $table->enum('status', ['waiting', 'contacted', 'booked', 'cancelled', 'expired'])->default('waiting');
                $table->unsignedSmallInteger('priority')->default(0);
                $table->text('notes')->nullable();
                $table->timestamp('last_contacted_at')->nullable();
                $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamps();
                $table->index(
                    ['company_id', 'status', 'desired_from', 'desired_until'],
                    self::WAITLIST_STATUS_DATES_INDEX
                );
            });

            return;
        }

        if (! $this->indexExists('waitlist_entries', self::WAITLIST_STATUS_DATES_INDEX)) {
            Schema::table('waitlist_entries', function (Blueprint $table) {
                $table->index(
                    ['company_id', 'status', 'desired_from', 'desired_until'],
                    self::WAITLIST_STATUS_DATES_INDEX
                );
            });
        }
    }

    private function seedAutomationSettings(): void
    {
        DB::table('companies')->select('id')->orderBy('id')->chunkById(200, function ($companies) {
            foreach ($companies as $company) {
                DB::table('automation_settings')->insertOrIgnore([
                    'company_id' => $company->id,
                    'enabled' => true,
                    'confirmation_enabled' => true,
                    'reminder_24h_enabled' => true,
                    'reminder_2h_enabled' => true,
                    'recovery_enabled' => true,
                    'birthday_enabled' => true,
                    'waitlist_enabled' => true,
                    'client_cancel_min_hours' => 2,
                    'delivery_mode' => 'manual',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }, 'id');
    }

    private function ensureMessageOutboxTable(): void
    {
        if (Schema::hasTable('message_outbox')) {
            return;
        }

        Schema::create('message_outbox', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('waitlist_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['confirmation', 'reminder_24h', 'reminder_2h', 'recovery', 'birthday', 'waitlist', 'conversation']);
            $table->enum('channel', ['whatsapp'])->default('whatsapp');
            $table->enum('delivery_mode', ['manual', 'webhook'])->default('manual');
            $table->enum('status', ['pending', 'sending', 'sent', 'failed', 'cancelled'])->default('pending');
            $table->string('recipient', 40);
            $table->text('message');
            $table->timestamp('scheduled_for');
            $table->timestamp('attempted_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('dedupe_key', 190)->unique();
            $table->json('context')->nullable();
            $table->text('provider_response')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'status', 'scheduled_for'], self::OUTBOX_COMPANY_STATUS_INDEX);
            $table->index(['appointment_id', 'type'], self::OUTBOX_APPOINTMENT_TYPE_INDEX);
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        if (DB::getDriverName() === 'sqlite') {
            $indexes = DB::select("PRAGMA index_list('{$table}')");
            foreach ($indexes as $idx) {
                if (($idx->name ?? null) === $index) {
                    return true;
                }
            }

            return false;
        }

        $row = DB::selectOne(
            'SELECT 1 AS present FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            [$table, $index]
        );

        return $row !== null;
    }

    public function down(): void
    {
        Schema::dropIfExists('message_outbox');
        Schema::dropIfExists('waitlist_entries');
        Schema::dropIfExists('automation_settings');

        if (! Schema::hasTable('clients')) {
            return;
        }

        if ($this->indexExists('clients', self::CLIENT_MARKETING_INDEX)) {
            Schema::table('clients', fn (Blueprint $table) => $table->dropIndex(self::CLIENT_MARKETING_INDEX));
        }

        if ($this->indexExists('clients', self::LEGACY_CLIENT_MARKETING_INDEX)) {
            Schema::table('clients', fn (Blueprint $table) => $table->dropIndex(self::LEGACY_CLIENT_MARKETING_INDEX));
        }

        $columns = array_values(array_filter(
            ['marketing_opt_in', 'marketing_opt_in_at', 'marketing_opt_out_at'],
            fn (string $column): bool => Schema::hasColumn('clients', $column)
        ));

        if ($columns !== []) {
            Schema::table('clients', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }
};
