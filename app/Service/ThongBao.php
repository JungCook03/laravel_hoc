<?php
namespace App\Service;

class ThongBao{
    private $so;

    public function __construct()// tự động chạy khi gọi hàm new ThongBao
    {
        $this->so= rand(1,1000);
    }
    public function index(){
        return $this->so;
    }
}