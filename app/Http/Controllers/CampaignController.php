<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->limit(150, '')->toString());
        $campaigns = Campaign::published()->search($search)->latest()->orderByDesc('id')
            ->paginate(9)->withQueryString();

        return view('user.campaigns', compact('campaigns', 'search'));
    }

    public function show(Request $request, Campaign $campaign): View
    {
        abort_if($campaign->archived_at !== null, 404);

        $saved = $request->user()?->savedCampaigns()->whereKey($campaign->id)->exists() ?? false;

        return view('user.campaign', compact('campaign', 'saved'));
    }

    public function json(): JsonResponse
    {
        $campaigns = Campaign::published()
            ->get(['id', 'title', 'goal', 'target_amount', 'raised_amount', 'image_url'])
            ->map(fn (Campaign $campaign) => [
                'id' => $campaign->id,
                'title' => $campaign->title,
                'goal' => $campaign->goal,
                'target_amount' => $campaign->target_amount,
                'raised_amount' => $campaign->raised_amount,
                'image_url' => $campaign->image_url ? asset($campaign->image_url) : null,
            ]);

        return response()->json($campaigns);
    }
}
