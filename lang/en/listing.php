<?php

// Product listing review and listing rules (panel revision: "products must be
// realistic, valid and relevant") — App\Services\ListingReview,
// SellerProductForm, the seller's product list.
return [
    'status_approved' => 'Live',
    'status_pending' => 'Waiting for review',
    'status_rejected' => 'Not approved',
    'pending_notice' => 'New listings are checked by the admin before buyers can see them, usually within a day.',
    'rejected_notice' => 'Not approved: :reason Edit the listing to fix it and it will be reviewed again.',
    'saved_pending' => 'Saved! Your listing will be visible to buyers once the admin approves it.',
    'guidelines_title' => 'Listing rules',
    'guidelines' => 'Use your own clear photos, the real name, an honest description (what it is, size or weight, how it’s made), the correct price and the stock you really have. Listings that look fake, unrealistic or unrelated to local products are not approved.',

    'photo_required' => 'Add at least one clear photo of the actual product.',
    'description_required' => 'Describe the product in at least :min characters (what it is, size or weight, ingredients or materials).',
    'name_invalid' => 'Use the product’s real name (letters, at least 3 characters).',
    'price_range' => 'Enter a realistic price between ₱:min and ₱:max.',
    'stock_range' => 'Enter the stock you really have (0 to :max).',
    'restricted' => 'You can’t add or publish products while selling is restricted on your account.',
];
