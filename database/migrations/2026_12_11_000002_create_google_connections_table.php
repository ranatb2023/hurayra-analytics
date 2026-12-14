<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One Google sign-in per report source, made from Settings > Integrations.
        Schema::create('google_connections', function (Blueprint $table) {
            $table->id();
            $table->string('source', 12)->unique();
            $table->string('google_email')->nullable();
            $table->text('refresh_token');
            $table->string('account_id')->nullable();
            $table->string('account_name')->nullable();
            $table->string('login_customer_id', 10)->nullable();
            $table->boolean('reauth_required')->default(false);
            $table->string('last_error', 500)->nullable();
            $table->foreignId('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_connections');
    }
};
