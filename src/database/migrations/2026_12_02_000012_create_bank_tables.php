<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('account_id')->constrained('accounts');
            $table->string('type')->default('bank');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('account_id');
        });

        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained('bank_accounts');
            $table->date('date');
            $table->string('direction');
            $table->decimal('amount', 15, 2);
            $table->foreignId('contra_account_id')->constrained('accounts');
            $table->string('reference')->nullable();
            $table->string('description');
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->boolean('reconciled')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['bank_account_id', 'date']);
        });

        Schema::create('bank_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_account_id')->constrained('bank_accounts');
            $table->date('date');
            $table->decimal('amount', 15, 2)->comment('Signed: positive is money in, negative is money out');
            $table->string('reference')->nullable();
            $table->string('description')->nullable();
            $table->string('hash', 64);
            $table->string('bank_ref')->nullable();
            $table->foreignId('matched_transaction_id')->nullable()->constrained('bank_transactions')->nullOnDelete();
            $table->boolean('reconciled')->default(false);
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->unique(['bank_account_id', 'hash']);
            $table->index(['bank_account_id', 'reconciled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_lines');
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('bank_accounts');
    }
};
