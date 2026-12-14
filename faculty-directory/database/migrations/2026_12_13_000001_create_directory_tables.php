<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Tables and keys follow SRS Section 6.1 (Tables 12 to 17). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('university', function (Blueprint $t) {
            $t->id('university_id');
            $t->string('name', 150)->unique();
            $t->string('city', 100)->nullable();
            $t->string('website', 200)->nullable();
        });

        Schema::create('department', function (Blueprint $t) {
            $t->id('department_id');
            $t->string('name', 150);
            $t->unsignedBigInteger('university_id');
            $t->foreign('university_id')->references('university_id')->on('university')->restrictOnDelete();
            $t->unique(['university_id', 'name']);
        });

        Schema::create('faculty', function (Blueprint $t) {
            $t->id('faculty_id');
            $t->string('full_name', 150);
            $t->string('email', 150)->unique();
            $t->string('title', 50)->nullable();
            $t->text('expertise')->nullable();
            $t->string('photo_url', 255)->nullable();
            $t->unsignedBigInteger('department_id');
            $t->foreign('department_id')->references('department_id')->on('department')->restrictOnDelete();
        });

        Schema::create('course', function (Blueprint $t) {
            $t->id('course_id');
            $t->string('code', 20);
            $t->string('name', 150);
            $t->unsignedBigInteger('university_id');
            $t->foreign('university_id')->references('university_id')->on('university')->restrictOnDelete();
            $t->unique(['university_id', 'code']);
        });

        Schema::create('faculty_course', function (Blueprint $t) {
            $t->unsignedBigInteger('faculty_id');
            $t->unsignedBigInteger('course_id');
            $t->primary(['faculty_id', 'course_id']);
            $t->foreign('faculty_id')->references('faculty_id')->on('faculty')->cascadeOnDelete();
            $t->foreign('course_id')->references('course_id')->on('course')->cascadeOnDelete();
        });

        Schema::create('admin', function (Blueprint $t) {
            $t->id('admin_id');
            $t->string('username', 50)->unique();
            $t->string('password_hash', 255);
        });
    }

    public function down(): void
    {
        foreach (['faculty_course', 'faculty', 'course', 'department', 'university', 'admin'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
