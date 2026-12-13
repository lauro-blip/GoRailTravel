<?php

return [
    // Minutes of inactivity before an admin is signed out (0 turns it off).
    'idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 30),
];
