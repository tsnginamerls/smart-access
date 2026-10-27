<?php

// Seller reputation card + the seller's Reviews dashboard (/seller/reviews):
// App\Services\SellerReputation, App\Services\ReviewAnalytics.
return [
    'page_title' => 'Reviews',
    'page_subtitle' => 'Ratings, buyer feedback and your reputation',

    // Reputation card
    'card_title' => 'Your seller reputation',
    'strikes' => ':count of :limit strikes',
    'status_good' => 'Good standing — no strikes',
    'status_warning' => 'You have a strike from a negative review',
    'status_at_risk' => 'One more negative review will hide your products',
    'status_restricted' => 'Selling is restricted — your products are hidden from buyers',
    'progress' => ':done of :offset positive reviews toward clearing a strike',
    'how_title' => 'How it works',
    'how_negative' => 'A 1–2★ review is a strike.',
    'how_positive' => 'Every :offset verified 4–5★ reviews after it clear one strike.',
    'how_limit' => 'At :limit strikes your products are hidden until the admin reviews your account.',
    'read_terms' => 'Read the Terms and Conditions',
    'totals' => ':positive positive · :neutral neutral · :negative negative · :cleared strike(s) cleared',

    // Dashboard
    'range_30d' => '30 days',
    'range_90d' => '90 days',
    'range_12m' => '12 months',
    'range_all' => 'All time',
    'kpi_average' => 'Average rating',
    'kpi_reviews' => 'Reviews',
    'kpi_positive' => 'Positive (4–5★)',
    'kpi_negative' => 'Negative (1–2★)',
    'kpi_review_rate' => 'Review rate',
    'kpi_review_rate_hint' => 'of items sold got a review',
    'kpi_with_text' => ':count with a written comment',
    'vs_previous' => 'vs previous period',
    'distribution' => 'Rating breakdown',
    'trend' => 'Review trend',
    'trend_hint' => 'Bars = number of reviews; the line under each bar is the average rating.',
    'top_products' => 'Best-rated products',
    'low_products' => 'Products that need attention',
    'praised' => 'What buyers praise',
    'complaints' => 'What buyers complain about',
    'no_keywords' => 'Not enough written reviews yet.',
    'recent' => 'Latest reviews',
    'recent_negative' => 'Latest negative reviews',
    'no_reviews' => 'No reviews in this period yet',
    'no_reviews_body' => 'Reviews appear here once buyers rate the products from their completed orders.',
    'stars' => ':count★',
    'reviews_count' => '{1} :count review|[2,*] :count reviews',
    'anonymous' => 'Buyer',
    'none' => 'Nothing to show yet.',
    'all_ratings' => 'All',

    // Products hidden by a bad review (App\Services\ProductFeedback)
    'hidden_badge' => 'Hidden: bad review',
    'hidden_needs' => '{1} Comes back after :count more good review (4–5★).|[2,*] Comes back after :count more good reviews (4–5★).',
    'hidden_title' => 'Products hidden because of a bad review',
    'hidden_body' => 'Buyers can’t see or order these until good reviews outweigh the bad one. Editing the product won’t bring it back — contact the buyer, fix the problem, and ask them to update their review.',
    'hidden_since' => 'Hidden since :date',
    'hidden_last_review' => 'Bad review',
    'how_hidden' => 'A product with a 1–2★ review is hidden right away; :restore good review(s) after each bad one bring it back.',
];
