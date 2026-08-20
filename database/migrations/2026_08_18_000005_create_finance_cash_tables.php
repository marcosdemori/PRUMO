<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('opened_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('closed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->decimal('expected_cash_balance', 12, 2)->nullable();
            $table->decimal('counted_cash_balance', 12, 2)->nullable();
            $table->decimal('difference_amount', 12, 2)->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'branch_id', 'status']);
            $table->index(['company_id', 'opened_at']);
        });

        Schema::create('financial_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['receivable', 'payable']);
            $table->string('category', 80)->nullable();
            $table->string('description', 180);
            $table->decimal('amount', 12, 2);
            $table->date('due_date');
            $table->enum('status', ['pending', 'paid', 'cancelled'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->enum('payment_method', ['cash', 'pix', 'debit_card', 'credit_card', 'bank_transfer', 'other'])->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('paid_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'type', 'status', 'due_date']);
            $table->index(['company_id', 'paid_at']);
        });

        Schema::create('commission_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('professional_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'pix', 'bank_transfer', 'other']);
            $table->string('reference', 120)->nullable();
            $table->timestamp('paid_at');
            $table->text('notes')->nullable();
            $table->foreignId('paid_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['company_id', 'professional_id', 'paid_at']);
        });

        Schema::create('commission_payment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commission_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('commission_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cash_register_id')->constrained()->cascadeOnDelete();
            $table->enum('direction', ['in', 'out']);
            $table->enum('type', ['opening', 'sale', 'supply', 'withdrawal', 'expense', 'receivable', 'commission']);
            $table->decimal('amount', 12, 2);
            $table->string('description', 180);
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('financial_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('commission_payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['cash_register_id', 'created_at']);
            $table->index(['company_id', 'created_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('cash_register_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
        });

        Schema::table('commissions', function (Blueprint $table) {
            $table->foreignId('commission_payment_id')->nullable()->after('status')->constrained()->nullOnDelete();
        });

        // Aberturas históricas não são inventadas. Pagamentos v0.3 continuam válidos,
        // porém ficam sem cash_register_id até a operação passar pela v0.4.
        DB::table('commissions')->where('status', 'paid')->whereNull('paid_at')->update(['paid_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('commissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('commission_payment_id');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_register_id');
        });
        Schema::dropIfExists('cash_movements');
        Schema::dropIfExists('commission_payment_items');
        Schema::dropIfExists('commission_payments');
        Schema::dropIfExists('financial_entries');
        Schema::dropIfExists('cash_registers');
    }
};
