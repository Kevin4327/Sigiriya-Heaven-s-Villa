<?php

return [
    // Minutes before a No Answer / Busy lead reappears in the Retry queue (3 hours = 180 minutes).
    'retry_after_minutes' => (int) env('CRM_RETRY_AFTER_MINUTES', 180),

    // Consecutive "No Answer" attempts before moving a lead to the 3-month cool-down Lead Pool.
    'no_answer_pool_attempts' => (int) env('CRM_NO_ANSWER_POOL_ATTEMPTS', 3),

    // Months a lead stays in the cool-down Lead Pool before returning to the calling queue.
    'pool_cooldown_months' => (int) env('CRM_POOL_COOLDOWN_MONTHS', 3),

    // Minutes a lead stays locked to the caller who opened it in the Calling Center.
    'lock_minutes' => (int) env('CRM_LOCK_MINUTES', 15),
];
