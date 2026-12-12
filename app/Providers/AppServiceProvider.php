<?php

namespace App\Providers;
use App\Service\ThongBao;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void // khai báo các logic tạo service 
    {
        //class , service
        $this->app->bind('thongbaohieu', function(){
            return new ThongBao();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void // cấu hình thêm sau khi mọi thứ sẵn sàng
    {
        Schema::defaultStringLength(191); //đổi xuống 191,767
    }
}
