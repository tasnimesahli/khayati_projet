<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->unique()->constrained('users')->cascadeOnDelete();
            foreach (['chest', 'waist', 'hips', 'shoulders', 'sleeve', 'neck', 'length'] as $field) {
                $table->decimal($field, 6, 2)->nullable();
            }
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tailor_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tailor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('linked_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('gender', 20)->nullable();
            // CRM measurements are preserved as free text exactly as entered (plan D6).
            foreach (['shoulders', 'chest', 'waist', 'hips', 'sleeves', 'neck', 'total_length'] as $field) {
                $table->string($field, 50)->nullable();
            }
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['tailor_id', 'name']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            $checks = collect(['chest', 'waist', 'hips', 'shoulders', 'sleeve', 'neck', 'length'])
                ->map(fn ($c) => "ADD CONSTRAINT chk_measurements_{$c} CHECK ({$c} IS NULL OR ({$c} > 0 AND {$c} < 400))")
                ->implode(', ');
            DB::statement("ALTER TABLE measurements {$checks}");
            DB::statement("ALTER TABLE tailor_clients ADD CONSTRAINT chk_tailor_client_gender CHECK (gender IS NULL OR gender IN ('female','male','other','prefer_not_say'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tailor_clients');
        Schema::dropIfExists('measurements');
    }
};
