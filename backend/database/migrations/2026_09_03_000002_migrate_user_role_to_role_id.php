<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('password')->constrained()->nullOnDelete();
        });

        $adminRole = DB::table('roles')->where('slug', 'admin')->first();
        $userRole = DB::table('roles')->where('slug', 'user')->first();

        if ($adminRole && $userRole) {
            DB::table('users')->where('role', 'admin')->update(['role_id' => $adminRole->id]);
            DB::table('users')->where('role', '!=', 'admin')->orWhereNull('role')->update(['role_id' => $userRole->id]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->after('password');
        });

        $adminRole = DB::table('roles')->where('slug', 'admin')->first();

        if ($adminRole) {
            DB::table('users')->where('role_id', $adminRole->id)->update(['role' => 'admin']);
            DB::table('users')->where('role_id', '!=', $adminRole->id)->update(['role' => 'user']);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn('role_id');
        });
    }
};
