<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class PssoSecurityFields extends Migration
{
    private $tableName = 'psso';

    public function up()
    {
        $capsule = new Capsule();
        
        if ($capsule::schema()->hasTable($this->tableName) && 
            !$capsule::schema()->hasColumn($this->tableName, 'auth_grace_period_start')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->string('auth_grace_period_start')->nullable();
                $table->string('last_encryption_key_change')->nullable();
                $table->string('offline_grace_period')->nullable();
                $table->string('require_auth_grace_period')->nullable();
                $table->string('unlock_policy')->nullable();
            });
            
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->index('auth_grace_period_start');
                $table->index('last_encryption_key_change');
                $table->index('unlock_policy');
            });
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        
        if ($capsule::schema()->hasTable($this->tableName) && 
            $capsule::schema()->hasColumn($this->tableName, 'auth_grace_period_start')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->dropColumn([
                    'auth_grace_period_start',
                    'last_encryption_key_change',
                    'offline_grace_period',
                    'require_auth_grace_period',
                    'unlock_policy'
                ]);
            });
        }
    }
}

