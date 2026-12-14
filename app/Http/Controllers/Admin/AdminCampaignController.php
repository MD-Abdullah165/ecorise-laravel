<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCampaignRequest;
use App\Models\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AdminCampaignController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->limit(150, '')->toString());
        $archived = $request->boolean('archived');

        $campaigns = Campaign::query()
            ->when($archived, fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->published())
            ->search($search)
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.campaigns.index', compact('campaigns', 'search', 'archived'));
    }

    public function create(): View
    {
        return view('admin.campaigns.form', ['campaign' => new Campaign]);
    }

    public function edit(Campaign $campaign): View
    {
        return view('admin.campaigns.form', compact('campaign'));
    }

    public function store(SaveCampaignRequest $request): RedirectResponse
    {
        $this->saveCampaign($request, new Campaign);

        return redirect()->route('admin.campaigns.index')->with('status', 'Campaign published.');
    }

    public function update(SaveCampaignRequest $request, Campaign $campaign): RedirectResponse
    {
        $this->saveCampaign($request, $campaign);

        return redirect()->route('admin.campaigns.index', ['archived' => $campaign->archived_at ? 1 : null])
            ->with('status', 'Campaign updated.');
    }

    public function destroy(Campaign $campaign): RedirectResponse
    {
        Campaign::whereKey($campaign->id)->whereNull('archived_at')->update(['archived_at' => now()]);

        return redirect()->route('admin.campaigns.index')->with('status', 'Campaign archived. Its donation history is still available.');
    }

    public function restore(Campaign $campaign): RedirectResponse
    {
        $campaign->forceFill(['archived_at' => null])->save();

        return redirect()->route('admin.campaigns.index')->with('status', 'Campaign restored.');
    }

    private function saveCampaign(SaveCampaignRequest $request, Campaign $campaign): void
    {
        $data = $request->safe()->except('image');
        $previousImage = $campaign->image_url;
        $path = null;

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('campaigns', 'public');

            if ($path === false) {
                throw ValidationException::withMessages(['image' => 'The image could not be stored. Please try again.']);
            }

            $data['image_url'] = 'storage/'.$path;
        }

        try {
            $campaign->fill($data)->save();
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        if ($path !== null && str_starts_with((string) $previousImage, 'storage/campaigns/')) {
            Storage::disk('public')->delete(substr($previousImage, strlen('storage/')));
        }
    }
}
