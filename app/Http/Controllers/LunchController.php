<?php

namespace App\Http\Controllers;

use App\Actions\Lunch\BuildLunchWeek;
use App\Models\LunchCompany;
use App\Support\LunchCalendar;
use App\Support\Settings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LunchController extends Controller
{
    public function index(BuildLunchWeek $week): Response
    {
        return Inertia::render('catalog/lunch', [
            'establishment' => [
                'name' => Settings::get('general.name'),
                'phone' => Settings::get('general.phone'),
            ],
            'menu' => $week->menu(),
            'cutoff' => config('lunch.cutoff'),
        ]);
    }

    /**
     * Invitation page of a company. Signing in from here brings the employee
     * back to the same invitation.
     */
    public function join(Request $request, string $token): Response
    {
        $company = LunchCompany::query()->active()->where('invite_token', $token)->firstOrFail();

        if (! $request->user('customer')) {
            $request->session()->put('customer.intended', $company->inviteUrl());
        }

        return Inertia::render('catalog/lunch-join', [
            'company' => [
                'name' => $company->name,
                'address' => $company->address,
                'slot' => LunchCalendar::slotLabel($company->slot),
                'invite_token' => $company->invite_token,
            ],
            'cutoff' => config('lunch.cutoff'),
        ]);
    }
}
