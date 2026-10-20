<?php
return ['default'=>env('LOG_CHANNEL','single'),'deprecations'=>['channel'=>null,'trace'=>false],'channels'=>[
 'single'=>['driver'=>'single','path'=>storage_path('logs/laravel.log'),'level'=>env('LOG_LEVEL','warning'),'replace_placeholders'=>true],
 'stack'=>['driver'=>'stack','channels'=>['single'],'ignore_exceptions'=>false],
 'stderr'=>['driver'=>'monolog','handler'=>Monolog\Handler\StreamHandler::class,'with'=>['stream'=>'php://stderr']]
]];
