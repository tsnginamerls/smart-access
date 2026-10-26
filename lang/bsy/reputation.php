<?php

// Seller reputation card + the seller's Reviews dashboard (/seller/reviews):
// App\Services\SellerReputation, App\Services\ReviewAnalytics.
return [
    'page_title' => 'Mga Review',
    'page_subtitle' => 'Mga rating, komento sa mamalitay ug imong reputasyon',

    // Reputation card
    'card_title' => 'Imong reputasyon isip tigbaligya',
    'strikes' => ':count sa :limit ka strike',
    'status_good' => 'Maayo ang imong kahimtang — walay strike',
    'status_warning' => 'Naa kay strike gikan sa negatibo nga review',
    'status_at_risk' => 'Usa pa ka negatibo nga review ug itago ang imong mga produkto',
    'status_restricted' => 'Gipugngan ang pagbaligya — gitago sa mga mamalitay ang imong mga produkto',
    'progress' => ':done sa :offset ka positibo nga review aron mawala ang usa ka strike',
    'how_title' => 'Unsaon kini paglihok',
    'how_negative' => 'Ang review nga 1–2★ usa ka strike.',
    'how_positive' => 'Matag :offset ka tinuod nga review nga 4–5★ human niini motangtang og usa ka strike.',
    'how_limit' => 'Kon :limit na ka strike, itago ang imong mga produkto hangtod susihon sa admin ang imong account.',
    'read_terms' => 'Basaha ang Mga Termino ug Kondisyon',
    'totals' => ':positive positibo · :neutral neutral · :negative negatibo · :cleared ka strike ang natangtang',

    // Dashboard
    'range_30d' => '30 ka adlaw',
    'range_90d' => '90 ka adlaw',
    'range_12m' => '12 ka bulan',
    'range_all' => 'Tanan',
    'kpi_average' => 'Kasagaran nga rating',
    'kpi_reviews' => 'Mga review',
    'kpi_positive' => 'Positibo (4–5★)',
    'kpi_negative' => 'Negatibo (1–2★)',
    'kpi_review_rate' => 'Rate sa review',
    'kpi_review_rate_hint' => 'sa nabaligya nga butang ang na-review',
    'kpi_with_text' => ':count ang naay sinulat nga komento',
    'vs_previous' => 'kumpara sa miaging panahon',
    'distribution' => 'Pagkabahin sa rating',
    'trend' => 'Dagan sa mga review',
    'trend_hint' => 'Bar = gidaghanon sa review; ang numero sa ilawom sa matag bar mao ang kasagaran nga rating.',
    'top_products' => 'Labing taas og rating nga produkto',
    'low_products' => 'Mga produkto nga angay atimanon',
    'praised' => 'Unsay gidayeg sa mga mamalitay',
    'complaints' => 'Unsay gireklamo sa mga mamalitay',
    'no_keywords' => 'Kulang pa ang sinulat nga mga review.',
    'recent' => 'Pinakabag-o nga mga review',
    'recent_negative' => 'Pinakabag-o nga negatibo nga review',
    'no_reviews' => 'Wala pay review niini nga panahon',
    'no_reviews_body' => 'Mogawas dinhi ang mga review kon i-rate na sa mamalitay ang mga produkto gikan sa ilang nahuman nga order.',
    'stars' => ':count★',
    'reviews_count' => '{1} :count ka review|[2,*] :count ka review',
    'anonymous' => 'Mamalitay',
    'none' => 'Wala pay ipakita.',
    'all_ratings' => 'Tanan',
];
