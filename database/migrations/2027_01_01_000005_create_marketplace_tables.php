<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tailoring_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tailor_id')->constrained('users')->cascadeOnDelete();
            $table->text('description');
            $table->enum('status', ['pending', 'accepted', 'declined'])->default('pending');
            // Preserved legacy column only; no AI feature in scope.
            $table->string('ai_image_path')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index('client_id');
            $table->index(['tailor_id', 'status']);
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tailor_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index('client_id');
            $table->index(['tailor_id', 'created_at']);
            // No unique(client_id, tailor_id): legacy duplicates are preserved;
            // ReviewService enforces one new review per client per tailor.
        });

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tailor_id')->constrained('users')->cascadeOnDelete();
            $table->string('image_path');
            $table->string('title', 150)->nullable();
            $table->string('caption')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['tailor_id', 'sort_order']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE reviews ADD CONSTRAINT chk_reviews_stars CHECK (stars BETWEEN 1 AND 5)');
            DB::statement('ALTER TABLE tailoring_requests ADD CONSTRAINT chk_requests_distinct_users CHECK (client_id <> tailor_id)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolio_items');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('tailoring_requests');
    }
};
