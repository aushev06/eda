<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Lunch Subscriptions
    |--------------------------------------------------------------------------
    |
    | The application itself runs in UTC, so the cut-off and the delivery slots
    | are always interpreted in the timezone of the cafe configured below.
    |
    */

    'timezone' => env('LUNCH_TIMEZONE', 'Europe/Moscow'),

    'cutoff' => '11:00',

    'slots' => [
        '12:00' => '12:00–12:30',
        '12:30' => '12:30–13:00',
        '13:00' => '13:00–13:30',
    ],

    'weekdays' => [
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
    ],

];
