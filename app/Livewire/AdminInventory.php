<?php

namespace App\Livewire;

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

    public function exportCsv()
    {
        $records = Inventory::sellerRecords($this->status, $this->municipality ?: null, $this->search);

        return Response::streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $docLabels = array_keys($records->first()['documents'] ?? []);
            fputcsv($out, ['Seller ID', 'Stall', 'Owner', 'Contact', 'Town', 'Barangay', 'Accreditation', 'Verified by', 'Verified on',
                'ID type', 'ID number', 'ID status', 'Face check', ...$docLabels, 'Terms accepted', 'Account', 'Live products', 'Units in stock', 'Low stock', 'Out of stock', 'Registered']);
            foreach ($records as $r) {
                fputcsv($out, [
                    $r['seller']->id, $r['seller']->business_name, $r['owner'], $r['contact'], $r['town'], $r['barangay'],
                    ucfirst($r['status']), $r['verified_by'] ?? '', $r['verified_at']?->format('Y-m-d') ?? '',
                    $r['id_type'], $r['id_number'], $r['id_status'], $r['face'] ? $r['face'] . ($r['face_score'] !== null ? " ({$r['face_score']}%)" : '') : 'not checked',
                    ...array_map(fn ($ok) => $ok ? 'On file' : 'Missing', array_values($r['documents'])),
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
            'printParams' => array_filter(['status' => $this->status !== 'all' ? $this->status : null, 'municipality' => $this->municipality ?: null]),
        ]);
    }
}
