<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class PssoAddLoginType extends Migration
{
    private $tableName = 'psso';

    public function up()
    {
        $capsule = new Capsule();
        
        if ($capsule::schema()->hasTable($this->tableName) && 
            !$capsule::schema()->hasColumn($this->tableName, 'login_type')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->string('login_type')->nullable();
            });
            
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->index('login_type');
            });
        }
    }

    public function down()
    {
        $capsule = new Capsule();
        
        if ($capsule::schema()->hasTable($this->tableName) && 
            $capsule::schema()->hasColumn($this->tableName, 'login_type')) {
            $capsule::schema()->table($this->tableName, function (Blueprint $table) {
                $table->dropColumn('login_type');
            });
        }
    }
}

