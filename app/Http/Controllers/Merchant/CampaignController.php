<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\CampaignTemplate;
use App\Models\CustomerCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(): View
    {
        $segments = [
            'new' => CustomerCard::where('created_at', '>=', now()->subDays(14))->count(),
            'returning' => CustomerCard::where('lifetime_stamps', '>=', 2)->count(),
            'inactive' => CustomerCard::where(function ($q) {
                $q->whereNull('last_stamped_at')->orWhere('last_stamped_at', '<', now()->subDays(30));
            })->count(),
            'frequent' => CustomerCard::where('lifetime_stamps', '>=', 6)->count(),
            'close_to_reward' => CustomerCard::with('program')->get()->filter(fn ($c) => $c->stampsRemaining() > 0 && $c->stampsRemaining() <= 2)->count(),
            'unused_rewards' => CustomerCard::whereHas('availableVouchers')->count(),
            'opted_in' => CustomerCard::whereHas('customer', fn ($q) => $q->where('marketing_consent', true))->count(),
        ];

        $templates = CampaignTemplate::latest()->get();
        $whatsappConfigured = (bool) config('taploop.integrations.whatsapp.enabled');

        return view('merchant.campaigns.index', compact('segments', 'templates', 'whatsappConfigured'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:birthday,win_back,reward_reminder,welcome,seasonal'],
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'subject' => ['nullable', 'string', 'max:180'],
            'body_template' => ['required', 'string', 'min:10', 'max:1000'],
            'target_segment' => ['required', 'in:all,new,returning,inactive,frequent,close_to_reward,unused_rewards'],
        ]);

        CampaignTemplate::create([
            'tenant_id' => $request->user()->tenant_id,
            ...$validated,
            'is_active' => true,
        ]);

        return back()->with('success', 'Campaign template saved. Automated delivery stays paused until WhatsApp/SMS provider credentials are configured.');
    }

    public function toggle(Request $request, CampaignTemplate $template): RedirectResponse
    {
        abort_unless($template->tenant_id === $request->user()->tenant_id, 403);
        $template->update(['is_active' => ! $template->is_active]);

        return back()->with('success', 'Campaign template updated.');
    }
}
