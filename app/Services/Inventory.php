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

    public const LOW_STOCK = 5;

    /**
     * @param  string  $status  all | verified | pending | rejected | incomplete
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
                ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(name) LIKE ?', [$term]))))
            ->orderBy('business_name')
            ->get();

        $stock = Product::query()
            ->whereIn('seller_id', $sellers->pluck('id'))
            ->get(['id', 'seller_id', 'stock', 'active', 'listing_status'])
            ->groupBy('seller_id');

        $records = $sellers->map(function (Seller $seller) use ($stock) {
            $user = $seller->user;
            $products = $stock[$seller->id] ?? collect();
            $live = $products->where('active', true)->where('listing_status', 'approved');

            $documents = [];
            foreach (self::DOCUMENTS as $column => $label) {
                $documents[$label] = filled($seller->{$column});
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
                'terms_accepted' => $user->hasAcceptedCurrentTerms(),
                'account' => $user->isBanned() ? 'banned' : ($user->isSuspended() ? 'suspended' : ($seller->isSellingRestricted() ? 'restricted' : 'active')),
                'products' => $products->count(),
                'live_products' => $live->count(),
                'stock_units' => (int) $live->sum('stock'),
                'low_stock' => $live->filter(fn ($p) => $p->stock > 0 && $p->stock <= self::LOW_STOCK)->count(),
                'out_of_stock' => $live->where('stock', '<=', 0)->count(),
            ];
        });

        return $status === 'incomplete' ? $records->where('documents_complete', false)->values() : $records;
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
