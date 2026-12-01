<?php

return [
    'inactivity_minutes' => (int) env(
        'PERFECT10_INACTIVITY_MINUTES',
        4320
    ),
];
