<?php


return [

    // How many days ahead a patient can book (client question 5)
    'max_advance_days' => (int) env('CLINIC_MAX_ADVANCE_DAYS', 60),

    // A patient can cancel only if the appointment starts in this many hours or more (R7)
    'cancellation_hours' => (int) env('CLINIC_CANCELLATION_HOURS', 6),

    // Number of no-shows inside the window that restricts the patient (R16)
    'no_show_limit' => (int) env('CLINIC_NO_SHOW_LIMIT', 2),

    // The window (in days) in which no-shows are counted (R16)
    'no_show_window_days' => (int) env('CLINIC_NO_SHOW_WINDOW_DAYS', 60),

    // How long (in days) the restriction lasts (R16)
    'restriction_days' => (int) env('CLINIC_RESTRICTION_DAYS', 14),

];
