<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('parts', fn (Blueprint $t) => $t->string('supplier_phone', 30)->nullable()->after('supplier'));
        Schema::table('purchase_orders', function (Blueprint $t) {
            $t->string('po_number', 30)->nullable()->unique()->after('id');
            $t->string('note', 200)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('received_at')->nullable();
        });
        foreach (DB::table('purchase_orders')->get() as $r) {
            DB::table('purchase_orders')->where('id', $r->id)->update(['po_number' => 'PO-' . date('ym', strtotime((string) $r->created_at)) . '-' . str_pad((string) $r->id, 4, '0', STR_PAD_LEFT)]);
        }
    }

    public function down(): void
    {
        Schema::table('purchase_orders', fn (Blueprint $t) => $t->dropColumn(['po_number', 'note', 'sent_at', 'received_at']));
        Schema::table('parts', fn (Blueprint $t) => $t->dropColumn('supplier_phone'));
    }
};
