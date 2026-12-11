<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class HomeReviewController extends Controller
{
    public static function defaultReviews(): array
    {
        return [
            [
                'name'     => 'Rafiq Ahmed',
                'subtitle' => 'Verified buyer · Dhaka',
                'rating'   => 5,
                'comment'  => 'The slim fit denim sits perfectly and the stretch is comfortable all day. Fabric quality feels much better than the price suggests.',
                'status'   => 1,
            ],
            [
                'name'     => 'Tanvir Hasan',
                'subtitle' => 'Verified buyer · Chattogram',
                'rating'   => 5,
                'comment'  => 'Ordered on Sunday and it arrived in two days. Paid cash on delivery and the packaging was neat.',
                'status'   => 1,
            ],
            [
                'name'     => 'Sadia Rahman',
                'subtitle' => 'Verified buyer · Sylhet',
                'rating'   => 5,
                'comment'  => 'Bought a few pieces for my son. The kids’ fabric is soft and the sizing was accurate. Will order again.',
                'status'   => 1,
            ],
            [
                'name'     => 'Imran Hossain',
                'subtitle' => 'Verified buyer · Khulna',
                'rating'   => 4,
                'comment'  => 'The belt and wallet combo looks premium and makes a great gift. Exchange was easy when I needed a different size.',
                'status'   => 1,
            ],
        ];
    }

    public static function getSavedReviews(): array
    {
        $raw = get_setting('home_reviews_items');
        if ($raw === null || trim((string) $raw) === '') {
            return self::defaultReviews();
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? array_values($decoded) : self::defaultReviews();
    }

    public function index()
    {
        $enabled  = get_setting('home_reviews_enabled', '1') == '1';
        $title    = get_setting('home_reviews_title', 'Reviews') ?: 'Reviews';
        $subtitle = get_setting('home_reviews_subtitle', 'What our customers say') ?: 'What our customers say';
        $reviews  = self::getSavedReviews();

        return view('backend.website_settings.home_reviews', compact('enabled', 'title', 'subtitle', 'reviews'));
    }

    public function update(Request $request)
    {
        $this->saveSetting('home_reviews_enabled', $request->has('home_reviews_enabled') ? '1' : '0');
        $this->saveSetting('home_reviews_title', trim((string) $request->input('home_reviews_title', 'Reviews')) ?: 'Reviews');
        $this->saveSetting('home_reviews_subtitle', trim((string) $request->input('home_reviews_subtitle', 'What our customers say')) ?: 'What our customers say');

        $items = [];
        $names     = $request->input('review_name', []);
        $subtitles = $request->input('review_subtitle', []);
        $ratings   = $request->input('review_rating', []);
        $comments  = $request->input('review_comment', []);
        $statuses  = $request->input('review_status', []);

        if (is_array($names)) {
            foreach ($names as $idx => $name) {
                $cleanName = trim((string) $name);
                $cleanComment = trim((string) ($comments[$idx] ?? ''));
                if ($cleanName === '' && $cleanComment === '') {
                    continue;
                }
                $items[] = [
                    'name'     => $cleanName ?: 'Customer',
                    'subtitle' => trim((string) ($subtitles[$idx] ?? 'Verified buyer')),
                    'rating'   => max(1, min(5, (int) ($ratings[$idx] ?? 5))),
                    'comment'  => $cleanComment,
                    'status'   => (isset($statuses[$idx]) && (string) $statuses[$idx] === '1') ? 1 : 0,
                ];
            }
        }

        $this->saveSetting('home_reviews_items', json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        Artisan::call('cache:clear');

        flash(translate('Homepage reviews updated successfully.'))->success();
        return back();
    }

    public function toggleStatus(Request $request)
    {
        $val = $request->boolean('status') ? '1' : '0';
        $this->saveSetting('home_reviews_enabled', $val);
        Artisan::call('cache:clear');
        return response()->json(['ok' => true, 'enabled' => $val === '1']);
    }

    private function saveSetting(string $type, $value): void
    {
        $row = BusinessSetting::where('type', $type)->first();
        if (!$row) {
            $row = new BusinessSetting();
            $row->type = $type;
        }
        $row->value = $value;
        $row->save();
    }
}
