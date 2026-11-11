<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventory (second panel revision): the expiry date of each accreditation
 * document, recorded by Admin/LGU staff on Admin → Inventory. A document's
 * status (missing, awaiting review, valid, expiring within 30 days, expired)
 * is worked out from these dates — App\Services\Inventory::documentStatus().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->date('dti_cert_expires_at')->nullable();
            $table->date('sanitary_permit_expires_at')->nullable();
            $table->date('barangay_clearance_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn(['dti_cert_expires_at', 'sanitary_permit_expires_at', 'barangay_clearance_expires_at']);
        });
    }
};
