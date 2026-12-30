<?php

return [
    'company' => 'Hobort Shipping',
    'demo_label' => 'Unofficial demo — not affiliated with Hobort Shipping. Sample data only.',
    'currency' => 'GHS',

    'services' => [
        [
            'name' => 'Air freight',
            'tag' => 'AIR',
            'blurb' => 'Fast shipping for urgent parcels. Good for gifts, documents, phones and items you need soon.',
            'image' => 'images/service-air.jpg',
        ],
        [
            'name' => 'Sea freight',
            'tag' => 'SEA',
            'blurb' => 'Lower-cost shipping for larger loads. Good for clothes, household items, books and bulk orders.',
            'image' => 'images/service-sea.jpg',
        ],
        [
            'name' => 'Parcel consolidation',
            'tag' => 'COMBINE',
            'blurb' => 'We hold your parcels at our US warehouse. Then we pack them into one parcel to save money.',
            'image' => 'images/service-consolidate.jpg',
        ],
        [
            'name' => 'Door-to-door delivery',
            'tag' => 'DOOR',
            'blurb' => 'We collect in the US where available and deliver to your address in Ghana.',
            'image' => 'images/service-door.jpg',
        ],
        [
            'name' => 'Shopping help',
            'tag' => 'BUY',
            'blurb' => 'Tell us what you want to buy from US shops. We buy it and ship it to you.',
            'image' => 'images/parcel-sneakers.jpg',
        ],
        [
            'name' => 'Oversized items',
            'tag' => 'LARGE',
            'blurb' => 'Beds, chairs, tools and other large items. We quote each item by hand.',
            'image' => 'images/parcel-household.jpg',
        ],
    ],

    'alert_types' => [
        'status' => 'Status changes',
        'delay' => 'Delays',
        'unpaid' => 'Unpaid balance',
        'pickup' => 'Pickup reminders',
        'support_reply' => 'Support replies',
    ],

    'channels' => [
        'in_app' => 'In-app',
        'sms' => 'SMS',
        'whatsapp' => 'WhatsApp',
        'email' => 'Email',
    ],
];
