<?php
/**
 * Business information and editable content.
 * Stage 1 keeps this in a file. The admin panel (later stage) will move these
 * values into the database so they can be edited without touching code.
 */
return [
    'name'        => 'N One Creations',
    'tagline'     => 'Wall printing, anywhere in Sri Lanka',
    'description' => 'N One Creations prints custom artwork, branding and designs directly onto your walls. '
                   . 'We come to your location anywhere in Sri Lanka and turn a plain wall into a finished print in just a few hours.',

    'contact' => [
        'phone_display' => '+94 74 090 5189',
        'phone_e164'    => '+94740905189',
        'whatsapp'      => '94740905189',          // digits only, used in wa.me links
        'email'         => 'nonewallprint@gmail.com',
        'instagram'     => 'https://instagram.com/n_one_creations',
        'instagram_handle' => '@n_one_creations',
        'facebook'      => 'https://www.facebook.com/n.one.creationslk',
        'facebook_handle' => 'n.one.creationslk',
        'city'          => 'Galle',
        'country'       => 'Sri Lanka',
        'service_area'  => 'All island',
    ],

    'pricing' => [
        'currency'      => 'LKR',
        'rate_per_sqft' => 750,      // Rs. per square foot
        'min_side_ft'   => 0.5,      // smallest accepted width/height
        'max_side_ft'   => 200,      // largest accepted width/height
        'max_walls'     => 10,
        'estimate_note' => 'This estimate covers printing only. Transport is charged separately depending on your location. We confirm the final price with you before your booking.',
        'transport_note' => 'Transport is charged separately, depending on your location.',
    ],

    'booking' => [
        'min_days'           => 0,        // earliest bookable date = today + this (0 = today)
        'short_notice_days'  => 5,        // dates sooner than this can be booked, but the customer is asked to contact us first
        'horizon_days'       => 180,      // how far ahead customers can book
        'open_weekdays'      => [0, 1, 2, 3, 4, 5, 6],  // 0 = Sunday ... 6 = Saturday (all days open)
        'day_start'          => '08:00',  // working day starts
        'day_end'            => '22:00',  // working day ends
        'job_hours'          => '3 to 5', // shown to customers
        'job_max_minutes'    => 300,      // latest start = day_end - this (17:00)
        'slot_step_minutes'  => 60,       // start times offered every hour
        'jobs_per_day'       => 1,        // one team = one job per day
        'cancel_cutoff_days' => 2,        // customers can cancel/reschedule online until 2 days before
        'rate_limit_per_hour'=> 5,        // booking requests per visitor per hour
    ],

    // Homepage text (editable in Admin > Settings > Website text)
    'content' => [
        'hero_eyebrow'   => 'Wall printing · All island service',
        'hero_title'     => 'Your wall, *printed* beautifully.',
        'services_title' => 'High-quality wall printing, done on site',
        'services_intro' => 'One service, done properly. From the design to the final print, we handle every step at your location.',
        'feature1_title' => 'Quality printing',
        'feature1_text'  => 'Sharp, vivid prints applied directly to your wall, with careful setup and finishing on every job.',
        'feature2_title' => 'Creative designs',
        'feature2_text'  => 'Bring your own artwork or logo, or work with us on a design that suits your space and style.',
        'feature3_title' => 'Professional service',
        'feature3_text'  => 'On time, tidy and respectful of your space, from the first message to the finished wall.',
    ],

    // Sinhala versions of the editable website text (Admin > Settings > Website text in Sinhala)
    'si' => [
        'tagline'     => 'ශ්‍රී ලංකාවේ ඕනෑම තැනක බිත්ති මුද්‍රණය',
        'description' => 'N One Creations ඔබේ බිත්ති මතට සෘජුවම අභිරුචි කලා නිර්මාණ, සන්නාමකරණය සහ ඩිසයින් මුද්‍රණය කරයි. ශ්‍රී ලංකාවේ ඕනෑම තැනක ඔබේ ස්ථානයට පැමිණ, පැය කිහිපයකින් සරල බිත්තියක් අලංකාර මුද්‍රණයක් බවට පත් කරමු.',
        'content' => [
            'hero_eyebrow' => 'බිත්ති මුද්‍රණය · දිවයින පුරා සේවය',
            'hero_title' => 'ඔබේ බිත්තිය, *අලංකාරව* මුද්‍රණය කරමු.',
            'services_title' => 'උසස් තත්ත්වයේ බිත්ති මුද්‍රණය, ඔබේ ස්ථානයේදීම',
            'services_intro' => 'එක් සේවාවක්, නිසි ලෙස. නිර්මාණයේ සිට අවසන් මුද්‍රණය දක්වා සෑම පියවරක්ම අපි ඔබේ ස්ථානයේදීම කරන්නෙමු.',
            'feature1_title' => 'උසස් මුද්‍රණය',
            'feature1_text' => 'ඔබේ බිත්තිය මතටම සෘජුවම යොදන තියුණු, විචිත්‍රවත් මුද්‍රණ. සෑම වැඩකදීම සැලකිලිමත් සූදානමක් සහ නිමාවක්.',
            'feature2_title' => 'නිර්මාණශීලී ඩිසයින්',
            'feature2_text' => 'ඔබේම කලා නිර්මාණය හෝ ලාංඡනය රැගෙන එන්න, නැතහොත් ඔබේ ඉඩට සහ රුචියට ගැළපෙන නිර්මාණයක් අප සමඟ සකස් කරගන්න.',
            'feature3_title' => 'වෘත්තීය සේවය',
            'feature3_text' => 'පළමු පණිවිඩයේ සිට නිමි බිත්තිය දක්වා, නියමිත වේලාවට, පිළිවෙළට සහ ඔබේ ඉඩට ගරු කරමින්.',
        ],
        'pricing' => [
            'transport_note' => 'ප්‍රවාහන ගාස්තුව ඔබේ ස්ථානය අනුව වෙනම අය කෙරේ.',
            'estimate_note' => 'මෙම ඇස්තමේන්තුව මුද්‍රණය සඳහා පමණි. ප්‍රවාහන ගාස්තුව ඔබේ ස්ථානය අනුව වෙනම අය කෙරේ. ඔබේ වෙන්කිරීමට පෙර අවසාන මිල අපි ඔබ සමඟ තහවුරු කරන්නෙමු.',
        ],
    ],

    // Privacy notice (/privacy). Retention periods are a business decision: change them if needed.
    'privacy' => [
        'updated'          => '2026-12-04',
        'booking_years'    => 2,   // booking records kept for this many years after the booking date
        'enquiry_months'   => 12,  // contact messages kept for this many months
    ],

    // Wall preview on /quote: example wall and the strip around the edge that can't be printed
    'wall_preview' => [
        'width_ft'  => 16,
        'height_ft' => 12,
        'margin_ft' => 1,     // non-printable border on every side (top, bottom, left, right)
        // Room photo (public/assets/img/wall/). Positions are in pixels of the ORIGINAL photo
        // (2576 x 1175). Ceiling to floor is taken as the wall height, which sets the scale;
        // the 16 ft wall is centred on wall_center_x.
        'photo' => [
            'file'          => 'room.webp',
            'px_w'          => 2576,
            'px_h'          => 1175,
            'wall_top'      => 79,     // where the ceiling meets the wall
            'wall_floor'    => 1000,   // where the wall meets the floor
            'wall_center_x' => 1313,   // middle of the flat wall between the two plants
            'view_x'        => [100, 2340],   // part of the photo shown on wider screens
        ],
        'samples'   => [      // files in public/assets/img/samples/ (each has a -thumb.webp too). First = shown on load.
            ['file' => 'n-one-logo.webp',       'name' => 'N One logo'],
            ['file' => 'action-poster.webp',    'name' => 'Action poster'],
            ['file' => 'neon-skull.webp',       'name' => 'Neon skull'],
            ['file' => 'superhero-splash.webp', 'name' => 'Superhero splash'],
            ['file' => 'sri-lanka-map.webp',    'name' => 'Sri Lanka map'],
            ['file' => 'juice-bar.webp',        'name' => 'Juice bar'],
        ],
    ],

    // Sri Lanka's 25 districts, used in the booking form
    'districts' => [
        'Ampara', 'Anuradhapura', 'Badulla', 'Batticaloa', 'Colombo', 'Galle', 'Gampaha',
        'Hambantota', 'Jaffna', 'Kalutara', 'Kandy', 'Kegalle', 'Kilinochchi', 'Kurunegala',
        'Mannar', 'Matale', 'Matara', 'Monaragala', 'Mullaitivu', 'Nuwara Eliya',
        'Polonnaruwa', 'Puttalam', 'Ratnapura', 'Trincomalee', 'Vavuniya',
    ],
];
