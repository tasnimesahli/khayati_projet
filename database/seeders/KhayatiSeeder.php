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
 * Initial Khayati content. Never run against production or migrated real data.
 * Login password comes from the local SEED_USER_PASSWORD env value
 * (the previous env name is still accepted); when unset, accounts get a
 * random unusable password.
 */
class KhayatiSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('KhayatiSeeder skipped in production.');
            return;
        }

        $seedPassword = env('SEED_USER_PASSWORD') ?: env('DEMO_USER_PASSWORD');
        $password = $seedPassword
            ? Hash::make($seedPassword)
            : Hash::make(Str::random(40));

        $tailors = collect([
            ['name' => 'Salma Bennani', 'username' => 'salma-atelier', 'email' => 'salma@khayati.ma', 'shop' => 'Atelier Salma', 'city' => 'Casablanca', 'quartier' => 'Quartier Maârif', 'specialty' => 'Caftan & Takchita', 'slug' => 'atelier-salma-casablanca'],
            ['name' => 'Youssef El Amrani', 'username' => 'youssef-tailor', 'email' => 'youssef@khayati.ma', 'shop' => 'Maison El Amrani', 'city' => 'Rabat', 'quartier' => 'Quartier Agdal', 'specialty' => 'Djellaba & Costume', 'slug' => 'maison-el-amrani-rabat'],
            ['name' => 'Khadija Rami', 'username' => 'khadija-rami', 'email' => 'khadija@khayati.ma', 'shop' => 'Atelier Rami', 'city' => 'Agadir', 'quartier' => 'Quartier Founty', 'specialty' => 'Robe & Caftan', 'slug' => 'atelier-rami-agadir'],
            ['name' => 'Mehdi Alaoui', 'username' => 'mehdi-alaoui', 'email' => 'mehdi@khayati.ma', 'shop' => 'Atelier Alaoui', 'city' => 'Marrakech', 'quartier' => 'Quartier Guéliz', 'specialty' => 'Djellaba', 'slug' => 'atelier-alaoui-marrakech'],
            ['name' => 'Sara Idrissi', 'username' => 'sara-idrissi', 'email' => 'sara@khayati.ma', 'shop' => 'Maison Idrissi', 'city' => 'Tanger', 'quartier' => 'Quartier Iberia', 'specialty' => 'Takchita', 'slug' => 'maison-idrissi-tanger'],
            ['name' => 'Omar Benali', 'username' => 'omar-benali', 'email' => 'omar-tailor@khayati.ma', 'shop' => 'Atelier Benali', 'city' => 'Fes', 'quartier' => 'Quartier Atlas', 'specialty' => 'Costume', 'slug' => 'atelier-benali-fes'],
        ])->values()->map(function (array $data, int $index) use ($password) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'username' => $data['username'], 'password' => $password,
                 'phone' => '+21260000000'.($index + 1), 'role' => User::ROLE_TAILOR, 'locale' => 'fr']
            );
            $user->tailorProfile()->updateOrCreate([], [
                'slug' => $data['slug'], 'shop_name' => $data['shop'], 'city' => $data['city'],
                'specialty' => $data['specialty'],
                'bio' => $data['shop'].' à '.$data['city'].' — '.$data['specialty'].' sur mesure. Finitions soignées, broderie traditionnelle et rendez-vous de mesures à l’atelier.',
                'address' => $data['quartier'].', '.$data['city'],
                'highlights' => collect(explode('&', $data['specialty']))->map(fn ($h) => trim($h))->all(),
            ]);

            return $user;
        });

        $clients = collect([
            ['name' => 'Nadia El Fassi', 'first' => 'Nadia', 'last' => 'El Fassi', 'email' => 'nadia@khayati.ma', 'city' => 'Casablanca', 'address' => 'Quartier Maârif, Casablanca'],
            ['name' => 'Omar Benjelloun', 'first' => 'Omar', 'last' => 'Benjelloun', 'email' => 'omar@khayati.ma', 'city' => 'Rabat', 'address' => 'Quartier Agdal, Rabat'],
            ['name' => 'Lina Amrani', 'first' => 'Lina', 'last' => 'Amrani', 'email' => 'lina@khayati.ma', 'city' => 'Marrakech', 'address' => 'Quartier Guéliz, Marrakech'],
            ['name' => 'Karim Tazi', 'first' => 'Karim', 'last' => 'Tazi', 'email' => 'karim@khayati.ma', 'city' => 'Fes', 'address' => 'Quartier Atlas, Fes'],
        ])->map(function (array $data) use ($password) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'first_name' => $data['first'], 'last_name' => $data['last'], 'city' => $data['city'], 'password' => $password, 'phone' => '+212611111111',
                 'role' => User::ROLE_CLIENT, 'locale' => 'fr']
            );
            $user->clientProfile()->updateOrCreate([], ['address' => $data['address'], 'gender' => 'prefer_not_say']);
            Measurement::updateOrCreate(['client_id' => $user->id], [
                'chest' => 96, 'waist' => 80, 'hips' => 100, 'shoulders' => 44,
                'sleeve' => 62, 'neck' => 38, 'length' => 140,
            ]);

            return $user;
        });

        $pieces = [
            [['Caftan brodé doré', 'Caftan en velours brodé main, sfifa et aakad assortis.'], ['Takchita de cérémonie', 'Takchita deux pièces, ceinture mdamma et finitions perlées.']],
            [['Djellaba en laine fine', 'Djellaba traditionnelle, capuche travaillée et coutures main.'], ['Costume sur mesure', 'Costume trois pièces, coupe moderne et doublure satin.']],
            [['Robe de soirée', 'Robe fluide à broderie légère, taille marquée.'], ['Caftan en soie', 'Caftan en soie, motifs brodés et manches évasées.']],
            [['Djellaba de printemps', 'Djellaba légère en coton mélangé, finitions sfifa.'], ['Djellaba traditionnelle', 'Djellaba en mlifa, broderie main sur le plastron.']],
            [['Takchita royale', 'Takchita brodée, ceinture travaillée et traîne légère.'], ['Takchita en brocart', 'Takchita en brocart, aakad main et doublure soie.']],
            [['Costume de cérémonie', 'Costume deux pièces, revers satin et coupe ajustée.'], ['Costume en lin', 'Costume en lin respirant, finitions main.']],
        ];
        foreach ($tailors as $i => $tailor) {
            foreach ([1, 2] as $piece) {
                [$title, $description] = $pieces[$i][$piece - 1];
                PortfolioItem::updateOrCreate(
                    ['tailor_id' => $tailor->id, 'title' => $title],
                    ['image_path' => 'images/portfolio-'.((($i + $piece - 1) % 3) + 1).'.svg',
                     'caption' => $tailor->tailorProfile->shop_name.' — '.$tailor->tailorProfile->specialty,
                     'description' => $description,
                     'sort_order' => $piece]
                );
            }
        }

        $crmClient = TailorClient::updateOrCreate(
            ['tailor_id' => $tailors[0]->id, 'email' => 'nadia.elfassi@khayati.ma'],
            ['name' => 'Nadia El Fassi', 'city' => 'Casablanca', 'phone' => '+212622222222', 'gender' => 'female',
             'shoulders' => '42', 'chest' => '92cm', 'waist' => '74', 'hips' => '98',
             'sleeves' => '60', 'neck' => '36', 'total_length' => '145',
             'linked_user_id' => $clients[0]->id]
        );

        $order = Order::updateOrCreate(
            ['order_code' => 'KHY-1001'],
            ['tailor_id' => $tailors[0]->id, 'tailor_client_id' => $crmClient->id,
             'tracking_code' => 'TRK-1001-KHAY01', 'clothing_type' => 'Caftan',
             'description' => 'Caftan brodé pour une cérémonie, essayage prévu à l’atelier.',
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

        // Delivered order so the client can leave a verified review.
        $delivered = Order::updateOrCreate(
            ['order_code' => 'KHY-1002'],
            ['tailor_id' => $tailors[0]->id, 'tailor_client_id' => $crmClient->id,
             'tracking_code' => 'TRK-1002-KHAY02', 'clothing_type' => 'Takchita',
             'description' => 'Takchita de cérémonie livrée après essayage final.',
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
            ['tailor_id' => $tailors[0]->id, 'email' => 'yassine.bennis@khayati.ma'],
            ['name' => 'Yassine Bennis', 'phone' => '+212633333333', 'city' => 'Rabat',
             'gender' => 'male', 'shoulders' => '46', 'chest' => '100', 'waist' => '86',
             'linked_user_id' => null]
        );
        CodeSequence::updateOrCreate(['sequence_key' => 'order_code'], ['next_value' => 1003]);

        $request = TailoringRequest::firstOrCreate(
            ['client_id' => $clients[0]->id, 'tailor_id' => $tailors[0]->id, 'status' => 'pending'],
            ['first_name' => 'Nadia', 'last_name' => 'El Fassi', 'city' => 'Casablanca',
             'phone' => '+212611111111', 'desired_date' => now()->addDays(30)->toDateString(),
             'garment_type' => 'Caftan',
             'description' => 'Je souhaite un caftan brodé pour une cérémonie, avec essayage à l’atelier.',
             'measurements' => ['shoulders' => 44, 'chest' => 96, 'waist' => 80, 'hips' => 100,
                 'sleeve' => 62, 'neck' => 38, 'length' => 140, 'notes' => null]]
        );

        $reviews = [
            [1, 0, 5, 'Travail soigné.'],
            [2, 0, 5, 'Coupe impeccable et délais respectés.'],
            [3, 0, 4, 'Très bel atelier, je recommande.'],
            [0, 1, 5, 'Djellaba parfaite.'],
            [2, 1, 4, 'Bon accueil et finitions propres.'],
            [1, 2, 4, 'Robe élégante, essayage agréable.'],
            [3, 3, 5, 'Mesures précises.'],
            [0, 4, 5, 'Takchita magnifique.'],
            [1, 5, 3, 'Correct, délais un peu longs.'],
        ];
        foreach ($reviews as [$clientIndex, $tailorIndex, $stars, $comment]) {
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
