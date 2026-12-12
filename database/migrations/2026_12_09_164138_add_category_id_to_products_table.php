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
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id') //thêm cột category_id để xác định sản phẩm thuộc đanh mục nào
                ->nullable()          // cột được phép rỗng?
                ->constrained()// Liên kết với categories.id
                ->nullOnDelete();         // xóa danh mục thì sản phẩm ra sao?
        });
// Khi xóa danh mục

// cascadeOnDelete()->Xóa luôn sản phẩm liên quan

// nullOnDelete()->Xóa danh mục thì sản phẩm vẫn còn, nhưng category_id của sản phẩm sẽ chuyển thành NULL.

// restrictOnDelete()->Không cho xóa danh mục nếu còn sản phẩm liên quan

// noActionOnDelete()->Không thực hiện hành động tự động, tùy hành vi của DBMS
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
