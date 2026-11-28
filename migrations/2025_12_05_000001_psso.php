<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class Psso extends Migration
{
    public function up()
    {
        $capsule = new Capsule();
        $capsule::schema()->create('psso', function (Blueprint $table) {
            $table->increments('id');
            $table->string('serial_number')->unique();
            $table->boolean('registration_completed')->nullable();
            $table->boolean('authorization_enabled')->nullable();
            $table->text('user_state')->nullable();
            $table->boolean('token_expired')->nullable();
            $table->string('token_expiration')->nullable();
            $table->string('token_received')->nullable();
            $table->string('issuer')->nullable();
            $table->string('client_id')->nullable();
            $table->string('user_unique_identifier')->nullable();
            $table->string('login_user_name')->nullable();
            $table->string('last_login_date')->nullable();
            $table->string('login_policy')->nullable();
            $table->string('filevault_policy')->nullable();
            $table->integer('login_frequency')->nullable();
            $table->integer('protocol_version')->nullable();
            $table->integer('version')->nullable();

            $table->index('serial_number');
            $table->index('registration_completed');
            $table->index('authorization_enabled');
            $table->index('token_expired');
            $table->index('issuer');
            $table->index('client_id');
            $table->index('user_state');
            $table->index('last_login_date');
            $table->index('login_policy');
            $table->index('filevault_policy');
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        $capsule::schema()->dropIfExists('psso');
    }
}

