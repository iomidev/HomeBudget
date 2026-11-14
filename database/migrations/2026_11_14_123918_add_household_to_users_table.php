<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Existing users each get their own household and become its owner,
     * after which every user is required to belong to a household.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('household_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('member')->after('household_id');
        });

        DB::table('users')->whereNull('household_id')->orderBy('id')->each(function (object $user) {
            $householdId = DB::table('households')->insertGetId([
                'name' => $user->name."'s household",
                'currency' => 'EUR',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('users')->where('id', $user->id)->update([
                'household_id' => $householdId,
                'role' => 'owner',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('household_id')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Households created by the backfill are left in place.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('household_id');
            $table->dropColumn('role');
        });
    }
};
