<?php

use Illuminate\Support\Facades\Route;

$serveSpa = static function () {
    $spaPath = public_path('spa.html');
    if (is_file($spaPath)) {
        return response()->file($spaPath, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }

    return view('welcome');
};

Route::get('/', $serveSpa);

Route::get('/{any}', $serveSpa)->where(
    'any',
    '^(?!api(?:/|$)|sanctum(?:/|$)|broadcasting(?:/|$)|storage(?:/|$)|assets(?:/|$)|images(?:/|$)|models(?:/|$)|up(?:/|$)).*$'
);
