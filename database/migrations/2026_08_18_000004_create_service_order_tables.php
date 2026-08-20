<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('checked_in_at')->nullable()->after('booking_source');
            $table->timestamp('service_started_at')->nullable()->after('checked_in_at');
            $table->timestamp('service_completed_at')->nullable()->after('service_started_at');
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('sku', 80)->nullable();
            $table->decimal('sale_price', 10, 2);
            $table->decimal('cost_price', 10, 2)->default(0);
            $table->decimal('stock_quantity', 12, 3)->default(0);
            $table->decimal('minimum_stock', 12, 3)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['company_id', 'active']);
            $table->unique(['company_id', 'sku']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['open', 'closed', 'cancelled'])->default('open');
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->decimal('total', 10, 2)->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'status', 'created_at']);
            $table->index(['professional_id', 'closed_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->enum('item_type', ['service', 'product']);
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->decimal('quantity', 10, 3)->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_price', 10, 2);
            $table->timestamps();
            $table->index(['order_id', 'item_type']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->enum('method', ['cash', 'pix', 'debit_card', 'credit_card', 'other']);
            $table->decimal('amount', 10, 2);
            $table->string('reference', 120)->nullable();
            $table->timestamp('paid_at');
            $table->foreignId('received_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'paid_at']);
            $table->index(['order_id', 'method']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['initial', 'adjustment', 'sale', 'reversal']);
            $table->decimal('quantity', 12, 3);
            $table->decimal('balance_after', 12, 3);
            $table->string('reason', 180)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['product_id', 'created_at']);
            $table->index(['company_id', 'created_at']);
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->enum('calculation_type', ['percentage', 'fixed']);
            $table->decimal('calculation_value', 10, 2);
            $table->decimal('base_amount', 10, 2);
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'paid'])->default('pending');
            $table->timestamp('generated_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['professional_id', 'status', 'generated_at']);
            $table->index(['company_id', 'generated_at']);
        });

        // Preserva faturamento histórico já marcado como concluído na v0.2.
        DB::table('appointments')
            ->where('status', 'completed')
            ->orderBy('id')
            ->chunkById(200, function ($appointments) {
                foreach ($appointments as $appointment) {
                    $exists = DB::table('orders')->where('appointment_id', $appointment->id)->exists();
                    if ($exists) {
                        continue;
                    }

                    $orderId = DB::table('orders')->insertGetId([
                        'company_id' => $appointment->company_id,
                        'branch_id' => $appointment->branch_id,
                        'appointment_id' => $appointment->id,
                        'client_id' => $appointment->client_id,
                        'professional_id' => $appointment->professional_id,
                        'status' => 'closed',
                        'subtotal' => $appointment->price,
                        'total' => $appointment->price,
                        'opened_at' => $appointment->scheduled_at,
                        'closed_at' => $appointment->updated_at ?? now(),
                        'notes' => 'Importado automaticamente da agenda v0.2.',
                        'created_at' => $appointment->created_at ?? now(),
                        'updated_at' => $appointment->updated_at ?? now(),
                    ]);

                    $serviceName = DB::table('services')->where('id', $appointment->service_id)->value('name') ?? 'Serviço';
                    $orderItemId = DB::table('order_items')->insertGetId([
                        'company_id' => $appointment->company_id,
                        'order_id' => $orderId,
                        'item_type' => 'service',
                        'service_id' => $appointment->service_id,
                        'description' => $serviceName,
                        'quantity' => 1,
                        'unit_price' => $appointment->price,
                        'total_price' => $appointment->price,
                        'created_at' => $appointment->created_at ?? now(),
                        'updated_at' => $appointment->updated_at ?? now(),
                    ]);

                    DB::table('payments')->insert([
                        'company_id' => $appointment->company_id,
                        'order_id' => $orderId,
                        'method' => 'other',
                        'amount' => $appointment->price,
                        'reference' => 'Histórico v0.2',
                        'paid_at' => $appointment->updated_at ?? now(),
                        'created_at' => $appointment->updated_at ?? now(),
                        'updated_at' => $appointment->updated_at ?? now(),
                    ]);

                    DB::table('appointments')->where('id', $appointment->id)->update([
                        'service_started_at' => $appointment->scheduled_at,
                        'service_completed_at' => $appointment->updated_at ?? now(),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('commissions');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['checked_in_at', 'service_started_at', 'service_completed_at']);
        });
    }
};
