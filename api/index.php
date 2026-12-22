<?php

/*
 * Vercel entry point: forward every request to Laravel's front controller.
 *
 * This file lives in /api, so the server reports SCRIPT_NAME as /api/index.php
 * and Laravel would strip "/api" from every URL. Present the script as
 * public/index.php instead so routes like /api/public/site resolve correctly.
 */
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';

require __DIR__.'/../public/index.php';
