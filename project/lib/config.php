<?php

use App\Config;

function config(): Config
{
    static $config = null;
    return $config ??= Config::load(dirname(__DIR__));
}
