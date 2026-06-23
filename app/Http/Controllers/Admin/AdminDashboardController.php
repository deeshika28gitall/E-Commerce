<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ContactEnquiry;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'totalCategories' => Category::count(),
            'totalProducts' => Product::count(),
            'totalEnquiries' => ContactEnquiry::count(),
            'newEnquiries' => ContactEnquiry::where('status', ContactEnquiry::STATUS_NEW)->count(),
            'totalNewsletterSubscribers' => NewsletterSubscriber::where('status', NewsletterSubscriber::STATUS_ACTIVE)->count(),
            'recentUsers' => User::latest()->take(5)->get(),
            'recentProducts' => Product::with('category')->latest()->take(5)->get(),
        ]);
    }
}
