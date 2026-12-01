<?php

declare(strict_types=1);

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (estaAutenticado()) {
    redirecionar('/sistema-chamados/painel.php');
}

redirecionar('/sistema-chamados/auth/login.php');