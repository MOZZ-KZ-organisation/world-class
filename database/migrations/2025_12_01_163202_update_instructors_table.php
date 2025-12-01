<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('instructors', function (Blueprint $table) {
            $table->dropColumn(['position', 'description']);
            $table->string('onec_uid')->unique()->after('id');
            $table->string('gym_uid')->nullable()->after('onec_uid');
            $table->string('gender')->nullable()->after('last_name');
            $table->json('presentation')->nullable();
        });
    }

    public function down()
    {
        Schema::table('instructors', function (Blueprint $table) {
            $table->string('position')->nullable();
            $table->text('description')->nullable();
            $table->dropColumn([
                'onec_uid',
                'gym_uid',
                'gender',
                'presentation',
            ]);
        });
    }
};
