<?php

namespace App\Http\Controllers;

use App\Models\Mother;
use App\Services\Api\MotherAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MotherAccountController extends Controller
{
    public function __construct(private MotherAccountService $accounts) {}

    public function store(Request $request, Mother $mother): RedirectResponse
    {
        $this->authorize('update', $mother);
        $data = $request->validate([
            'pin' => ['required', 'digits:6', 'confirmed'],
        ]);
        $this->accounts->setPin($mother, $data['pin'], $request->user());

        return back()->with('success', __('api.pin_saved'));
    }
}
