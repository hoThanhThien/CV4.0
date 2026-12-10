<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Support\PortfolioCache;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function about()
    {
        $skills = PortfolioCache::rememberSkills()->groupBy('category');
        $skillCategories = PortfolioCache::rememberSkillCategories();
        $experiences = PortfolioCache::rememberExperiences();
        $certificates = PortfolioCache::rememberFeaturedCertificates();
        return view('pages.about', compact('skills', 'skillCategories', 'experiences', 'certificates'));
    }

    public function certificates(Request $request)
    {
        $query = Certificate::public();
        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }
        $certificates = $query->orderBy('order')->orderByDesc('created_at')->get();
        $categories = Certificate::public()->select('category')->distinct()->pluck('category');
        $categoryCounts = PortfolioCache::certificateCategoryCounts();
        return view('pages.certificates', compact('certificates', 'categories', 'categoryCounts'));
    }
}
