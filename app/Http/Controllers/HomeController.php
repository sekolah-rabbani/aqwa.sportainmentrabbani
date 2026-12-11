<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\FacilityTag;
use App\Models\Faq;
use App\Models\HeroSlide;
use App\Models\OperatingHour;
use App\Models\Plan;
use App\Models\Program;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.home', [
            'plans' => Plan::active()->get(),
            'heroSlides' => HeroSlide::active()->get(),
            'operatingHours' => OperatingHour::active()->get(),
            'facilities' => Facility::active()->get(),
            'facilityTags' => FacilityTag::active()->get(),
            'programs' => Program::active()->with('items')->get(),
            'faqs' => Faq::active()->get(),
        ]);
    }
}
