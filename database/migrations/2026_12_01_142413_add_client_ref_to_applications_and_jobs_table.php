<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_postings', function (Blueprint $table) {
            $table->string('client_ref', 64)->nullable()->after('status');
            $table->unique(['provider_id', 'client_ref']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('client_ref', 64)->nullable()->after('status');
            $table->text('note')->nullable()->after('client_ref');
            $table->unique(['student_id', 'client_ref']);
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'client_ref']);
            $table->dropColumn(['client_ref', 'note']);
        });

        Schema::table('job_postings', function (Blueprint $table) {
            $table->dropUnique(['provider_id', 'client_ref']);
            $table->dropColumn('client_ref');
        });
    }
};
