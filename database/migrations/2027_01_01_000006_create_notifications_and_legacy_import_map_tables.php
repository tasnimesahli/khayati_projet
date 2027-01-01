<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Laravel database notifications (in-app only; no mail/SMS channels).
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_notifiable_read_index');
        });

        // Staging-only importer bookkeeping; not a product feature.
        Schema::create('legacy_import_map', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20);
            $table->string('entity', 60);
            $table->string('legacy_id', 64);
            $table->unsignedBigInteger('new_id')->nullable();
            $table->char('row_checksum', 64)->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();
            $table->unique(['source', 'entity', 'legacy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_import_map');
        Schema::dropIfExists('notifications');
    }
};
