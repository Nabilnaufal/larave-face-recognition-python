<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $verifiedAt = $request->session()->get('last_biometric_verification', Carbon::now()->toIso8601String());

        return view('dashboard', [
            'user' => $request->user(),
            'verifiedTime' => Carbon::parse($verifiedAt)->format('H:i:s \\W\\I\\B'),
        ]);
    }
}
