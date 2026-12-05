<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->date('date');
            $table->string('vendor');
            $table->foreignId('category_account_id')->constrained('accounts');
            $table->foreignId('payment_account_id')->constrained('accounts');
            $table->decimal('net', 15, 2);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('gross', 15, 2);
            $table->boolean('tax_recoverable')->default(true);
            $table->string('description')->nullable();
            $table->foreignId('journal_entry_id')->nullable()->constrained('journal_entries')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
