<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faculties', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique();
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('faculty_id')->nullable()->constrained()->nullOnDelete(); // null = fasilitas bersama
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('drop_points', function (Blueprint $t) {
            $t->id();
            $t->foreignId('faculty_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('type', 20)->default('fakultas');
            $t->string('qr_token', 32)->unique();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->boolean('is_valuable')->default(false); // barang berharga: ciri rahasia wajib
            $t->unsignedSmallInteger('retention_days')->default(90);
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('drop_point_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role', 12); // admin | satpam | pimpinan
            $t->boolean('is_active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        foreach (['sessions', 'users', 'categories', 'drop_points', 'locations', 'faculties'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
