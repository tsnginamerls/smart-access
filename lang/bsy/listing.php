<?php

// Product listing review and listing rules (panel revision: "products must be
// realistic, valid and relevant") — App\Services\ListingReview,
// SellerProductForm, the seller's product list.
return [
    'status_approved' => 'Live',
    'status_pending' => 'Naghulat og review',
    'status_rejected' => 'Wala ma-aprobahan',
    'pending_notice' => 'Susihon sa admin ang bag-ong produkto sa dili pa kini makita sa mga mamalitay, kasagaran sulod sa usa ka adlaw.',
    'rejected_notice' => 'Wala ma-aprobahan: :reason Usba ang produkto aron matul-id ug susihon kini pag-usab.',
    'saved_pending' => 'Na-save! Makita kini sa mga mamalitay kon ma-aprobahan na sa admin.',
    'guidelines_title' => 'Mga lagda sa produkto',
    'guidelines' => 'Gamita ang imong kaugalingong klaro nga litrato, ang tinuod nga ngalan, tinuod nga paghulagway (unsa kini, gidak-on o timbang, unsaon paghimo), ang sakto nga presyo ug ang stock nga naa gyud nimo. Dili aprobahan ang produkto nga murag peke, dili makatarunganon o walay kalabotan sa lokal nga produkto.',

    'photo_required' => 'Pagbutang og labing menos usa ka klaro nga litrato sa tinuod nga produkto.',
    'description_required' => 'Ihulagway ang produkto sa labing menos :min ka letra (unsa kini, gidak-on o timbang, sangkap o materyales).',
    'name_invalid' => 'Gamita ang tinuod nga ngalan sa produkto (mga letra, labing menos 3).',
    'price_range' => 'Ibutang ang makatarunganon nga presyo tali sa ₱:min ug ₱:max.',
    'stock_range' => 'Ibutang ang stock nga naa gyud nimo (0 hangtod :max).',
    'restricted' => 'Dili ka makadugang o makapatik og produkto samtang gipugngan ang pagbaligya sa imong account.',
];
