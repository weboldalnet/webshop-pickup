<?php

// webshop-pickup — customer-facing texts (2026-11-27). Override in lang/vendor/webshop-pickup/en/pickup.php.
return [
    'open_hours' => 'open :from–:to',

    'location' => [
        'title' => 'Where will you pick it up?',
        'subtitle' => 'Your order will be waiting for you at the counter of the chosen shop.',
        'required' => 'Choose where you will pick up your order.',
        'invalid' => 'This pickup location cannot be chosen.',
    ],

    'day' => [
        'title' => 'Which day?',
        'subtitle' => 'You can only choose days that still have free capacity.',
        'earliest' => ':product in your cart has to be ordered :days working days in advance, so the earliest pickup day is :date.',
        'earliest_plain' => 'The earliest pickup day is :date.',
        'full_days' => ':dates are fully booked: we cannot take more orders for these days.',
        'selected' => 'Selected: :date',
        'none_selected' => 'Choose a day in the calendar.',
        'required' => 'Choose the pickup day.',
        'not_available' => 'This day can no longer be chosen for pickup. Please choose another day.',
        'became_full' => 'The chosen day has just been fully booked. Please choose another day.',
        'prev' => 'Previous month',
        'next' => 'Next month',
        'legend_selected' => 'Selected',
        'legend_available' => 'Available',
        'legend_full' => 'Fully booked',
        'weekdays' => ['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'],
    ],

    'slot' => [
        'title' => 'Which time slot?',
        'subtitle' => 'According to the opening hours of :location.',
        'subtitle_plain' => 'According to the opening hours of the pickup location.',
        'pick_day_first' => 'Choose a day first.',
        'none' => 'There is no time slot available on this day.',
        'required' => 'Choose the pickup time slot.',
        'not_available' => 'This time slot cannot be chosen. Please choose another one.',
        'full' => 'full',
    ],

    'summary' => [
        'title' => 'Pickup',
    ],

    'extra' => [
        'label' => 'Pickup',
        'capacity_label' => 'Daily capacity',
        'capacity_value' => ':used / :capacity units booked with this order',
        'capacity_warning' => ':used / :capacity units booked with this order — the day is almost full',
    ],

    'notice' => 'You can change the pickup day by phone at the latest :days working days before.',

    'product' => [
        'lead' => 'Order :days working days in advance',
        'earliest' => 'Earliest pickup:',
        'badge' => ':days working days in advance',
        'badge_short' => ':days working days',
    ],

    'filter' => [
        'title' => 'Pre-order time',
        'all' => 'All',
        'option_2' => '2 working days in advance',
        'option_3' => '3 working days in advance',
        'option_4plus' => '4 or more working days in advance',
    ],
];
