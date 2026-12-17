<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->decimal('discount_percent', 5, 2);
            $table->decimal('max_discount', 12, 2)->default(30000);
            $table->decimal('min_purchase', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('promo_id')->nullable()->after('member_id')->constrained('promos')->nullOnDelete();
            $table->decimal('member_discount', 12, 2)->default(0)->after('subtotal');
            $table->decimal('promo_discount', 12, 2)->default(0)->after('member_discount');
            $table->decimal('points_discount', 12, 2)->default(0)->after('promo_discount');
            $table->unsignedInteger('points_redeemed')->default(0)->after('change_amount');
            $table->unsignedInteger('points_earned')->default(0)->after('points_redeemed');
            $table->text('notes')->nullable()->after('points_earned');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promo_id');
            $table->dropColumn([
                'member_discount',
                'promo_discount',
                'points_discount',
                'points_redeemed',
                'points_earned',
                'notes',
            ]);
        });

        Schema::dropIfExists('promos');
    }
};
