<?php

spl_autoload_register(function ($class) {

    $duong_dan = [

        __DIR__ . '/' . $class . '.php',
        __DIR__ . '/../controllers/' . $class . '.php',
        __DIR__ . '/../app/' . $class . '.php',

    ];

    foreach ($duong_dan as $file) {

        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});