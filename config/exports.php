<?php

return [
    'retention_days' => (int) env('EXPORT_RETENTION_DAYS', 30),
    'disks' => ['local'],
];
