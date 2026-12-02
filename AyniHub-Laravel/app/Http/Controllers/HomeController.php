<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;


class HomeController extends Controller
{
    
    public function index(): View
    {
        return view('home', ['products' => Product::select('id', 'user_id', 'category', 'name', 'producer_name', 'price', 'unit', 'location', 'image')->latest('id')->limit(100)->get()]);
    }
}
