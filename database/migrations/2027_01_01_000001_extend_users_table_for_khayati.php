<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 120)->change();
            $table->string('username', 50)->nullable()->unique()->after('name');
            $table->string('phone', 30)->nullable()->after('password');
            $table->enum('role', ['client', 'tailor'])->default('client')->index()->after('phone');
            $table->string('avatar_path')->nullable()->after('role');
            $table->char('locale', 2)->default('fr')->after('avatar_path');
            $table->enum('theme', ['system', 'light', 'dark'])->default('system')->after('locale');
        });
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT chk_users_locale CHECK (locale IN ('ar','fr','en'))");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT chk_users_locale');
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropColumn(['username', 'phone', 'role', 'avatar_path', 'locale', 'theme']);
            $table->string('name')->change();
        });
    }
};
