<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportController extends Controller
{
    public function index(): View
    {
        $tickets = SupportTicket::with('user')->latest()->get();

        return view('merchant.support.index', compact('tickets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'min:4', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'priority' => ['required', 'in:normal,high'],
        ]);

        SupportTicket::create([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
            ...$validated,
            'status' => 'open',
        ]);

        return back()->with('success', 'Support request submitted. Our platform team will follow up.');
    }
}
