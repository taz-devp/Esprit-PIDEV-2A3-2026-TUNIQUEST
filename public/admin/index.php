<?php
// Back Office (template Rhombus)
define('IS_ADMIN', true);
require dirname(__DIR__, 2) . '/app/bootstrap.php';
Router::dispatch('Back', 'dashboard');
