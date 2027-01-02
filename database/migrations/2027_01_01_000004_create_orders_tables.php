<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('code_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('sequence_key', 50)->unique();
            $table->unsignedBigInteger('next_value')->default(1);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tailor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tailor_client_id')->constrained('tailor_clients')->cascadeOnDelete();
            $table->string('order_code', 20)->unique();
            $table->string('tracking_code', 32)->unique();
            $table->string('clothing_type', 150);
            $table->text('description')->nullable();
            $table->text('measurements_snapshot')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'completed', 'delivered'])->default('pending');
            $table->text('client_comment')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('advance_payment', 10, 2)->default(0);
            // Derived in the database on both MySQL/MariaDB and SQLite; never written by code.
            $table->decimal('balance', 10, 2)->storedAs('price - advance_payment');
            $table->char('currency', 3)->default('MAD');
            $table->date('delivery_date')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['tailor_id', 'status']);
            $table->index(['tailor_id', 'delivery_date']);
            $table->index('tailor_client_id');
        });

        Schema::create('order_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index('order_id');
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_price CHECK (price >= 0), ADD CONSTRAINT chk_orders_advance CHECK (advance_payment >= 0 AND advance_payment <= price)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('code_sequences');
    }
};
