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
        if (! Schema::hasColumn('books', 'synopsis')) {
            Schema::table('books', function (Blueprint $table) {
                $table->text('synopsis')->nullable()->after('publisher');
            });
        }
        if (! Schema::hasColumn('books', 'read_url')) {
            Schema::table('books', function (Blueprint $table) {
                $table->string('read_url')->nullable()->after('synopsis');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            if (Schema::hasColumn('books', 'read_url')) {
                $table->dropColumn('read_url');
            }
        });
    }
};
