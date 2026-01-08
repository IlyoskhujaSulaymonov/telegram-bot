<?php

use Illuminate\Support\Facades\Route;
use Telegram\Bot\Laravel\Facades\Telegram;

Route::get('/', function () {
    return view('welcome');
});

Route::get('setwebhook', function () {
    $response = Telegram::setWebhook(['url' => 'https://prayerful-unprecipitatively-kittie.ngrok-free.dev/api/telegram/webhook']);
});
