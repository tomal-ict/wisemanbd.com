<?php

namespace App\Http\Controllers\Api\V3;

use App\Http\Controllers\AamarpayController;
use App\Http\Controllers\AuthorizeNetController;
use App\Http\Controllers\BkashController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\FlutterwaveController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IncompleteOrderController;
use App\Http\Controllers\InstamojoController;
use App\Http\Controllers\IyzicoController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\MercadopagoController;
use App\Http\Controllers\MpesaController;
use App\Http\Controllers\NagadController;
use App\Http\Controllers\NgeniusController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaykuController;
use App\Http\Controllers\PaypalController;
use App\Http\Controllers\PaystackController;
use App\Http\Controllers\PaytmController;
use App\Http\Controllers\PublicSslCommerzPaymentController;
use App\Http\Controllers\RazorpayController;
use App\Http\Controllers\StripePaymentController;
use App\Http\Controllers\ToyyibpayController;
use App\Http\Controllers\VoguePayController;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Blog;
use App\Models\BlogCategory;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Color;
use App\Models\CombinedOrder;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\FlashDeal;
use App\Models\IncompleteOrder;
use App\Models\LandingPage;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\SizeStock;
use App\Models\Subscriber;
use App\Models\User;
use App\Models\Wishlist;
use App\Services\EncryptedTransportService;
use App\Utility\CategoryUtility;
use App\Utility\PayfastUtility;
use App\Utility\PayhereUtility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class StorefrontController extends Controller
{
    /** @var EncryptedTransportService */
    private $transport;

    public function __construct(EncryptedTransportService $transport)
    {
        $this->transport = $transport;
    }

    /**
     * Public handshake endpoint to issue or rotate signed AES-256-GCM transport token.
     */
    public function handshake()
    {
        return response()->json([
            'success' => true,
            'data'    => $this->transport->issueToken(),
        ]);
    }

    /**
     * Storefront bootstrap payload (navigation, settings, social links, footer, cart, user).
     */
    public function bootstrap(Request $request)
    {
        $this->ensureTempUserId($request);

        $categories = Category::where('parent_id', 0)
            ->where('digital', 0)
            ->orderBy('order_level', 'desc')
            ->with(['childrenCategories' => function ($q) {
                $q->orderBy('order_level', 'desc')->with('childrenCategories');
            }])
            ->get();

        $catTree = $categories->map(function ($cat) {
            return [
                'id'       => $cat->id,
                'name'     => $cat->getTranslation('name'),
                'slug'     => $cat->slug,
                'icon'     => $cat->icon ? uploaded_asset($cat->icon) : null,
                'banner'   => $cat->banner ? uploaded_asset($cat->banner) : null,
                'children' => $cat->childrenCategories->map(function ($child) {
                    return [
                        'id'       => $child->id,
                        'name'     => $child->getTranslation('name'),
                        'slug'     => $child->slug,
                        'children' => $child->childrenCategories->map(function ($sub) {
                            return [
                                'id'   => $sub->id,
                                'name' => $sub->getTranslation('name'),
                                'slug' => $sub->slug,
                            ];
                        })->values(),
                    ];
                })->values(),
            ];
        })->values();

        // Header menu labels & links from settings
        $navLinks = [];
        $labels = json_decode((string) get_setting('header_menu_labels'), true);
        $links  = json_decode((string) get_setting('header_menu_links'), true);
        if (is_array($labels) && is_array($links)) {
            foreach ($labels as $idx => $label) {
                if (trim((string) $label) === '') {
                    continue;
                }
                $navLinks[] = [
                    'label' => $label,
                    'url'   => $this->normalizeInternalUrl($links[$idx] ?? '/'),
                ];
            }
        }
        if (empty($navLinks)) {
            $navLinks = [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'All Products', 'url' => '/search'],
                ['label' => 'Categories', 'url' => '/categories'],
                ['label' => 'Brands', 'url' => '/brands'],
                ['label' => 'Flash Deals', 'url' => '/flash-deals'],
                ['label' => 'Track Order', 'url' => '/track-your-order'],
                ['label' => 'Blog', 'url' => '/blog'],
            ];
        }

        // Footer quick links
        $widgetOneLinks = [];
        $wLabels = json_decode((string) get_setting('widget_one_labels'), true);
        $wLinks  = json_decode((string) get_setting('widget_one_links'), true);
        if (is_array($wLabels) && is_array($wLinks)) {
            foreach ($wLabels as $idx => $label) {
                if (trim((string) $label) === '') {
                    continue;
                }
                $widgetOneLinks[] = [
                    'label' => $label,
                    'url'   => $this->normalizeInternalUrl($wLinks[$idx] ?? '/'),
                ];
            }
        }

        $pages = Page::whereIn('type', ['privacy_policy_page', 'terms_conditions_page', 'return_policy_page', 'support_policy_page', 'custom_page'])
            ->get(['id', 'title', 'slug', 'type'])
            ->map(function ($p) {
                return [
                    'title' => $p->getTranslation('title'),
                    'slug'  => $p->slug,
                    'type'  => $p->type,
                ];
            })->values();

        // Currency
        $currency = Currency::find(get_setting('system_default_currency'));
        if (!$currency) {
            $currency = Currency::first();
        }

        // Announcement bar
        $topbarBanner = get_setting('topbar_banner');
        $announcementText = get_setting('topbar_text') ?: 'Delivery all over Bangladesh · Cash on Delivery · Easy Exchange';

        $wishlistIds = [];
        if (Auth::check()) {
            $wishlistIds = Wishlist::where('user_id', Auth::id())->pluck('product_id')->toArray();
        }

        // Payment logos cleanly resolved
        $paymentImages = [];
        $pmSetting = (string) get_setting('payment_method_images');
        if ($pmSetting !== '') {
            foreach (explode(',', $pmSetting) as $imgId) {
                $url = uploaded_asset(trim($imgId));
                if ($url && !Str::contains($url, 'placeholder')) {
                    $paymentImages[] = $url;
                }
            }
        }

        $siteName = get_setting('website_name') ?: config('app.name', 'WISEMAN');

        return response()->json([
            'success' => true,
            'site' => [
                'name'          => $siteName,
                'motto'         => get_setting('site_motto') ?: 'Crafted for the Wise.',
                'about'         => get_setting('about_us_description') ?: 'High-end menswear made with better fabrics and finer finishing. Quality you can feel in every detail.',
                'header_logo'   => uploaded_asset(get_setting('header_logo')),
                'footer_logo'   => uploaded_asset(get_setting('footer_logo') ?: get_setting('header_logo')),
                'favicon'       => get_favicon_url(),
                'phone'         => get_setting('contact_phone'),
                'email'         => get_setting('contact_email'),
                'address'       => get_setting('contact_address'),
                'copyright'     => get_setting('frontend_copyright_text'),
                'developer'     => 'Tomal Krishna Howlader',
                'whatsapp'      => get_setting('whatsapp_link') ?: get_setting('contact_phone'),
            ],
            'announcement' => [
                'enabled' => true,
                'text'    => $announcementText,
                'banner'  => $topbarBanner ? uploaded_asset($topbarBanner) : null,
                'link'    => get_setting('topbar_banner_link') ?: '/search',
            ],
            'nav_links'      => $navLinks,
            'categories'     => $catTree,
            'social'         => [
                'facebook'  => get_setting('facebook_link'),
                'instagram' => get_setting('instagram_link'),
                'whatsapp'  => get_setting('whatsapp_link') ?: get_setting('contact_phone'),
            ],
            'footer' => [
                'widget_one_title' => get_setting('widget_one') ?: 'Quick Links',
                'widget_one_links' => $widgetOneLinks,
                'pages'            => $pages,
                'payment_images'   => $paymentImages,
            ],
            'currency' => [
                'symbol'            => $currency ? $currency->symbol : '৳',
                'code'              => $currency ? $currency->code : 'BDT',
                'exchange_rate'     => $currency ? (float) $currency->exchange_rate : 1.0,
                'symbol_format'     => get_setting('symbol_format') ?: 1,
                'no_of_decimals'    => (int) (get_setting('no_of_decimals') ?? 0),
                'decimal_separator' => get_setting('decimal_separator') ?: 1,
            ],
            'delivery_areas'   => $this->activeDeliveryAreas(),
            'free_delivery'    => json_decode((string) get_setting('free_delivery_condition'), true) ?: ['enabled' => 0, 'min_amount' => 0],
            'payment_gateways' => $this->activeGateways(),
            'user'             => Auth::check() ? $this->formatUser(Auth::user()) : null,
            'cart'             => $this->formatCartPayload($request),
            'wishlist_ids'     => $wishlistIds,
        ]);
    }

    /**
     * Home page sections payload (sliders, categories, featured, best selling, flash deals, home category rows).
     */
    public function home()
    {
        $sliders = [];
        $sliderImgs  = json_decode((string) get_setting('home_slider_images'), true);
        $sliderLinks = json_decode((string) get_setting('home_slider_links'), true);
        if (is_array($sliderImgs)) {
            foreach ($sliderImgs as $idx => $imgId) {
                $sliders[] = [
                    'image' => uploaded_asset($imgId),
                    'link'  => $this->normalizeInternalUrl($sliderLinks[$idx] ?? '/search'),
                ];
            }
        }

        $banner1 = $this->extractBannerSet('home_banner1_images', 'home_banner1_links');
        $banner2 = $this->extractBannerSet('home_banner2_images', 'home_banner2_links');
        $banner3 = $this->extractBannerSet('home_banner3_images', 'home_banner3_links');

        $featuredCategories = Category::where('featured', 1)
            ->orderBy('order_level', 'desc')
            ->get()
            ->map(function ($c) {
                return [
                    'id'     => $c->id,
                    'name'   => $c->getTranslation('name'),
                    'slug'   => $c->slug,
                    'banner' => uploaded_asset($c->banner),
                    'icon'   => uploaded_asset($c->icon),
                ];
            })->values();

        Product::ensureNewArrivalColumn();

        $featuredProducts = filter_products(
            Product::where('published', 1)->where('featured', '1')
        )->latest()->limit(12)->get()->map(function ($p) {
            return $this->formatProductCard($p);
        })->values();

        $bestSelling = filter_products(
            Product::where('published', 1)->orderBy('num_of_sale', 'desc')
        )->limit(12)->get()->map(function ($p) {
            return $this->formatProductCard($p);
        })->values();

        $todaysDeal = filter_products(
            Product::where('published', 1)->where('todays_deal', '1')
        )->latest()->limit(12)->get()->map(function ($p) {
            return $this->formatProductCard($p);
        })->values();

        $newArrivals = filter_products(
            Product::where('published', 1)->where('new_arrival', 1)
        )->latest()->limit(12)->get()->map(function ($p) {
            return $this->formatProductCard($p);
        })->values();

        // Home categories rows
        $homeCategories = [];
        $homeCatIds = json_decode((string) get_setting('home_categories'), true);
        if (is_array($homeCatIds)) {
            foreach ($homeCatIds as $catId) {
                $category = Category::find($catId);
                if (!$category) {
                    continue;
                }
                $childIds = CategoryUtility::children_ids($category->id);
                $childIds[] = $category->id;
                $catProducts = filter_products(
                    Product::where('published', 1)->whereIn('category_id', $childIds)
                )->latest()->limit(8)->get()->map(function ($p) {
                    return $this->formatProductCard($p);
                })->values();

                if ($catProducts->isEmpty()) {
                    continue;
                }

                $homeCategories[] = [
                    'id'       => $category->id,
                    'name'     => $category->getTranslation('name'),
                    'slug'     => $category->slug,
                    'banner'   => $category->banner ? uploaded_asset($category->banner) : null,
                    'products' => $catProducts,
                ];
            }
        }

        // Flash deal
        $flashDealData = null;
        $now = strtotime(date('Y-m-d H:i:s'));
        $flashDeal = FlashDeal::where('status', 1)
            ->where('featured', 1)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->first();
        if ($flashDeal) {
            $fdProducts = collect($flashDeal->flash_deal_products)->map(function ($fdp) {
                $p = Product::find($fdp->product_id);
                return ($p && $p->published) ? $this->formatProductCard($p) : null;
            })->filter()->values();
            if ($fdProducts->isNotEmpty()) {
                $flashDealData = [
                    'id'       => $flashDeal->id,
                    'title'    => $flashDeal->getTranslation('title'),
                    'slug'     => $flashDeal->slug,
                    'banner'   => $flashDeal->banner ? uploaded_asset($flashDeal->banner) : null,
                    'end_date' => (int) $flashDeal->end_date,
                    'products' => $fdProducts,
                ];
            }
        }

        // Brands
        $topBrands = Brand::orderBy('top', 'desc')->orderBy('name', 'asc')->limit(16)->get()->map(function ($b) {
            return [
                'id'   => $b->id,
                'name' => $b->getTranslation('name'),
                'slug' => $b->slug,
                'logo' => uploaded_asset($b->logo),
            ];
        })->values();

        return response()->json([
            'success'             => true,
            'sliders'             => $sliders,
            'featured_categories' => $featuredCategories,
            'banner1'             => $banner1,
            'banner2'             => $banner2,
            'banner3'             => $banner3,
            'todays_deal'         => $todaysDeal,
            'featured_products'   => $featuredProducts,
            'best_selling'        => $bestSelling,
            'new_arrivals'        => $newArrivals,
            'home_categories'     => $homeCategories,
            'flash_deal'          => $flashDealData,
            'brands'              => $topBrands,
        ]);
    }

    /**
     * Product listing, search, category, and brand filters.
     */
    public function catalog(Request $request)
    {
        $query = Product::where('published', 1);

        $categoryInfo = null;
        if ($request->filled('category_slug')) {
            $category = Category::where('slug', $request->category_slug)->first();
            if ($category) {
                $categoryInfo = [
                    'id'     => $category->id,
                    'name'   => $category->getTranslation('name'),
                    'slug'   => $category->slug,
                    'banner' => $category->banner ? uploaded_asset($category->banner) : null,
                ];
                $catIds = CategoryUtility::children_ids($category->id);
                $catIds[] = $category->id;
                $query->whereIn('category_id', $catIds);
            }
        } elseif ($request->filled('category_id')) {
            $catIds = CategoryUtility::children_ids((int) $request->category_id);
            $catIds[] = (int) $request->category_id;
            $query->whereIn('category_id', $catIds);
        }

        $brandInfo = null;
        if ($request->filled('brand_slug')) {
            $brand = Brand::where('slug', $request->brand_slug)->first();
            if ($brand) {
                $brandInfo = [
                    'id'   => $brand->id,
                    'name' => $brand->getTranslation('name'),
                    'slug' => $brand->slug,
                    'logo' => uploaded_asset($brand->logo),
                ];
                $query->where('brand_id', $brand->id);
            }
        }

        if ($request->filled('keyword') || $request->filled('q')) {
            $kw = trim((string) ($request->keyword ?: $request->q));
            $query->where(function ($sub) use ($kw) {
                foreach (preg_split('/\s+/', $kw) as $word) {
                    if ($word === '') {
                        continue;
                    }
                    $sub->where(function ($inner) use ($word) {
                        $inner->where('name', 'like', '%' . $word . '%')
                            ->orWhere('tags', 'like', '%' . $word . '%');
                    });
                }
            });
        }

        if ($request->filled('min_price')) {
            $query->where('unit_price', '>=', (float) $request->min_price);
        }
        if ($request->filled('max_price')) {
            $query->where('unit_price', '<=', (float) $request->max_price);
        }

        switch ($request->input('sort_by', 'newest')) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'price-asc':
                $query->orderBy('unit_price', 'asc');
                break;
            case 'price-desc':
                $query->orderBy('unit_price', 'desc');
                break;
            case 'popular':
                $query->orderBy('num_of_sale', 'desc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $perPage  = max(8, min(48, (int) $request->input('per_page', 24)));
        $paginated = filter_products($query)->paginate($perPage);

        return response()->json([
            'success'  => true,
            'category' => $categoryInfo,
            'brand'    => $brandInfo,
            'products' => collect($paginated->items())->map(function ($p) {
                return $this->formatProductCard($p);
            })->values(),
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'total'        => $paginated->total(),
                'per_page'     => $paginated->perPage(),
            ],
        ]);
    }

    /**
     * Live navbar search suggestions.
     */
    public function searchSuggest(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        if ($q === '') {
            return response()->json(['success' => true, 'products' => [], 'categories' => []]);
        }

        $products = filter_products(
            Product::where('published', 1)->where(function ($sub) use ($q) {
                $sub->where('name', 'like', '%' . $q . '%')->orWhere('tags', 'like', '%' . $q . '%');
            })
        )->limit(6)->get()->map(function ($p) {
            return $this->formatProductCard($p);
        })->values();

        $categories = Category::where('name', 'like', '%' . $q . '%')->limit(4)->get()->map(function ($c) {
            return [
                'id'   => $c->id,
                'name' => $c->getTranslation('name'),
                'slug' => $c->slug,
            ];
        })->values();

        return response()->json([
            'success'    => true,
            'products'   => $products,
            'categories' => $categories,
        ]);
    }

    public function categories()
    {
        $cats = Category::where('parent_id', 0)
            ->orderBy('order_level', 'desc')
            ->with('childrenCategories.childrenCategories')
            ->get()
            ->map(function ($c) {
                return [
                    'id'       => $c->id,
                    'name'     => $c->getTranslation('name'),
                    'slug'     => $c->slug,
                    'banner'   => uploaded_asset($c->banner),
                    'icon'     => uploaded_asset($c->icon),
                    'children' => $c->childrenCategories->map(function ($ch) {
                        return [
                            'id'       => $ch->id,
                            'name'     => $ch->getTranslation('name'),
                            'slug'     => $ch->slug,
                            'banner'   => uploaded_asset($ch->banner),
                            'children' => $ch->childrenCategories->map(function ($sub) {
                                return [
                                    'id'   => $sub->id,
                                    'name' => $sub->getTranslation('name'),
                                    'slug' => $sub->slug,
                                ];
                            })->values(),
                        ];
                    })->values(),
                ];
            })->values();

        return response()->json(['success' => true, 'categories' => $cats]);
    }

    public function brands()
    {
        $brands = Brand::orderBy('name', 'asc')->get()->map(function ($b) {
            return [
                'id'   => $b->id,
                'name' => $b->getTranslation('name'),
                'slug' => $b->slug,
                'logo' => uploaded_asset($b->logo),
            ];
        })->values();

        return response()->json(['success' => true, 'brands' => $brands]);
    }

    public function flashDeals(Request $request)
    {
        $now = strtotime(date('Y-m-d H:i:s'));
        if ($request->filled('slug')) {
            $deal = FlashDeal::where('slug', $request->slug)->where('status', 1)->firstOrFail();
            $products = collect($deal->flash_deal_products)->map(function ($fdp) {
                $p = Product::find($fdp->product_id);
                return ($p && $p->published) ? $this->formatProductCard($p) : null;
            })->filter()->values();

            return response()->json([
                'success' => true,
                'deal' => [
                    'id'         => $deal->id,
                    'title'      => $deal->getTranslation('title'),
                    'slug'       => $deal->slug,
                    'banner'     => uploaded_asset($deal->banner),
                    'start_date' => (int) $deal->start_date,
                    'end_date'   => (int) $deal->end_date,
                    'products'   => $products,
                ],
            ]);
        }

        $deals = FlashDeal::where('status', 1)
            ->where('start_date', '<=', $now)
            ->where('end_date', '>=', $now)
            ->get()
            ->map(function ($deal) {
                return [
                    'id'         => $deal->id,
                    'title'      => $deal->getTranslation('title'),
                    'slug'       => $deal->slug,
                    'banner'     => uploaded_asset($deal->banner),
                    'start_date' => (int) $deal->start_date,
                    'end_date'   => (int) $deal->end_date,
                ];
            })->values();

        return response()->json(['success' => true, 'deals' => $deals]);
    }

    public function coupons()
    {
        $now = strtotime(date('d-m-Y'));
        $coupons = Coupon::where('start_date', '<=', $now)->where('end_date', '>=', $now)->get()->map(function ($c) {
            return [
                'id'            => $c->id,
                'code'          => $c->code,
                'type'          => $c->type,
                'discount'      => (float) $c->discount,
                'discount_type' => $c->discount_type,
                'end_date'      => (int) $c->end_date,
                'details'       => json_decode($c->details, true),
            ];
        })->values();

        return response()->json(['success' => true, 'coupons' => $coupons]);
    }

    /**
     * Product detail endpoint.
     */
    public function product($slug)
    {
        $product = Product::where('slug', $slug)->where('published', 1)->first();
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product not found'], 404);
        }

        $photos = [];
        if ($product->photos) {
            foreach (explode(',', $product->photos) as $photoId) {
                $url = uploaded_asset(trim($photoId));
                if ($url) {
                    $photos[] = $url;
                }
            }
        }
        $thumb = uploaded_asset($product->thumbnail_img);
        if (empty($photos) && $thumb) {
            $photos[] = $thumb;
        }

        $colors = [];
        $rawColors = json_decode((string) $product->colors, true);
        if (is_array($rawColors)) {
            foreach ($rawColors as $code) {
                $colorObj = Color::where('code', $code)->first();
                $colors[] = [
                    'code' => $code,
                    'name' => $colorObj ? $colorObj->name : $code,
                ];
            }
        }

        $attributes = [];
        $choiceOpts = json_decode((string) $product->choice_options, true);
        if (is_array($choiceOpts)) {
            foreach ($choiceOpts as $choice) {
                $attr = Attribute::find($choice['attribute_id'] ?? null);
                $attributes[] = [
                    'attribute_id' => $choice['attribute_id'] ?? null,
                    'name'         => $attr ? $attr->getTranslation('name') : 'Option',
                    'values'       => array_values($choice['values'] ?? []),
                ];
            }
        }

        $sizes = json_decode((string) $product->sizes, true);
        if (!is_array($sizes)) {
            $sizes = [];
        }

        $stocks = [];
        foreach ($product->stocks as $st) {
            $stocks[] = [
                'variant' => $st->variant,
                'price'   => (float) $st->price,
                'qty'     => (int) $st->qty,
                'sku'     => $st->sku,
                'image'   => $st->image ? uploaded_asset($st->image) : null,
            ];
        }

        $sizeStocks = SizeStock::where('product_id', $product->id)->get()->map(function ($ss) {
            return [
                'variant' => $ss->variant,
                'size'    => $ss->size,
                'qty'     => (int) $ss->qty,
            ];
        })->values();

        $totalQty = $product->stocks->sum('qty');
        if ($totalQty <= 0) {
            $totalQty = (int) $product->current_stock;
        }

        $related = filter_products(
            Product::where('category_id', $product->category_id)->where('id', '!=', $product->id)->where('published', 1)
        )->limit(8)->get()->map(function ($p) {
            return $this->formatProductCard($p);
        })->values();

        $topSelling = filter_products(
            Product::where('published', 1)->where('id', '!=', $product->id)->orderBy('num_of_sale', 'desc')
        )->limit(4)->get()->map(function ($p) {
            return $this->formatProductCard($p);
        })->values();

        $tags = array_values(array_filter(array_map('trim', explode(',', (string) $product->tags))));

        return response()->json([
            'success' => true,
            'product' => array_merge($this->formatProductCard($product), [
                'description'       => $product->getTranslation('description'),
                'photos'            => $photos,
                'colors'            => $colors,
                'attributes'        => $attributes,
                'sizes'             => $sizes,
                'stocks'            => $stocks,
                'size_stocks'       => $sizeStocks,
                'total_qty'         => (int) $totalQty,
                'min_qty'           => max(1, (int) $product->min_qty),
                'unit'              => $product->getTranslation('unit'),
                'video_provider'    => $product->video_provider,
                'video_link'        => $product->video_link,
                'est_shipping_days' => $product->est_shipping_days,
                'cash_on_delivery'  => (int) $product->cash_on_delivery === 1,
                'digital'           => (int) $product->digital === 1,
                'tags'              => $tags,
                'reviews_enabled'   => false, // Reviews hidden per store configuration
                'brand'             => $product->brand ? [
                    'id'   => $product->brand->id,
                    'name' => $product->brand->getTranslation('name'),
                    'slug' => $product->brand->slug,
                    'logo' => uploaded_asset($product->brand->logo),
                ] : null,
                'category'          => $product->category ? [
                    'id'   => $product->category->id,
                    'name' => $product->category->getTranslation('name'),
                    'slug' => $product->category->slug,
                ] : null,
                'meta_title'        => $product->meta_title ?: $product->getTranslation('name'),
                'meta_description'  => $product->meta_description,
            ]),
            'related_products'     => $related,
            'top_selling_products' => $topSelling,
        ]);
    }

    /**
     * Exact variant price & stock lookup.
     */
    public function variantPrice(Request $request)
    {
        $product = Product::find($request->id);
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product not found'], 404);
        }
        $res = (new HomeController)->variant_price($request);
        $data = $res instanceof \Illuminate\Http\JsonResponse ? $res->getData(true) : $res;
        return response()->json(array_merge(['success' => true], is_array($data) ? $data : []));
    }

    public function cart(Request $request)
    {
        $this->ensureTempUserId($request);
        return response()->json([
            'success' => true,
            'cart'    => $this->formatCartPayload($request),
        ]);
    }

    /**
     * Add item to cart using exact CartController::addToCart stock/variant rules.
     */
    public function cartAdd(Request $request)
    {
        $this->ensureTempUserId($request);
        $product = Product::find($request->id);
        if (!$product) {
            return response()->json(['success' => false, 'message' => 'Product not found'], 404);
        }

        // Delegate to CartController with quick=1 so stock & SizeStock rules execute identically
        $request->merge(['quick' => 1]);
        $rawRes = (new CartController)->addToCart($request);
        $resData = $rawRes instanceof \Illuminate\Http\JsonResponse ? $rawRes->getData(true) : [];

        $status = (int) ($resData['status'] ?? 0);
        if ($status !== 1) {
            $msg = 'Unable to add item to cart.';
            if ($status === 2) {
                $msg = 'This item is currently out of stock.';
            } elseif ($status === 3) {
                $msg = 'Please log in or complete your current auction/digital flow.';
            } elseif ($status === 0 && !empty($resData['message'])) {
                $msg = $resData['message'];
            }
            return response()->json([
                'success' => false,
                'status'  => $status,
                'message' => $msg,
                'cart'    => $this->formatCartPayload($request),
            ], 422);
        }

        return response()->json([
            'success'         => true,
            'status'          => 1,
            'buy_now_cart_id' => $resData['buy_now_cart_id'] ?? null,
            'cart'            => $this->formatCartPayload($request),
        ]);
    }

    public function cartUpdate(Request $request)
    {
        $this->ensureTempUserId($request);
        $cartId = (int) ($request->cardid ?: $request->cart_id);
        $qty    = max(1, (int) ($request->qty ?: $request->quantity ?: 1));

        $carts = Cart::find($cartId);
        if (!$carts || !$this->ownsCartItem($request, $carts)) {
            return response()->json(['success' => false, 'message' => 'Cart item not found'], 404);
        }

        $request->merge(['cardid' => $cartId, 'qty' => $qty]);
        $rawRes = (new CartController)->cart_update($request);
        $resData = $rawRes instanceof \Illuminate\Http\JsonResponse ? $rawRes->getData(true) : [];

        if (($resData['status'] ?? null) == 1) {
            return response()->json([
                'success' => false,
                'message' => 'Requested quantity exceeds available stock (' . ($resData['stock'] ?? 0) . ' left).',
                'stock'   => $resData['stock'] ?? 0,
                'cart'    => $this->formatCartPayload($request),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'cart'    => $this->formatCartPayload($request),
        ]);
    }

    public function cartRemove(Request $request)
    {
        $this->ensureTempUserId($request);
        $cartId = (int) ($request->id ?: $request->cart_id);
        $item = Cart::find($cartId);
        if ($item && $this->ownsCartItem($request, $item)) {
            $item->delete();
        }
        if ($request->session()->get('buy_now_cart_id') == $cartId) {
            $request->session()->forget('buy_now_cart_id');
        }

        return response()->json([
            'success' => true,
            'cart'    => $this->formatCartPayload($request),
        ]);
    }

    public function applyCoupon(Request $request)
    {
        $this->ensureTempUserId($request);
        $request->merge(['code' => trim((string) $request->code)]);
        $res = (new CheckoutController)->apply_coupon_code($request);
        $data = $res instanceof \Illuminate\Http\JsonResponse ? $res->getData(true) : [];
        $ok = (($data['response_message']['response'] ?? '') === 'success');

        return response()->json([
            'success'  => $ok,
            'response' => $data['response_message']['response'] ?? 'warning',
            'message'  => $data['response_message']['message'] ?? 'Unable to apply coupon',
            'cart'     => $this->formatCartPayload($request),
        ], $ok ? 200 : 422);
    }

    public function removeCoupon(Request $request)
    {
        $this->ensureTempUserId($request);
        (new CheckoutController)->remove_coupon_code($request);
        return response()->json([
            'success' => true,
            'cart'    => $this->formatCartPayload($request),
        ]);
    }

    public function incompleteOrder(Request $request)
    {
        $this->ensureTempUserId($request);
        $res = (new IncompleteOrderController)->store($request);
        $data = $res instanceof \Illuminate\Http\JsonResponse ? $res->getData(true) : ['status' => 0];
        return response()->json(['success' => true, 'status' => $data['status'] ?? 0]);
    }

    /**
     * Place COD or Online-gateway order cleanly from React Checkout Drawer or Cart page.
     */
    public function placeOrder(Request $request)
    {
        $this->ensureTempUserId($request);

        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:190',
            'phone'          => 'required|string|min:7|max:30',
            'address'        => 'required|string|max:500',
            'city'           => 'required|string|max:120',
            'payment_option' => 'required|string|max:60',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $gatewaySettings = [
            'bkash'            => 'bkash',
            'nagad'            => 'nagad',
            'sslcommerz'       => 'sslcommerz_payment',
            'aamarpay'         => 'aamarpay',
            'paypal'           => 'paypal_payment',
            'stripe'           => 'stripe_payment',
            'mercadopago'      => 'mercadopago_payment',
            'instamojo'        => 'instamojo_payment',
            'razorpay'         => 'razorpay',
            'voguepay'         => 'voguepay',
            'payhere'          => 'payhere',
            'ngenius'          => 'ngenius',
            'iyzico'           => 'iyzico',
            'authorizenet'     => 'authorizenet',
            'payku'            => 'payku',
            'cash_on_delivery' => 'cash_payment',
        ];

        $paymentOption = $request->payment_option;
        if (!isset($gatewaySettings[$paymentOption]) || get_setting($gatewaySettings[$paymentOption]) != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Please select an active payment method.',
            ], 422);
        }

        $buyNowCartId = $request->input('buy_now_cart_id') ?: $request->session()->get('buy_now_cart_id');
        if ($buyNowCartId) {
            $carts = Cart::where('id', $buyNowCartId)->get();
        } else {
            $carts = $this->resolveActiveCarts($request);
        }

        if ($carts->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty.',
            ], 422);
        }

        if ($paymentOption === 'cash_on_delivery') {
            foreach ($carts as $cart) {
                if (!$cart->product || $cart->product->digital == 1 || $cart->product->cash_on_delivery == 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cash on Delivery is not available for one or more products in your cart.',
                    ], 422);
                }
            }
        }

        $request->session()->forget('combined_order_id');
        (new OrderController)->store($request);

        $combinedOrderId = $request->session()->get('combined_order_id');
        if (!$combinedOrderId) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to place order. Please verify stock and try again.',
            ], 422);
        }

        // Remove temporary incomplete lead if guest checkout succeeded
        if ($request->session()->get('temp_user_id')) {
            IncompleteOrder::where('temp_user_id', $request->session()->get('temp_user_id'))->delete();
        }

        $combinedOrder = CombinedOrder::with('orders')->find($combinedOrderId);
        $orderCodes = $combinedOrder ? $combinedOrder->orders->pluck('code')->values()->all() : [];

        $paymentRedirect = null;
        if ($paymentOption !== 'cash_on_delivery') {
            $ticket = $this->transport->signPaymentRedirect((int) $combinedOrderId, $paymentOption);
            $paymentRedirect = url('/payment-redirect/' . $ticket);
        }

        return response()->json([
            'success'           => true,
            'message'           => 'Your order has been placed successfully.',
            'combined_order_id' => (int) $combinedOrderId,
            'order_codes'       => $orderCodes,
            'payment_redirect'  => $paymentRedirect,
            'cart'              => $this->formatCartPayload($request),
        ]);
    }

    /**
     * Web endpoint to launch online payment gateway from React checkout.
     */
    public function initiateSignedPayment(Request $request, string $ticket)
    {
        $parsed = $this->transport->verifyPaymentRedirect($ticket);
        if (!$parsed) {
            abort(403, 'Invalid or expired payment session.');
        }

        $combinedOrder = CombinedOrder::findOrFail($parsed['combined_order_id']);
        $paymentOption = $parsed['payment_option'];

        $request->session()->put('combined_order_id', $combinedOrder->id);
        $request->session()->put('payment_type', 'cart_payment');
        $request->session()->put('payment_data', ['combined_order_id' => $combinedOrder->id]);
        $request->merge(['payment_option' => $paymentOption]);

        switch ($paymentOption) {
            case 'paypal':
                return (new PaypalController)->getCheckout();
            case 'stripe':
                return (new StripePaymentController)->stripe();
            case 'mercadopago':
                return (new MercadopagoController)->paybill();
            case 'sslcommerz':
                return (new PublicSslCommerzPaymentController)->index($request);
            case 'instamojo':
                return (new InstamojoController)->pay($request);
            case 'razorpay':
                return (new RazorpayController)->payWithRazorpay($request);
            case 'payku':
                return (new PaykuController)->create($request);
            case 'voguepay':
                return (new VoguePayController)->customer_showForm();
            case 'ngenius':
                return (new NgeniusController)->pay();
            case 'iyzico':
                return (new IyzicoController)->pay();
            case 'nagad':
                return (new NagadController)->getSession();
            case 'bkash':
                return (new BkashController)->pay();
            case 'aamarpay':
                return (new AamarpayController)->index();
            case 'flutterwave':
                return (new FlutterwaveController)->pay();
            case 'mpesa':
                return (new MpesaController)->pay();
            case 'paystack':
                return (new PaystackController)->redirectToGateway($request);
            case 'payhere':
                $addr = json_decode((string) $combinedOrder->shipping_address);
                return PayhereUtility::create_checkout_form(
                    $combinedOrder->id,
                    $combinedOrder->grand_total,
                    $addr->name ?? 'Customer',
                    'X',
                    $addr->phone ?? '',
                    $addr->email ?? '',
                    $addr->address ?? '',
                    $addr->city ?? ''
                );
            case 'payfast':
                return PayfastUtility::create_checkout_form($combinedOrder->id, $combinedOrder->grand_total);
            case 'paytm':
                return (new PaytmController)->index();
            case 'toyyibpay':
                return (new ToyyibpayController)->createbill();
            case 'authorizenet':
                return (new AuthorizeNetController)->pay();
            default:
                return redirect()->route('order_confirmed');
        }
    }

    public function orderConfirmed(Request $request)
    {
        $combinedOrderId = $request->input('combined_order_id') ?: $request->session()->get('combined_order_id');
        if (!$combinedOrderId) {
            return response()->json(['success' => false, 'message' => 'No recent order found.'], 404);
        }

        $combined = CombinedOrder::with(['orders.orderDetails.product'])->find($combinedOrderId);
        if (!$combined) {
            return response()->json(['success' => false, 'message' => 'Order not found.'], 404);
        }

        return response()->json([
            'success'           => true,
            'combined_order_id' => $combined->id,
            'grand_total'       => (float) $combined->grand_total,
            'shipping_address'  => json_decode((string) $combined->shipping_address, true),
            'orders'            => $combined->orders->map(function ($order) {
                return $this->formatOrder($order);
            })->values(),
        ]);
    }

    public function trackOrder(Request $request)
    {
        $code = trim((string) $request->input('order_code', $request->input('code', '')));
        if ($code === '') {
            return response()->json(['success' => true, 'order' => null]);
        }

        $order = Order::with('orderDetails.product')->where('code', $code)->first();
        if (!$order) {
            return response()->json(['success' => false, 'message' => 'No order found with this order code.'], 404);
        }

        return response()->json([
            'success' => true,
            'order'   => $this->formatOrder($order),
        ]);
    }

    /**
     * Dual-Template Landing Page data endpoint (classic & editorial).
     */
    public function landingShow($id)
    {
        $lp = LandingPage::find($id);
        if (!$lp || !$lp->product) {
            return response()->json(['success' => false, 'message' => 'Landing page not found'], 404);
        }

        $product = $lp->product;
        $basePrice = (float) $product->unit_price;
        $discountedPrice = $basePrice - ($basePrice * ((float) $lp->discount) / 100);

        $now = time();
        $startTime = $lp->start_date ? strtotime($lp->start_date) : false;
        $endTime   = $lp->end_date ? strtotime($lp->end_date) : false;
        $campaignOpen = ((int) $lp->status === 1)
            && ($startTime === false || $startTime <= $now)
            && ($endTime === false || $endTime >= $now);

        $template = ($lp->template ?? 'classic') === 'editorial' ? 'editorial' : 'classic';
        $defaults = LandingPage::defaultEditorialData();
        $rawTpl   = is_array($lp->template_data) ? $lp->template_data : [];
        $tplData  = array_merge($defaults, $rawTpl);

        // Resolve uploaded images cleanly for dual editorial template
        $resolveIds = function ($csv) {
            $out = [];
            foreach (array_filter(array_map('trim', explode(',', (string) $csv))) as $imgId) {
                $url = uploaded_asset($imgId);
                if ($url) {
                    $out[] = $url;
                }
            }
            return $out;
        };
        $tplData['hero_image_urls']    = $resolveIds($tplData['hero_images'] ?? '');
        $tplData['fabric_image_url']   = !empty($tplData['fabric_image']) ? uploaded_asset($tplData['fabric_image']) : null;
        $tplData['gallery_image_urls'] = $resolveIds($tplData['gallery_images'] ?? '');
        $tplData['review_image_urls']  = $resolveIds($tplData['review_images'] ?? '');

        // Convert YouTube watch/shorts URL to embeddable URL cleanly
        $tplData['video_embed_url'] = $this->toEmbedVideoUrl((string) ($tplData['video_url'] ?? ''));

        $photos = [];
        if ($product->photos) {
            foreach (explode(',', $product->photos) as $photoId) {
                $url = uploaded_asset(trim($photoId));
                if ($url) {
                    $photos[] = $url;
                }
            }
        }
        $thumb = uploaded_asset($product->thumbnail_img);
        if ($thumb && !in_array($thumb, $photos, true)) {
            array_unshift($photos, $thumb);
        }

        $colors = [];
        $rawColors = json_decode((string) $product->colors, true);
        if (is_array($rawColors)) {
            foreach ($rawColors as $code) {
                $c = Color::where('code', $code)->first();
                $colors[] = ['code' => $code, 'name' => $c ? $c->name : $code];
            }
        }

        $sizes = json_decode((string) $product->sizes, true);
        if (!is_array($sizes)) {
            $sizes = [];
        }
        if (count($sizes) === 0 && $template === 'editorial') {
            $customSizesRaw = (string) ($tplData['custom_sizes'] ?? '');
            $sizes = array_values(array_filter(array_map('trim', explode(',', $customSizesRaw))));
        }

        return response()->json([
            'success'          => true,
            'landing_page'     => [
                'id'            => $lp->id,
                'product_id'    => $lp->product_id,
                'template'      => $template,
                'title'         => $lp->title ?: $product->getTranslation('name'),
                'discount'      => (float) $lp->discount,
                'start_date'    => $lp->start_date,
                'end_date'      => $lp->end_date,
                'header_text'   => $lp->header_text,
                'footer_text'   => $lp->footer_text,
                'description'   => $lp->description,
                'template_data' => $tplData,
                'status'        => (int) $lp->status,
            ],
            'product'          => [
                'id'          => $product->id,
                'name'        => $product->getTranslation('name'),
                'slug'        => $product->slug,
                'thumbnail'   => $thumb,
                'photos'      => $photos,
                'description' => $product->getTranslation('description'),
                'colors'      => $colors,
                'sizes'       => $sizes,
            ],
            'base_price'       => $basePrice,
            'discounted_price' => $discountedPrice,
            'campaign_open'    => $campaignOpen,
            'delivery_areas'   => $this->activeDeliveryAreas(),
        ]);
    }

    public function landingOrder(Request $request, $id)
    {
        $this->ensureTempUserId($request);
        try {
            (new LandingPageController)->store_order($request, $id);
            $errorMsg = $request->session()->pull('error');
            if ($errorMsg) {
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }
            $successMsg = $request->session()->pull('success')
                ?: 'আপনার অর্ডারটি কনফার্ম হয়েছে। আমাদের প্রতিনিধি শীঘ্রই আপনার সাথে যোগাযোগ করবে।';

            return response()->json(['success' => true, 'message' => $successMsg]);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => collect($ve->errors())->flatten()->first() ?: 'Validation failed',
                'errors'  => $ve->errors(),
            ], 422);
        }
    }

    public function landingPartialOrder(Request $request, $id)
    {
        $this->ensureTempUserId($request);
        return (new LandingPageController)->save_partial_order($request, $id);
    }

    /**
     * Customer Auth (Login / Register / Logout).
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login'    => 'required|string',
            'password' => 'required|string',
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $loginVal = trim((string) $request->login);
        $user = User::where(function ($q) use ($loginVal) {
            $q->where('email', $loginVal)->orWhere('phone', $loginVal);
        })->whereIn('user_type', ['customer', 'seller'])->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['success' => false, 'message' => 'Invalid email/phone or password.'], 401);
        }
        if ((int) $user->banned === 1) {
            return response()->json(['success' => false, 'message' => 'Your account has been suspended.'], 403);
        }

        Auth::login($user, (bool) $request->remember);

        // Migrate any guest cart items into logged-in user cart
        $tempId = $request->session()->get('temp_user_id');
        if ($tempId) {
            Cart::where('temp_user_id', $tempId)->update(['user_id' => $user->id, 'temp_user_id' => null]);
            $request->session()->forget('temp_user_id');
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully.',
            'user'    => $this->formatUser($user),
            'cart'    => $this->formatCartPayload($request),
        ]);
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'     => 'required|string|max:190',
            'phone'    => 'required|string|min:7|max:30',
            'email'    => 'nullable|email|max:190|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $phone = trim((string) $request->phone);
        if (User::where('phone', $phone)->exists()) {
            return response()->json(['success' => false, 'message' => 'An account with this phone number already exists.'], 422);
        }

        $user = new User;
        $user->name = trim((string) $request->name);
        $user->phone = $phone;
        $user->email = $request->filled('email') ? trim((string) $request->email) : null;
        $user->password = Hash::make($request->password);
        $user->user_type = 'customer';
        $user->email_verified_at = date('Y-m-d H:i:s');
        $user->save();

        $customer = new Customer;
        $customer->user_id = $user->id;
        $customer->save();

        Auth::login($user, true);

        $tempId = $request->session()->get('temp_user_id');
        if ($tempId) {
            Cart::where('temp_user_id', $tempId)->update(['user_id' => $user->id, 'temp_user_id' => null]);
            $request->session()->forget('temp_user_id');
        }

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully.',
            'user'    => $this->formatUser($user),
            'cart'    => $this->formatCartPayload($request),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->regenerateToken();
        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ]);
    }

    public function customerOrders(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Authentication required.'], 401);
        }
        $orders = Order::with('orderDetails.product')
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($o) {
                return $this->formatOrder($o);
            })->values();

        return response()->json(['success' => true, 'orders' => $orders]);
    }

    public function updateProfile(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Authentication required.'], 401);
        }
        $user = Auth::user();
        if ($request->filled('name')) {
            $user->name = trim((string) $request->name);
        }
        if ($request->filled('address')) {
            $user->address = trim((string) $request->address);
        }
        if ($request->filled('city')) {
            $user->city = trim((string) $request->city);
        }
        if ($request->filled('new_password')) {
            if (strlen((string) $request->new_password) < 6) {
                return response()->json(['success' => false, 'message' => 'Password must be at least 6 characters.'], 422);
            }
            $user->password = Hash::make($request->new_password);
        }
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'user'    => $this->formatUser($user),
        ]);
    }

    public function wishlist(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['success' => true, 'products' => []]);
        }
        $products = Wishlist::with('product')
            ->where('user_id', Auth::id())
            ->latest()
            ->get()
            ->map(function ($w) {
                return $w->product ? $this->formatProductCard($w->product) : null;
            })->filter()->values();

        return response()->json(['success' => true, 'products' => $products]);
    }

    public function wishlistToggle(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Please login first to save to wishlist.'], 401);
        }
        $productId = (int) $request->product_id;
        $existing = Wishlist::where('user_id', Auth::id())->where('product_id', $productId)->first();
        if ($existing) {
            $existing->delete();
            $saved = false;
        } else {
            Wishlist::create(['user_id' => Auth::id(), 'product_id' => $productId]);
            $saved = true;
        }

        $ids = Wishlist::where('user_id', Auth::id())->pluck('product_id')->toArray();
        return response()->json(['success' => true, 'saved' => $saved, 'wishlist_ids' => $ids]);
    }

    public function blogs(Request $request)
    {
        $query = Blog::where('status', 1)->orderBy('created_at', 'desc');
        if ($request->filled('search')) {
            $kw = trim((string) $request->search);
            $query->where('title', 'like', '%' . $kw . '%');
        }
        $blogs = $query->limit(30)->get()->map(function ($b) {
            return [
                'id'                => $b->id,
                'title'             => $b->title,
                'slug'              => $b->slug,
                'category'          => $b->category ? $b->category->category_name : null,
                'banner'            => uploaded_asset($b->banner),
                'short_description' => $b->short_description,
                'created_at'        => optional($b->created_at)->format('M d, Y'),
            ];
        })->values();

        return response()->json(['success' => true, 'blogs' => $blogs]);
    }

    public function blogDetail($slug)
    {
        $blog = Blog::where('slug', $slug)->where('status', 1)->first();
        if (!$blog) {
            return response()->json(['success' => false, 'message' => 'Blog post not found'], 404);
        }

        return response()->json([
            'success' => true,
            'blog' => [
                'id'                => $blog->id,
                'title'             => $blog->title,
                'slug'              => $blog->slug,
                'category'          => $blog->category ? $blog->category->category_name : null,
                'banner'            => uploaded_asset($blog->banner),
                'short_description' => $blog->short_description,
                'description'       => $blog->description,
                'created_at'        => optional($blog->created_at)->format('M d, Y'),
            ],
        ]);
    }

    public function pageShow($slug)
    {
        $page = Page::where('slug', $slug)->first();
        if (!$page) {
            return response()->json(['success' => false, 'message' => 'Page not found'], 404);
        }

        return response()->json([
            'success' => true,
            'page' => [
                'id'               => $page->id,
                'title'            => $page->getTranslation('title'),
                'slug'             => $page->slug,
                'content'          => $page->getTranslation('content'),
                'meta_title'       => $page->meta_title ?: $page->getTranslation('title'),
                'meta_description' => $page->meta_description,
            ],
        ]);
    }

    public function newsletterSubscribe(Request $request)
    {
        $validator = Validator::make($request->all(), ['email' => 'required|email']);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Please enter a valid email address.'], 422);
        }
        $exists = Subscriber::where('email', $request->email)->first();
        if (!$exists) {
            $sub = new Subscriber;
            $sub->email = $request->email;
            $sub->save();
        }
        return response()->json(['success' => true, 'message' => 'You have subscribed successfully.']);
    }

    /* ======================== PRIVATE HELPERS ======================== */

    private function ensureTempUserId(Request $request): string
    {
        $temp = $request->session()->get('temp_user_id');
        if (!$temp) {
            $temp = bin2hex(random_bytes(10));
            $request->session()->put('temp_user_id', $temp);
        }
        return (string) $temp;
    }

    private function resolveActiveCarts(Request $request)
    {
        if (Auth::check()) {
            return Cart::with('product')->where('user_id', Auth::id())->get();
        }
        $temp = $request->session()->get('temp_user_id');
        if (!$temp) {
            return collect();
        }
        return Cart::with('product')->where('temp_user_id', $temp)->get();
    }

    private function ownsCartItem(Request $request, Cart $item): bool
    {
        if (Auth::check() && (int) $item->user_id === (int) Auth::id()) {
            return true;
        }
        $temp = $request->session()->get('temp_user_id');
        return $temp && $item->temp_user_id === $temp;
    }

    private function formatCartPayload(Request $request): array
    {
        $carts = $this->resolveActiveCarts($request);
        $items = [];
        $subtotal = 0.0;
        $discount = 0.0;
        $couponCode = null;
        $totalCount = 0;

        foreach ($carts as $c) {
            if (!$c->product) {
                continue;
            }
            $linePrice = (float) $c->price;
            $qty = (int) $c->quantity;
            $lineTotal = $linePrice * $qty;
            $subtotal += $lineTotal;
            $discount += (float) $c->discount;
            $totalCount += $qty;
            if ($c->coupon_applied && $c->coupon_code) {
                $couponCode = $c->coupon_code;
            }

            $variationDisplay = $c->variation;
            if ($c->size && $variationDisplay) {
                if (stripos($variationDisplay, $c->size) === false) {
                    $variationDisplay = rtrim($variationDisplay, '-') . ' - ' . $c->size;
                }
            } elseif ($c->size) {
                $variationDisplay = $c->size;
            }

            $items[] = [
                'cart_id'          => $c->id,
                'product_id'       => $c->product_id,
                'slug'             => $c->product->slug,
                'name'             => $c->product->getTranslation('name'),
                'thumbnail'        => uploaded_asset($c->product->thumbnail_img),
                'variation'        => $variationDisplay,
                'raw_variation'    => $c->variation,
                'size'             => $c->size,
                'price'            => $linePrice,
                'qty'              => $qty,
                'total'            => $lineTotal,
                'discount'         => (float) $c->discount,
                'cash_on_delivery' => (int) $c->product->cash_on_delivery === 1,
                'digital'          => (int) $c->product->digital === 1,
            ];
        }

        return [
            'items'       => $items,
            'count'       => $totalCount,
            'item_rows'   => count($items),
            'subtotal'    => round($subtotal, 2),
            'discount'    => round($discount, 2),
            'coupon_code' => $couponCode,
            'total'       => round(max(0, $subtotal - $discount), 2),
        ];
    }

    private function formatProductCard(Product $p): array
    {
        $base = (float) home_base_price($p, false);
        $disc = (float) home_discounted_base_price($p, false);
        $pct  = (int) discount_in_percentage($p);
        $colors = json_decode((string) $p->colors, true);
        $sizes  = json_decode((string) $p->sizes, true);
        $choice = json_decode((string) $p->choice_options, true);
        $hasVariants = (is_array($colors) && count($colors) > 0)
            || (is_array($sizes) && count($sizes) > 0)
            || (is_array($choice) && count($choice) > 0);

        $qty = $p->stocks ? $p->stocks->sum('qty') : (int) $p->current_stock;
        if ($qty <= 0) {
            $qty = (int) $p->current_stock;
        }

        return [
            'id'                => $p->id,
            'name'              => $p->getTranslation('name'),
            'slug'              => $p->slug,
            'thumbnail'         => uploaded_asset($p->thumbnail_img),
            'base_price'        => $base,
            'discounted_price'  => $disc,
            'discount_percent'  => $pct,
            'rating'            => (float) $p->rating,
            'stock'             => (int) $qty,
            'has_variants'      => $hasVariants,
            'cash_on_delivery'  => (int) $p->cash_on_delivery === 1,
            'digital'           => (int) $p->digital === 1,
        ];
    }

    private function formatOrder(Order $order): array
    {
        $shipping = json_decode((string) $order->shipping_address, true) ?: [];
        return [
            'id'              => $order->id,
            'code'            => $order->code,
            'date'            => date('d M Y, h:i A', (int) $order->date),
            'delivery_status' => $order->delivery_status,
            'payment_status'  => $order->payment_status,
            'payment_type'    => $order->payment_type,
            'grand_total'     => (float) $order->grand_total,
            'coupon_discount' => (float) $order->coupon_discount,
            'shipping'        => $shipping,
            'items'           => $order->orderDetails->map(function ($d) {
                return [
                    'id'        => $d->id,
                    'name'      => $d->product ? $d->product->getTranslation('name') : 'Product',
                    'slug'      => $d->product ? $d->product->slug : null,
                    'thumbnail' => $d->product ? uploaded_asset($d->product->thumbnail_img) : null,
                    'variation' => $d->variation,
                    'quantity'  => (int) $d->quantity,
                    'price'     => (float) $d->price,
                    'shipping_cost' => (float) $d->shipping_cost,
                ];
            })->values(),
        ];
    }

    private function formatUser(User $user): array
    {
        return [
            'id'        => $user->id,
            'name'      => $user->name,
            'email'     => $user->email,
            'phone'     => $user->phone,
            'address'   => $user->address,
            'city'      => $user->city,
            'balance'   => (float) $user->balance,
            'user_type' => $user->user_type,
            'avatar'    => $user->avatar_original ? uploaded_asset($user->avatar_original) : null,
        ];
    }

    private function extractBannerSet(string $imgKey, string $linkKey): array
    {
        $imgs  = json_decode((string) get_setting($imgKey), true);
        $links = json_decode((string) get_setting($linkKey), true);
        $items = [];
        if (is_array($imgs)) {
            foreach ($imgs as $idx => $imgId) {
                $url = uploaded_asset($imgId);
                if ($url) {
                    $items[] = [
                        'image' => $url,
                        'link'  => $this->normalizeInternalUrl($links[$idx] ?? '/search'),
                    ];
                }
            }
        }
        return $items;
    }

    private function activeDeliveryAreas(): array
    {
        $decoded = json_decode((string) get_setting('delivery_areas'), true);
        if (is_array($decoded) && count($decoded) > 0) {
            return array_values($decoded);
        }
        return [
            ['label' => 'In Dhaka City', 'charge' => 60],
            ['label' => 'Sub City Of Dhaka', 'charge' => 100],
            ['label' => 'Out Of Dhaka City', 'charge' => 120],
        ];
    }

    private function activeGateways(): array
    {
        $map = [
            'cash_on_delivery' => ['setting' => 'cash_payment', 'label' => 'Cash on Delivery'],
            'bkash'            => ['setting' => 'bkash', 'label' => 'bKash'],
            'nagad'            => ['setting' => 'nagad', 'label' => 'Nagad'],
            'sslcommerz'       => ['setting' => 'sslcommerz_payment', 'label' => 'SSLCommerz (Card / Mobile Banking)'],
            'aamarpay'         => ['setting' => 'aamarpay', 'label' => 'Aamarpay'],
            'paypal'           => ['setting' => 'paypal_payment', 'label' => 'PayPal'],
            'stripe'           => ['setting' => 'stripe_payment', 'label' => 'Credit / Debit Card (Stripe)'],
            'razorpay'         => ['setting' => 'razorpay', 'label' => 'Razorpay'],
        ];
        $active = [];
        foreach ($map as $key => $info) {
            if ((int) get_setting($info['setting']) === 1) {
                $active[] = ['id' => $key, 'label' => $info['label']];
            }
        }
        if (empty($active)) {
            $active[] = ['id' => 'cash_on_delivery', 'label' => 'Cash on Delivery'];
        }
        return $active;
    }

    private function normalizeInternalUrl(?string $url): string
    {
        if (!$url) {
            return '/';
        }
        if (preg_match('#^https?://#i', $url)) {
            $host = parse_url($url, PHP_URL_HOST);
            $cur  = request()->getHost();
            if ($host && strcasecmp($host, $cur) !== 0) {
                return $url;
            }
            $path = parse_url($url, PHP_URL_PATH) ?: '/';
            $query = parse_url($url, PHP_URL_QUERY);
            return $query ? ($path . '?' . $query) : $path;
        }
        return '/' . ltrim($url, '/');
    }

    private function toEmbedVideoUrl(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('#(?:youtube\.com/watch\?v=|youtu\.be/|youtube\.com/shorts/|youtube\.com/embed/)([A-Za-z0-9_-]{6,})#', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }
        return $url;
    }
}
