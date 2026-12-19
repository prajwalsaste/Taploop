<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class SolutionController extends Controller
{
    public function show(string $industry): View
    {
        $catalog = [
            'cafes' => [
                'badge' => 'Specialty Cafes & Coffee Bars',
                'title' => 'Replace paper punch cards with counter-fast digital coffee loyalty.',
                'subtitle' => 'Guests scan once at the espresso bar, collect stamps on every brew, access guest Wi-Fi cleanly, and share candid feedback without slowing down morning rush.',
                'image' => 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=1200&q=80',
                'sample_slug' => 'verve-roasters',
                'workflows' => [
                    ['title' => '8-Stamp Espresso Club', 'desc' => 'Issue 1 stamp per eligible beverage with optional minimum bill rules and daily anti-abuse caps.'],
                    ['title' => 'Live Menu & Seasonal Drops', 'desc' => 'Update single-origin pour-overs, dairy alternatives, and sold-out pastries instantly with zero reprinting.'],
                    ['title' => 'Morning Rush Counter Scanner', 'desc' => 'Baristas scan customer QR passes or search by mobile number in under 3 seconds.'],
                ],
            ],
            'restaurants' => [
                'badge' => 'Restaurants, Bistros & Casual Dining',
                'title' => 'Table-specific NFC & QR menus paired with spend-based dining rewards.',
                'subtitle' => 'Give every table a live digital menu with dietary badges, availability toggles, bill-verified loyalty points, and direct private dining feedback.',
                'image' => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1200&q=80',
                'sample_slug' => 'verve-roasters',
                'workflows' => [
                    ['title' => 'Per-Table QR & NFC Tags', 'desc' => 'Track which tables and branches drive menu engagement and loyalty signups.'],
                    ['title' => 'Purchase Reference Guard', 'desc' => 'Require unique POS invoice/bill numbers when awarding spend-based points or stamps to block duplicate credits.'],
                    ['title' => 'Instant 86’d Item Toggles', 'desc' => 'Mark out-of-stock dishes sold out in one click so servers avoid awkward table apologies.'],
                ],
            ],
            'hotels' => [
                'badge' => 'Boutique Hotels & Resorts',
                'title' => 'Room-specific NFC guest hubs with stay-verified service requests.',
                'subtitle' => 'Place smart NFC/QR tags in every room to share breakfast timings, guest Wi-Fi, amenities, dining menus, and secure stay-verified housekeeping & room service.',
                'image' => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80',
                'sample_slug' => 'azure-grand-hotel',
                'workflows' => [
                    ['title' => 'Room Welcome & Concierge Directory', 'desc' => 'Instant access to breakfast hours, check-out instructions, Wi-Fi credentials, and in-room dining menus.'],
                    ['title' => 'Stay-Verified Service Requests', 'desc' => 'Housekeeping, room service, and maintenance requests require a verified active Stay Access Code—never just a public QR scan.'],
                    ['title' => 'Live Front-Desk Queue', 'desc' => 'Track pending, in-progress, and resolved room requests by room number and staff member.'],
                ],
            ],
            'bakeries' => [
                'badge' => 'Artisan Bakeries & Dessert Shops',
                'title' => 'Showcase morning bake menus and turn weekend regulars into VIPs.',
                'subtitle' => 'Highlight fresh viennoiserie batches with real product photos, Veg/Vegan indicators, and effortless digital punch cards.',
                'image' => 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?auto=format&fit=crop&w=1200&q=80',
                'sample_slug' => 'verve-roasters',
                'workflows' => [
                    ['title' => 'Visual Bakery Showcase', 'desc' => 'Crisp mobile photography, INR pricing, and dietary indicators built for quick browsing in queue.'],
                    ['title' => 'Batch Availability Updates', 'desc' => 'Toggle seasonal sourdoughs or sold-out tarts directly from the counter tablet.'],
                    ['title' => 'Repeat Box Rewards', 'desc' => 'Reward returning pastry lovers automatically without tracking paper cards.'],
                ],
            ],
            'salons' => [
                'badge' => 'Salons, Spas & Wellness Studios',
                'title' => 'Appointment-based loyalty and private client feedback in one mobile pass.',
                'subtitle' => 'Display treatment menus, reward returning clients after 5 visits, and capture private post-session feedback directly for studio managers.',
                'image' => 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=1200&q=80',
                'sample_slug' => 'lumen-salon',
                'workflows' => [
                    ['title' => 'Treatment & Ritual Menu', 'desc' => 'Present service durations, INR pricing, and botanical descriptions in a clean mobile guide.'],
                    ['title' => 'Visit Milestone Rewards', 'desc' => 'Automatically unlock complimentary scalp rituals or add-ons after configured visits.'],
                    ['title' => 'Private Client Care Feedback', 'desc' => 'Identify service friction privately before clients churn—without gating public Google reviews.'],
                ],
            ],
        ];

        abort_unless(isset($catalog[$industry]), 404);

        return view('public.solution', [
            'industry' => $industry,
            'data' => $catalog[$industry],
            'allIndustries' => array_keys($catalog),
        ]);
    }
}
