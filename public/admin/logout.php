<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

Auth::sair();
header('Location: login.php');
exit;
