<?php

return ['demo_password' => env('SHOWCASE_LOGIN'), 'capabilities' => ['configuration.manage', 'inventory.manage', 'rates.manage', 'policies.manage', 'reservations.view', 'reservations.cancel'], 'hold_seconds' => (int) env('DEMO_HOLD_SECONDS', 120)];
