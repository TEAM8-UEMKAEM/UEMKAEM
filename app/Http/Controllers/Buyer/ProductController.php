<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Region;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'region', 'artisan'])
            ->published();

        // Pencarian berdasarkan nama produk, deskripsi, atau nama pengrajin
        $search = trim((string) $request->input('q', $request->input('search', '')));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('artisan_name', 'like', "%{$search}%");
            });
        }

        // Filter kategori (mendukung slug, ID, maupun nama kategori)
        $selectedCategory = trim((string) $request->input('category', $request->input('kategori', '')));
        if ($selectedCategory !== '') {
            $matchedCategory = is_numeric($selectedCategory)
                ? Category::find((int) $selectedCategory)
                : Category::where('slug', $selectedCategory)
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($selectedCategory)])
                    ->first();

            if ($matchedCategory) {
                $selectedCategory = $matchedCategory->slug;
                $query->where('category_id', $matchedCategory->id);
            } else {
                $query->whereHas('category', fn ($cq) => $cq->where('slug', $selectedCategory));
            }
        }

        // Filter wilayah / region (mendukung slug, ID region, maupun nama wilayah)
        $selectedRegion = trim((string) $request->input('region', $request->input('provinsi', '')));
        if ($selectedRegion !== '') {
            $matchedRegion = is_numeric($selectedRegion)
                ? Region::find((int) $selectedRegion)
                : Region::where('slug', $selectedRegion)
                    ->orWhereRaw('LOWER(name) = ?', [mb_strtolower($selectedRegion)])
                    ->first();

            if ($matchedRegion) {
                $selectedRegion = $matchedRegion->slug;
                $query->where('region_id', $matchedRegion->id);
            } else {
                $query->where(function ($q) use ($selectedRegion) {
                    $q->where('origin', 'like', "%{$selectedRegion}%")
                        ->orWhereHas('region', function ($rq) use ($selectedRegion) {
                            $rq->where('slug', $selectedRegion)
                                ->orWhere('name', 'like', "%{$selectedRegion}%");
                        });
                });
            }
        }

        // Batas slider harga dinamis berdasarkan data produk published (default Rp 50.000 - Rp 1.500.000)
        $dbMinPrice = Product::published()->min('price');
        $dbMaxPrice = Product::published()->max('price');
        $sliderMin = ($dbMinPrice !== null && (int) $dbMinPrice < 50000) ? 0 : 50000;
        $sliderMax = max(1500000, (int) (ceil(((int) ($dbMaxPrice ?? 1500000)) / 50000) * 50000));

        // Filter rentang harga minimum & maksimum
        $rawMinPrice = $request->input('min_price');
        $rawMaxPrice = $request->input('max_price');

        $minPrice = ($rawMinPrice !== null && $rawMinPrice !== '' && is_numeric($rawMinPrice))
            ? max(0, (int) $rawMinPrice)
            : null;

        $maxPrice = ($rawMaxPrice !== null && $rawMaxPrice !== '' && is_numeric($rawMaxPrice))
            ? max(0, (int) $rawMaxPrice)
            : null;

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        if ($minPrice !== null) {
            $query->where('price', '>=', $minPrice);
            if ($minPrice < $sliderMin) {
                $sliderMin = 0;
            }
        }

        if ($maxPrice !== null) {
            $query->where('price', '<=', $maxPrice);
            if ($maxPrice > $sliderMax) {
                $sliderMax = $maxPrice;
            }
        }

        $effectiveMinPrice = $minPrice ?? $sliderMin;
        $effectiveMaxPrice = $maxPrice ?? $sliderMax;

        // Sorting / pengurutan
        $sort = trim((string) $request->input('sort', $request->input('urut', 'latest')));
        match ($sort) {
            'price_asc', 'termurah' => $query->orderBy('price', 'asc')->orderByDesc('id'),
            'price_desc', 'termahal' => $query->orderBy('price', 'desc')->orderByDesc('id'),
            'fairtrade' => $query->orderByDesc('fair_trade_percent')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $regions = Region::orderBy('name')->get();

        $wishlistedProductIds = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->pluck('product_id')->all()
            : [];

        return view('buyer.products.index', compact(
            'products',
            'categories',
            'regions',
            'search',
            'selectedCategory',
            'selectedRegion',
            'minPrice',
            'maxPrice',
            'sliderMin',
            'sliderMax',
            'effectiveMinPrice',
            'effectiveMaxPrice',
            'sort',
            'wishlistedProductIds'
        ));
    }

    public function show(string $product)
    {
        $product = Product::with(['category', 'region', 'artisan', 'fairPrice', 'images'])
            ->published()
            ->where(function ($query) use ($product) {
                $query->where('slug', $product);
                if (is_numeric($product)) {
                    $query->orWhere('id', (int) $product);
                }
            })
            ->firstOrFail();

        $inWishlist = Auth::check()
            && Wishlist::where('user_id', Auth::id())
                ->where('product_id', $product->id)
                ->exists();

        return view('buyer.products.show', compact('product', 'inWishlist'));
    }
}
