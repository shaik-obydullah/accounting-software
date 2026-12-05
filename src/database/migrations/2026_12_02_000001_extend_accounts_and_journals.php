<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('report_group')->nullable()->after('financial_statement_classification');
            $table->string('cash_flow_classification')->nullable()->after('report_group');
            $table->boolean('is_system')->default(false)->after('is_active');
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->string('reference')->nullable()->after('description');
            $table->string('status')->default('posted')->after('kind');
            $table->timestamp('posted_at')->nullable()->after('status');
            $table->foreignId('approved_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->foreignId('reverses_id')->nullable()->after('approved_by')->constrained('journal_entries')->nullOnDelete();

            $table->string('source_type')->nullable()->change();
            $table->unsignedBigInteger('source_id')->nullable()->change();

            $table->index(['status', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['reverses_id']);
            $table->dropIndex(['status', 'date']);
            $table->dropColumn(['reference', 'status', 'posted_at', 'approved_by', 'reverses_id']);
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['report_group', 'cash_flow_classification', 'is_system']);
        });
    }
};
