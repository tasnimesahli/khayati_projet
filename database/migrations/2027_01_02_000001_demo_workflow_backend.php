<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Approved interface-demo workflow (2027-01-01): complete request form,
 * request -> order conversion, pending edit/cancel, order modification
 * requests, client contact sync, verified reviews, notification/privacy
 * preferences. Additive only; legacy data and columns are preserved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 80)->nullable()->after('name');
            $table->string('last_name', 80)->nullable()->after('first_name');
            $table->string('city', 100)->nullable()->after('phone');
            // Notification preferences (default: current behaviour, all on).
            $table->boolean('notify_requests')->default(true);
            $table->boolean('notify_reviews')->default(true);
            $table->boolean('notify_orders')->default(true);
            // Public-profile privacy toggles (default: current behaviour, visible).
            $table->boolean('show_phone')->default(false); // raw phone was hidden before
            $table->boolean('show_whatsapp')->default(true);
            $table->boolean('show_call')->default(true);
            $table->boolean('show_city')->default(true);
        });

        // Backfill first/last name from the existing single name field.
        DB::table('users')->orderBy('id')->chunkById(200, function ($users) {
            foreach ($users as $user) {
                $parts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];
                DB::table('users')->where('id', $user->id)->update([
                    'first_name' => $parts[0] ?? null,
                    'last_name' => $parts[1] ?? null,
                ]);
            }
        });

        Schema::table('tailor_profiles', function (Blueprint $table) {
            $table->string('address')->nullable();
            $table->json('highlights')->nullable();
        });

        Schema::table('tailor_clients', function (Blueprint $table) {
            $table->string('city', 100)->nullable()->after('email');
        });

        Schema::table('tailoring_requests', function (Blueprint $table) {
            $table->string('first_name', 80)->nullable();
            $table->string('last_name', 80)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->date('desired_date')->nullable();
            $table->string('garment_type', 80)->nullable();
            $table->string('inspiration_photo_path')->nullable();
            // Measurement snapshot submitted with the request (cm + notes).
            $table->json('measurements')->nullable();
            $table->timestamp('modified_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
        });
        Schema::table('tailoring_requests', function (Blueprint $table) {
            $table->enum('status', ['pending', 'accepted', 'declined', 'cancelled'])->default('pending')->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            // One order per accepted request: database-level idempotency guard.
            $table->foreignId('tailoring_request_id')->nullable()->unique()
                ->constrained('tailoring_requests')->nullOnDelete();
            $table->date('desired_date')->nullable();
            $table->string('client_city', 100)->nullable();
            $table->string('client_phone', 30)->nullable();
            $table->string('inspiration_photo_path')->nullable();
        });

        Schema::create('order_modification_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->text('message');
            $table->date('requested_date')->nullable();
            $table->enum('status', ['pending', 'accepted', 'declined'])->default('pending');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_verified')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_id');
            $table->dropColumn('is_verified');
        });
        Schema::dropIfExists('order_modification_requests');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tailoring_request_id');
            $table->dropColumn(['desired_date', 'client_city', 'client_phone', 'inspiration_photo_path']);
        });
        Schema::table('tailoring_requests', function (Blueprint $table) {
            $table->enum('status', ['pending', 'accepted', 'declined'])->default('pending')->change();
        });
        Schema::table('tailoring_requests', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name', 'city', 'phone', 'desired_date',
                'garment_type', 'inspiration_photo_path', 'measurements', 'modified_at', 'cancelled_at']);
        });
        Schema::table('tailor_clients', fn (Blueprint $table) => $table->dropColumn('city'));
        Schema::table('tailor_profiles', fn (Blueprint $table) => $table->dropColumn(['address', 'highlights']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn([
            'first_name', 'last_name', 'city', 'notify_requests', 'notify_reviews', 'notify_orders',
            'show_phone', 'show_whatsapp', 'show_call', 'show_city',
        ]));
    }
};
