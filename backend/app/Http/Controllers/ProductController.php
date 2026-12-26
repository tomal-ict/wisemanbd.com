<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\ProductStock;
use App\Models\SizeStock;
use App\Models\Category;
use App\Models\FlashDealProduct;
use App\Models\ProductTax;
use App\Models\AttributeValue;
use App\Models\Cart;
use App\Models\Color;
use App\Models\Review;
use App\Models\User;
use App\Models\Wishlist;
use Auth;
use Carbon\Carbon;
use Combinations;
use CoreComponentRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Artisan;
use Cache;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function admin_products(Request $request)
    {
        Product::ensureNewArrivalColumn();
        CoreComponentRepository::instantiateShopRepository();

        $type = 'In House';
        $col_name = null;
        $query = null;
        $sort_search = null;

        $products = Product::where('added_by', 'admin')->where('auction_product',0);

        if ($request->type != null){
            $var = explode(",", $request->type);
            $col_name = $var[0];
            $query = $var[1];
            $products = $products->orderBy($col_name, $query);
            $sort_type = $request->type;
        }
        if ($request->search != null){
            $products = $products
                        ->where('name', 'like', '%'.$request->search.'%');
            $sort_search = $request->search;
        }

        $products = $products->where('digital', 0)->orderBy('created_at', 'desc')->paginate(15);

        return view('backend.product.products.index', compact('products','type', 'col_name', 'query', 'sort_search'));
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function seller_products(Request $request)
    {
        Product::ensureNewArrivalColumn();
        $col_name = null;
        $query = null;
        $seller_id = null;
        $sort_search = null;
        $products = Product::where('added_by', 'seller')->where('auction_product',0);
        if ($request->has('user_id') && $request->user_id != null) {
            $products = $products->where('user_id', $request->user_id);
            $seller_id = $request->user_id;
        }
        if ($request->search != null){
            $products = $products
                        ->where('name', 'like', '%'.$request->search.'%');
            $sort_search = $request->search;
        }
        if ($request->type != null){
            $var = explode(",", $request->type);
            $col_name = $var[0];
            $query = $var[1];
            $products = $products->orderBy($col_name, $query);
            $sort_type = $request->type;
        }

        $products = $products->where('digital', 0)->orderBy('created_at', 'desc')->paginate(15);
        $type = 'Seller';

        return view('backend.product.products.index', compact('products','type', 'col_name', 'query', 'seller_id', 'sort_search'));
    }

    public function all_products(Request $request)
    {
        Product::ensureNewArrivalColumn();
        $col_name = null;
        $query = null;
        $seller_id = null;
        $sort_search = null;
        $products = Product::orderBy('created_at', 'desc')->where('auction_product',0);
        if ($request->has('user_id') && $request->user_id != null) {
            $products = $products->where('user_id', $request->user_id);
            $seller_id = $request->user_id;
        }
        if ($request->search != null){
            $products = $products
                        ->where('name', 'like', '%'.$request->search.'%');
            $sort_search = $request->search;
        }
        if ($request->type != null){
            $var = explode(",", $request->type);
            $col_name = $var[0];
            $query = $var[1];
            $products = $products->orderBy($col_name, $query);
            $sort_type = $request->type;
        }

        $products = $products->paginate(15);
        $type = 'All';

        return view('backend.product.products.index', compact('products','type', 'col_name', 'query', 'seller_id', 'sort_search'));
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        CoreComponentRepository::initializeCache();

        $categories = Category::where('parent_id', 0)
            ->where('digital', 0)
            ->with('childrenCategories')
            ->get();

        return view('backend.product.products.create', compact('categories'));
    }

    public function add_more_choice_option(Request $request) {
        $all_attribute_values = AttributeValue::with('attribute')->where('attribute_id', $request->attribute_id)->get();

        $html = '';

        foreach ($all_attribute_values as $row) {
            $html .= '<option value="' . $row->value . '">' . $row->value . '</option>';
        }

        echo json_encode($html);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $product = new Product;
        $product->name = $request->name;
        $product->added_by = $request->added_by;
        if(Auth::user()->user_type == 'seller'){
            $product->user_id = Auth::user()->id;
            if(get_setting('product_approve_by_admin') == 1) {
                $product->approved = 0;
            }
        }
        else{
            $product->user_id = User::where('user_type', 'admin')->first()->id;
        }
        $product->category_id = $request->category_id;
        $product->brand_id = $request->brand_id;
        $product->barcode = $request->barcode;

        if (addon_is_activated('refund_request')) {
            if ($request->refundable != null) {
                $product->refundable = 1;
            }
            else {
                $product->refundable = 0;
            }
        }
        $product->photos = $request->photos;
        $product->thumbnail_img = $request->thumbnail_img;
        $product->unit = $request->unit;
        $product->min_qty = $request->min_qty;
        $product->low_stock_quantity = $request->low_stock_quantity;
        $product->stock_visibility_state = $request->stock_visibility_state;
        $product->external_link = $request->external_link;
        $product->external_link_btn = $request->external_link_btn;

        $tags = array();
        if($request->tags[0] != null){
            foreach (json_decode($request->tags[0]) as $key => $tag) {
                array_push($tags, $tag->value);
            }
        }
        $product->tags = implode(',', $tags);

        $product->description = $request->description;
        $product->shortdescription = $request->shortdescription;
        $product->video_provider = $request->video_provider;
        $product->video_link = $request->video_link;
        $product->unit_price = $request->unit_price;
        $product->discount = $request->discount;
        $product->discount_type = $request->discount_type;

        if ($request->date_range != null) {
            $date_var               = explode(" to ", $request->date_range);
            $product->discount_start_date = strtotime($date_var[0]);
            $product->discount_end_date   = strtotime( $date_var[1]);
        }

        $product->shipping_type = $request->shipping_type;
        $product->est_shipping_days  = $request->est_shipping_days;

        if (addon_is_activated('club_point')) {
            if($request->earn_point) {
                $product->earn_point = $request->earn_point;
            }
        }

        if ($request->has('shipping_type')) {
            if($request->shipping_type == 'free'){
                $product->shipping_cost = 0;
            }
            elseif ($request->shipping_type == 'flat_rate') {
                $product->shipping_cost = $request->flat_shipping_cost;
            }
            elseif ($request->shipping_type == 'product_wise') {
                $product->shipping_cost = json_encode($request->shipping_cost);
            }
        }
        if ($request->has('is_quantity_multiplied')) {
            $product->is_quantity_multiplied = 1;
        }

        $product->meta_title = $request->meta_title;
        $product->meta_description = $request->meta_description;

        if($request->has('meta_img')){
            $product->meta_img = $request->meta_img;
        } else {
            $product->meta_img = $product->thumbnail_img;
        }

        if($product->meta_title == null) {
            $product->meta_title = $product->name;
        }

        if($product->meta_description == null) {
            $product->meta_description = strip_tags($product->description);
        }

        if($product->meta_img == null) {
            $product->meta_img = $product->thumbnail_img;
        }

        if($request->hasFile('pdf')){
            $product->pdf = $request->pdf->store('uploads/products/pdf');
        }

        $product->slug = preg_replace('/[^A-Za-z0-9\-]/', '', str_replace(' ', '-', strtolower($request->name)));

        if(Product::where('slug', $product->slug)->count() > 0){
            flash(translate('Another product exists with same slug. Please change the slug!'))->warning();
            return back();
        }

        if($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0){
            $product->colors = json_encode($request->colors);
        }
        else {
            $colors = array();
            $product->colors = json_encode($colors);
        }

        if($request->has('sizes') && count($request->sizes) > 0){
            $product->sizes = json_encode($request->sizes);
        }
        else {
            $product->sizes = json_encode(array());
        }

        $product->measurement_active = $request->has('measurement_active') ? 1 : 0;
        if ($request->filled('measurement_cropped_data')) {
            $cropData = $request->measurement_cropped_data;
            if (preg_match('/^data:image\/(\w+);base64,/', $cropData, $type)) {
                $cropData = substr($cropData, strpos($cropData, ',') + 1);
                $type = strtolower($type[1]);
                $cropData = base64_decode($cropData);
                if ($cropData !== false) {
                    $dir = public_path('uploads/products/measurements');
                    if (!file_exists($dir)) {
                        mkdir($dir, 0777, true);
                    }
                    $filename = 'measurement_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $type;
                    file_put_contents($dir . '/' . $filename, $cropData);
                    $product->measurement_img = 'uploads/products/measurements/' . $filename;
                }
            }
        } elseif ($request->filled('measurement_img')) {
            $product->measurement_img = $request->measurement_img;
        } elseif ($request->has('remove_measurement_img') && $request->remove_measurement_img == 1) {
            $product->measurement_img = null;
        }

        $choice_options = array();

        if($request->has('choice_no')){
            foreach ($request->choice_no as $key => $no) {
                $str = 'choice_options_'.$no;

                $item['attribute_id'] = $no;

                $data = array();
                // foreach (json_decode($request[$str][0]) as $key => $eachValue) {
                foreach ($request[$str] as $key => $eachValue) {
                    // array_push($data, $eachValue->value);
                    array_push($data, $eachValue);
                }

                $item['values'] = $data;
                array_push($choice_options, $item);
            }
        }

        if (!empty($request->choice_no)) {
            $product->attributes = json_encode($request->choice_no);
        }
        else {
            $product->attributes = json_encode(array());
        }

        $product->choice_options = json_encode($choice_options, JSON_UNESCAPED_UNICODE);

        $product->published = 1;
        if($request->button == 'unpublish' || $request->button == 'draft') {
            $product->published = 0;
        }

        if ($request->has('cash_on_delivery')) {
            $product->cash_on_delivery = 1;
        }
        Product::ensureNewArrivalColumn();
        if ($request->has('new_arrival')) {
            $product->new_arrival = 1;
        }
        if ($request->has('featured')) {
            $product->featured = 1;
        }
        if ($request->has('todays_deal')) {
            $product->todays_deal = 1;
        }
        $product->cash_on_delivery = 0;
        if ($request->cash_on_delivery) {
            $product->cash_on_delivery = 1;
        }
        //$variations = array();

        $product->save();

        //VAT & Tax
        if($request->tax_id) {
            foreach ($request->tax_id as $key => $val) {
                $product_tax = new ProductTax;
                $product_tax->tax_id = $val;
                $product_tax->product_id = $product->id;
                $product_tax->tax = $request->tax[$key];
                $product_tax->tax_type = $request->tax_type[$key];
                $product_tax->save();
            }
        }
        //Flash Deal
        if($request->flash_deal_id) {
            $flash_deal_product = new FlashDealProduct;
            $flash_deal_product->flash_deal_id = $request->flash_deal_id;
            $flash_deal_product->product_id = $product->id;
            $flash_deal_product->save();
        }

        //combinations start
        $options = array();
        $sizes_active = 0;
        if($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0) {
            $colors_active = 1;
            array_push($options, $request->colors);
        }

        if($request->has('sizes') && count($request->sizes) > 0) {
            $sizes_active = 1;
            array_push($options, $request->sizes);
        }

        if($request->has('choice_no')){
            foreach ($request->choice_no as $key => $no) {
                $name = 'choice_options_'.$no;
                $data = array();
                foreach ($request[$name] as $key => $eachValue) {
                    array_push($data, $eachValue);
                }
                array_push($options, $data);
            }
        }

        //Generates the combinations of customer choice options
        $combinations = Combinations::makeCombinations($options);
        SizeStock::where('product_id', $product->id)->delete();
        $attributeValues = array_values($choice_options);
        if(count($combinations) > 0 && count($combinations[0]) > 0){
            $product->variant_product = 1;
            foreach ($combinations as $combination){
                $color = '';
                $size = '';
                $attrParts = [];
                foreach ($combination as $key => $item){
                    if (!empty($request->colors) && $key == 0) {
                        $color = \App\Models\Color::where('code', $item)->first()->name ?? $item;
                    } elseif (!empty($request->sizes) && $key == (empty($request->colors) ? 0 : 1)) {
                        $size = str_replace(' ', '', $item);
                    } else {
                        $attrParts[] = str_replace(' ', '', $item);
                    }
                }
                $parts = [];
                if (!empty($request->colors)) $parts[] = $color;
                if (!empty($request->sizes)) $parts[] = $size;
                $parts = array_merge($parts, $attrParts);
                $variantStr = implode('-', $parts);

                if ($variantStr == '') continue;

                $qty = (int)($request->input('qty_' . str_replace('.', '_', $variantStr)) ?? 0);
                if ($qty <= 0) continue;

                $sizeStock = new SizeStock;
                $sizeStock->product_id = $product->id;
                $sizeStock->color = $color;
                $sizeStock->size = $size;
                $sizeStock->variant = $variantStr;
                $sizeStock->qty = $qty;
                $sizeStock->sku = $request->input('sku_' . str_replace('.', '_', $variantStr));
                $sizeStock->price = $request->input('price_' . str_replace('.', '_', $variantStr)) ?? $request->unit_price;
                $sizeStock->save();

                $product_stock = ProductStock::where('product_id', $product->id)->where('variant', $variantStr)->first();
                if ($product_stock == null) {
                    $product_stock = new ProductStock;
                    $product_stock->product_id = $product->id;
                }
                $product_stock->variant = $variantStr;
                $product_stock->price = $sizeStock->price;
                $product_stock->sku = $sizeStock->sku;
                $product_stock->qty = $sizeStock->qty;
                $product_stock->save();
            }
        }
        else{
            $product->variant_product = 0;
            $totalQty = (int)($request->input('total_stock') ?? $request->current_stock ?? 0);
            $sizes = json_decode($product->sizes, true) ?? [];
            if (!empty($sizes)) {
                $perSize = $totalQty > 0 ? (int)($totalQty / count($sizes)) : 0;
                foreach ($sizes as $sizeName) {
                    $sizeStock = new SizeStock;
                    $sizeStock->product_id = $product->id;
                    $sizeStock->color = '';
                    $sizeStock->size = $sizeName;
                    $sizeStock->variant = $sizeName;
                    $sizeStock->qty = $perSize;
                    $sizeStock->sku = $request->input('sku') ?? '';
                    $sizeStock->price = $request->unit_price;
                    $sizeStock->save();

                    $variantStr = $sizeName;
                    $product_stock = ProductStock::where('product_id', $product->id)->where('variant', $variantStr)->first();
                    if ($product_stock == null) {
                        $product_stock = new ProductStock;
                        $product_stock->product_id = $product->id;
                    }
                    $product_stock->variant = $variantStr;
                    $product_stock->price = $sizeStock->price;
                    $product_stock->sku = $sizeStock->sku;
                    $product_stock->qty = $sizeStock->qty;
                    $product_stock->save();
                }
            } else {
                $sizeStock = new SizeStock;
                $sizeStock->product_id = $product->id;
                $sizeStock->color = '';
                $sizeStock->size = '';
                $sizeStock->variant = '';
                $sizeStock->qty = $totalQty;
                $sizeStock->sku = $request->input('sku') ?? '';
                $sizeStock->price = $request->unit_price;
                $sizeStock->save();

                $product_stock = new ProductStock;
                $product_stock->product_id = $product->id;
                $product_stock->variant = '';
                $product_stock->price = $sizeStock->price;
                $product_stock->sku = $sizeStock->sku;
                $product_stock->qty = $sizeStock->qty;
                $product_stock->save();
            }
        }
        //combinations end

	    $product->save();

        // Product Translations
        $product_translation = ProductTranslation::firstOrNew(['lang' => env('DEFAULT_LANGUAGE'), 'product_id' => $product->id]);
        $product_translation->name = $request->name;
        $product_translation->unit = $request->unit;
        $product_translation->description = $request->description;
        $product_translation->save();

        flash(translate('Product has been inserted successfully'))->success();

        Artisan::call('view:clear');
        Artisan::call('cache:clear');

        if(Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'staff'){
            return redirect()->route('products.admin');
        }
        else{
            if(addon_is_activated('seller_subscription')){
                $seller = Auth::user()->seller;
                $seller->remaining_uploads -= 1;
                $seller->save();
            }
            return redirect()->route('seller.products');
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
     public function admin_product_edit(Request $request, $id)
     {
        Product::ensureNewArrivalColumn();
        CoreComponentRepository::initializeCache();

        $product = Product::findOrFail($id);
        if($product->digital == 1) {
            return redirect('digitalproducts/' . $id . '/edit');
        }

        $lang = $request->lang;
        $tags = json_decode($product->tags);
        $categories = Category::where('parent_id', 0)
            ->where('digital', 0)
            ->with('childrenCategories')
            ->get();
        return view('backend.product.products.edit', compact('product', 'categories', 'tags','lang'));
     }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function seller_product_edit(Request $request, $id)
    {
        Product::ensureNewArrivalColumn();
        $product = Product::findOrFail($id);
        if($product->digital == 1) {
            return redirect('digitalproducts/' . $id . '/edit');
        }
        $lang = $request->lang;
        $tags = json_decode($product->tags);
        $categories = Category::all();
        return view('backend.product.products.edit', compact('product', 'categories', 'tags','lang'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        Product::ensureNewArrivalColumn();
        $product                    = Product::findOrFail($id);
        $product->category_id       = $request->category_id;
        $product->brand_id          = $request->brand_id;
        $product->barcode           = $request->barcode;
        $product->cash_on_delivery = 0;
        $product->new_arrival = 0;
        $product->featured = 0;
        $product->todays_deal = 0;
        $product->is_quantity_multiplied = 0;

        if (addon_is_activated('refund_request')) {
            if ($request->refundable != null) {
                $product->refundable = 1;
            }
            else {
                $product->refundable = 0;
            }
        }

        if($request->lang == env("DEFAULT_LANGUAGE")){
            $product->name          = $request->name;
            $product->unit          = $request->unit;
            $product->description   = $request->description;
            $product->shortdescription = $request->shortdescription;
            $product->slug          = preg_replace('/[^A-Za-z0-9\-]/', '', str_replace(' ', '-', strtolower($request->slug)));
        }

        if($request->slug == null){
            $product->slug = preg_replace('/[^A-Za-z0-9\-]/', '', str_replace(' ', '-', strtolower($request->name)));
        }

        if(Product::where('id', '!=', $product->id)->where('slug', $product->slug)->count() > 0){
            flash(translate('Another product exists with same slug. Please change the slug!'))->warning();
            return back();
        }

        $product->photos                 = $request->photos;
        $product->thumbnail_img          = $request->thumbnail_img;
        $product->min_qty                = $request->min_qty;
        $product->low_stock_quantity     = $request->low_stock_quantity;
        $product->stock_visibility_state = $request->stock_visibility_state;
        $product->external_link = $request->external_link;
        $product->external_link_btn = $request->external_link_btn;

        $tags = array();
        if($request->tags[0] != null){
            foreach (json_decode($request->tags[0]) as $key => $tag) {
                array_push($tags, $tag->value);
            }
        }
        $product->tags           = implode(',', $tags);

        $product->video_provider = $request->video_provider;
        $product->video_link     = $request->video_link;
        $product->unit_price     = $request->unit_price;
        $product->discount       = $request->discount;
        $product->discount_type     = $request->discount_type;

        if ($request->date_range != null) {
            $date_var               = explode(" to ", $request->date_range);
            $product->discount_start_date = strtotime($date_var[0]);
            $product->discount_end_date   = strtotime( $date_var[1]);
        }

        $product->shipping_type  = $request->shipping_type;
        $product->est_shipping_days  = $request->est_shipping_days;

        if (addon_is_activated('club_point')) {
            if($request->earn_point) {
                $product->earn_point = $request->earn_point;
            }
        }

        if ($request->has('shipping_type')) {
            if($request->shipping_type == 'free'){
                $product->shipping_cost = 0;
            }
            elseif ($request->shipping_type == 'flat_rate') {
                $product->shipping_cost = $request->flat_shipping_cost;
            }
            elseif ($request->shipping_type == 'product_wise') {
                $product->shipping_cost = json_encode($request->shipping_cost);
            }
        }

        if ($request->has('is_quantity_multiplied')) {
            $product->is_quantity_multiplied = 1;
        }
        if ($request->has('cash_on_delivery')) {
            $product->cash_on_delivery = 1;
        }

        if ($request->has('new_arrival')) {
            $product->new_arrival = 1;
        }

        if ($request->has('featured')) {
            $product->featured = 1;
        }

        if ($request->has('todays_deal')) {
            $product->todays_deal = 1;
        }

        $product->meta_title        = $request->meta_title;
        $product->meta_description  = $request->meta_description;
        $product->meta_img          = $request->meta_img;

        if($product->meta_title == null) {
            $product->meta_title = $product->name;
        }

        if($product->meta_description == null) {
            $product->meta_description = strip_tags($product->description);
        }

        if($product->meta_img == null) {
            $product->meta_img = $product->thumbnail_img;
        }

        $product->pdf = $request->pdf;

        if($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0){
            $product->colors = json_encode($request->colors);
        }
        else {
            $colors = array();
            $product->colors = json_encode($colors);
        }

        if($request->has('sizes') && count($request->sizes) > 0){
            $product->sizes = json_encode($request->sizes);
        }
        else {
            $product->sizes = json_encode(array());
        }

        $product->measurement_active = $request->has('measurement_active') ? 1 : 0;
        if ($request->filled('measurement_cropped_data')) {
            $cropData = $request->measurement_cropped_data;
            if (preg_match('/^data:image\/(\w+);base64,/', $cropData, $type)) {
                $cropData = substr($cropData, strpos($cropData, ',') + 1);
                $type = strtolower($type[1]);
                $cropData = base64_decode($cropData);
                if ($cropData !== false) {
                    $dir = public_path('uploads/products/measurements');
                    if (!file_exists($dir)) {
                        mkdir($dir, 0777, true);
                    }
                    $filename = 'measurement_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $type;
                    file_put_contents($dir . '/' . $filename, $cropData);
                    $product->measurement_img = 'uploads/products/measurements/' . $filename;
                }
            }
        } elseif ($request->filled('measurement_img')) {
            $product->measurement_img = $request->measurement_img;
        } elseif ($request->has('remove_measurement_img') && $request->remove_measurement_img == 1) {
            $product->measurement_img = null;
        }

        $choice_options = array();

        if($request->has('choice_no')){
            foreach ($request->choice_no as $key => $no) {
                $str = 'choice_options_'.$no;

                $item['attribute_id'] = $no;

                $data = array();
                foreach ($request[$str] as $key => $eachValue) {
                    array_push($data, $eachValue);
                }

                $item['values'] = $data;
                array_push($choice_options, $item);
            }
        }

        foreach ($product->stocks as $key => $stock) {
            $stock->delete();
        }

        SizeStock::where('product_id', $product->id)->delete();

        if (!empty($request->choice_no)) {
            $product->attributes = json_encode($request->choice_no);
        }
        else {
            $product->attributes = json_encode(array());
        }

        $product->choice_options = json_encode($choice_options, JSON_UNESCAPED_UNICODE);

        $colors = ($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0)
            ? $request->colors : [];

        $attributeValues = [];
        if($request->has('choice_no')){
            foreach ($request->choice_no as $no) {
                $name = 'choice_options_'.$no;
                $data = [];
                foreach ($request[$name] as $item) {
                    $data[] = $item;
                }
                if (!empty($data)) {
                    $attributeValues[] = $data;
                }
            }
        }

        $sizes = ($request->has('sizes') && count($request->sizes) > 0) ? $request->sizes : [];

        $options = [];
        if (!empty($colors)) $options[] = $colors;
        if (!empty($sizes)) $options[] = $sizes;
        foreach ($attributeValues as $attributeValue) $options[] = $attributeValue;
        $combinations = Combinations::makeCombinations($options);
        if (count($combinations) > 0 && count($combinations[0]) > 0) {
            $product->variant_product = 1;
            foreach ($combinations as $combination) {
                $color = '';
                $size = '';
                $attrParts = [];
                foreach ($combination as $key => $item) {
                    if (!empty($colors) && $key == 0) {
                        $color = \App\Models\Color::where('code', $item)->first()->name ?? $item;
                    } elseif (!empty($sizes) && $key == (empty($colors) ? 0 : 1)) {
                        $size = str_replace(' ', '', $item);
                    } else {
                        $attrParts[] = str_replace(' ', '', $item);
                    }
                }
                $parts = [];
                if (!empty($colors)) $parts[] = $color;
                if (!empty($sizes)) $parts[] = $size;
                $parts = array_merge($parts, $attrParts);
                $variantStr = implode('-', $parts);

                if ($variantStr == '') continue;

                $qty = (int)($request->input('qty_' . str_replace('.', '_', $variantStr)) ?? 0);
                if ($qty <= 0) continue;

                $sizeStock = new SizeStock;
                $sizeStock->product_id = $product->id;
                $sizeStock->color = $color;
                $sizeStock->size = $size;
                $sizeStock->variant = $variantStr;
                $sizeStock->qty = $qty;
                $sizeStock->sku = $request->input('sku_' . str_replace('.', '_', $variantStr));
                $sizeStock->price = $request->input('price_' . str_replace('.', '_', $variantStr)) ?? $request->unit_price;
                $sizeStock->save();

                $product_stock = ProductStock::where('product_id', $product->id)->where('variant', $variantStr)->first();
                if ($product_stock == null) {
                    $product_stock = new ProductStock;
                    $product_stock->product_id = $product->id;
                }
                $product_stock->variant = $variantStr;
                $product_stock->price = $sizeStock->price;
                $product_stock->sku = $sizeStock->sku;
                $product_stock->qty = $sizeStock->qty;
                $product_stock->save();
            }
        } else {
            $product->variant_product = 0;
            $totalQty = (int)($request->input('total_stock') ?? 0);
            $sizes = json_decode($product->sizes, true) ?? [];
            if (!empty($sizes)) {
                $perSize = $totalQty > 0 ? (int)($totalQty / count($sizes)) : 0;
                foreach ($sizes as $sizeName) {
                    $sizeStock = new SizeStock;
                    $sizeStock->product_id = $product->id;
                    $sizeStock->color = '';
                    $sizeStock->size = $sizeName;
                    $sizeStock->variant = $sizeName;
                    $sizeStock->qty = $perSize;
                    $sizeStock->sku = $request->input('sku') ?? '';
                    $sizeStock->price = $request->unit_price;
                    $sizeStock->save();

                    $variantStr = $sizeName;
                    $product_stock = ProductStock::where('product_id', $product->id)->where('variant', $variantStr)->first();
                    if ($product_stock == null) {
                        $product_stock = new ProductStock;
                        $product_stock->product_id = $product->id;
                    }
                    $product_stock->variant = $variantStr;
                    $product_stock->price = $sizeStock->price;
                    $product_stock->sku = $sizeStock->sku;
                    $product_stock->qty = $sizeStock->qty;
                    $product_stock->save();
                }
            } else {
                $sizeStock = new SizeStock;
                $sizeStock->product_id = $product->id;
                $sizeStock->color = '';
                $sizeStock->size = '';
                $sizeStock->variant = '';
                $sizeStock->qty = $totalQty;
                $sizeStock->sku = $request->input('sku') ?? '';
                $sizeStock->price = $request->unit_price;
                $sizeStock->save();

                $product_stock = new ProductStock;
                $product_stock->product_id = $product->id;
                $product_stock->variant = '';
                $product_stock->price = $sizeStock->price;
                $product_stock->sku = $sizeStock->sku;
                $product_stock->qty = $sizeStock->qty;
                $product_stock->save();
            }
        }

        $product->save();

        //Flash Deal
        if($request->flash_deal_id) {
            if($product->flash_deal_product){
                $flash_deal_product = FlashDealProduct::findOrFail($product->flash_deal_product->id);
                if(!$flash_deal_product) {
                    $flash_deal_product = new FlashDealProduct;
                }
            } else {
                $flash_deal_product = new FlashDealProduct;
            }

            $flash_deal_product->flash_deal_id = $request->flash_deal_id;
            $flash_deal_product->product_id = $product->id;
            $flash_deal_product->discount = $request->flash_discount;
            $flash_deal_product->discount_type = $request->flash_discount_type;
            $flash_deal_product->save();
        }

        //VAT & Tax
        if($request->tax_id) {
            ProductTax::where('product_id', $product->id)->delete();
            foreach ($request->tax_id as $key => $val) {
                $product_tax = new ProductTax;
                $product_tax->tax_id = $val;
                $product_tax->product_id = $product->id;
                $product_tax->tax = $request->tax[$key];
                $product_tax->tax_type = $request->tax_type[$key];
                $product_tax->save();
            }
        }

        // Product Translations
        $product_translation                = ProductTranslation::firstOrNew(['lang' => $request->lang, 'product_id' => $product->id]);
        $product_translation->name          = $request->name;
        $product_translation->unit          = $request->unit;
        $product_translation->description   = $request->description;
        $product_translation->save();

        flash(translate('Product has been updated successfully'))->success();

        Artisan::call('view:clear');
        Artisan::call('cache:clear');

        return back();
    }

    /**
     * Delete a single product and its dependent records inside a transaction.
     */
    private function deleteProductRecord(Product $product): bool
    {
        return (bool) DB::transaction(function () use ($product) {
            $id = $product->id;

            ProductTranslation::where('product_id', $id)->delete();
            foreach ($product->stocks as $stock) {
                $stock->delete();
            }
            SizeStock::where('product_id', $id)->delete();
            ProductTax::where('product_id', $id)->delete();
            FlashDealProduct::where('product_id', $id)->delete();
            Wishlist::where('product_id', $id)->delete();
            Review::where('product_id', $id)->delete();
            Cart::where('product_id', $id)->delete();

            return (bool) $product->delete();
        });
    }

    /**
     * Check whether the authenticated user is allowed to manage a product.
     */
    private function canManageProduct(Product $product): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        return in_array($user->user_type, ['admin', 'staff'], true) || (int) $product->user_id === (int) $user->id;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $product = Product::find($id);
        if (!$product) {
            flash(translate('Product not found or already deleted'))->warning();
            return back();
        }

        if (!$this->canManageProduct($product)) {
            flash(translate('You do not have permission to delete this product'))->error();
            return back();
        }

        if ($this->deleteProductRecord($product)) {
            flash(translate('Product has been deleted successfully'))->success();
            Artisan::call('cache:clear');
            return back();
        }

        flash(translate('Something went wrong'))->error();
        return back();
    }

    public function bulk_product_delete(Request $request)
    {
        if ($request->id) {
            $deleted = false;
            foreach ($request->id as $product_id) {
                $product = Product::find($product_id);
                if ($product && $this->canManageProduct($product) && $this->deleteProductRecord($product)) {
                    $deleted = true;
                }
            }
            if ($deleted) {
                Artisan::call('cache:clear');
            }
        }

        return 1;
    }

    /**
     * Duplicates the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function duplicate(Request $request, $id)
    {
        $product = Product::find($id);

        if ($product && $this->canManageProduct($product)) {
            $product_new = $product->replicate();
            $product_new->slug = $product_new->slug.'-'.Str::random(5);
            $product_new->save();

            foreach ($product->stocks as $key => $stock) {
                $product_stock              = new ProductStock;
                $product_stock->product_id  = $product_new->id;
                $product_stock->variant     = $stock->variant;
                $product_stock->price       = $stock->price;
                $product_stock->sku         = $stock->sku;
                $product_stock->qty         = $stock->qty;
                $product_stock->save();

            }

            flash(translate('Product has been duplicated successfully'))->success();
            if(Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'staff'){
              if($request->type == 'In House')
                return redirect()->route('products.admin');
              elseif($request->type == 'Seller')
                return redirect()->route('products.seller');
              elseif($request->type == 'All')
                return redirect()->route('products.all');
            }
            else{
                if (addon_is_activated('seller_subscription')) {
                    $seller = Auth::user()->seller;
                    $seller->remaining_uploads -= 1;
                    $seller->save();
                }
                return redirect()->route('seller.products');
            }
        }
        else{
            flash(translate('Something went wrong'))->error();
            return back();
        }
    }

    public function get_products_by_brand(Request $request)
    {
        $products = Product::where('brand_id', $request->brand_id)->get();
        return view('partials.product_select', compact('products'));
    }

    /**
     * Clear cached product feeds after a product status flag changes.
     */
    private function clearProductFlagCaches(): void
    {
        Cache::forget('todays_deal_products');
        Cache::forget('featured_products');
        Artisan::call('cache:clear');
    }

    public function updateTodaysDeal(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->todays_deal = (int) $request->status;
        if ($product->save()) {
            $this->clearProductFlagCaches();
            return 1;
        }
        return 0;
    }

    public function updatePublished(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->published = (int) $request->status;

        if($product->added_by == 'seller' && addon_is_activated('seller_subscription')){
            $seller = $product->user->seller;
            if($seller->invalid_at != null && $seller->invalid_at != '0000-00-00' && Carbon::now()->diffInDays(Carbon::parse($seller->invalid_at), false) <= 0){
                return 0;
            }
        }

        if ($product->save()) {
            $this->clearProductFlagCaches();
            return 1;
        }
        return 0;
    }

    public function updateProductApproval(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->approved = (int) $request->approved;

        if($product->added_by == 'seller' && addon_is_activated('seller_subscription')){
            $seller = $product->user->seller;
            if($seller->invalid_at != null && Carbon::now()->diffInDays(Carbon::parse($seller->invalid_at), false) <= 0){
                return 0;
            }
        }

        if ($product->save()) {
            $this->clearProductFlagCaches();
            return 1;
        }
        return 0;
    }

    public function updateNewArrival(Request $request)
    {
        Product::ensureNewArrivalColumn();
        $product = Product::findOrFail($request->id);
        $product->new_arrival = (int) $request->status;
        if ($product->save()) {
            $this->clearProductFlagCaches();
            return 1;
        }
        return 0;
    }

    public function updateFeatured(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->featured = (int) $request->status;
        if($product->save()){
            $this->clearProductFlagCaches();
            return 1;
        }
        return 0;
    }

    public function updateMegaDeal(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->mega_deal = (int) $request->status;
        if($product->save()){
            // Sync with active FlashDeal / Mega Sale if exists
            $flash_deal = \App\Models\FlashDeal::where('status', 1)->where('featured', 1)->first();
            if (!$flash_deal) {
                $flash_deal = \App\Models\FlashDeal::where('status', 1)->first();
            }
            if ($flash_deal) {
                if ((int) $request->status === 1) {
                    $fd_prod = \App\Models\FlashDealProduct::where('flash_deal_id', $flash_deal->id)
                        ->where('product_id', $product->id)
                        ->first();
                    if (!$fd_prod) {
                        $fd_prod = new \App\Models\FlashDealProduct;
                        $fd_prod->flash_deal_id = $flash_deal->id;
                        $fd_prod->product_id = $product->id;
                        $fd_prod->discount = $product->discount ?: 0;
                        $fd_prod->discount_type = $product->discount_type ?: 'percent';
                        $fd_prod->save();
                    }
                } else {
                    \App\Models\FlashDealProduct::where('flash_deal_id', $flash_deal->id)
                        ->where('product_id', $product->id)
                        ->delete();
                }
            }

            $this->clearProductFlagCaches();
            return 1;
        }
        return 0;
    }

    public function updateSellerFeatured(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $product->seller_featured = $request->status;
        if($product->save()){
            return 1;
        }
        return 0;
    }

    public function sku_combination(Request $request)
    {
        $options = array();
        if($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0){
            $colors_active = 1;
            array_push($options, $request->colors);
        }
        else {
            $colors_active = 0;
        }

        $unit_price = $request->unit_price;
        $product_name = $request->name;

        $sizes_active = 0;
        if($request->has('sizes') && count($request->sizes) > 0){
            $sizes_active = 1;
            array_push($options, $request->sizes);
        }

        if($request->has('choice_no')){
            foreach ($request->choice_no as $key => $no) {
                $name = 'choice_options_'.$no;
                $data = array();
                // foreach (json_decode($request[$name][0]) as $key => $item) {
                foreach ($request[$name] as $key => $item) {
                    // array_push($data, $item->value);
                    array_push($data, $item);
                }
                array_push($options, $data);
            }
        }

        $combinations = Combinations::makeCombinations($options);
        return view('backend.product.products.sku_combinations', compact('combinations', 'unit_price', 'colors_active', 'product_name', 'sizes_active'));
    }

    public function sku_combination_edit(Request $request)
    {
        $product = Product::findOrFail($request->id);

        $options = array();
        if($request->has('colors_active') && $request->has('colors') && count($request->colors) > 0){
            $colors_active = 1;
            array_push($options, $request->colors);
        }
        else {
            $colors_active = 0;
        }

        $product_name = $request->name;
        $unit_price = $request->unit_price;

        $sizes_active = 0;
        if($request->has('sizes') && count($request->sizes) > 0){
            $sizes_active = 1;
            array_push($options, $request->sizes);
        }

        if($request->has('choice_no')){
            foreach ($request->choice_no as $key => $no) {
                $name = 'choice_options_'.$no;
                $data = array();
                // foreach (json_decode($request[$name][0]) as $key => $item) {
                foreach ($request[$name] as $key => $item) {
                    // array_push($data, $item->value);
                    array_push($data, $item);
                }
                array_push($options, $data);
            }
        }

        $combinations = Combinations::makeCombinations($options);
        return view('backend.product.products.sku_combinations_edit', compact('combinations', 'unit_price', 'colors_active', 'product_name', 'product', 'sizes_active'));
    }

}
