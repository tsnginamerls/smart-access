<?php

namespace App\Livewire;

use App\Models\Seller;
use App\Services\AuditService;
use App\Services\Inventory;
use Illuminate\Support\Facades\Response;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Admin → Inventory → Seller Records: every seller's verification and
 * accreditation record (formerly "LGU accreditation") with their stock
 * position — filterable, printable and downloadable.
 */
class AdminInventory extends Component
{
    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: '')]
    public string $municipality = '';

    #[Url(except: '')]
    public string $search = '';

    /** Seller whose document expiry dates are being edited. */
    public ?int $editingId = null;

    /** @var array<string, string> expiry column => Y-m-d */
    public array $expiries = [];

    public function editExpiries(int $sellerId): void
    {
        $seller = Seller::findOrFail($sellerId);
        $this->resetErrorBag();
        $this->editingId = $seller->id;
        $this->expiries = collect(Inventory::EXPIRY_COLUMNS)
            ->mapWithKeys(fn ($column) => [$column => $seller->{$column}?->toDateString() ?? ''])
            ->all();
    }

    public function saveExpiries(): void
    {
        $rules = collect(Inventory::EXPIRY_COLUMNS)->mapWithKeys(fn ($column) => ["expiries.{$column}" => 'nullable|date|after:2000-01-01|before:2100-01-01'])->all();
        $this->validate($rules, [], collect(Inventory::EXPIRY_COLUMNS)->mapWithKeys(fn ($column, $path) => ["expiries.{$column}" => Inventory::DOCUMENTS[$path] . ' expiry'])->all());

        $seller = Seller::findOrFail($this->editingId);
        $changes = [];
        foreach (Inventory::EXPIRY_COLUMNS as $path => $column) {
            $new = $this->expiries[$column] ?: null;
            if ($new !== $seller->{$column}?->toDateString()) {
                $changes[] = Inventory::DOCUMENTS[$path] . ': ' . ($new ?? 'cleared');
            }
            $seller->{$column} = $new;
        }
        $seller->save();

        if ($changes) {
            AuditService::log('inventory.expiry_updated', 'Accreditation expiry dates for ' . ($seller->business_name ?? "seller #{$seller->id}") . ' — ' . implode('; ', $changes), $seller);
        }

        $this->editingId = null;
        $this->dispatch('toast', message: 'Expiry dates saved.', type: 'success');
    }

    public function exportCsv()
    {
        $records = Inventory::sellerRecords($this->status, $this->municipality ?: null, $this->search);

        return Response::streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $docLabels = array_keys($records->first()['documents'] ?? []);
            $expiryLabels = collect(Inventory::DOCUMENTS)->flatMap(fn ($label) => ["{$label} status", "{$label} expires"])->all();
            fputcsv($out, ['Seller ID', 'Stall', 'Owner', 'Contact', 'Town', 'Barangay', 'Accreditation', 'Verified by', 'Verified on',
                'ID type', 'ID number', 'ID status', 'Face check', ...$docLabels, ...$expiryLabels, 'Terms accepted', 'Account', 'Live products', 'Units in stock', 'Low stock', 'Out of stock', 'Registered']);
            foreach ($records as $r) {
                fputcsv($out, [
                    $r['seller']->id, $r['seller']->business_name, $r['owner'], $r['contact'], $r['town'], $r['barangay'],
                    ucfirst($r['status']), $r['verified_by'] ?? '', $r['verified_at']?->format('Y-m-d') ?? '',
                    $r['id_type'], $r['id_number'], $r['id_status'], $r['face'] ? $r['face'] . ($r['face_score'] !== null ? " ({$r['face_score']}%)" : '') : 'not checked',
                    ...array_map(fn ($ok) => $ok ? 'On file' : 'Missing', array_values($r['documents'])),
                    ...collect($r['accreditation'])->flatMap(fn ($d) => [Inventory::DOCUMENT_STATUSES[$d['status']], $d['expires_at']?->format('Y-m-d') ?? ''])->all(),
                    $r['terms_accepted'] ? 'Yes' : 'No', $r['account'], $r['live_products'], $r['stock_units'], $r['low_stock'], $r['out_of_stock'],
                    $r['registered_at']->format('Y-m-d'),
                ]);
            }
            fclose($out);
        }, 'inventory-seller-records-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render()
    {
        $records = Inventory::sellerRecords($this->status, $this->municipality ?: null, $this->search);
        $all = $this->status === 'all' && ! $this->municipality && ! $this->search
            ? $records
            : Inventory::sellerRecords('all');

        return view('livewire.admin-inventory', [
            'records' => $records,
            'totals' => Inventory::totals($all),
            'editing' => $this->editingId ? Seller::find($this->editingId) : null,
            'printParams' => array_filter(['status' => $this->status !== 'all' ? $this->status : null, 'municipality' => $this->municipality ?: null, 'search' => $this->search ?: null]),
        ]);
    }
}
