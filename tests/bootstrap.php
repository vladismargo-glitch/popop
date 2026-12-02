<?php
putenv('DB_DRIVER=sqlite');
putenv('DB_DATABASE=:memory:');
require dirname(__DIR__) . '/core/bootstrap.php';
