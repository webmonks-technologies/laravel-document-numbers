<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->string('name', 191)->primary();
            $table->unsignedBigInteger('value')->default(0);
        });
    }

    public function down()
    {
        Schema::dropIfExists('document_sequences');
    }
};
