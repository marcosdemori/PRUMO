<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->boolean('is_walk_in')->default(false)->after('notes');
            $table->string('booking_source', 30)->default('admin')->after('is_walk_in');
        });

        Schema::create('professional_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->boolean('is_working')->default(true);
            $table->timestamps();
            $table->unique(['professional_id', 'weekday']);
            $table->index(['company_id', 'weekday']);
        });

        Schema::create('schedule_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason')->nullable();
            $table->timestamps();
            $table->index(['professional_id', 'starts_at', 'ends_at']);
            $table->index(['company_id', 'starts_at']);
        });

        Schema::create('appointment_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('source', 30)->default('manual');
            $table->timestamps();
            $table->index(['appointment_id', 'created_at']);
        });


        $now = now();
        DB::table('professionals')->select(['id', 'company_id'])->chunkById(200, function ($professionals) use ($now) {
            $rows = [];
            foreach ($professionals as $professional) {
                foreach (range(0, 6) as $weekday) {
                    $isWorking = $weekday !== 0;
                    $rows[] = [
                        'company_id' => $professional->company_id,
                        'professional_id' => $professional->id,
                        'weekday' => $weekday,
                        'start_time' => $isWorking ? '09:00:00' : null,
                        'end_time' => $isWorking ? ($weekday === 6 ? '17:00:00' : '19:00:00') : null,
                        'is_working' => $isWorking,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            if ($rows !== []) {
                DB::table('professional_schedules')->insert($rows);
            }
        });

        DB::table('appointments')->select(['id', 'company_id', 'status', 'created_at'])->chunkById(500, function ($appointments) use ($now) {
            $rows = [];
            foreach ($appointments as $appointment) {
                $rows[] = [
                    'company_id' => $appointment->company_id,
                    'appointment_id' => $appointment->id,
                    'changed_by_user_id' => null,
                    'from_status' => null,
                    'to_status' => $appointment->status,
                    'source' => 'migration',
                    'created_at' => $appointment->created_at ?? $now,
                    'updated_at' => $appointment->created_at ?? $now,
                ];
            }
            if ($rows !== []) {
                DB::table('appointment_status_history')->insert($rows);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_status_history');
        Schema::dropIfExists('schedule_blocks');
        Schema::dropIfExists('professional_schedules');
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['is_walk_in', 'booking_source']);
        });
    }
};
