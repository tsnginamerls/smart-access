<?php

// Seller Terms and Conditions (panel revision). Shown at /terms, accepted at
// seller registration and on /seller/terms (EnsureSellerAcceptedTerms).
// :rate, :offset and :limit are filled in from Admin settings when shown.
// Bump config('terms.version') when the substance changes.
return [
    'title' => 'Mga Termino ug Kondisyon sa Tigbaligya',
    'updated' => 'Bersyon :version · epektibo sukad :date',
    'intro' => 'Kini nga mga termino para sa tanang nagbaligya sa SariLikha, ang online nga merkado sa gagmay nga negosyante sa Carrascal, Cantilan, Madrid, Carmen ug Lanuza (Surigao del Sur). Pinaagi sa pagparehistro isip tigbaligya o pagpadayon sa pagbaligya, miuyon ka niini. Palihug basaha kini pag-ayo.',

    'sections' => [
        [
            'heading' => '1. Kinsa ang makabaligya',
            'items' => [
                'Kinahanglan 18 anyos pataas ka ug residente o tag-iya og negosyo sa usa sa lima ka lungsod nga among gisilbihan.',
                'Kinahanglan magparehistro ka gamit ang imong tinuod nga ngalan, balido nga government ID, selfie nga mohaom sa ID, ug ang imong DTI certificate, sanitary permit ug barangay clearance. Aprobahan lang sa admin ang imong tindahan human kini masusi.',
                'Usa ra ka seller account matag tawo. Tangtangon ang doble o peke nga mga account.',
                'Ipabilin nga balido ang imong mga dokumento. Kon ma-expire o bawion ang permit, sultihi ang admin ug undanga ang pagbaligya sa apektadong mga produkto.',
            ],
        ],
        [
            'heading' => '2. Imong mga responsibilidad isip tigbaligya',
            'items' => [
                'Ilista lang ang tinuod nga mga produkto nga imong gihimo, gitanom o legal nga nakuha, uban ang imong kaugalingong klaro nga litrato, tinuod nga paghulagway, sakto nga presyo ug ang stock nga naa gyud nimo.',
                'Siguroha nga luwas, presko, maayo ang putos ug label, ug sama sa kalidad sa imong listing ang matag produkto. Ang pagkaon kinahanglan limpyo nga giandam ug gitipigan.',
                'Kumpirmaha o isalikway ang bag-ong order sulod sa 24 oras, andama sa husto nga oras ang nakumpirma nga order, ug ihatag ang pickup nga order human lang masusi ang pickup code sa mamalitay.',
                'Tubaga dayon ug matinahuron ang mga mensahe sa mamalitay, ug husayon sa patas ang mga problema (sayop, guba o dunot nga butang) — pinaagi sa ilis o refund.',
                'Sunda ang balaod sa Pilipinas, lakip ang Consumer Act (RA 7394), Food Safety Act (RA 10611), Internet Transactions Act (RA 11967) ug Data Privacy Act (RA 10173).',
            ],
        ],
        [
            'heading' => '3. Gidili nga mga produkto ug binuhatan',
            'items' => [
                'Ilegal, peke, kinawat, expired, dunot o delikado nga mga produkto; alak, sigarilyo, tambal, armas, ihalas nga mananap ug bisan unsa nga nagkinahanglan og lisensya nga wala nimo.',
                'Sayop nga listing: peke nga litrato, sayop nga timbang o gidak-on, presyo nga mausab human sa order, o produkto nga dili sama sa gihulagway.',
                'Peke, gibayran o ikaw mismo ang misulat nga mga review, o pagpugos sa mamalitay nga usbon ang ilang review.',
                'Pagpabayad sa mamalitay gawas sa SariLikha aron malikayan ang bayronon, o bisan unsang pagpanglimbong.',
                'Pagpanghasi, paghulga o pag-insulto sa mamalitay, rider o admin.',
            ],
        ],
        [
            'heading' => '4. Mga review ug reputasyon sa tigbaligya',
            'items' => [
                'Ang mamalitay ra nga nakadawat sa order ang maka-review niini, busa ang matag review gikan sa tinuod nga pagpalit.',
                'Ang produkto nga makadawat og negatibo nga review (:negative) itago dayon sa mga mamalitay, o — kon mao ang pinili sa admin — mabaligya gihapon nga naay pahimangno ug ubos sa listahan. Ang gitago nga produkto mobalik kon ang matag dili maayo matubag sa :restore ka maayo nga review (4 o 5 ka bitoon), kon aprobahan sa admin ang imong hangyo nga re-review (isulti kon unsa ang imong giayo, gikan sa imong Reviews nga page), o human sa panahon sa paghulat nga gitakda sa admin, naa sa probation: laing dili maayo nga review samtang naa sa probation motago niini hangtod modesisyon ang admin. Ang pag-usab lang sa listing dili makabalik niini. Kontaka ang mamalitay ug ayoha ang problema; mahimo usab nilang usbon ang ilang review.',
                'Ang review nga :negative isip negatibo nga review (usa ka strike). Matag :offset ka positibo nga review (4 o 5 ka bitoon) nga madawat human niini motangtang og usa ka strike.',
                'Kon makaabot ka og :limit ka aktibong strike, awtomatikong ipatuman ang sanction: :sanctions. Pahibaloon ka ug ang admin pinaagi sa email ug SMS. Samtang suspendido o gipugngan, itago sa mga mamalitay ang imong mga produkto.',
                'Mahimong itago sa admin ang mga review nga peke, bastos o walay kalabotan sa produkto.',
            ],
        ],
        [
            'heading' => '5. Bayronon ug komisyon',
            'items' => [
                'Ang SariLikha mokuha og komisyon nga :rate% sa presyo sa matag butang sa nahuman nga mga order. Dili apil ang delivery fee ug dili kini isipon nga imong kita.',
                'Ang rate nga gamiton mao ang epektibo sa higayon nga gi-order. Ipahibalo daan sa plataporma ang mga kausaban.',
                'Bayran nimo ang komisyon sa admin (cash, GCash, bank transfer, o ikaltas sa bayad nimo). Makita sa imong mga report ang imong kita, ang komisyon, ug ang nahabilin nga balanse.',
            ],
        ],
        [
            'heading' => '6. Responsibilidad sa danyos (liability)',
            'items' => [
                'Ang SariLikha usa ka merkado: gikonektar ka niini sa mga mamalitay ug rider, apan dili kini mohimo, manag-iya, mosusi o motipig sa imong mga produkto.',
                'Ikaw ra ang responsable sa imong mga produkto ug listing, lakip ang kaluwasan, kalidad, label, pagkalegal niini ug bisan unsang kadaot, sakit o kapildihan nga mahitabo tungod niini.',
                'Miuyon ka nga ikaw ang mosagubang sa bisan unsang reklamo, multa o gasto batok sa SariLikha, sa mga admin niini o sa LGU tungod sa imong mga produkto o binuhatan.',
                'Dili responsable ang SariLikha sa nawala nga baligya, nasipyat nga order, nalangan nga delivery, o pagkaputol sa serbisyo tungod sa network, kuryente o ubang hitabo nga dili makontrol.',
            ],
        ],
        [
            'heading' => '7. Mga silot',
            'items' => [
                'Ang paglapas niini nga mga termino mahimong moresulta, depende sa kabug-at ug kadaghan, sa: pahimangno, pagpugong sa pagbaligya (itago ang mga produkto), suspensyon sulod sa pipila ka panahon, permanente nga ban, o pagtangtang sa account.',
                'Ang bug-at nga mga kaso — pagpanglimbong, delikado nga pagkaon, peke nga produkto, pagpanghasi o doble nga account — mahimong diretso nga ban o pagtangtang, ug mahimong i-report sa mga awtoridad.',
                'Sultian ka sa rason pinaagi sa email ug SMS. Mahimo kang mo-apela sulod sa 7 ka adlaw pinaagi sa pagkontak sa admin; susihon ug irekord ang desisyon.',
            ],
        ],
        [
            'heading' => '8. Imong datos',
            'items' => [
                'Ang imong ID, selfie ug mga permit gamiton lang aron ma-verify ka, gitipigan nga pribado, ug ang admin ra ang makakita.',
                'Ang mamalitay makakita lang sa ngalan sa imong tindahan, lungsod, lugar sa pickup ug numero alang sa ilang mga order.',
            ],
        ],
        [
            'heading' => '9. Kausaban niini nga mga termino',
            'items' => [
                'Mahimong usbon kini nga mga termino. Kon mausab, pabasahon ug padawaton ka sa bag-ong bersyon sa dili pa ka makapadayon sa pagbaligya.',
                'Kini nga mga termino gimandoan sa mga balaod sa Pilipinas.',
            ],
        ],
    ],

    'contact' => 'Pangutana o apela: kontaka ang SariLikha admin pinaagi sa imong seller account o sa opisina sa LGU sa imong lungsod.',

    // Acceptance (registration + /seller/terms)
    'accept_title' => 'Palihug dawata ang Mga Termino ug Kondisyon sa Tigbaligya',
    'accept_intro' => 'Sa dili pa ka mopadayon sa pagbaligya, basaha ang Mga Termino ug Kondisyon sa ubos. Gipasabot niini ang imong mga responsibilidad, ang mga lagda sa liability, unsaon pag-apektar sa mga review sa imong account, ang komisyon, ug ang mga silot sa paglapas niini.',
    'accept_updated' => 'Gi-update ang mga termino. Palihug basaha ug dawata ang bag-ong bersyon.',
    'accept_checkbox' => 'Nabasa nako ug miuyon ko sa Mga Termino ug Kondisyon sa Tigbaligya, lakip ang mga lagda sa liability, akong mga responsibilidad isip tigbaligya, ang mga silot, ug ang pagsunod sa mga lagda sa plataporma.',
    'accept_button' => 'Miuyon ko — padayon',
    'accept_required' => 'Palihug i-tsek ang kahon aron madawat ang Mga Termino ug Kondisyon sa Tigbaligya.',
    'accepted_toast' => 'Salamat! Gidawat nimo ang Mga Termino ug Kondisyon sa Tigbaligya.',
    'accepted_on' => 'Gidawat nimo ang bersyon :version niadtong :date.',
    'register_checkbox' => 'Nabasa nako ug miuyon ko sa',
    'register_link' => 'Mga Termino ug Kondisyon sa Tigbaligya',
    'register_required' => 'Kinahanglan nimong dawaton ang Mga Termino ug Kondisyon sa Tigbaligya aron makaparehistro isip tigbaligya.',
    'view_terms' => 'Mga Termino ug Kondisyon',
    'print' => 'I-print',
];
