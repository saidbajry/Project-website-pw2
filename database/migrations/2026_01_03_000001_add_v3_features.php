<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $t) {
            $t->string('colors')->nullable()->after('color');
            $t->unsignedInteger('engine_cc')->nullable();
            $t->unsignedSmallInteger('power_hp')->nullable();
            $t->unsignedSmallInteger('torque_nm')->nullable();
            $t->unsignedTinyInteger('seats')->nullable();
            $t->string('drivetrain', 20)->nullable();
            $t->decimal('fuel_consumption', 4, 1)->nullable();
        });

        Schema::table('users', fn (Blueprint $t) => $t->boolean('wa_optin')->default(true)->after('phone'));

        Schema::table('garage_vehicles', function (Blueprint $t) {
            $t->decimal('avg_km_per_day', 8, 2)->nullable();
            $t->date('predicted_date')->nullable();
            $t->integer('days_left')->nullable();
            $t->string('pred_status', 15)->nullable();
            $t->timestamp('predicted_at')->nullable();
        });

        Schema::table('reminder_logs', fn (Blueprint $t) => $t->string('stage', 10)->nullable()->after('message'));
        Schema::table('work_orders', fn (Blueprint $t) => $t->unsignedSmallInteger('queue_no')->nullable()->after('code'));

        Schema::create('odometer_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('garage_vehicle_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('km');
            $t->date('recorded_on');
            $t->string('source', 20)->default('garasi');
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('part_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10); // masuk | keluar | koreksi
            $t->integer('qty');
            $t->string('note')->nullable();
            $t->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('crm_interactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('prospect_id')->nullable()->constrained()->cascadeOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained('users')->cascadeOnDelete();
            $t->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 20)->default('catatan');
            $t->text('note');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_interactions');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('odometer_logs');
        Schema::table('work_orders', fn (Blueprint $t) => $t->dropColumn('queue_no'));
        Schema::table('reminder_logs', fn (Blueprint $t) => $t->dropColumn('stage'));
        Schema::table('garage_vehicles', fn (Blueprint $t) => $t->dropColumn(['avg_km_per_day', 'predicted_date', 'days_left', 'pred_status', 'predicted_at']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('wa_optin'));
        Schema::table('vehicles', fn (Blueprint $t) => $t->dropColumn(['colors', 'engine_cc', 'power_hp', 'torque_nm', 'seats', 'drivetrain', 'fuel_consumption']));
    }
};
