<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prospects', fn (Blueprint $t) => $t->string('metode', 10)->default('kredit')->after('tenor'));

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->string('public_token', 48)->unique();           // tautan bayar tanpa login: /bayar/{token}
            $t->string('order_id', 60)->nullable()->unique();   // order_id yang dikirim ke Midtrans: MJG-{id}-{percobaan}
            $t->unsignedTinyInteger('attempt')->default(1);
            $t->string('type', 20);                             // servis | tanda_jadi | dp | pelunasan | lainnya
            $t->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('prospect_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedBigInteger('amount');
            $t->string('description', 200);
            $t->string('status', 15)->default('pending');       // pending | paid | failed | expired | cancelled | refunded
            $t->string('snap_token')->nullable();
            $t->timestamp('snap_expires_at')->nullable();
            $t->string('payment_type', 40)->nullable();
            $t->string('transaction_id', 60)->nullable();
            $t->string('fraud_status', 20)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->longText('raw')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::table('prospects', fn (Blueprint $t) => $t->dropColumn('metode'));
    }
};
