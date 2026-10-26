<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\ListingReview;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SellerProductForm extends Component
{
    use WithFileUploads;

    public ?int $productId = null;
    public string $name_en = '';
    public string $name_fil = '';
    public string $name_bisaya = '';
    public string $description_en = '';
    public string $story = '';
    public string $price = '';
    public string $stock = '';
    public int $min_order = 1;
    public string $color = '';
    public string $size = '';
    public ?int $category_id = null;
    public bool $seasonal = false;
    public string $season_start = '';
    public string $season_end = '';
    public array $harvestSchedule = [];  // [1..12 => ['availability' => 'none|in_season|limited', 'note' => '']]
    public $images = [];
    public array $existingImages = [];   // [{id, path, url}] from DB (edit mode)
    public string $successMessage = '';

    // Variants
    public bool $hasVariants = false;
    public array $variants = [];       // [['label'=>'','price'=>'','stock'=>'','id'=>null,'active'=>true]]

    public function mount(?int $productId = null): void
    {
        $this->productId = $productId;

        // Default: all 12 months set to 'none'
        $this->harvestSchedule = collect(range(1, 12))
            ->mapWithKeys(fn ($m) => [$m => ['availability' => 'none', 'note' => '']])
            ->toArray();

        if ($productId) {
            $product = Product::with(['allVariants', 'harvestCalendar'])
                ->where('id', $productId)
                ->where('seller_id', Auth::user()->seller->id)
                ->firstOrFail();

            $this->fill([
                'name_en'        => $product->name_en,
                'name_fil'       => $product->name_fil ?? '',
                'name_bisaya'    => $product->name_bisaya ?? '',
                'description_en' => $product->description_en ?? '',
                'story'          => $product->story ?? '',
                'price'          => $product->price,
                'stock'          => $product->stock,
                'min_order'      => $product->min_order,
                'color'          => $product->color ?? '',
                'size'           => $product->size ?? '',
                'category_id'    => $product->category_id,
                'seasonal'       => $product->seasonal,
                'season_start'   => $product->season_start?->toDateString() ?? '',
                'season_end'     => $product->season_end?->toDateString() ?? '',
            ]);

            // Load existing harvest calendar entries
            foreach ($product->harvestCalendar as $entry) {
                $this->harvestSchedule[$entry->month] = [
                    'availability' => $entry->availability,
                    'note'         => $entry->note ?? '',
                ];
            }

            $this->existingImages = $product->images()
                ->select('id', 'path', 'sort_order')
                ->get()
                ->map(fn ($img) => [
                    'id'   => $img->id,
                    'path' => $img->path,
                    'url'  => storage_url($img->path),
                ])
                ->toArray();

            if ($product->allVariants->isNotEmpty()) {
                $this->hasVariants = true;
                $this->variants = $product->allVariants->map(fn ($v) => [
                    'id'     => $v->id,
                    'label'  => $v->label,
                    'price'  => (string) $v->price,
                    'stock'  => (string) $v->stock,
                    'active' => $v->active,
                ])->toArray();
            }
        }

        if (empty($this->variants)) {
            $this->addVariantRow();
        }
    }

    public function cycleHarvestMonth(int $month): void
    {
        $current = $this->harvestSchedule[$month]['availability'] ?? 'none';
        $this->harvestSchedule[$month]['availability'] = match ($current) {
            'none'      => 'in_season',
            'in_season' => 'limited',
            default     => 'none',
        };
    }

    public function addVariantRow(): void
    {
        $this->variants[] = ['id' => null, 'label' => '', 'price' => '', 'stock' => '0', 'active' => true];
    }

    public function removeVariantRow(int $index): void
    {
        // If existing DB row, mark for deletion by setting active = false and label = null
        // We'll just splice it — deletions handled on save
        array_splice($this->variants, $index, 1);

        if (empty($this->variants)) {
            $this->addVariantRow();
        }
    }

    public function removeImage(int $index): void
    {
        array_splice($this->images, $index, 1);
    }

    public function removeExistingImage(int $imageId): void
    {
        $image = \App\Models\ProductImage::where('id', $imageId)
            ->whereHas('product', fn ($q) => $q->where('seller_id', Auth::user()->seller->id))
            ->firstOrFail();

        Storage::disk(config('filesystems.public_disk'))->delete($image->path);

        // If this was the thumbnail, clear it
        if ($image->product->thumbnail === $image->path) {
            $next = \App\Models\ProductImage::where('product_id', $image->product_id)
                ->where('id', '!=', $imageId)
                ->orderBy('sort_order')
                ->first();
            $image->product->update(['thumbnail' => $next?->path]);
        }

        $image->delete();
        $this->existingImages = array_values(
            array_filter($this->existingImages, fn ($img) => $img['id'] !== $imageId)
        );
    }

    public function save(): void
    {
        // A seller whose selling is restricted (reputation strikes or an
        // admin) can't publish anything new until it's lifted.
        if (Auth::user()->seller->isSellingRestricted()) {
            $this->addError('name_en', __('listing.restricted'));
            $this->dispatch('toast', message: __('listing.restricted'), type: 'error');
            return;
        }

        // Listing rules (panel revision: realistic, valid, relevant products) —
        // see ListingReview.
        $price = 'required|numeric|min:' . ListingReview::MIN_PRICE . '|max:' . ListingReview::MAX_PRICE;
        $stock = 'required|integer|min:0|max:' . ListingReview::MAX_STOCK;
        $rules = [
            'name_en'        => ['required', 'string', 'min:3', 'max:255', 'regex:/\p{L}.*\p{L}/u'],
            'description_en' => 'required|string|min:' . ListingReview::MIN_DESCRIPTION . '|max:5000',
            'category_id'    => 'required|exists:categories,id',
            'color'          => 'nullable|string|max:100',
            'size'           => 'nullable|string|max:100',
            'images.*'       => 'nullable|image|max:5120', // 5 MB, matches the upload hint
        ];

        if (! $this->hasVariants) {
            $rules['price'] = $price;
            $rules['stock'] = $stock;
        } else {
            $rules['variants']             = 'required|array|min:1';
            $rules['variants.*.label']     = 'required|string|max:100';
            $rules['variants.*.price']     = $price;
            $rules['variants.*.stock']     = $stock;
        }

        $priceMessage = __('listing.price_range', ['min' => ListingReview::MIN_PRICE, 'max' => number_format(ListingReview::MAX_PRICE)]);
        $stockMessage = __('listing.stock_range', ['max' => number_format(ListingReview::MAX_STOCK)]);
        $this->validate($rules, [
            'images.*.max' => __('seller.photo_too_large', ['max' => '5 MB']),
            'name_en.min' => __('listing.name_invalid'),
            'name_en.regex' => __('listing.name_invalid'),
            'description_en.required' => __('listing.description_required', ['min' => ListingReview::MIN_DESCRIPTION]),
            'description_en.min' => __('listing.description_required', ['min' => ListingReview::MIN_DESCRIPTION]),
            'price.min' => $priceMessage, 'price.max' => $priceMessage,
            'variants.*.price.min' => $priceMessage, 'variants.*.price.max' => $priceMessage,
            'stock.max' => $stockMessage, 'variants.*.stock.max' => $stockMessage,
        ]);

        // At least one real photo: a new upload, or one already saved.
        $hasSavedPhoto = ! empty($this->existingImages)
            || ($this->productId && Product::whereKey($this->productId)->whereNotNull('thumbnail')->exists());
        if (empty($this->images) && ! $hasSavedPhoto) {
            $this->addError('images', __('listing.photo_required'));
            return;
        }

        $data = [
            'name_en'        => $this->name_en,
            'name_fil'       => $this->name_fil ?: null,
            'name_bisaya'    => $this->name_bisaya ?: null,
            'description_en' => $this->description_en ?: null,
            'story'          => $this->story ?: null,
            'price'          => $this->hasVariants ? 0 : $this->price,
            'stock'          => $this->hasVariants ? 0 : $this->stock,
            'min_order'      => $this->min_order,
            'color'          => $this->color ?: null,
            'size'           => $this->size ?: null,
            'category_id'    => $this->category_id,
            'seasonal'       => $this->seasonal,
            'season_start'   => $this->seasonal && $this->season_start ? $this->season_start : null,
            'season_end'     => $this->seasonal && $this->season_end ? $this->season_end : null,
        ];

        if ($this->productId) {
            $product = Product::where('id', $this->productId)
                ->where('seller_id', Auth::user()->seller->id)
                ->firstOrFail();
            // A rejected listing that's been fixed goes back for review.
            $product->forceFill(['listing_status' => ListingReview::statusForSubmission($product)]);
            $product->update($data);
        } else {
            $product = new Product([...$data, 'seller_id' => Auth::user()->seller->id]);
            $product->forceFill(['listing_status' => ListingReview::statusForSubmission(null)])->save();

            $qrCode = Str::uuid()->toString();
            $qrPath = "qrcodes/{$qrCode}.svg";
            Storage::disk(config('filesystems.public_disk'))->put(
                $qrPath,
                QrCode::format('svg')->size(300)->generate(url("/verify/{$qrCode}"))
            );

            \App\Models\AuthenticitySeal::create([
                'product_id' => $product->id,
                'qr_code'    => $qrCode,
            ]);
        }

        // Sync variants
        if ($this->hasVariants) {
            $keptIds = [];
            foreach ($this->variants as $i => $v) {
                if ($v['id']) {
                    ProductVariant::where('id', $v['id'])->where('product_id', $product->id)->update([
                        'label'      => $v['label'],
                        'price'      => $v['price'],
                        'stock'      => $v['stock'],
                        'active'     => $v['active'] ?? true,
                        'sort_order' => $i,
                    ]);
                    $keptIds[] = $v['id'];
                } else {
                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'label'      => $v['label'],
                        'price'      => $v['price'],
                        'stock'      => $v['stock'],
                        'active'     => $v['active'] ?? true,
                        'sort_order' => $i,
                    ]);
                    $keptIds[] = $variant->id;
                }
            }
            // Remove variants not in form
            ProductVariant::where('product_id', $product->id)
                ->whereNotIn('id', $keptIds)
                ->delete();

            // Keep product stock/price in sync with the variants — price is
            // the lowest active variant price ("starting at"), since the
            // catalog card, price filter/sort, and API cart/order totals all
            // read product.price directly and have no notion of variants.
            $product->update([
                'stock' => ProductVariant::where('product_id', $product->id)->sum('stock'),
                'price' => ProductVariant::where('product_id', $product->id)->where('active', true)->min('price')
                    ?? ProductVariant::where('product_id', $product->id)->min('price') ?? 0,
            ]);
        } else {
            // Remove all variants if seller switched off
            ProductVariant::where('product_id', $product->id)->delete();
        }

        if (! empty($this->images)) {
            $offset = \App\Models\ProductImage::where('product_id', $product->id)->count();
            foreach ($this->images as $index => $image) {
                $path = $image->store("products/{$product->id}", config('filesystems.public_disk'));
                \App\Models\ProductImage::create([
                    'product_id' => $product->id,
                    'path'       => $path,
                    'sort_order' => $offset + $index,
                ]);
                if ($index === 0 && ! $product->thumbnail) {
                    $product->update(['thumbnail' => $path]);
                }
            }
        }

        // Sync harvest calendar — replace all entries for this product
        \App\Models\HarvestCalendar::where('product_id', $product->id)->delete();
        $harvestMonthsSet = 0;
        foreach ($this->harvestSchedule as $month => $data) {
            if (($data['availability'] ?? 'none') !== 'none') {
                \App\Models\HarvestCalendar::create([
                    'product_id'   => $product->id,
                    'month'        => $month,
                    'availability' => $data['availability'],
                    'note'         => $data['note'] ?: null,
                ]);
                $harvestMonthsSet++;
            }
        }
        // Auto-flag as seasonal when harvest months are configured
        $product->update(['seasonal' => $harvestMonthsSet > 0]);

        $this->successMessage = $product->listing_status === 'pending'
            ? __('listing.saved_pending')
            : __('seller.product_saved_toast');
        session()->flash('status', $this->successMessage);
        $this->redirect(route('seller.products'));
    }

    public function render()
    {
        $current = $this->productId
            ? Product::whereKey($this->productId)->where('seller_id', Auth::user()->seller->id)->first(['id', 'listing_status', 'listing_note'])
            : null;

        return view('livewire.seller-product-form', [
            'categories' => Category::where('active', true)->ordered()->get(),
            'listing' => [
                'exists' => $current !== null,
                'status' => $current?->listing_status ?? (ListingReview::reviewEnabled() ? 'pending' : 'approved'),
                'note' => $current?->listing_note,
            ],
        ]);
    }
}
