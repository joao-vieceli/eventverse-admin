<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->timestamp('refunded_at')->nullable()->after('paid_at');
            $table->string('refund_reason')->nullable()->after('refunded_at');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->after('used_at');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['refunded_at', 'refund_reason']);
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('cancelled_at');
        });
    }
};
