<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('found_items', function (Blueprint $t) {
            $t->id();
            $t->string('code', 16)->unique();
            $t->string('drop_off_token', 6)->unique();
            $t->foreignId('category_id')->constrained();
            $t->foreignId('location_id')->constrained();
            $t->foreignId('drop_point_id')->constrained();
            $t->string('title', 120);
            $t->text('description')->nullable();
            $t->string('brand', 60)->nullable();
            $t->string('color', 30);
            $t->timestamp('found_at')->index();
            $t->string('status', 20)->default('PENDING_DROP_OFF')->index();
            $t->text('hidden_attributes')->nullable(); // terenkripsi
            $t->string('finder_name', 100)->nullable();
            $t->text('finder_contact')->nullable();    // terenkripsi
            $t->string('storage_rack', 30)->nullable();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('received_at')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('item_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('found_item_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->boolean('is_public')->default(true);
            $t->timestamps();
        });

        Schema::create('lost_reports', function (Blueprint $t) {
            $t->id();
            $t->string('code', 16)->unique();
            $t->string('access_token_hash', 64);
            $t->foreignId('category_id')->constrained();
            $t->foreignId('last_location_id')->constrained('locations');
            $t->string('title', 120);
            $t->text('description')->nullable();
            $t->string('brand', 60)->nullable();
            $t->string('color', 30);
            $t->timestamp('lost_at')->index();
            $t->string('contact_name', 100);
            $t->text('contact_info'); // terenkripsi
            $t->string('status', 16)->default('OPEN')->index(); // OPEN | MATCHED | RETURNED
            $t->timestamps();
        });

        Schema::create('matches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lost_report_id')->constrained()->cascadeOnDelete();
            $t->foreignId('found_item_id')->constrained()->cascadeOnDelete();
            $t->decimal('score', 5, 4);
            $t->json('score_detail');
            $t->string('status', 14)->default('SUGGESTED')->index(); // SUGGESTED | CONFIRMED | REJECTED
            $t->string('note', 500)->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['lost_report_id', 'found_item_id']);
        });

        Schema::create('claims', function (Blueprint $t) {
            $t->id();
            $t->string('code', 16)->unique();
            $t->string('access_token_hash', 64);
            $t->foreignId('found_item_id')->constrained();
            $t->foreignId('lost_report_id')->nullable()->constrained()->nullOnDelete();
            $t->string('claimant_name', 100);
            $t->text('claimant_contact');   // terenkripsi
            $t->text('claimed_attributes'); // terenkripsi
            $t->string('status', 30)->default('CLAIM_SUBMITTED')->index();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('verification_note', 500)->nullable();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('handovers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('claim_id')->unique()->constrained();
            $t->foreignId('handed_by')->constrained('users');
            $t->string('claimant_photo_path');
            $t->string('photo_hash', 64);
            $t->string('receipt_hash', 64);
            $t->timestamp('handed_at');
            $t->string('notes', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('disposals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('found_item_id')->unique()->constrained();
            $t->foreignId('disposed_by')->constrained('users');
            $t->string('method', 20); // dimusnahkan | dihibahkan
            $t->string('notes', 500)->nullable();
            $t->timestamp('disposed_at');
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 40)->index();
            $t->string('entity_type', 40)->nullable();
            $t->unsignedBigInteger('entity_id')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'disposals', 'handovers', 'claims', 'matches', 'lost_reports', 'item_photos', 'found_items'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
