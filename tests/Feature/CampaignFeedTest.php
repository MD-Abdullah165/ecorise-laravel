<?php

namespace Tests\Feature;

use App\Models\Campaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_loads(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_public_campaign_search_paginates_results_and_keeps_the_filter(): void
    {
        foreach (range(1, 10) as $index) {
            Campaign::create([
                'title' => 'River project '.$index,
                'location' => 'Dhaka',
                'goal' => 'A conservation project',
                'target_amount' => 1000,
            ]);
        }

        $this->get(route('campaigns.index', ['search' => 'River']))
            ->assertOk()->assertSee('Page 1 of 2')->assertSee('search=River');
        $this->get(route('campaigns.index', ['search' => 'River', 'page' => 2]))
            ->assertOk()->assertSee('Page 2 of 2');
        $this->get(route('campaigns.index', ['search' => 'No matching project']))
            ->assertOk()->assertSee('No campaigns match your search.');
    }

    public function test_campaign_json_feed_returns_campaigns(): void
    {
        Campaign::create([
            'title' => 'Test Campaign',
            'location' => 'Dhaka',
            'goal' => 'A test goal',
            'target_amount' => 1000,
            'raised_amount' => 250,
            'image_url' => 'assets/campaigns/test.png',
        ]);

        $this->getJson('/campaigns.json')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Test Campaign']);
    }
}
