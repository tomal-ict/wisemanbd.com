<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandingPage extends Model
{
    protected $fillable = [
        'product_id',
        'template',
        'title',
        'discount',
        'start_date',
        'end_date',
        'header_text',
        'footer_text',
        'description',
        'template_data',
        'status',
    ];

    protected $casts = [
        'template_data' => 'array',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Default content structure for Design 2 (WISEMAN Editorial PDF template).
     *
     * @param  \App\Models\Product|null  $product
     * @return array
     */
    public static function defaultEditorialData(?Product $product = null): array
    {
        return [
            'subtitle' => 'নরম ফ্যাব্রিক, পারফেক্ট ফিট। অফিস, ঘুম বা জিম, সব সময় অস্বস্তিহীন থাকুন।',
            'unit_label' => 'বক্স',
            'free_delivery' => 1,
            'delivery_badge' => 'ডেলিভারি ফ্রি',
            'cta_text' => 'এখনই অর্ডার করুন',
            'cta_subtext' => 'সীমিত সময়ের জন্য ডেলিভারি ফ্রি  |  সারা বাংলাদেশে',
            'hero_images' => '',
            'custom_sizes' => 'S, M, L, XL, XXL',
            'trust_badges' => [
                'ক্যাশ অন ডেলিভারি',
                'সারা দেশে হোম ডেলিভারি',
                'সীমিত সময়ে ডেলিভারি ফ্রি',
                'শোরুম থেকেও কেনা যাবে',
            ],
            'features_heading' => 'কেন WISEMAN বক্সার?',
            'features' => [
                ['title' => 'নরম ও আরামদায়ক', 'subtitle' => 'সারাদিন পরলেও অস্বস্তি হয় না'],
                ['title' => 'ঘাম শোষণ', 'subtitle' => '৯৫% কটন, তাই গরমেও আরাম'],
                ['title' => 'পারফেক্ট ফিট', 'subtitle' => 'ঢিলেঢালাও না, বেশি টাইটও না'],
                ['title' => 'ইলাস্টিক ওয়েস্টব্যান্ড', 'subtitle' => 'কোমরে দাগ পড়ে না, নিচে নামে না'],
                ['title' => 'স্ট্রেচ ও ফিট', 'subtitle' => '৫% স্প্যান্ডেক্স, শরীরের সাথে স্ট্রেচ করে'],
                ['title' => 'সব কাজে ব্যবহার', 'subtitle' => 'বাসা, ঘুম, অফিস, জিম, ভ্রমণ'],
            ],
            'show_fabric' => 1,
            'fabric_heading' => 'ফ্যাব্রিক ও কোয়ালিটি',
            'fabric_image' => '',
            'fabric_specs' => [
                ['label' => 'ফ্যাব্রিক', 'value' => '৯৫% কটন, ৫% স্প্যান্ডেক্স'],
                ['label' => 'ওজন (GSM)', 'value' => '১৭০-১৮০'],
                ['label' => 'সাইজ', 'value' => 'S থেকে XXL'],
                ['label' => 'ধোয়ার নিয়ম', 'value' => 'ঠান্ডা পানিতে ধুয়ে নিন'],
            ],
            'show_media' => 1,
            'media_heading' => 'ছবি ও ভিডিও',
            'video_url' => '',
            'video_caption' => '১০-১৫ সেকেন্ডের ভিডিও: কাপড় টেনে স্ট্রেচ দেখানো',
            'gallery_images' => '',
            'gallery_labels' => 'সামনে, পেছনে, ওয়েস্টব্যান্ড, মডেল',
            'media_swipe_note' => 'সোয়াইপ করে আরও ছবি ও ভিডিও দেখুন',
            'show_comparison' => 1,
            'comparison_heading' => 'WISEMAN বনাম সাধারণ বক্সার',
            'comparison_col1' => 'WISEMAN',
            'comparison_col2' => 'সাধারণ বক্সার',
            'comparison_rows' => [
                ['feature' => 'ফ্যাব্রিক', 'wiseman' => '৯৫% কটন, ৫% স্প্যান্ডেক্স', 'other' => 'মান অনিশ্চিত'],
                ['feature' => 'স্ট্রেচ', 'wiseman' => 'আরামদায়ক স্ট্রেচ', 'other' => 'অনেক সময় স্ট্রেচ কম'],
                ['feature' => 'ওজন', 'wiseman' => '১৭০-১৮০ GSM', 'other' => 'অনেক সময় পাতলা'],
                ['feature' => 'ডেলিভারি', 'wiseman' => 'সীমিত সময়ে ফ্রি', 'other' => 'সাধারণত চার্জ লাগে'],
            ],
            'show_reviews' => 1,
            'reviews_heading' => 'আমাদের ক্রেতারা কী বলছেন',
            'review_images' => '',
            'review_items' => [
                ['name' => 'তানভীর আহমেদ', 'comment' => 'ফ্যাব্রিকটা সত্যিই অনেক নরম ও আরামদায়ক। সারাদিন পরে থেকেও কোনো অস্বস্তি লাগে না।'],
                ['name' => 'রাফি মাহমুদ', 'comment' => 'ওয়েস্টব্যান্ডের কোয়ালিটি দারুণ, কোমরে দাগ পড়ে না। আবার অর্ডার করবো ইনশাআল্লাহ।'],
                ['name' => 'সাকিব হাসান', 'comment' => 'একদম ছবির মতো প্রডাক্ট পেয়েছি। ডেলিভারিও খুব দ্রুত ছিল।'],
            ],
            'show_size_chart' => 1,
            'size_chart_heading' => 'সাইজ চার্ট',
            'size_col1_heading' => 'সাইজ',
            'size_col2_heading' => 'কোমর (ইঞ্চি)',
            'size_col3_heading' => 'লম্বা (ইঞ্চি)',
            'size_chart_rows' => [
                ['size' => 'S', 'col1' => '২৮-৩০', 'col2' => '১৪.৫'],
                ['size' => 'M', 'col1' => '৩০-৩২', 'col2' => '১৫'],
                ['size' => 'L', 'col1' => '৩২-৩৪', 'col2' => '১৬'],
                ['size' => 'XL', 'col1' => '৩৪-৩৬', 'col2' => '১৭'],
                ['size' => 'XXL', 'col1' => '৩৬-৪০', 'col2' => '১৭.৫'],
            ],
            'size_tip' => 'কোমরের সবচেয়ে সরু অংশে ফিতা পেঁচিয়ে মাপুন।',
            'size_note' => 'দুই সাইজের মাঝামাঝি হলে বড় সাইজটা নিন।',
            'order_heading' => 'অর্ডার করতে ফর্মটি পূরণ করুন',
            'order_shipping_note' => 'সীমিত সময়ের জন্য ডেলিভারি ফ্রি',
            'show_policy' => 1,
            'policy_heading' => 'ডেলিভারি ও এক্সচেঞ্জ',
            'policy_rows' => [
                ['label' => 'ডেলিভারি সময়', 'value' => 'ঢাকায় ১-২ কার্যদিবস, ঢাকার বাইরে ২-৪ কার্যদিবস'],
                ['label' => 'ডেলিভারি চার্জ', 'value' => 'সীমিত সময়ের জন্য সারা দেশে ডেলিভারি ফ্রি'],
                ['label' => 'পেমেন্ট', 'value' => 'ক্যাশ অন ডেলিভারি, পণ্য হাতে পেয়ে টাকা দিন'],
                ['label' => 'এক্সচেঞ্জ', 'value' => 'আমাদের ভুল হলে এক্সচেঞ্জ করে দেব। ৭ দিনের ভিতর জানাতে হবে, অব্যবহৃত ও ট্যাগ থাকতে হবে। ধোয়া যাবে না।'],
            ],
            'bottom_cta_heading' => 'আজই আরামটা বদলে ফেলুন',
            'bottom_cta_badge' => 'ডেলিভারি ফ্রি (সীমিত সময়)',
            'footer_company' => 'Innovations Ltd.',
            'footer_phone' => '01811762186',
            'footer_address' => '১৯২-১৯৩, ইষ্টার্ণ বনবীথি শপিং কমপ্লেক্স, সাউথ বনশ্রী, ঢাকা।',
            'footer_copyright' => '© ২০২৬ WISEMAN Innovations Ltd.',
        ];
    }
}
