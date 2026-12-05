<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('libelula_identificador', 80)->nullable()->index()->after('authorization_code');
            $table->string('libelula_transaction_id', 100)->nullable()->index()->after('libelula_identificador');
            $table->string('libelula_codigo_recaudacion', 60)->nullable()->after('libelula_transaction_id');
            $table->text('libelula_payment_url')->nullable()->after('libelula_codigo_recaudacion');
            $table->text('libelula_qr_url')->nullable()->after('libelula_payment_url');
            $table->string('libelula_invoice_id', 80)->nullable()->after('libelula_qr_url');
            $table->text('libelula_invoice_url')->nullable()->after('libelula_invoice_id');
            $table->longText('libelula_raw_response')->nullable()->after('libelula_invoice_url');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'libelula_identificador',
                'libelula_transaction_id',
                'libelula_codigo_recaudacion',
                'libelula_payment_url',
                'libelula_qr_url',
                'libelula_invoice_id',
                'libelula_invoice_url',
                'libelula_raw_response',
            ]);
        });
    }
};
