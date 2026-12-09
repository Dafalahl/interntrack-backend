<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->string('full_name')->nullable();
            $table->string('headline')->nullable();
            $table->text('bio')->nullable();
            $table->string('university')->nullable();
            $table->string('major')->nullable();
            $table->text('skills')->nullable();
            $table->string('availability')->nullable();
            $table->string('portfolio_url')->nullable();
            $table->string('phone')->nullable();
            $table->string('city')->nullable();
            $table->string('photo_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'full_name', 'headline', 'bio', 'university', 'major',
                'skills', 'availability', 'portfolio_url', 'phone', 'city', 'photo_url',
            ]);
        });
    }
};