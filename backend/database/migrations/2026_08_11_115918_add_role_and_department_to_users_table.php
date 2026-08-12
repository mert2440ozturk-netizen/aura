<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->foreignId('role_id')
                ->nullable()
                ->constrained()
                ->nullOnDdelete();

            $table->foreignId('department_id')
                ->nullable()      // sütunun null değer almasına izin verir.
                ->constrained()   // roles tablosundaki id sütununa foreign key kısıtlaması oluşturur (isimlendirme kuralına göre otomatik eşleştirir: role_id -> roles.id)
                ->nullOnDelete(); // ilişkili role kaydı silinirse, bu kullanıcının role_id değeri otomatik olarak NULL yapılır (ON DELETE SET NULL)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            /*
             * rollback işlemlerini ekleme sırasının tam tersi sırayla yapmak, olası bağımlılık sorunlarını önler.
             */
            $table->dropConstrainedForeignId('department_id'); // Önce o sütuna bağlı foreign key constraint'i kaldırır. Sonra sütunun kendisini (department_id) tablodan siler.
            $table->dropConstrainedForeignId('role_id');       // Önce o sütuna bağlı foreign key constraint'i kaldırır. Sonra sütunun kendisini (department_id) tablodan siler.
        });
    }
};
