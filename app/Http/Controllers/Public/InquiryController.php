<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreInquiryRequest;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;

class InquiryController extends Controller
{
    public function store(StoreInquiryRequest $request): RedirectResponse
    {
        Inquiry::query()->create($request->safe()->only(['name', 'contact', 'message']));

        return redirect()
            ->route('contact')
            ->with('status', 'Your message has been sent to the library.');
    }
}
