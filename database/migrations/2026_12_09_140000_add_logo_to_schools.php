<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The school's badge. `logo` is a path on the public disk (report cards
 * already read it as storage/<logo>). `logo_watermark` is how strongly it
 * shows, faded, behind every page: off, faint or soft.
 */
return new class extends Migration {
  public function up(): void
  {
    Schema::table('schools', function (Blueprint $table) {
      $table->string('logo')->nullable()->after('brand_updated_by');
      $table->string('logo_watermark', 10)->default('faint')->after('logo');
    });
  }

  public function down(): void
  {
    Schema::table('schools', function (Blueprint $table) {
      $table->dropColumn(['logo', 'logo_watermark']);
    });
  }
};
