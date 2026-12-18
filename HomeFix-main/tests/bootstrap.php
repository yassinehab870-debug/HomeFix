<?php

declare(strict_types=1);

use App\Core\Config;

require dirname(__DIR__) . '/app/bootstrap.php';

// Deterministic URL settings for tests.
Config::set('app.base_path', '/HomeFix');
Config::set('app.clean_urls', true);
Config::set('app.debug', false);
Config::set('app.log_file', sys_get_temp_dir() . '/homefix-test.log');
