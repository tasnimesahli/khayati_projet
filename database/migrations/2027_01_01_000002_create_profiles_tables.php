<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tailor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('shop_name', 150)->nullable();
            $table->string('city', 100)->index();
            $table->string('specialty', 150)->nullable()->index();
            $table->text('bio')->nullable();
            $table->decimal('average_rating', 3, 2)->nullable();
            $table->unsignedInteger('reviews_count')->default(0);
            $table->timestamps();
        });

        Schema::create('client_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('address')->nullable();
            $table->string('gender', 20)->nullable();
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE client_profiles ADD CONSTRAINT chk_client_gender CHECK (gender IS NULL OR gender IN ('female','male','other','prefer_not_say'))");
            DB::statement('ALTER TABLE tailor_profiles ADD CONSTRAINT chk_tailor_rating CHECK (average_rating IS NULL OR (average_rating >= 0 AND average_rating <= 5))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_profiles');
        Schema::dropIfExists('tailor_profiles');
    }
};
