<?php

// Account status messages (suspended / banned accounts, restricted selling) —
// App\Services\AccountModeration, EnsureAccountIsActive, the seller banner.
return [
    'banned_message' => 'Gi-ban kini nga account tungod sa paglapas sa Mga Termino ug Kondisyon. Kontaka ang SariLikha admin kon sa imong hunahuna sayop kini.',
    'suspended_message' => 'Gi-suspend kini nga account. Kontaka ang SariLikha admin aron masusi kini.',
    'suspended_until_message' => 'Gi-suspend kini nga account hangtod :date. Kontaka ang SariLikha admin kon naa kay pangutana.',

    'blocked_reason' => 'Rason: :reason',

    'restricted_title' => 'Gitago sa mga mamalitay ang imong mga produkto',
    'restricted_body' => 'Gipugngan ang pagbaligya sa imong account. Mahuman gihapon nimo ang imong bukas nga mga order ug makatubag sa mga mamalitay. Rason: :reason',
    'restricted_cta' => 'Tan-awa ang akong mga review',
    'cannot_add_while_restricted' => 'Dili ka makadugang o makapatik og produkto samtang gipugngan ang pagbaligya sa imong account.',

    'product_unavailable' => 'Dili na mapalit ang :product.',
];
