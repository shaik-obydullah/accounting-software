<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->date('date');
            $table->date('due_date')->nullable();
            $table->string('status')->default('draft');
            $table->string('channel')->default('direct');
            $table->string('currency', 3)->default('GBP');
            $table->decimal('fx_rate', 16, 8)->default(1);
            $table->decimal('net', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('gross', 15, 2)->default(0);
            $table->string('external_id')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['channel', 'external_id']);
            $table->index(['status', 'date']);
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->decimal('quantity', 15, 3)->default(1);
            $table->decimal('unit_price', 15, 4)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->foreignId('account_id')->constrained('accounts');
            $table->decimal('net', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('gross', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
    }
};
