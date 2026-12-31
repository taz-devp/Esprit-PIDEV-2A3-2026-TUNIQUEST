<?php
define('TQ_ROOT', __DIR__);
require __DIR__ . '/modules/challenges/bootstrap.php';
tq_dispatch([
    'challenge'       => 'ChallengeController',
    'admin_challenge' => 'AdminChallengeController',
    'admin_reward'    => 'AdminRewardController',
    'admin_participation' => 'AdminParticipationController',
], 'challenge');
