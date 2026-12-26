<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App;

class Product extends Model {

    protected $fillable = [
        'name', 'added_by', 'user_id', 'category_id', 'brand_id', 'video_provider', 'video_link', 'unit_price',
        'purchase_price', 'unit', 'slug', 'colors', 'choice_options', 'variations', 'thumbnail_img', 'meta_title', 'meta_description','shortdescription',
        'featured', 'new_arrival', 'todays_deal', 'mega_deal'
    ];

    protected $with = ['product_translations', 'taxes'];

    /**
     * Ensure the new_arrival column exists on products (safe fallback before migrations run).
     */
    public static function ensureNewArrivalColumn(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        try {
            if (Schema::hasTable('products') && !Schema::hasColumn('products', 'new_arrival')) {
                Schema::table('products', function (Blueprint $table) {
                    $table->boolean('new_arrival')->default(false)->after('featured');
                });
                DB::table('products')->where('featured', 1)->update([
                    'new_arrival' => 1,
                    'featured'    => 0,
                ]);
            }
        } catch (\Throwable $e) {
            // Safe no-op if schema cannot be altered dynamically
        }
    }

    public function getTranslation($field = '', $lang = false) {
        $lang = $lang == false ? App::getLocale() : $lang;
        $product_translations = $this->product_translations->where('lang', $lang)->first();
        return $product_translations != null ? $product_translations->$field : $this->$field;
    }

    public function product_translations() {
        return $this->hasMany(ProductTranslation::class);
    }

    public function category() {
        return $this->belongsTo(Category::class);
    }

    public function brand() {
        return $this->belongsTo(Brand::class);
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function orderDetails() {
        return $this->hasMany(OrderDetail::class);
    }

    public function reviews() {
        return $this->hasMany(Review::class)->where('status', 1);
    }

    public function wishlists() {
        return $this->hasMany(Wishlist::class);
    }

    public function stocks() {
        return $this->hasMany(ProductStock::class);
    }

    public function taxes() {
        return $this->hasMany(ProductTax::class);
    }

    public function flash_deal_product() {
        return $this->hasOne(FlashDealProduct::class);
    }

    public function bids() {
        return $this->hasMany(AuctionProductBid::class);
    }

    public function sizeStocks()
    {
        return $this->hasMany(SizeStock::class);
    }
}
