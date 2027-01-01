<?php
namespace Database\Seeders;

use App\Models\CodeSequence;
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
            ['name' => 'Mehdi Alaoui', 'username' => 'mehdi-alaoui', 'email' => 'mehdi@demo.khayati.test', 'shop' => 'Atelier Alaoui', 'city' => 'Marrakech', 'specialty' => 'Djellaba', 'slug' => 'atelier-alaoui-marrakech'],
            ['name' => 'Sara Idrissi', 'username' => 'sara-idrissi', 'email' => 'sara@demo.khayati.test', 'shop' => 'Maison Idrissi', 'city' => 'Tanger', 'specialty' => 'Takchita', 'slug' => 'maison-idrissi-tanger'],
            ['name' => 'Omar Benali', 'username' => 'omar-benali', 'email' => 'omar-tailor@demo.khayati.test', 'shop' => 'Atelier Benali', 'city' => 'Fes', 'specialty' => 'Costume', 'slug' => 'atelier-benali-fes'],
        ])->values()->map(function (array $data, int $index) use ($password) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'username' => $data['username'], 'password' => $password,
                 'phone' => '+21260000000'.($index + 1), 'role' => User::ROLE_TAILOR, 'locale' => 'fr']
            );
            $user->tailorProfile()->updateOrCreate([], [
                'slug' => $data['slug'], 'shop_name' => $data['shop'], 'city' => $data['city'],
                'specialty' => $data['specialty'],
                'bio' => 'Atelier de démonstration Khayati à '.$data['city'].' — '.$data['specialty'].'. Pièces sur mesure, finitions soignées et rendez-vous de mesures.',
                'address' => 'Quartier de démonstration, '.$data['city'],
                'highlights' => collect(explode('&', $data['specialty']))->map(fn ($h) => trim($h))->all(),
            ]);

            return $user;
        });

        $clients = collect([
            ['name' => 'Demo Client Nadia', 'email' => 'nadia@demo.khayati.test'],
            ['name' => 'Demo Client Omar', 'email' => 'omar@demo.khayati.test'],
            ['name' => 'Demo Client Lina', 'email' => 'lina@demo.khayati.test'],
            ['name' => 'Demo Client Karim', 'email' => 'karim@demo.khayati.test'],
        ])->map(function (array $data) use ($password) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'first_name' => explode(' ', $data['name'])[2] ?? $data['name'], 'last_name' => 'Démo', 'city' => 'Casablanca', 'password' => $password, 'phone' => '+212611111111',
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
            foreach ([1, 2] as $piece) {
                PortfolioItem::updateOrCreate(
                    ['tailor_id' => $tailor->id, 'title' => 'Pièce de démonstration '.($i + 1).'.'.$piece],
                    ['image_path' => 'images/demo-portfolio-'.((($i + $piece - 1) % 3) + 1).'.svg',
                     'caption' => 'Portfolio de démonstration — '.$tailor->tailorProfile->specialty,
                     'description' => 'Image SVG de démonstration, aucune photo réelle.',
                     'sort_order' => $piece]
                );
            }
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

        // Delivered demo order so the demo client can leave a verified review.
        $delivered = Order::updateOrCreate(
            ['order_code' => 'KHY-1002'],
            ['tailor_id' => $tailors[0]->id, 'tailor_client_id' => $crmClient->id,
             'tracking_code' => 'TRK-1002-DEMO02', 'clothing_type' => 'Takchita',
             'description' => 'Commande livrée de démonstration.',
             'measurements_snapshot' => $crmClient->measurementsSnapshot(),
             'status' => 'delivered', 'price' => 2400, 'advance_payment' => 2400, 'currency' => 'MAD',
             'delivery_date' => now()->subDays(2)->toDateString(), 'delivered_at' => now()->subDays(2)]
        );
        OrderStatusHistory::firstOrCreate(
            ['order_id' => $delivered->id, 'to_status' => 'delivered'],
            ['from_status' => 'completed', 'changed_by_user_id' => $tailors[0]->id, 'created_at' => now()->subDays(2)]
        );
        // Manual CRM client (no linked account) for the badge.
        TailorClient::updateOrCreate(
            ['tailor_id' => $tailors[0]->id, 'email' => 'manuel-demo@demo.khayati.test'],
            ['name' => 'Client Manuel Démo', 'phone' => '+212633333333', 'city' => 'Rabat',
             'gender' => 'male', 'shoulders' => '46', 'chest' => '100', 'waist' => '86',
             'linked_user_id' => null]
        );
        CodeSequence::updateOrCreate(['sequence_key' => 'order_code'], ['next_value' => 1003]);

        $request = TailoringRequest::firstOrCreate(
            ['client_id' => $clients[0]->id, 'tailor_id' => $tailors[0]->id, 'status' => 'pending'],
            ['first_name' => 'Nadia', 'last_name' => 'Démo', 'city' => 'Casablanca',
             'phone' => '+212611111111', 'desired_date' => now()->addDays(30)->toDateString(),
             'garment_type' => 'Caftan',
             'description' => 'Je souhaite un caftan pour une cérémonie (démo).',
             'measurements' => ['shoulders' => 44, 'chest' => 96, 'waist' => 80, 'hips' => 100,
                 'sleeve' => 62, 'neck' => 38, 'length' => 140, 'notes' => null]]
        );

        $demoReviews = [
            [1, 0, 5, 'Travail soigné (avis de démonstration).'],
            [2, 0, 5, 'Coupe impeccable et délais respectés (démo).'],
            [3, 0, 4, 'Très bel atelier, je recommande (démo).'],
            [0, 1, 5, 'Djellaba parfaite (avis de démonstration).'],
            [2, 1, 4, 'Bon accueil et finitions propres (démo).'],
            [1, 2, 4, 'Robe élégante, essayage agréable (démo).'],
            [3, 3, 5, 'Mesures précises (avis de démonstration).'],
            [0, 4, 5, 'Takchita magnifique (avis de démonstration).'],
            [1, 5, 3, 'Correct, délais un peu longs (démo).'],
        ];
        foreach ($demoReviews as [$clientIndex, $tailorIndex, $stars, $comment]) {
            Review::updateOrCreate(
                ['client_id' => $clients[$clientIndex]->id, 'tailor_id' => $tailors[$tailorIndex]->id],
                ['stars' => $stars, 'comment' => $comment]
            );
        }
        foreach ($tailors as $tailor) {
            $tailor->tailorProfile->update([
                'average_rating' => $tailor->receivedReviews()->avg('stars'),
                'reviews_count' => $tailor->receivedReviews()->count(),
            ]);
        }

        if (! $tailors[0]->notifications()->where('data->event', 'request.received')->exists()) {
            $tailors[0]->notify(new TailoringRequestReceived(
                params: ['client_name' => $clients[0]->name],
                related: ['type' => 'tailoring_request', 'id' => $request->id],
                actionRoute: 'requests.index',
                actorId: $clients[0]->id,
            ));
        }
    }
}
