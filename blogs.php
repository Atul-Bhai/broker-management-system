<?php
session_start();
require_once __DIR__ . '/config/database.php';
if (file_exists(__DIR__ . '/config/helpers.php')) {
    require_once __DIR__ . '/config/helpers.php';
}

$conn = isset($conn) ? $conn : (isset($mysqli) ? $mysqli : null);

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$cssPath = __DIR__ . '/assets/css/primenest-style.css';
$cssVer  = file_exists($cssPath) ? (string)filemtime($cssPath) : '20261202';

$posts = [
    [
        'slug'        => 'vesu-surat-3-bhk-4-bhk-luxury-apartments-primenest',
        'title'       => '3 BHK & 4 BHK Luxury Apartments in Vesu, Surat – PrimeNest Realty Listings',
        'short_title' => '3 BHK & 4 BHK Luxury Apartments in Vesu, Surat – PrimeNest Realty Listings',
        'date'        => 'Published 25 Oct 2026',
        'category'    => 'Residential',
        'area'        => 'Vesu, Surat',
        'image'       => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Explore spacious 3 BHK & 4 BHK gated apartments near VIP Road and University Road in Vesu, Surat with modern clubhouse amenities, covered parking, and PrimeNest Realty site-visit support.',
        'specs'       => [
            'Location'       => 'Vesu & VIP Road Belt, Surat',
            'Property Type'  => '3 BHK & 4 BHK Residential Apartments',
            'Listing Options'=> 'For Sale & Family Rental',
            'Key Amenities'  => 'Clubhouse, Landscaped Garden, 24x7 Security, Covered Parking',
            'Managed By'     => 'PrimeNest Realty, Surat'
        ],
        'sections'    => [
            [
                'heading' => 'Why Families Prefer Vesu Properties',
                'body'    => 'Vesu offers wide roads, reputed schools, shopping plazas, and peaceful gated societies. PrimeNest Realty helps families compare ready-to-move and new residential apartments in Vesu based on carpet area, floor height, and budget.'
            ],
            [
                'heading' => 'Book a Site Visit with PrimeNest Realty',
                'body'    => 'Browse our verified Vesu residential listings on the Properties page or schedule a guided site visit with our Surat team to inspect layouts and pricing directly.'
            ]
        ]
    ],
    [
        'slug'        => 'sns-arista-vesu-surat-commercial-offices-showrooms',
        'title'       => 'SNS Arista Vesu Surat – Commercial Offices & Showrooms Available via PrimeNest',
        'short_title' => 'SNS Arista Vesu Surat – Commercial Offices & Showrooms Available via PrimeNest',
        'date'        => 'Published 20 Oct 2026',
        'category'    => 'Commercial Offices',
        'area'        => 'Opp. Happy Residency, Vesu, Surat',
        'image'       => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'SNS Arista is a commercial complex located Opp. Happy Residency, Vesu, Surat, featuring main-road showrooms and corporate office spaces for sale and lease.',
        'specs'       => [
            'Project Name'   => 'SNS Arista',
            'Location'       => 'Opp. Happy Residency, Vesu, Surat',
            'Property Type'  => 'Commercial Showrooms & Corporate Offices',
            'Best Suited For'=> 'Retail Showrooms, Clinics, Consultants & Corporate Offices',
            'Managed By'     => 'PrimeNest Realty, Surat'
        ],
        'sections'    => [
            [
                'heading' => 'Prime Commercial Address in Vesu',
                'body'    => 'Positioned along a high-visibility Vesu stretch, SNS Arista gives businesses strong frontage, smooth road access, and dedicated parking for clients and visitors.'
            ],
            [
                'heading' => 'Buy or Lease Commercial Space in Vesu',
                'body'    => 'PrimeNest Realty assists business owners and property investors with showroom and office availability, floor-wise options, and on-site inspections.'
            ]
        ]
    ],
    [
        'slug'        => 'sns-axis-nanpura-surat-commercial-office-shop-listings',
        'title'       => 'SNS Axis Nanpura Surat – Commercial Offices & Business Spaces Near Mahavir Hospital',
        'short_title' => 'SNS Axis Nanpura Surat – Commercial Offices & Business Spaces Near Mahavir Hospital',
        'date'        => 'Published 15 Oct 2026',
        'category'    => 'Retail Showrooms',
        'area'        => 'Nanpura, Surat',
        'image'       => 'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Located Opp. Jivan Bharti School near Mahavir Hospital in Nanpura, Surat, SNS Axis offers central-city office units and commercial spaces with convenient connectivity.',
        'specs'       => [
            'Project Name'   => 'SNS Axis',
            'Location'       => 'Opp. Jivan Bharti School, Near Mahavir Hospital, Nanpura, Surat',
            'Property Type'  => 'Commercial Offices & Shops',
            'Nearby Hubs'    => 'Mahavir Hospital, Athwalines, Majura Gate & Ring Road',
            'Managed By'     => 'PrimeNest Realty, Surat'
        ],
        'sections'    => [
            [
                'heading' => 'Central Surat Connectivity for Offices & Clinics',
                'body'    => 'Nanpura connects central Surat neighborhoods with Athwalines and Ring Road, making SNS Axis practical for medical practices, financial offices, and service firms.'
            ],
            [
                'heading' => 'Schedule an Office Tour',
                'body'    => 'Connect with PrimeNest Realty to view available commercial offices in Nanpura and compare unit sizes and rental or purchase options.'
            ]
        ]
    ],
    [
        'slug'        => 'dindoli-surat-row-houses-plots-2-bhk-flats',
        'title'       => 'Dindoli Surat Properties – Budget 2 BHK Flats, Row Houses & Residential Plots',
        'short_title' => 'Dindoli Surat Properties – Budget 2 BHK Flats, Row Houses & Residential Plots',
        'date'        => 'Published 10 Oct 2026',
        'category'    => 'Residential',
        'area'        => 'Dindoli, Surat',
        'image'       => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Discover affordable 2 BHK apartments, gated row houses, and residential plots in Dindoli, Surat — curated by PrimeNest Realty for families and first-time homebuyers.',
        'specs'       => [
            'Location'       => 'Dindoli, Surat',
            'Property Types' => '2 BHK Apartments, Row Houses & Residential Plots',
            'Segment'        => 'Budget & Mid-Segment Family Homes',
            'Local Office'   => 'PrimeNest Realty (Vesu & Dindoli, Surat)'
        ],
        'sections'    => [
            [
                'heading' => 'Growing Residential Hub in Dindoli',
                'body'    => 'Dindoli has become a preferred residential zone for buyers seeking spacious row houses, open plots, and 2 BHK flats within practical budgets.'
            ],
            [
                'heading' => 'Direct Local Support in Dindoli',
                'body'    => 'With our local presence in Dindoli and Vesu, PrimeNest Realty helps you shortlist verified residential properties and arrange quick family visits.'
            ]
        ]
    ],
    [
        'slug'        => 'khatu-shyam-mandir-vip-road-surat-properties',
        'title'       => 'Khatu Shyam Mandir & VIP Road Surat – Premium Flats & High-Street Retail Spaces',
        'short_title' => 'Khatu Shyam Mandir & VIP Road Surat – Premium Flats & High-Street Retail Spaces',
        'date'        => 'Published 05 Oct 2026',
        'category'    => 'Residential',
        'area'        => 'VIP Road · Vesu · Bhimrad, Surat',
        'image'       => 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'The Khatu Shyam Mandir–VIP Road–Bhimrad corridor features modern 3 & 4 BHK apartments and bustling commercial complexes for retail brands and offices.',
        'specs'       => [
            'Corridor'       => 'Khatu Shyam Mandir – VIP Road – Vesu – Bhimrad',
            'Available Units'=> '3 BHK & 4 BHK Flats, Retail Shops & Offices',
            'Connectivity'   => 'Direct link to Vesu, Althan, Piplod & Dumas Road'
        ],
        'sections'    => [
            [
                'heading' => 'Prime Residential & Commercial Belt',
                'body'    => 'VIP Road combines upscale apartment living with active retail plazas, cafes, and workspaces — ideal for both homeowners and commercial tenants.'
            ],
            [
                'heading' => 'Explore VIP Road Listings',
                'body'    => 'Check our Properties page to browse current residential and commercial listings along VIP Road, Surat.'
            ]
        ]
    ],
    [
        'slug'        => 'adajan-pal-galaxy-circle-family-apartments-surat',
        'title'       => 'Adajan & Pal Galaxy Circle Surat – 2 BHK, 3 BHK & 4 BHK Family Residences',
        'short_title' => 'Adajan & Pal Galaxy Circle Surat – 2 BHK, 3 BHK & 4 BHK Family Residences',
        'date'        => 'Published 28 Sep 2026',
        'category'    => 'Residential',
        'area'        => 'Adajan · Pal, Surat',
        'image'       => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Looking for a home near Galaxy Circle, Pal, or Gaurav Path in Adajan? PrimeNest Realty brings verified 2, 3 & 4 BHK flats in established family neighborhoods.',
        'specs'       => [
            'Locations'      => 'Adajan, Pal & Galaxy Circle, Surat',
            'Unit Options'   => '2 BHK, 3 BHK & 4 BHK Apartments',
            'Neighborhood'   => 'Schools, Parks, Riverfront & Shopping Centers'
        ],
        'sections'    => [
            [
                'heading' => 'Established Lifestyle in Adajan & Pal',
                'body'    => 'Adajan and Pal are known for wide boulevards, community parks, schools, and easy connectivity across the Tapi River to central and west Surat.'
            ],
            [
                'heading' => 'Find Your Next Home in Adajan',
                'body'    => 'Filter properties by location on PrimeNest Realty or contact our team for personalized residential recommendations.'
            ]
        ]
    ],
    [
        'slug'        => 'piplod-dumas-road-commercial-spaces-rental-yield',
        'title'       => 'Piplod & Dumas Road Commercial Properties – Showrooms, Cafes & Corporate Offices',
        'short_title' => 'Piplod & Dumas Road Commercial Properties – Showrooms, Cafes & Corporate Offices',
        'date'        => 'Published 22 Sep 2026',
        'category'    => 'Pre-Leased Investments',
        'area'        => 'Piplod · Dumas Road, Surat',
        'image'       => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Set up your flagship showroom, restaurant, or corporate office on Piplod and Dumas Road — Surat’s high-footfall commercial and lifestyle stretch.',
        'specs'       => [
            'Location'       => 'Piplod & Dumas Road, Surat',
            'Property Types' => 'Ground-Floor Showrooms, Retail Spaces & Offices',
            'Key Advantage'  => 'High Brand Visibility & Airport Road Connectivity'
        ],
        'sections'    => [
            [
                'heading' => 'High-Visibility Commercial Spaces',
                'body'    => 'Piplod and Dumas Road attract premium retail brands, showrooms, and corporate offices thanks to strong daily footfall and proximity to Surat Airport.'
            ],
            [
                'heading' => 'Leasing & Purchase Assistance',
                'body'    => 'PrimeNest Realty helps businesses find ready commercial units on Piplod and Dumas Road matching their area and frontage needs.'
            ]
        ]
    ],
    [
        'slug'        => 'bhimrad-althan-surat-2-bhk-3-bhk-flats-for-sale-rent',
        'title'       => 'Bhimrad & Althan Surat – Modern 2 BHK & 3 BHK Flats for Sale and Rent',
        'short_title' => 'Bhimrad & Althan Surat – Modern 2 BHK & 3 BHK Flats for Sale and Rent',
        'date'        => 'Published 16 Sep 2026',
        'category'    => 'Residential',
        'area'        => 'Bhimrad · Althan, Surat',
        'image'       => 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Bhimrad and Althan offer newly built 2 BHK & 3 BHK apartments just minutes from VIP Road and Vesu, ideal for working professionals and nuclear families.',
        'specs'       => [
            'Locations'      => 'Bhimrad & Althan, Surat',
            'Configurations' => '2 BHK & 3 BHK Apartments',
            'Listing Types'  => 'Buy & Monthly Rental'
        ],
        'sections'    => [
            [
                'heading' => 'Close to Vesu & VIP Road',
                'body'    => 'Living in Bhimrad or Althan keeps you minutes away from Vesu’s commercial hubs, schools, and major roads while offering modern apartment amenities.'
            ],
            [
                'heading' => 'Browse Available Units',
                'body'    => 'Visit our Properties section to check active sale and rent listings in Bhimrad and Althan.'
            ]
        ]
    ],
    [
        'slug'        => 'jahangirpura-olpad-road-villas-row-houses-plots',
        'title'       => 'Jahangirpura & Olpad Road Surat – Independent Row Houses, Villas & Plots',
        'short_title' => 'Jahangirpura & Olpad Road Surat – Independent Row Houses, Villas & Plots',
        'date'        => 'Published 10 Sep 2026',
        'category'    => 'Residential',
        'area'        => 'Jahangirpura · Olpad Road, Surat',
        'image'       => 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Looking for an independent row house, villa, or open residential plot in Surat? Explore peaceful gated communities in Jahangirpura and Olpad Road.',
        'specs'       => [
            'Locations'      => 'Jahangirpura & Olpad Road, Surat',
            'Property Types' => 'Row Houses, Duplex Villas & Open Plots',
            'Ideal For'      => 'Joint Families & Long-Term Land Buyers'
        ],
        'sections'    => [
            [
                'heading' => 'Spacious Independent Living',
                'body'    => 'Jahangirpura offers larger floor plans, private parking, and quieter surroundings just a short drive from Adajan and Rander.'
            ],
            [
                'heading' => 'Book a Property Tour',
                'body'    => 'Contact PrimeNest Realty to visit available row houses and plots in Jahangirpura.'
            ]
        ]
    ],
    [
        'slug'        => 'saroli-kadodara-warehouses-godowns-industrial-plots-surat',
        'title'       => 'Saroli & Kadodara Surat – Warehouses, Textile Godowns & Industrial Spaces',
        'short_title' => 'Saroli & Kadodara Surat – Warehouses, Textile Godowns & Industrial Spaces',
        'date'        => 'Published 04 Sep 2026',
        'category'    => 'Industrial Properties',
        'area'        => 'Saroli · Kadodara, Surat',
        'image'       => 'https://images.unsplash.com/photo-1586528116311-ad8dd3c8310d?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'PrimeNest Realty connects textile traders, distributors, and logistics operators with RCC godowns, warehouses, and industrial plots in Saroli and Kadodara.',
        'specs'       => [
            'Locations'      => 'Saroli & Kadodara Highway Belt, Surat',
            'Property Types' => 'Warehouses, Godowns & Industrial Plots',
            'Features'       => 'Truck Access, High Ceiling & Highway Connectivity'
        ],
        'sections'    => [
            [
                'heading' => 'Built for Surat’s Textile & Logistics Trade',
                'body'    => 'Saroli and Kadodara offer direct highway connectivity for goods movement, storage godowns, and commercial distribution.'
            ],
            [
                'heading' => 'List or Rent Industrial Space',
                'body'    => 'Owners can list industrial properties through PrimeNest Realty, and businesses can book site inspections with our team.'
            ]
        ]
    ],
    [
        'slug'        => 'furnished-2-bhk-3-bhk-flats-for-rent-in-surat',
        'title'       => 'Furnished & Semi-Furnished 2 BHK & 3 BHK Flats for Rent in Surat',
        'short_title' => 'Furnished & Semi-Furnished 2 BHK & 3 BHK Flats for Rent in Surat',
        'date'        => 'Published 28 Aug 2026',
        'category'    => 'Residential',
        'area'        => 'Vesu · Adajan · Piplod · Dindoli',
        'image'       => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Searching for a rental home in Surat? Browse ready-to-shift furnished and semi-furnished apartments across Vesu, Adajan, Piplod, and Dindoli.',
        'specs'       => [
            'Rental Areas'   => 'Vesu, Adajan, Piplod, Althan & Dindoli',
            'Flat Types'     => '1 BHK, 2 BHK & 3 BHK (Furnished / Semi-Furnished)',
            'Tenants'        => 'Families & Working Professionals'
        ],
        'sections'    => [
            [
                'heading' => 'Hassle-Free House Hunting in Surat',
                'body'    => 'PrimeNest Realty lists verified rental homes with clear monthly rent, deposit details, and direct appointment booking.'
            ],
            [
                'heading' => 'Find Rental Homes Now',
                'body'    => 'Go to the Properties page and filter Listing Type by Rent to view available rental flats.'
            ]
        ]
    ],
    [
        'slug'        => 'retail-shops-for-rent-and-sale-in-surat-prime-markets',
        'title'       => 'Retail Shops for Rent & Sale in Surat – High-Footfall Commercial Complexes',
        'short_title' => 'Retail Shops for Rent & Sale in Surat – High-Footfall Commercial Complexes',
        'date'        => 'Published 21 Aug 2026',
        'category'    => 'Retail Showrooms',
        'area'        => 'Vesu · Adajan · Nanpura · Dindoli',
        'image'       => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Expand your retail store, salon, pharmacy, or cafe in Surat with ground-floor commercial shops in high-footfall residential and market catchments.',
        'specs'       => [
            'Property Type'  => 'Ground & First Floor Retail Shops',
            'Locations'      => 'Vesu, Adajan, Nanpura, Piplod & Dindoli',
            'Listing Options'=> 'Outright Purchase & Commercial Lease'
        ],
        'sections'    => [
            [
                'heading' => 'Visibility & Customer Footfall',
                'body'    => 'Choosing a shop near dense residential societies or main roads ensures steady walk-in customers for retail businesses.'
            ],
            [
                'heading' => 'Inspect Available Shops',
                'body'    => 'Explore commercial shop listings on PrimeNest Realty or connect with our brokers for customized options.'
            ]
        ]
    ],
    [
        'slug'        => 'pre-leased-commercial-properties-in-surat-primenest',
        'title'       => 'Pre-Leased Commercial Offices & Showrooms in Surat – Steady Rental Properties',
        'short_title' => 'Pre-Leased Commercial Offices & Showrooms in Surat – Steady Rental Properties',
        'date'        => 'Published 14 Aug 2026',
        'category'    => 'Pre-Leased Investments',
        'area'        => 'Vesu · Piplod · Ring Road, Surat',
        'image'       => 'https://images.unsplash.com/photo-1497366811353-6870744d04b2?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Explore pre-leased offices and commercial units in Surat’s established business hubs for investors seeking immediate monthly rental returns.',
        'specs'       => [
            'Asset Category' => 'Pre-Leased Commercial Offices & Showrooms',
            'Locations'      => 'Vesu, Piplod, Nanpura & Ring Road, Surat',
            'Advantage'      => 'Immediate Rental Cash Flow'
        ],
        'sections'    => [
            [
                'heading' => 'Why Investors Look at Pre-Leased Assets',
                'body'    => 'Pre-leased commercial units come with existing tenants and active lease agreements, eliminating waiting time for occupancy.'
            ],
            [
                'heading' => 'Discuss Opportunities with PrimeNest',
                'body'    => 'Reach out to our team to review pre-leased commercial options available in Surat.'
            ]
        ]
    ],
    [
        'slug'        => 'how-to-post-your-property-on-primenest-realty-surat',
        'title'       => 'How to List Your Flat, Shop, Plot or Office on PrimeNest Realty Surat',
        'short_title' => 'How to List Your Flat, Shop, Plot or Office on PrimeNest Realty Surat',
        'date'        => 'Published 07 Aug 2026',
        'category'    => 'Commercial Offices',
        'area'        => 'All Surat Areas',
        'image'       => 'https://images.unsplash.com/photo-1560520653-9e0e4c89eb11?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Registered brokers and admins in Surat list residential flats, row houses, plots, shops, and offices on PrimeNest Realty to connect with genuine buyers and tenants.',
        'specs'       => [
            'Who Can List'   => 'Registered Brokers & Admins',
            'Supported Types'=> 'Apartments, Villas, Plots, Offices, Shops & Warehouses',
            'How To Start'   => 'Use the Broker or Admin Dashboard to publish listings'
        ],
        'sections'    => [
            [
                'heading' => 'Simple Property Listing Workflow',
                'body'    => 'Brokers and admins publish property details, location in Surat, area, price, and photos directly from their respective dashboards.'
            ],
            [
                'heading' => 'Dedicated Broker & Client Support',
                'body'    => 'Our Surat team coordinates property inquiries and site visits so owners and buyers experience smooth communication.'
            ]
        ]
    ],
    [
        'slug'        => 'book-verified-property-site-visit-in-surat-primenest',
        'title'       => 'Book a Guided Property Site Visit in Surat with PrimeNest Realty',
        'short_title' => 'Book a Guided Property Site Visit in Surat with PrimeNest Realty',
        'date'        => 'Published 01 Aug 2026',
        'category'    => 'Residential',
        'area'        => 'Vesu · Adajan · Dindoli · Piplod',
        'image'       => 'https://images.unsplash.com/photo-1570129477492-45c003edd2be?auto=format&fit=crop&w=1000&q=80',
        'summary'     => 'Compare multiple residential and commercial properties across Surat in one scheduled visit with local guidance from Atul Baghel, Sumit Sharma, and Kanhaiya Patel.',
        'specs'       => [
            'Coverage Areas' => 'Vesu, Dindoli, Adajan, Pal, Piplod & Nanpura',
            'Services'       => 'Buying, Selling, Commercial Leasing & Site Visits',
            'Direct Helpline'=> '+91 96383 50798 / +91 81401 89202 / +91 88662 57719'
        ],
        'sections'    => [
            [
                'heading' => 'Compare Options Side-by-Side',
                'body'    => 'Instead of visiting scattered listings alone, PrimeNest Realty organizes shortlisted properties in your preferred Surat area and budget.'
            ],
            [
                'heading' => 'Connect with Our Team Today',
                'body'    => 'Use the Contact page or call us directly to schedule your property visit in Surat.'
            ]
        ]
    ],
];

if ($conn) {
    try {
        $tblChk = @$conn->query("SHOW TABLES LIKE 'blogs'");
        if ($tblChk && $tblChk->num_rows > 0) {
            $bRes = @$conn->query("SELECT * FROM `blogs` ORDER BY id DESC LIMIT 20");
            if ($bRes) {
                $dbPosts = [];
                while ($row = $bRes->fetch_assoc()) {
                    $bStatus = strtolower(trim((string)($row['status'] ?? 'published')));
                    if ($bStatus === 'draft') {
                        continue;
                    }
                    $bid = (int)($row['id'] ?? 0);
                    $bTitle = trim((string)($row['title'] ?? 'Property Blog'));
                    $bCat = trim((string)($row['category'] ?? 'Residential'));
                    $bAuthor = trim((string)($row['author'] ?? 'PrimeNest Realty'));
                    $bBody = (string)($row['content'] ?? ($row['description'] ?? ($row['body'] ?? '')));
                    $bSummary = trim((string)($row['excerpt'] ?? ''));
                    if ($bSummary === '') {
                        $plain = trim(strip_tags($bBody));
                        $bSummary = mb_substr($plain, 0, 175) . (mb_strlen($plain) > 175 ? '...' : '');
                    }
                    $bDate = !empty($row['created_at']) ? ('Published ' . date('d M Y', strtotime((string)$row['created_at']))) : 'Published Recently';
                    $slug = 'db-blog-' . $bid;

                    $dbPosts[] = [
                        'slug'        => $slug,
                        'title'       => $bTitle,
                        'short_title' => $bTitle,
                        'date'        => $bDate,
                        'category'    => $bCat !== '' ? $bCat : 'Residential',
                        'area'        => 'Surat, Gujarat',
                        'image'       => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1000&q=80',
                        'summary'     => $bSummary,
                        'specs'       => [
                            'Category'   => $bCat !== '' ? $bCat : 'Residential',
                            'Author'     => $bAuthor,
                            'Published'  => $bDate,
                            'Location'   => 'Surat, Gujarat',
                            'Managed By' => 'PrimeNest Realty, Surat'
                        ],
                        'sections'    => [
                            [
                                'heading' => $bTitle,
                                'body'    => $bBody !== '' ? $bBody : $bSummary
                            ]
                        ]
                    ];
                }
                if (!empty($dbPosts)) {
                    $posts = array_merge($dbPosts, $posts);
                }
            }
        }
    } catch (Throwable $err) {
        // Fallback to built-in posts
    }
}

$selectedSlug = isset($_GET['post']) ? trim((string)$_GET['post']) : '';
$activePost   = null;
if ($selectedSlug !== '') {
    foreach ($posts as $item) {
        if ($item['slug'] === $selectedSlug) {
            $activePost = $item;
            break;
        }
    }
}

$searchQuery = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$selectedCat = isset($_GET['cat']) ? trim((string)$_GET['cat']) : '';

$filteredPosts = array_values(array_filter($posts, function ($p) use ($searchQuery, $selectedCat) {
    $catMatch = ($selectedCat === '' || strcasecmp($p['category'], $selectedCat) === 0);
    if (!$catMatch) {
        return false;
    }
    if ($searchQuery === '') {
        return true;
    }
    $hay = strtolower($p['title'] . ' ' . $p['short_title'] . ' ' . $p['area'] . ' ' . $p['category'] . ' ' . $p['summary']);
    return strpos($hay, strtolower($searchQuery)) !== false;
}));

$role = strtolower(trim((string)($_SESSION['user_role'] ?? '')));
$canPostProp = (!empty($_SESSION['admin_id']) || in_array($role, ['broker', 'admin'], true));
$loggedIn = !empty($_SESSION['user_id']) || !empty($_SESSION['admin_id']);
if (!empty($_SESSION['admin_id']) || $role === 'admin') {
    $dashUrl = 'admin/dashboard.php';
    $dashLabel = 'Admin Dashboard';
} elseif ($role === 'broker') {
    $dashUrl = 'broker/dashboard.php';
    $dashLabel = 'Broker Dashboard';
} else {
    $dashUrl = 'user/dashboard.php';
    $dashLabel = 'User Dashboard';
}

$totalCount = count($posts);
$pageTitle  = $activePost ? ($activePost['short_title'] . ' | PrimeNest Realty') : 'Surat Property Blogs & Listings Guide | PrimeNest Realty';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?></title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { font-size: 15.5px; }
    body {
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #f5f7fa;
      color: #0f172a;
      font-size: 0.94rem;
      font-weight: 400;
      line-height: 1.5;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    a { text-decoration: none; color: inherit; }
    button, input { font-family: inherit; }

    /* Headlines & Titles Normal Weight (400) */
    h1, h2, h3, h4, .brand-logo, .f-brand, .section-head h2, .article-shell h1, .hero-brand-card strong, .guide-box h2, .article-section h3 {
      font-weight: 400 !important;
      letter-spacing: -0.01em;
    }

    .topbar {
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      position: sticky;
      top: 0;
      z-index: 100;
    }
    .topbar-inner {
      width: 100%;
      padding: 9px clamp(14px, 2.5vw, 36px);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: nowrap;
    }
    .brand-left { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 5px 11px;
      border-radius: 999px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      color: #0f172a;
      font-size: 0.78rem;
      font-weight: 400;
      cursor: pointer;
    }
    .back-btn:hover { background: #163a6d; color: #ffffff; border-color: #163a6d; }
    .brand-logo { font-size: 17px; color: #163a6d; line-height: 1.06; }
    .brand-logo span { display: block; font-size: 8.5px; letter-spacing: 1.5px; color: #b45309; }

    .nav-links {
      display: flex;
      align-items: center;
      gap: 15px;
      font-size: 0.85rem;
      font-weight: 400;
      color: #334155;
    }
    .nav-links a { padding: 3px 2px; border-bottom: 2px solid transparent; white-space: nowrap; }
    .nav-links a:hover { color: #163a6d; }
    .nav-links a.active { color: #163a6d; border-bottom-color: #163a6d; }

    .nav-right { display: flex; align-items: center; gap: 8px; font-size: 0.78rem; flex-shrink: 0; white-space: nowrap; }
    .login-pill { background: #163a6d; color: #ffffff; padding: 5px 11px; border-radius: 6px; font-weight: 400; }
    .logout-pill { background: #dc2626; color: #ffffff; padding: 5px 10px; border-radius: 6px; font-weight: 400; }

    .menu-wrap { position: relative; }
    .menu-toggle {
      display: inline-flex;
      flex-direction: column;
      justify-content: center;
      gap: 4px;
      width: 36px;
      height: 32px;
      padding: 0 8px;
      border-radius: 6px;
      border: 1px solid #163a6d;
      background: #163a6d;
      cursor: pointer;
    }
    .menu-toggle span {
      display: block;
      width: 100%;
      height: 2px;
      background: #ffffff;
      border-radius: 2px;
    }
    .menu-toggle:hover { background: #1d324c; }

    .menu-dropdown {
      display: none;
      position: absolute;
      right: 0;
      top: calc(100% + 8px);
      min-width: 210px;
      background: #ffffff;
      color: #0f172a;
      border: 1px solid #cbd5e1;
      border-radius: 9px;
      box-shadow: 0 12px 26px rgba(15, 23, 42, 0.16);
      padding: 6px;
      z-index: 200;
    }
    .menu-dropdown.open { display: block; }
    .menu-dropdown a {
      display: block;
      padding: 7px 11px;
      border-radius: 6px;
      font-size: 0.82rem;
      font-weight: 400;
      color: #0f172a;
    }
    .menu-dropdown a:hover {
      background: #f1f5f9;
      color: #163a6d;
    }

    .wrap {
      flex: 1;
      width: 100%;
      padding: 18px clamp(16px, 2.5vw, 36px) 40px;
    }

    .search-row {
      display: flex;
      justify-content: flex-end;
      margin-bottom: 12px;
    }
    .search-box {
      display: flex;
      align-items: center;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 7px;
      padding: 5px 11px;
      width: 100%;
      max-width: 310px;
      gap: 7px;
    }
    .search-box input {
      border: none;
      outline: none;
      width: 100%;
      font-size: 0.82rem;
      color: #0f172a;
      background: transparent;
    }

    .hero-grid {
      display: grid;
      grid-template-columns: 1.55fr 1fr;
      gap: 16px;
      margin-bottom: 24px;
      align-items: stretch;
    }
    .featured-banner {
      position: relative;
      border-radius: 12px;
      overflow: hidden;
      min-height: 295px;
      background: #0f294d;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      border: 1px solid #cbd5e1;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
    }
    .featured-banner img {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      opacity: 1;
    }
    .featured-content {
      position: relative;
      z-index: 2;
      padding: 20px 20px 16px;
      background: linear-gradient(180deg, rgba(15, 23, 42, 0.78) 0%, rgba(15, 23, 42, 0.34) 55%, rgba(15, 23, 42, 0.86) 100%);
      flex: 1;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .hero-top-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 12px;
    }
    .featured-banner h1 {
      font-size: clamp(18px, 1.8vw, 22px);
      color: #ffffff;
      line-height: 1.24;
      margin-bottom: 7px;
      text-shadow: 0 2px 6px rgba(0, 0, 0, 0.45);
    }
    .featured-banner .hero-sub {
      font-size: 0.82rem;
      color: #f1f5f9;
      max-width: 520px;
      line-height: 1.42;
      text-shadow: 0 1px 5px rgba(0, 0, 0, 0.45);
    }
    .hero-brand-card {
      background: rgba(255, 255, 255, 0.96);
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      padding: 6px 10px;
      text-align: center;
      box-shadow: 0 3px 10px rgba(15, 23, 42, 0.12);
      flex-shrink: 0;
    }
    .hero-brand-card strong { display: block; color: #163a6d; font-size: 0.78rem; }
    .hero-brand-card span { display: block; color: #b45309; font-size: 0.58rem; letter-spacing: 1.1px; }

    .cat-pills-bar {
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 6px;
      margin-top: 14px;
      background: rgba(255, 255, 255, 0.96);
      border: 1px solid #e2e8f0;
      border-radius: 9px;
      padding: 6px;
    }
    .cat-pill-item {
      text-align: center;
      padding: 5px 5px;
      border-radius: 6px;
      font-size: 0.7rem;
      color: #1e293b;
      background: #f8fafc;
      border: 1px solid transparent;
      line-height: 1.22;
    }
    .cat-pill-item:hover, .cat-pill-item.active {
      background: #eff6ff;
      color: #163a6d;
      border-color: #93c5fd;
    }

    .side-stack {
      display: flex;
      flex-direction: column;
      gap: 11px;
    }
    .side-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      padding: 11px 13px;
      box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
      display: flex;
      flex-direction: column;
      gap: 6px;
    }
    .side-mini-imgs {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      height: 72px;
    }
    .side-mini-imgs img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 6px;
    }
    .side-date {
      font-size: 0.68rem;
      color: #163a6d;
      background: #eff6ff;
      display: inline-block;
      padding: 2px 7px;
      border-radius: 4px;
      width: fit-content;
    }
    .side-card h3 { font-size: 0.82rem; color: #0f172a; line-height: 1.3; }
    .side-card p { font-size: 0.74rem; color: #475569; line-height: 1.38; }

    .section-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
      gap: 10px;
      flex-wrap: wrap;
    }
    .section-head h2 { font-size: 0.98rem; color: #0f172a; }
    .clear-filter { font-size: 0.76rem; color: #163a6d; text-decoration: underline; }

    .blog-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 16px;
    }
    .blog-card {
      background: #ffffff;
      border-radius: 10px;
      border: 1px solid #e2e8f0;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
      overflow: hidden;
      display: flex;
      flex-direction: column;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .blog-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(22, 58, 109, 0.09);
    }
    .thumb-wrap {
      height: 160px;
      background: #0f294d;
      overflow: hidden;
    }
    .thumb-wrap img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }
    .card-body {
      padding: 12px 14px 14px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      flex: 1;
      gap: 8px;
    }
    .pub-tag {
      display: inline-block;
      font-size: 0.68rem;
      color: #163a6d;
      background: #eff6ff;
      padding: 2px 7px;
      border-radius: 4px;
      margin-bottom: 5px;
    }
    .blog-card h3 {
      font-size: 0.84rem;
      color: #0f172a;
      line-height: 1.32;
      margin-bottom: 5px;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .blog-card p {
      font-size: 0.76rem;
      color: #475569;
      line-height: 1.42;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .read-link {
      font-size: 0.76rem;
      color: #163a6d;
      display: inline-flex;
      align-items: center;
      gap: 4px;
    }
    .read-link:hover { color: #b45309; }

    .breadcrumb {
      font-size: 0.74rem;
      color: #64748b;
      margin-bottom: 10px;
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
    }
    .breadcrumb a:hover { color: #163a6d; text-decoration: underline; }
    .article-shell {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 20px clamp(16px, 3vw, 30px);
      box-shadow: 0 5px 18px rgba(15, 23, 42, 0.04);
    }
    .article-shell h1 {
      font-size: clamp(18px, 1.9vw, 22px);
      color: #0f172a;
      line-height: 1.26;
      margin-bottom: 7px;
    }
    .article-meta {
      font-size: 0.76rem;
      color: #475569;
      margin-bottom: 14px;
      padding-bottom: 10px;
      border-bottom: 1px solid #e2e8f0;
    }
    .article-hero-img {
      width: 100%;
      max-height: 300px;
      object-fit: cover;
      border-radius: 10px;
      margin-bottom: 16px;
      border: 1px solid #e2e8f0;
    }
    .guide-box {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-left: 4px solid #163a6d;
      border-radius: 8px;
      padding: 13px 15px;
      margin-bottom: 16px;
    }
    .guide-box h2 { font-size: 0.88rem; color: #0f172a; margin-bottom: 4px; }
    .guide-box p { font-size: 0.8rem; color: #334155; }

    .spec-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 18px;
      font-size: 0.78rem;
    }
    .spec-table th, .spec-table td {
      border: 1px solid #e2e8f0;
      padding: 7px 11px;
      text-align: left;
      vertical-align: top;
    }
    .spec-table th {
      width: 175px;
      background: #f8fafc;
      color: #163a6d;
    }

    .article-section { margin-bottom: 14px; }
    .article-section h3 { font-size: 0.9rem; color: #0f172a; margin-bottom: 5px; }
    .article-section p { font-size: 0.82rem; color: #334155; line-height: 1.54; }

    .article-nav-bar {
      margin-top: 20px;
      padding-top: 12px;
      border-top: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
    }
    .btn-primary {
      background: #163a6d;
      color: #ffffff;
      padding: 7px 13px;
      border-radius: 7px;
      font-size: 0.78rem;
      display: inline-block;
    }
    .btn-secondary {
      background: #f1f5f9;
      color: #0f172a;
      border: 1px solid #cbd5e1;
      padding: 7px 13px;
      border-radius: 7px;
      font-size: 0.78rem;
      display: inline-block;
    }

    .connect-banner {
      width: 100%;
      background: #1e2022;
      color: #ffffff;
      text-align: center;
      padding: 30px clamp(16px, 3vw, 44px);
    }
    .connect-banner h2 { font-size: 1.08rem; margin-bottom: 6px; }
    .connect-banner p { color: #cbd5e1; font-size: 0.8rem; max-width: 700px; margin: 0 auto 12px; }
    .connect-btn {
      display: inline-block;
      background: #163a6d;
      color: #ffffff;
      border: 1px solid #3b82f6;
      padding: 7px 15px;
      border-radius: 7px;
      font-size: 0.78rem;
    }

    .rich-footer {
      width: 100%;
      background: #1a497d;
      color: #e2e8f0;
      padding: 28px clamp(16px, 3vw, 48px) 16px;
    }
    .footer-top {
      display: grid;
      grid-template-columns: 1.4fr 1fr;
      gap: 20px;
      padding-bottom: 16px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    }
    .f-brand { font-size: 17px; color: #ffffff; line-height: 1.08; }
    .f-brand span { display: block; font-size: 8.5px; letter-spacing: 1.6px; color: #facc15; margin-top: 2px; }
    .f-desc { font-size: 0.78rem; color: #e2e8f0; max-width: 450px; margin: 7px 0; }
    .f-addr { font-size: 0.76rem; color: #cbd5e1; }
    .f-contact h4 { font-size: 0.84rem; color: #ffffff; margin-bottom: 7px; text-transform: uppercase; }
    .f-contact-list { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: 0.78rem; }
    .f-contact-list a:hover { color: #facc15; }
    .footer-cols {
      display: grid;
      grid-template-columns: repeat(3, minmax(150px, 1fr));
      gap: 18px;
      padding: 17px 0 14px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.16);
    }
    .footer-col h4 { font-size: 0.84rem; color: #ffffff; margin-bottom: 7px; text-transform: uppercase; }
    .footer-col ul { list-style: none; display: flex; flex-direction: column; gap: 4px; font-size: 0.76rem; color: #dbeafe; }
    .footer-col a:hover { color: #facc15; }
    .footer-copy {
      padding-top: 12px;
      display: flex;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 8px;
      font-size: 0.74rem;
      color: #cbd5e1;
    }

    @media (max-width: 1024px) {
      .topbar-inner { flex-wrap: wrap; }
      .hero-grid { grid-template-columns: 1fr; }
      .blog-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .cat-pills-bar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
      .footer-top { grid-template-columns: 1fr; }
    }
    @media (max-width: 680px) {
      .blog-grid { grid-template-columns: 1fr; }
      .cat-pills-bar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .footer-cols { grid-template-columns: 1fr; }
    }
  </style>
  <link rel="stylesheet" href="assets/css/primenest-style.css?v=<?= e($cssVer) ?>" />
</head>
<body>
  <header class="topbar">
    <div class="topbar-inner">
      <div class="brand-left">
        <button type="button" class="back-btn" onclick="if(history.length>1){history.back();}else{location.href='index.php';}">← Back</button>
        <a href="index.php" class="brand-logo" title="Go to Home Page">PrimeNest<span>REALTY</span></a>
      </div>

      <nav class="nav-links" aria-label="Primary Navigation">
        <a href="index.php">Home</a>
        <a href="properties.php">Properties</a>
        <a href="blogs.php" class="active">Blogs</a>
        <a href="about.php">About</a>
        <a href="contact.php">Contact</a>
      </nav>

      <div class="nav-right">
        <a href="tel:919638350798">📞 +91 96383 50798</a>
        <?php if ($loggedIn): ?>
          <div class="menu-wrap">
            <button type="button" class="menu-toggle" id="blogsMenuBtn" aria-label="Open Navigation Menu" aria-expanded="false">
              <span></span>
              <span></span>
              <span></span>
            </button>
            <div class="menu-dropdown" id="blogsMenuDropdown">
              <a href="<?= e($dashUrl) ?>"><?= e($dashLabel) ?></a>
              <a href="user/properties.php">Client Properties</a>
              <a href="user/appointments.php">My Appointments</a>
              <a href="auth/logout.php">Logout</a>
            </div>
          </div>
          <a href="auth/logout.php" class="logout-pill">Logout</a>
        <?php else: ?>
          <a href="auth/login.php" class="login-pill">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="wrap">
    <?php if ($activePost): ?>
      <div class="breadcrumb">
        <a href="index.php">Home</a>
        <span>/</span>
        <a href="blogs.php">Blogs</a>
        <span>/</span>
        <span><?= e($activePost['short_title']) ?></span>
      </div>

      <article class="article-shell">
        <h1><?= e($activePost['title']) ?></h1>
        <div class="article-meta">
          <?= e($activePost['date']) ?> by PrimeNest Realty · Area: <span><?= e($activePost['area']) ?></span>
        </div>

        <img src="<?= e($activePost['image']) ?>" alt="<?= e($activePost['title']) ?>" class="article-hero-img" />

        <div class="guide-box">
          <h2>Property &amp; Area Overview</h2>
          <p><?= e($activePost['summary']) ?></p>
        </div>

        <table class="spec-table">
          <?php foreach ($activePost['specs'] as $k => $v): ?>
            <tr>
              <th><?= e($k) ?></th>
              <td><?= e($v) ?></td>
            </tr>
          <?php endforeach; ?>
        </table>

        <?php foreach ($activePost['sections'] as $sec): ?>
          <section class="article-section">
            <h3><?= e($sec['heading']) ?></h3>
            <p><?= e($sec['body']) ?></p>
          </section>
        <?php endforeach; ?>

        <div class="article-nav-bar">
          <a href="blogs.php" class="btn-secondary">← All <?= $totalCount ?> Property Blogs</a>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <?php if ($canPostProp): ?>
              <a href="post-property.php" class="btn-primary">+ Post Your Property</a>
            <?php endif; ?>
            <a href="contact.php" class="btn-secondary">Book Site Visit in Surat</a>
          </div>
        </div>
      </article>

    <?php else: ?>
      <form method="get" action="blogs.php" class="search-row">
        <?php if ($selectedCat !== ''): ?>
          <input type="hidden" name="cat" value="<?= e($selectedCat) ?>" />
        <?php endif; ?>
        <div class="search-box">
          <span>🔍</span>
          <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="Search Vesu, Dindoli, Nanpura..." />
        </div>
      </form>

      <section class="hero-grid">
        <div class="featured-banner">
          <img src="<?= e($posts[0]['image']) ?>" alt="Surat Properties" />
          <div class="featured-content">
            <div class="hero-top-row">
              <div>
                <h1>Explore Residential &amp; Commercial Properties in Surat</h1>
                <p class="hero-sub">2 BHK, 3 BHK &amp; 4 BHK Flats, Row Houses, Plots, Showrooms &amp; Offices across Vesu, Nanpura, VIP Road, Pal, Dindoli &amp; Piplod.</p>
              </div>
              <div class="hero-brand-card">
                <strong>PrimeNest</strong>
                <span>REALTY · SURAT</span>
              </div>
            </div>

            <?php
            $cats = ['Residential', 'Commercial Offices', 'Retail Showrooms', 'Industrial Properties', 'Pre-Leased Investments'];
            ?>
            <div class="cat-pills-bar">
              <?php foreach ($cats as $c): ?>
                <a href="blogs.php?cat=<?= urlencode($c) ?>" class="cat-pill-item <?= strcasecmp($selectedCat, $c) === 0 ? 'active' : '' ?>">
                  <?= e($c) ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div class="side-stack">
          <div class="side-card">
            <div class="side-mini-imgs">
              <img src="<?= e($posts[1]['image']) ?>" alt="Vesu Commercial" />
              <img src="<?= e($posts[6]['image']) ?>" alt="Piplod Commercial" />
            </div>
            <span class="side-date"><?= e($posts[1]['date']) ?></span>
            <h3><a href="blogs.php?post=<?= urlencode($posts[1]['slug']) ?>"><?= e($posts[1]['short_title']) ?></a></h3>
            <p><?= e($posts[1]['summary']) ?></p>
          </div>

          <div class="side-card">
            <span class="side-date"><?= e($posts[3]['date']) ?></span>
            <h3><a href="blogs.php?post=<?= urlencode($posts[3]['slug']) ?>"><?= e($posts[3]['short_title']) ?></a></h3>
            <p><?= e($posts[3]['summary']) ?></p>
          </div>
        </div>
      </section>

      <div class="section-head">
        <h2>
          <?php if ($selectedCat !== '' || $searchQuery !== ''): ?>
            Matching Property Blogs (<?= count($filteredPosts) ?>)
          <?php else: ?>
            PrimeNest Realty Surat Property Blogs (<?= $totalCount ?> Articles)
          <?php endif; ?>
        </h2>
        <?php if ($selectedCat !== '' || $searchQuery !== ''): ?>
          <a href="blogs.php" class="clear-filter">Show all <?= $totalCount ?> blogs</a>
        <?php endif; ?>
      </div>

      <?php if (empty($filteredPosts)): ?>
        <div class="guide-box">
          <h2>No matching blog found</h2>
          <p>Try searching with another location like <em>Vesu</em>, <em>Dindoli</em>, <em>Nanpura</em>, or <a href="blogs.php" style="color:#163a6d;text-decoration:underline;">view all <?= $totalCount ?> blogs</a>.</p>
        </div>
      <?php else: ?>
        <div class="blog-grid">
          <?php foreach ($filteredPosts as $post): ?>
            <article class="blog-card">
              <a href="blogs.php?post=<?= urlencode($post['slug']) ?>" class="thumb-wrap">
                <img src="<?= e($post['image']) ?>" alt="<?= e($post['short_title']) ?>" loading="lazy" />
              </a>
              <div class="card-body">
                <div>
                  <span class="pub-tag"><?= e($post['date']) ?></span>
                  <h3>
                    <a href="blogs.php?post=<?= urlencode($post['slug']) ?>"><?= e($post['short_title']) ?></a>
                  </h3>
                  <p><?= e($post['summary']) ?></p>
                </div>
                <div>
                  <a href="blogs.php?post=<?= urlencode($post['slug']) ?>" class="read-link">Read Full Article →</a>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </main>

  <section class="connect-banner">
    <h2>Connect With Us</h2>
    <p>Looking to buy, sell, or rent a flat, row house, plot, shop, or office in Surat? Connect with PrimeNest Realty for verified listings and site visits.</p>
    <a href="contact.php" class="connect-btn">Get In Touch →</a>
  </section>

  <footer class="rich-footer">
    <div class="footer-top">
      <div>
        <div class="f-brand">PrimeNest Realty<span>PROPERTY MANAGEMENT</span></div>
        <p class="f-desc">Residential and commercial property buying, selling, and leasing across Vesu, Nanpura, VIP Road, Pal, Dindoli, and Piplod in Surat.</p>
        <div class="f-addr">📍 Vesu &amp; Dindoli, Surat, Gujarat 395007</div>
      </div>

      <div class="f-contact">
        <h4>Contact</h4>
        <ul class="f-contact-list">
          <li><a href="tel:919638350798">📞 Atul Baghel: +91 96383 50798</a></li>
          <li><a href="tel:918140189202">📞 Sumit Sharma: +91 81401 89202</a></li>
          <li><a href="tel:918866257719">📞 Kanhaiya Patel: +91 88662 57719</a></li>
          <li><a href="mailto:contact@primenestrealty.in">✉ contact@primenestrealty.in</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-cols">
      <div class="footer-col">
        <h4>Explore</h4>
        <ul>
          <li><a href="properties.php">2 BHK &amp; 3 BHK Apartments</a></li>
          <li><a href="properties.php">Row Houses &amp; Villas</a></li>
          <li><a href="properties.php">Commercial Offices &amp; Shops</a></li>
          <li><a href="properties.php">Buy &amp; Rent in Surat</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Company</h4>
        <ul>
          <li><a href="about.php">About Us</a></li>
          <li><a href="blogs.php">Property Blogs</a></li>
          <li><a href="contact.php">Contact Us</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h4>Surat Areas</h4>
        <ul>
          <li><a href="blogs.php?q=Vesu">Vesu &amp; VIP Road Properties</a></li>
          <li><a href="blogs.php?q=Nanpura">Nanpura Commercial Spaces</a></li>
          <li><a href="blogs.php?q=Dindoli">Dindoli Homes &amp; Plots</a></li>
          <li><a href="auth/login.php">Broker / Admin Login</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-copy">
      <div>© <?= date('Y') ?> PrimeNest Realty, Surat. All rights reserved.</div>
      <div>Atul Baghel · Sumit Sharma · Kanhaiya Patel</div>
    </div>
  </footer>

  <script>
    (function () {
      var bBtn = document.getElementById('blogsMenuBtn');
      var bMenu = document.getElementById('blogsMenuDropdown');
      if (bBtn && bMenu) {
        bBtn.addEventListener('click', function (ev) {
          ev.stopPropagation();
          var open = bMenu.classList.toggle('open');
          bBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function () {
          bMenu.classList.remove('open');
          bBtn.setAttribute('aria-expanded', 'false');
        });
      }
    })();
  </script>
</body>
</html>