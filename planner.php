<?php
define('TQ_ROOT', __DIR__);
require __DIR__ . '/modules/travel/bootstrap.php';
tq_dispatch([
    'planner' => 'PlannerController',
    'admin_planner' => 'AdminPlannerController',
    'admin_preference' => 'AdminPreferenceController',
], 'planner');
