<?php
namespace Database\Seeders;

use App\Models\Measurement;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\TailorClient;
use App\Models\TailoringRequest;
use App\Models\User;
use App\Notifications\TailoringRequestReceived;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo data only. Never run against production or migrated real data.
 * Demo login password comes from the local DEMO_USER_PASSWORD env value;
 * when unset, accounts get a random unusable password.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('DemoSeeder skipped in production.');
            return;
        }

        $password = env('DEMO_USER_PASSWORD')
            ? Hash::make(env('DEMO_USER_PASSWORD'))
            : Hash::make(Str::random(40));

        $tailors = collect([
            ['name' => 'Salma Bennani', 'username' => 'salma-atelier', 'email' => 'salma@demo.khayati.test', 'shop' => 'Atelier Salma', 'city' => 'Casablanca', 'specialty' => 'Caftan & Takchita', 'slug' => 'atelier-salma-casablanca'],
            ['name' => 'Youssef El Amrani', 'username' => 'youssef-tailor', 'email' => 'youssef@demo.khayati.test', 'shop' => 'Maison El Amrani', 'city' => 'Rabat', 'specialty' => 'Djellaba & Costume', 'slug' => 'maison-el-amrani-rabat'],
            ['name' => 'Khadija Rami', 'username' => 'khadija-rami', 'email' => 'khadija@demo.khayati.test', 'shop' => 'Atelier Rami', 'city' => 'Agadir', 'specialty' => 'Robe & Caftan', 'slug' => 'atelier-rami-agadir'],
        ])->map(function (array $data) use ($password) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'username' => $data['username'], 'password' => $password,
                 'phone' => '+212600000000', 'role' => User::ROLE_TAILOR, 'locale' => 'fr']
            );
            $user->tailorProfile()->updateOrCreate([], [
                'slug' => $data['slug'], 'shop_name' => $data['shop'], 'city' => $data['city'],
                'specialty' => $data['specialty'], 'bio' => 'Atelier de démonstration Khayati.',
            ]);

            return $user;
        });

        $clients = collect([
            ['name' => 'Demo Client Nadia', 'email' => 'nadia@demo.khayati.test'],
            ['name' => 'Demo Client Omar', 'email' => 'omar@demo.khayati.test'],
        ])->map(function (array $data) use ($password) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => $password, 'phone' => '+212611111111',
                 'role' => User::ROLE_CLIENT, 'locale' => 'fr']
            );
            $user->clientProfile()->updateOrCreate([], ['address' => 'Adresse de démonstration', 'gender' => 'prefer_not_say']);
            Measurement::updateOrCreate(['client_id' => $user->id], [
                'chest' => 96, 'waist' => 80, 'hips' => 100, 'shoulders' => 44,
                'sleeve' => 62, 'neck' => 38, 'length' => 140,
            ]);

            return $user;
        });

        foreach ($tailors as $i => $tailor) {
            PortfolioItem::updateOrCreate(
                ['tailor_id' => $tailor->id, 'title' => 'Pièce de démonstration '.($i + 1)],
                ['image_path' => 'https://placehold.co/800x1000/0F3D3E/FAF6EF?text=Khayati+Demo',
                 'caption' => 'Portfolio de démonstration', 'sort_order' => $i]
            );
        }

        $crmClient = TailorClient::updateOrCreate(
            ['tailor_id' => $tailors[0]->id, 'email' => 'crm-demo@demo.khayati.test'],
            ['name' => 'Cliente Atelier Démo', 'phone' => '+212622222222', 'gender' => 'female',
             'shoulders' => '42', 'chest' => '92cm', 'waist' => '74', 'hips' => '98',
             'sleeves' => '60', 'neck' => '36', 'total_length' => '145',
             'linked_user_id' => $clients[0]->id]
        );

        $order = Order::updateOrCreate(
            ['order_code' => 'KHY-1001'],
            ['tailor_id' => $tailors[0]->id, 'tailor_client_id' => $crmClient->id,
             'tracking_code' => 'TRK-1001-DEMO01', 'clothing_type' => 'Caftan',
             'description' => 'Commande de démonstration.',
             'measurements_snapshot' => $crmClient->measurementsSnapshot(),
             'status' => 'in_progress', 'client_comment' => 'La coupe est terminée.',
             'price' => 1800, 'advance_payment' => 600, 'currency' => 'MAD',
             'delivery_date' => now()->addDays(10)->toDateString()]
        );
        OrderStatusHistory::firstOrCreate(
            ['order_id' => $order->id, 'to_status' => 'pending'],
            ['from_status' => null, 'changed_by_user_id' => $tailors[0]->id, 'created_at' => now()->subDays(3)]
        );
        OrderStatusHistory::firstOrCreate(
            ['order_id' => $order->id, 'to_status' => 'in_progress'],
            ['from_status' => 'pending', 'changed_by_user_id' => $tailors[0]->id, 'created_at' => now()->subDay()]
        );

        $request = TailoringRequest::firstOrCreate(
            ['client_id' => $clients[0]->id, 'tailor_id' => $tailors[0]->id, 'status' => 'pending'],
            ['description' => 'Je souhaite un caftan pour une cérémonie (démo).']
        );

        Review::firstOrCreate(
            ['client_id' => $clients[1]->id, 'tailor_id' => $tailors[0]->id],
            ['stars' => 5, 'comment' => 'Travail soigné (avis de démonstration).']
        );
        $profile = $tailors[0]->tailorProfile;
        $profile->update([
            'average_rating' => $tailors[0]->receivedReviews()->avg('stars'),
            'reviews_count' => $tailors[0]->receivedReviews()->count(),
        ]);

        if (! $tailors[0]->notifications()->where('data->event', 'request.received')->exists()) {
            $tailors[0]->notify(new TailoringRequestReceived(
                params: ['client_name' => $clients[0]->name],
                related: ['type' => 'tailoring_request', 'id' => $request->id],
                actionRoute: 'requests.received',
                actorId: $clients[0]->id,
            ));
        }
    }
}
