<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('isbn', 32)->nullable()->unique()->after('author');
            $table->string('publisher')->nullable()->after('isbn');
            $table->text('synopsis')->nullable()->after('publisher');
            $table->timestamp('archived_at')->nullable()->after('cover');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropUnique(['isbn']);
            $table->dropColumn(['isbn', 'publisher', 'synopsis', 'archived_at']);
        });
    }
};
