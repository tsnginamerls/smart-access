<?php

// Seller Terms and Conditions (panel revision). Shown at /terms, accepted at
// seller registration and on /seller/terms (EnsureSellerAcceptedTerms).
// :rate, :offset and :limit are filled in from Admin settings when shown.
// Bump config('terms.version') when the substance changes.
return [
    'title' => 'Seller Terms and Conditions',
    'updated' => 'Version :version · effective :date',
    'intro' => 'These terms apply to everyone who sells on SariLikha, the online marketplace for smallholder entrepreneurs of Carrascal, Cantilan, Madrid, Carmen and Lanuza (Surigao del Sur). By registering as a seller or continuing to sell, you agree to them. Please read them carefully.',

    'sections' => [
        [
            'heading' => '1. Who may sell',
            'items' => [
                'You must be at least 18 years old and a resident or business owner in one of the five service towns.',
                'You must register with your real name, a valid government ID, a selfie that matches the ID, and your DTI certificate, sanitary permit and barangay clearance. The admin approves your stall only after checking them.',
                'One person may have only one seller account. Duplicate or fake accounts are removed.',
                'Keep your documents valid. If a permit expires or is revoked, tell the admin and stop selling the affected products.',
            ],
        ],
        [
            'heading' => '2. Your responsibilities as a seller',
            'items' => [
                'List only real products that you make, grow or legally source, with your own clear photos, an honest description, the correct price and the stock you actually have.',
                'Make sure every product is safe, fresh, properly packed and labelled, and of the quality shown in your listing. Food must be prepared and stored hygienically.',
                'Confirm or decline new orders within 24 hours, have confirmed orders ready on time, and hand over pickup orders only after checking the buyer’s pickup code.',
                'Reply to buyers’ messages politely and promptly, and settle problems (wrong, damaged or spoiled items) fairly — by replacement or refund.',
                'Follow Philippine law, including the Consumer Act (RA 7394), the Food Safety Act (RA 10611), the Internet Transactions Act (RA 11967) and the Data Privacy Act (RA 10173).',
            ],
        ],
        [
            'heading' => '3. Prohibited products and conduct',
            'items' => [
                'Illegal, counterfeit, stolen, expired, spoiled or unsafe products; alcohol, tobacco, medicines, weapons, wildlife and anything requiring a licence you don’t have.',
                'Misleading listings: fake photos, wrong weights or sizes, prices that change after ordering, or products that are not what is described.',
                'Fake, paid or self-written reviews, or pressuring buyers to change a review.',
                'Asking buyers to pay outside SariLikha to avoid fees, or any scam or fraud.',
                'Harassing, threatening or insulting buyers, riders or the admin.',
            ],
        ],
        [
            'heading' => '4. Reviews and seller reputation',
            'items' => [
                'Only buyers who received an order can review it, so every review is from a verified purchase.',
                'A product that receives a negative review (:negative) is hidden from buyers right away, or — if the admin has chosen so — stays on sale with a warning and is listed lower. A hidden product comes back when :restore good review(s) (4 or 5 stars) answer each bad one, when the admin approves your re-review request (say what you fixed, from your Reviews page), or after a waiting period set by the admin, on probation: another bad review during probation hides it until the admin decides. Editing the listing alone does not bring it back. Contact the buyer and fix the problem; they may also update their review.',
                'A :negative review counts as a negative review (a strike). Every :offset verified positive reviews (4 or 5 stars) received after it clear one strike.',
                'When you reach :limit active strikes, a sanction is applied automatically: :sanctions. You and the admin are told by email and SMS. While suspended or restricted, your products are hidden from buyers.',
                'Admins may hide reviews that are fake, abusive or unrelated to the product.',
            ],
        ],
        [
            'heading' => '5. Fees and commission',
            'items' => [
                'SariLikha keeps a commission of :rate% of each item’s price on completed orders. The delivery fee is not included and never counts as your earnings.',
                'The rate that applies is the one in force when the order is placed. Changes are announced on the platform before they apply.',
                'You settle the commission with the admin (cash, GCash, bank transfer, or deduction from payouts). Your reports show what you earned, the commission, and any balance.',
            ],
        ],
        [
            'heading' => '6. Liability',
            'items' => [
                'SariLikha is a marketplace: it connects you with buyers and riders but does not make, own, inspect or store your products.',
                'You are solely responsible for your products and listings, including their safety, quality, labelling, legality and any harm, illness or loss they cause.',
                'You agree to cover any claim, penalty or cost brought against SariLikha, its administrators or the LGU because of your products or your conduct.',
                'SariLikha is not liable for lost sales, missed orders, delivery delays, or service interruptions caused by network, power or other events beyond its control.',
            ],
        ],
        [
            'heading' => '7. Sanctions',
            'items' => [
                'Breaking these terms can lead to, depending on how serious and how often: a warning, restricted selling (products hidden), suspension for a period, a permanent ban, or removal of the account.',
                'Serious cases — fraud, unsafe food, counterfeit goods, harassment or duplicate accounts — may lead straight to a ban or removal, and may be reported to the authorities.',
                'You are told the reason by email and SMS. You may appeal within 7 days by contacting the admin; the decision is reviewed and recorded.',
            ],
        ],
        [
            'heading' => '8. Your data',
            'items' => [
                'Your ID, selfie and permits are used only to verify you, are stored privately, and are seen only by the admin.',
                'Buyers see your stall name, town, pickup location and contact number only for their orders.',
            ],
        ],
        [
            'heading' => '9. Changes to these terms',
            'items' => [
                'These terms may be updated. When they change, you will be asked to read and accept the new version before you can continue selling.',
                'These terms are governed by the laws of the Philippines.',
            ],
        ],
    ],

    'contact' => 'Questions or appeals: contact the SariLikha admin through your seller account or the LGU office in your town.',

    // Acceptance (registration + /seller/terms)
    'accept_title' => 'Please accept the Seller Terms and Conditions',
    'accept_intro' => 'Before you continue selling, read the Seller Terms and Conditions below. They explain your responsibilities, the liability rules, how reviews affect your account, the commission, and the sanctions for breaking them.',
    'accept_updated' => 'The terms were updated. Please read and accept the new version.',
    'accept_checkbox' => 'I have read and agree to the Seller Terms and Conditions, including the liability clauses, my responsibilities as a seller, the sanctions, and compliance with the platform rules.',
    'accept_button' => 'I agree — continue',
    'accept_required' => 'Please tick the box to accept the Seller Terms and Conditions.',
    'accepted_toast' => 'Thank you! You accepted the Seller Terms and Conditions.',
    'accepted_on' => 'You accepted version :version on :date.',
    'register_checkbox' => 'I have read and agree to the',
    'register_link' => 'Seller Terms and Conditions',
    'register_required' => 'You must accept the Seller Terms and Conditions to register as a seller.',
    'view_terms' => 'Terms and Conditions',
    'print' => 'Print',
];
