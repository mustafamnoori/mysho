<?php

namespace App\Http\Controllers;

use App\Models\SeoSetting;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    /**
     * مسارات خاصة لا يجب على محركات البحث فهرستها.
     *
     * @var array<int, string>
     */
    private const DISALLOWED_PATHS = [
        '/cart',
        '/checkout',
        '/wishlist',
        '/dashboard',
        '/profile',
        '/addresses',
        '/my-orders',
        '/my-points',
        '/my-referrals',
        '/my-gift-cards',
        '/orders',
        '/r/',
        '/admin',
        '/login',
        '/register',
        '/forgot-password',
        '/reset-password',
        '/verify-email',
        '/confirm-password',
        '/password',
    ];

    public function index(): Response
    {
        if (! SeoSetting::current()->allowIndexing()) {
            $content = "User-agent: *\nDisallow: /\n";
        } else {
            $lines = ['User-agent: *', 'Allow: /'];

            foreach (self::DISALLOWED_PATHS as $path) {
                $lines[] = 'Disallow: ' . $path;
            }

            $lines[] = '';
            $lines[] = 'Sitemap: ' . url('/sitemap.xml');

            $content = implode("\n", $lines) . "\n";
        }

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
