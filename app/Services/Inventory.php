<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Seller;
use Illuminate\Support\Collection;

/**
 * Inventory management (panel revision: "include seller verification and
 * accreditation records under Inventory"; "rename LGU Accreditation to
 * Inventory"). One register of every seller with their verification and
 * accreditation records — identity documents, DTI certificate, sanitary
 * permit, barangay clearance, who verified them and when, face check — next
 * to what they have in stock.
 */
class Inventory
{
    /** Accreditation documents on the seller record (the ID images are on the user). */
    public const DOCUMENTS = [
        'dti_cert_path' => 'DTI certificate',
        'sanitary_permit_path' => 'Sanitary permit',
        'barangay_clearance_path' => 'Barangay clearance',
    ];

    /** Where each accreditation document's expiry date is kept. */
    public const EXPIRY_COLUMNS = [
        'dti_cert_path' => 'dti_cert_expires_at',
        'sanitary_permit_path' => 'sanitary_permit_expires_at',
        'barangay_clearance_path' => 'barangay_clearance_expires_at',
    ];

    /** A document this close to its expiry date is flagged. */
    public const EXPIRING_DAYS = 30;

    public const DOCUMENT_STATUSES = [
        'missing' => 'Missing',
        'pending' => 'Awaiting review',
        'no_expiry' => 'Verified — no expiry date recorded',
        'valid' => 'Valid',
        'expiring' => 'Expiring soon',
        'expired' => 'Expired',
    ];

    public const LOW_STOCK = 5;

    /**
     * One accreditation document's status: missing, awaiting review (seller
     * not verified yet), verified with no expiry recorded, valid, expiring
     * within EXPIRING_DAYS, or expired.
     */
    public static function documentStatus(Seller $seller, string $column): string
    {
        if (blank($seller->{$column})) {
            return 'missing';
        }
        if (! $seller->lgu_verified) {
            return 'pending';
        }

        $expires = $seller->{self::EXPIRY_COLUMNS[$column]};

        return match (true) {
            $expires === null => 'no_expiry',
            $expires->endOfDay()->isPast() => 'expired',
            $expires->lte(now()->addDays(self::EXPIRING_DAYS)) => 'expiring',
            default => 'valid',
        };
    }

    /**
     * @param  string  $status  all | verified | pending | rejected | incomplete | expiring (a document expired or expiring soon)
     * @return Collection<int, array<string, mixed>>
     */
    public static function sellerRecords(string $status = 'all', ?string $municipality = null, ?string $search = null): Collection
    {
        $term = $search !== null && trim($search) !== '' ? '%' . mb_strtolower(trim($search)) . '%' : null;

        $sellers = Seller::query()
            ->with(['user', 'verifier:id,name'])
            ->whereHas('user', fn ($u) => $u->whereNull('users.deleted_at'))
            ->when(in_array($municipality, Seller::MUNICIPALITIES, true), fn ($q) => $q->where('municipality', $municipality))
            ->when($status === 'verified', fn ($q) => $q->where('lgu_verified', true))
            ->when($status === 'pending', fn ($q) => $q->where('lgu_verified', false)->whereNull('rejection_reason'))
            ->when($status === 'rejected', fn ($q) => $q->where('lgu_verified', false)->whereNotNull('rejection_reason'))
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->whereRaw('LOWER(business_name) LIKE ?', [$term])
                ->orWhereRaw('LOWER(COALESCE(barangay, \'\')) LIKE ?', [$term])
                ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$term])->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$term]))))
            ->orderBy('business_name')
            ->get();

        // Per-seller stock figures in one grouped query; "live" = active and approved.
        $live = 'active = ? AND listing_status = ?';
        $stock = Product::query()
            ->whereIn('seller_id', $sellers->pluck('id'))
            ->groupBy('seller_id')
            ->selectRaw(
                "seller_id, COUNT(*) as products,
                 SUM(CASE WHEN {$live} THEN 1 ELSE 0 END) as live_products,
                 SUM(CASE WHEN {$live} THEN stock ELSE 0 END) as stock_units,
                 SUM(CASE WHEN {$live} AND stock > 0 AND stock <= ? THEN 1 ELSE 0 END) as low_stock,
                 SUM(CASE WHEN {$live} AND stock <= 0 THEN 1 ELSE 0 END) as out_of_stock",
                [true, 'approved', true, 'approved', true, 'approved', self::LOW_STOCK, true, 'approved']
            )
            ->get()
            ->keyBy('seller_id');

        $records = $sellers->map(function (Seller $seller) use ($stock) {
            $user = $seller->user;
            $products = $stock[$seller->id] ?? null;

            $documents = [];
            foreach (self::DOCUMENTS as $column => $label) {
                $documents[$label] = filled($seller->{$column});
            }
            $accreditation = [];
            foreach (self::DOCUMENTS as $column => $label) {
                $accreditation[] = [
                    'label' => $label,
                    'on_file' => filled($seller->{$column}),
                    'expires_at' => $seller->{self::EXPIRY_COLUMNS[$column]},
                    'status' => self::documentStatus($seller, $column),
                ];
            }
            $documents['Government ID (front)'] = filled($user->id_document_path);
            $documents['Government ID (back)'] = filled($user->id_document_back_path);
            $documents['Selfie'] = filled($user->selfie_path);

            return [
                'seller' => $seller,
                'owner' => $user->name,
                'contact' => $user->phone ?? $user->email,
                'town' => $seller->municipality,
                'barangay' => $seller->barangay,
                'status' => $seller->lgu_verified ? 'verified' : ($seller->rejection_reason ? 'rejected' : 'pending'),
                'verified_by' => $seller->verifier?->name,
                'verified_at' => $seller->verified_at,
                'registered_at' => $seller->created_at,
                'id_type' => \App\Models\User::ID_TYPES[$user->id_type] ?? '—',
                'id_number' => self::maskIdNumber($user->id_number),
                'id_status' => $user->id_verification_status ?? 'unverified',
                'face' => $user->face_match_status,
                'face_score' => $user->face_match_score,
                'documents' => $documents,
                'documents_complete' => ! in_array(false, $documents, true),
                'accreditation' => $accreditation,
                'documents_attention' => collect($accreditation)->contains(fn ($d) => in_array($d['status'], ['expired', 'expiring'], true)),
                'terms_accepted' => $user->hasAcceptedCurrentTerms(),
                'account' => $user->isBanned() ? 'banned' : ($user->isSuspended() ? 'suspended' : ($seller->isSellingRestricted() ? 'restricted' : 'active')),
                'products' => (int) ($products->products ?? 0),
                'live_products' => (int) ($products->live_products ?? 0),
                'stock_units' => (int) ($products->stock_units ?? 0),
                'low_stock' => (int) ($products->low_stock ?? 0),
                'out_of_stock' => (int) ($products->out_of_stock ?? 0),
            ];
        });

        return match ($status) {
            'incomplete' => $records->where('documents_complete', false)->values(),
            'expiring' => $records->where('documents_attention', true)->values(),
            default => $records,
        };
    }

    /** Totals for the Inventory page header. */
    public static function totals(Collection $records): array
    {
        return [
            'sellers' => $records->count(),
            'verified' => $records->where('status', 'verified')->count(),
            'pending' => $records->where('status', 'pending')->count(),
            'rejected' => $records->where('status', 'rejected')->count(),
            'incomplete' => $records->where('documents_complete', false)->count(),
            'expiring' => $records->where('documents_attention', true)->count(),
            'live_products' => $records->sum('live_products'),
            'stock_units' => $records->sum('stock_units'),
            'low_stock' => $records->sum('low_stock'),
            'out_of_stock' => $records->sum('out_of_stock'),
        ];
    }

    /** "1234-5678-90" → "••••••••7890" — enough to tell IDs apart on a printed list. */
    public static function maskIdNumber(?string $number): string
    {
        $clean = preg_replace('/\s+/', '', (string) $number);

        return $clean === '' ? '—' : str_repeat('•', max(0, mb_strlen($clean) - 4)) . mb_substr($clean, -4);
    }
}
