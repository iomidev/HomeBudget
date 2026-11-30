<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The unique (household_id, parent_id, name) index also serves the
     * household_id foreign key. MySQL treats NULL parent_ids as distinct, so
     * unique top-level names are checked in the Form Request.
     *
     * parent_id cascades so that deleting a household (which cascades its
     * categories) is not blocked by subcategories. The rule that a main
     * category with subcategories cannot be deleted lives in CategoryPolicy.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->cascadeOnDelete();
            $table->string('name');
            $table->string('type');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['household_id', 'type']);
            $table->unique(['household_id', 'parent_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
