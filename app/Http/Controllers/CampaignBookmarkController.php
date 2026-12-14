<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CampaignBookmarkController extends Controller
{
    public function index(Request $request): View
    {
        $campaigns = $request->user()->savedCampaigns()->published()
            ->orderByPivot('created_at', 'desc')
            ->orderByDesc('campaigns.id')
            ->paginate(9);

        return view('user.saved-campaigns', compact('campaigns'));
    }

    public function store(Request $request, Campaign $campaign): RedirectResponse
    {
        abort_if($campaign->archived_at !== null, 404);

        $now = now();

        DB::table('campaign_user')->upsert([
            'user_id' => $request->user()->id,
            'campaign_id' => $campaign->id,
            'created_at' => $now,
            'updated_at' => $now,
        ], ['user_id', 'campaign_id'], ['updated_at']);

        return redirect()->route('campaigns.show', $campaign)->with('status', 'Campaign saved.');
    }

    public function destroy(Request $request, Campaign $campaign): RedirectResponse
    {
        $request->user()->savedCampaigns()->detach($campaign->id);

        return redirect()->route('saved-campaigns.index')->with('status', 'Campaign removed from your saved list.');
    }
}
