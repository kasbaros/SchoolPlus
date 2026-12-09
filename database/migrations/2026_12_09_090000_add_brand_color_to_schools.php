<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The school's own colour (#RRGGBB). Null means the SchoolPlus default.
 * Every page builds its --brand-* palette from it (App\Support\BrandPalette).
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::table('schools', function (Blueprint $table) {
      $table->string('brand_color', 7)->nullable()->after('name');
      $table->timestamp('brand_updated_at')->nullable()->after('brand_color');
      $table->unsignedBigInteger('brand_updated_by')->nullable()->after('brand_updated_at');
    });
  }

  public function down(): void
  {
    Schema::table('schools', function (Blueprint $table) {
      $table->dropColumn(['brand_color', 'brand_updated_at', 'brand_updated_by']);
    });
  }
};
