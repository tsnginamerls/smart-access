<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->string('dti_cert_path')->nullable()->after('bank_account_name');
            $table->string('sanitary_permit_path')->nullable()->after('dti_cert_path');
            $table->string('barangay_clearance_path')->nullable()->after('sanitary_permit_path');
            $table->text('rejection_reason')->nullable()->after('barangay_clearance_path');
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn(['dti_cert_path', 'sanitary_permit_path', 'barangay_clearance_path', 'rejection_reason']);
        });
    }
};
