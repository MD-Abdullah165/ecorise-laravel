<?php

namespace Database\Seeders;

use App\Models\Campaign;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'bkash-demo')) {
            throw new RuntimeException('Sample campaigns can only be seeded in a development environment.');
        }

        $campaigns = [
            [
                'title' => 'Restore a riverside habitat',
                'location' => 'Khulna, Bangladesh',
                'goal' => 'Help a volunteer group plant native shrubs along a riverbank and care for the new plants through their first dry season.',
                'target_amount' => '15000.00',
            ],
            [
                'title' => 'More shade for schoolyards',
                'location' => 'Dhaka, Bangladesh',
                'goal' => 'Fund young shade trees, protective guards, and watering supplies for a schoolyard planting day.',
                'target_amount' => '18000.00',
            ],
            [
                'title' => 'Community pond cleanup',
                'location' => 'Sylhet, Bangladesh',
                'goal' => 'Provide gloves, collection bags, and waste transport for a neighborhood pond cleanup.',
                'target_amount' => '12000.00',
            ],
        ];

        foreach ($campaigns as $campaign) {
            Campaign::firstOrCreate(['title' => $campaign['title']], $campaign);
        }
    }
}
