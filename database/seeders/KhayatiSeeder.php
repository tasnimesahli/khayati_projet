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

/**
 * Initial Khayati content. Never run against production or migrated real data.
 * Each seeded account has its own local-only password (see START_HERE.md);
 * these passwords MUST be changed before any real deployment.
 */
class KhayatiSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('KhayatiSeeder skipped in production.');
            return;
        }

        $tailors = collect([
            ['name' => 'Salma Bennani', 'username' => 'salma-atelier', 'email' => 'salma@khayati.ma', 'avatar' => 33846702, 'password' => 'SalmaAtelier2027!', 'shop' => 'Atelier Salma', 'city' => 'Casablanca', 'quartier' => 'Quartier Maârif', 'specialty' => 'Caftan & Takchita', 'slug' => 'atelier-salma-casablanca'],
            ['name' => 'Youssef El Amrani', 'username' => 'youssef-tailor', 'email' => 'youssef@khayati.ma', 'avatar' => 34249126, 'password' => 'Youssef2027!', 'shop' => 'Maison El Amrani', 'city' => 'Rabat', 'quartier' => 'Quartier Agdal', 'specialty' => 'Djellaba & Costume', 'slug' => 'maison-el-amrani-rabat'],
            ['name' => 'Khadija Rami', 'username' => 'khadija-rami', 'email' => 'khadija@khayati.ma', 'avatar' => 24784123, 'password' => 'Khadija2027!', 'shop' => 'Atelier Rami', 'city' => 'Agadir', 'quartier' => 'Quartier Founty', 'specialty' => 'Robe & Caftan', 'slug' => 'atelier-rami-agadir'],
            ['name' => 'Mehdi Alaoui', 'username' => 'mehdi-alaoui', 'email' => 'mehdi@khayati.ma', 'avatar' => 34249122, 'password' => 'MehdiAtelier2027!', 'shop' => 'Atelier Alaoui', 'city' => 'Marrakech', 'quartier' => 'Quartier Guéliz', 'specialty' => 'Djellaba', 'slug' => 'atelier-alaoui-marrakech'],
            ['name' => 'Sara Idrissi', 'username' => 'sara-idrissi', 'email' => 'sara@khayati.ma', 'avatar' => 14342083, 'password' => 'Sara2027!', 'shop' => 'Maison Idrissi', 'city' => 'Tanger', 'quartier' => 'Quartier Iberia', 'specialty' => 'Takchita', 'slug' => 'maison-idrissi-tanger'],
            ['name' => 'Omar Benali', 'username' => 'omar-benali', 'email' => 'omar-tailor@khayati.ma', 'avatar' => 15654407, 'password' => 'OmarTailor2027!', 'shop' => 'Atelier Benali', 'city' => 'Fes', 'quartier' => 'Quartier Atlas', 'specialty' => 'Costume', 'slug' => 'atelier-benali-fes'],
            ['name' => 'Fatima Zahra Berrada', 'username' => 'fatima-berrada', 'email' => 'fatima@khayati.ma', 'avatar' => 29037675, 'password' => 'Fatima2027!', 'shop' => 'Maison Berrada', 'city' => 'Meknes', 'quartier' => 'Quartier Hamria', 'specialty' => 'Caftan & Robe', 'slug' => 'maison-berrada-meknes'],
            ['name' => 'Hicham El Fassi', 'username' => 'hicham-elfassi', 'email' => 'hicham@khayati.ma', 'avatar' => 38002042, 'password' => 'Hicham2027!', 'shop' => 'Atelier El Fassi', 'city' => 'Oujda', 'quartier' => 'Quartier Al Qods', 'specialty' => 'Djellaba & Retouches', 'slug' => 'atelier-el-fassi-oujda'],
            ['name' => 'Meryem Chraibi', 'username' => 'meryem-chraibi', 'email' => 'meryem@khayati.ma', 'avatar' => 33469585, 'password' => 'Meryem2027!', 'shop' => 'Atelier Chraibi', 'city' => 'Kenitra', 'quartier' => 'Quartier Maamora', 'specialty' => 'Takchita & Caftan', 'slug' => 'atelier-chraibi-kenitra'],
            ['name' => 'Soukaina Alaoui', 'username' => 'soukaina-alaoui', 'email' => 'soukaina@khayati.ma', 'avatar' => 33393805, 'password' => 'Soukaina2027!', 'shop' => 'Maison Alaoui', 'city' => 'Mohammedia', 'quartier' => 'Quartier Alia', 'specialty' => 'Robe & Retouches', 'slug' => 'maison-alaoui-mohammedia'],
        ])->values()->map(function (array $data, int $index) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'username' => $data['username'], 'password' => Hash::make($data['password']),
                 'phone' => '+2126000000'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT), 'role' => User::ROLE_TAILOR, 'locale' => 'fr',
                 'avatar_path' => self::photoUrl($data['avatar'], 400, 400, 'top')]
            );
            $user->tailorProfile()->updateOrCreate([], [
                'slug' => $data['slug'], 'shop_name' => $data['shop'], 'city' => $data['city'],
                'specialty' => $data['specialty'],
                'bio' => $data['shop'].' à '.$data['city'].' — '.(8 + $index * 2).' ans d’expérience en '.$data['specialty'].' sur mesure. Style '.($index % 2 ? 'moderne aux finitions épurées' : 'traditionnel, broderie main et sfifa').', essayages et rendez-vous de mesures à l’atelier.',
                'address' => $data['quartier'].', '.$data['city'],
                'highlights' => collect(explode('&', $data['specialty']))->map(fn ($h) => trim($h))->all(),
            ]);

            return $user;
        });

        $clients = collect([
            ['name' => 'Nadia El Fassi', 'first' => 'Nadia', 'last' => 'El Fassi', 'email' => 'nadia@khayati.ma', 'password' => 'Nadia2027!', 'city' => 'Casablanca', 'address' => 'Quartier Maârif, Casablanca'],
            ['name' => 'Omar Benjelloun', 'first' => 'Omar', 'last' => 'Benjelloun', 'email' => 'omar@khayati.ma', 'password' => 'OmarClient2027!', 'city' => 'Rabat', 'address' => 'Quartier Agdal, Rabat'],
            ['name' => 'Lina Amrani', 'first' => 'Lina', 'last' => 'Amrani', 'email' => 'lina@khayati.ma', 'password' => 'Lina2027!', 'city' => 'Marrakech', 'address' => 'Quartier Guéliz, Marrakech'],
            ['name' => 'Karim Tazi', 'first' => 'Karim', 'last' => 'Tazi', 'email' => 'karim@khayati.ma', 'password' => 'Karim2027!', 'city' => 'Fes', 'address' => 'Quartier Atlas, Fes'],
            ['name' => 'Yasmine El Amrani', 'first' => 'Yasmine', 'last' => 'El Amrani', 'email' => 'yasmine@khayati.ma', 'password' => 'Yasmine2027!', 'city' => 'Casablanca', 'address' => 'Quartier Gauthier, Casablanca'],
            ['name' => 'Hamza Bennis', 'first' => 'Hamza', 'last' => 'Bennis', 'email' => 'hamza@khayati.ma', 'password' => 'Hamza2027!', 'city' => 'Rabat', 'address' => 'Quartier Souissi, Rabat'],
            ['name' => 'Salma Rami', 'first' => 'Salma', 'last' => 'Rami', 'email' => 'salma.rami@khayati.ma', 'password' => 'SalmaRami2027!', 'city' => 'Agadir', 'address' => 'Quartier Talborjt, Agadir'],
            ['name' => 'Anas El Idrissi', 'first' => 'Anas', 'last' => 'El Idrissi', 'email' => 'anas@khayati.ma', 'password' => 'Anas2027!', 'city' => 'Tanger', 'address' => 'Quartier Marshan, Tanger'],
            ['name' => 'Imane Benali', 'first' => 'Imane', 'last' => 'Benali', 'email' => 'imane@khayati.ma', 'password' => 'Imane2027!', 'city' => 'Marrakech', 'address' => 'Quartier Hivernage, Marrakech'],
            ['name' => 'Reda Alaoui', 'first' => 'Reda', 'last' => 'Alaoui', 'email' => 'reda@khayati.ma', 'password' => 'Reda2027!', 'city' => 'Meknes', 'address' => 'Quartier Hamria, Meknes'],
            ['name' => 'Hajar Berrada', 'first' => 'Hajar', 'last' => 'Berrada', 'email' => 'hajar@khayati.ma', 'password' => 'Hajar2027!', 'city' => 'Oujda', 'address' => 'Quartier Lazaret, Oujda'],
            ['name' => 'Sofia Chraibi', 'first' => 'Sofia', 'last' => 'Chraibi', 'email' => 'sofia@khayati.ma', 'password' => 'Sofia2027!', 'city' => 'Kenitra', 'address' => 'Quartier Bir Rami, Kenitra'],
            ['name' => 'Mehdi Tazi', 'first' => 'Mehdi', 'last' => 'Tazi', 'email' => 'mehdi.tazi@khayati.ma', 'password' => 'MehdiTazi2027!', 'city' => 'Mohammedia', 'address' => 'Quartier Alia, Mohammedia'],
            ['name' => 'Nour El Houda', 'first' => 'Nour', 'last' => 'El Houda', 'email' => 'nour@khayati.ma', 'password' => 'Nour2027!', 'city' => 'Casablanca', 'address' => 'Quartier Bourgogne, Casablanca'],
            ['name' => 'Bilal Mansouri', 'first' => 'Bilal', 'last' => 'Mansouri', 'email' => 'bilal@khayati.ma', 'password' => 'Bilal2027!', 'city' => 'Rabat', 'address' => 'Quartier Hassan, Rabat'],
        ])->values()->map(function (array $data, int $index) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'first_name' => $data['first'], 'last_name' => $data['last'], 'city' => $data['city'], 'password' => Hash::make($data['password']), 'phone' => '+2126111111'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                 'role' => User::ROLE_CLIENT, 'locale' => 'fr']
            );
            $user->clientProfile()->updateOrCreate([], ['address' => $data['address'], 'gender' => 'prefer_not_say']);
            if ($index < 12) {
                Measurement::updateOrCreate(['client_id' => $user->id], [
                    'chest' => 88 + $index * 2, 'waist' => 72 + $index, 'hips' => 94 + $index,
                    'shoulders' => 40 + ($index % 6), 'sleeve' => 58 + ($index % 7),
                    'neck' => 34 + ($index % 5), 'length' => 132 + $index,
                ]);
            }

            return $user;
        });


        // Outfit-focused Moroccan photos (Pexels free license, no
        // celebrities, no Pinterest copies — see docs/PHOTO_SOURCES.md):
        // full-length caftan/takchita/djellaba garments dominate the frame,
        // faces small/turned, embroidery/mdamma/sfifa visible. Post photos
        // are entropy-cropped at 3:4 so the whole outfit shows in portrait
        // cards/tiles without cutting heads or hems.
        // Covers are always garments; 'detail' is only the last carousel photo.
        $photoPools = [
            'caftan' => [33408992, 33393744, 33469585, 33846701, 33408993, 33393801, 33408990, 33393804, 33495910, 33846712, 33393750, 33393755],
            'takchita' => [24784124, 24784125, 24784122, 24784123, 33495909, 33846711, 33408991, 29037675, 33846710, 33393748],
            'robe' => [33393802, 33846706, 33393805, 33393806, 33393807, 33846700],
            'djellaba' => [38002053, 38002055, 37945325, 34249123, 38002042, 38002058, 34033763],
            'costume' => [15654407, 4963419, 33393810],
            'detail' => [20453561],
        ];
        $poolFor = function (string $title, string $specialty) use ($photoPools): array {
            $text = mb_strtolower($title.' '.$specialty);
            foreach (['takchita', 'caftan', 'djellaba', 'costume', 'robe'] as $key) {
                if (str_contains($text, $key)) {
                    return $photoPools[$key];
                }
            }
            return $photoPools['caftan'];
        };

        $pieces = [
            [['Caftan brodé doré', 'Caftan en velours brodé main, sfifa et aakad assortis.'], ['Takchita de cérémonie', 'Takchita deux pièces, ceinture mdamma et finitions perlées.']],
            [['Djellaba en laine fine', 'Djellaba traditionnelle, capuche travaillée et coutures main.'], ['Costume sur mesure', 'Costume trois pièces, coupe moderne et doublure satin.']],
            [['Robe de soirée', 'Robe fluide à broderie légère, taille marquée.'], ['Caftan en soie', 'Caftan en soie, motifs brodés et manches évasées.']],
            [['Djellaba de printemps', 'Djellaba légère en coton mélangé, finitions sfifa.'], ['Djellaba traditionnelle', 'Djellaba en mlifa, broderie main sur le plastron.']],
            [['Takchita royale', 'Takchita brodée, ceinture travaillée et traîne légère.'], ['Takchita en brocart', 'Takchita en brocart, aakad main et doublure soie.']],
            [['Costume de cérémonie', 'Costume deux pièces, revers satin et coupe ajustée.'], ['Costume en lin', 'Costume en lin respirant, finitions main.']],
            [['Caftan en crêpe', 'Caftan en crêpe de soie, broderie fine et ceinture assortie.'], ['Robe caftan', 'Robe caftan moderne, manches travaillées main.']],
            [['Djellaba en mlifa', 'Djellaba en mlifa, plastron brodé et capuche doublée.'], ['Retouches soignées', 'Ourlets, reprises et ajustements de coupe en atelier.']],
            [['Takchita en velours', 'Takchita en velours, mdamma brodée et aakad dorés.'], ['Caftan de fête', 'Caftan de fête, sfifa main et doublure satin.']],
            [['Robe de cérémonie', 'Robe de cérémonie, taille marquée et traîne légère.'], ['Robe retouchée', 'Robe ajustée sur mesure après essayage à l’atelier.']],
        ];
        $extraPieces = [
            ['Pièce signature', 'Création signature de l’atelier, finitions main et tissu noble.'],
            ['Tenue de cérémonie', 'Tenue de cérémonie sur mesure, essayage inclus.'],
            ['Coupe sur mesure', 'Coupe réalisée aux mesures, broderie traditionnelle.'],
            ['Collection atelier', 'Pièce de la collection de l’atelier, détails cousus main.'],
        ];
        foreach ($tailors as $i => $tailor) {
            foreach (range(1, 3 + ($i % 4)) as $piece) {
                [$title, $description] = $piece <= 2 ? $pieces[$i][$piece - 1] : $extraPieces[$piece - 3];
                $pool = $poolFor($title, $tailor->tailorProfile->specialty);
                $item = PortfolioItem::updateOrCreate(
                    ['tailor_id' => $tailor->id, 'title' => $title],
                    ['image_path' => self::photoUrl($pool[($i + $piece - 1) % count($pool)]),
                     'caption' => $tailor->tailorProfile->shop_name.' — '.$tailor->tailorProfile->specialty,
                     'description' => $description,
                     'sort_order' => $piece]
                );
                // Several posts carry 3-5 photos so the carousel shows at once:
                // garment photos throughout, with at most one Moroccan atelier
                // detail shot as the final carousel photo.
                $photoCount = [4, 3, 5, 2, 3, 1][($i + $piece) % 6];
                for ($photo = 0; $photo < $photoCount; $photo++) {
                    $photoId = ($photo === $photoCount - 1 && $photoCount >= 4)
                        ? $photoPools['detail'][($i + $piece) % count($photoPools['detail'])]
                        : $pool[($i + $piece - 1 + $photo) % count($pool)];
                    $item->images()->updateOrCreate(
                        ['sort_order' => $photo],
                        ['image_path' => self::photoUrl($photoId)]
                    );
                }
                $item->images()->where('sort_order', '>=', $photoCount)->delete();
                $item->update(['image_path' => $item->images()->first()->image_path]);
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

        // More CRM cards (linked + manual) and orders across every status.
        $extraCards = [];
        foreach ([[1, 1], [4, 2], [6, 3], [8, 6]] as [$ci, $ti]) {
            $extraCards[] = TailorClient::updateOrCreate(
                ['tailor_id' => $tailors[$ti]->id, 'email' => $clients[$ci]->email],
                ['name' => $clients[$ci]->name, 'phone' => $clients[$ci]->phone, 'city' => $clients[$ci]->city,
                 'gender' => 'prefer_not_say', 'shoulders' => '43', 'chest' => '94', 'waist' => '76',
                 'hips' => '99', 'sleeves' => '61', 'neck' => '37', 'total_length' => '142',
                 'linked_user_id' => $clients[$ci]->id]
            );
        }
        foreach ([[7, 'Khadija El Amrani', 'khadija.elamrani@khayati.ma', 'Agadir'], [9, 'Sami Berrada', 'sami.berrada@khayati.ma', 'Tanger']] as [$ti, $name, $email, $city]) {
            TailorClient::updateOrCreate(
                ['tailor_id' => $tailors[$ti]->id, 'email' => $email],
                ['name' => $name, 'phone' => '+2126333333'.str_pad((string) $ti, 2, '0', STR_PAD_LEFT), 'city' => $city,
                 'gender' => 'prefer_not_say', 'shoulders' => '44', 'chest' => '96', 'waist' => '80',
                 'linked_user_id' => null]
            );
        }
        $extraOrders = [
            ['KHY-1003', 'TRK-1003-KHAY03', 1, 0, 'Djellaba', 'pending', 900, 300, 14, 'Djellaba en laine fine, capuche et sfifa assorties.'],
            ['KHY-1004', 'TRK-1004-KHAY04', 2, 1, 'Robe', 'in_progress', 1600, 800, 7, 'Robe de soirée fluide, broderie légère sur le corsage.'],
            ['KHY-1005', 'TRK-1005-KHAY05', 6, 2, 'Caftan', 'completed', 2100, 1500, 2, 'Caftan en crêpe de soie, prêt pour essayage final.'],
            ['KHY-1006', 'TRK-1006-KHAY06', 8, 3, 'Takchita', 'delivered', 2600, 2600, -5, 'Takchita en velours livrée, mdamma brodée main.'],
            ['KHY-1007', 'TRK-1007-KHAY07', 3, 0, 'Djellaba', 'in_progress', 750, 250, 9, 'Djellaba légère de printemps, finitions sfifa.'],
        ];
        foreach ($extraOrders as [$code, $tracking, $ti, $cardIndex, $type, $status, $price, $advance, $days, $description]) {
            $extraOrder = Order::updateOrCreate(
                ['order_code' => $code],
                ['tailor_id' => $tailors[$ti]->id, 'tailor_client_id' => $extraCards[$cardIndex]->id,
                 'tracking_code' => $tracking, 'clothing_type' => $type, 'description' => $description,
                 'measurements_snapshot' => $extraCards[$cardIndex]->measurementsSnapshot(),
                 'status' => $status, 'price' => $price, 'advance_payment' => $advance, 'currency' => 'MAD',
                 'delivery_date' => now()->addDays($days)->toDateString(),
                 'delivered_at' => $status === 'delivered' ? now()->addDays($days) : null]
            );
            OrderStatusHistory::firstOrCreate(
                ['order_id' => $extraOrder->id, 'to_status' => $status],
                ['from_status' => 'pending', 'changed_by_user_id' => $tailors[$ti]->id, 'created_at' => now()->subDay()]
            );
        }
        CodeSequence::updateOrCreate(['sequence_key' => 'order_code'], ['next_value' => 1008]);

        $request = TailoringRequest::firstOrCreate(
            ['client_id' => $clients[0]->id, 'tailor_id' => $tailors[0]->id, 'status' => 'pending'],
            ['first_name' => 'Nadia', 'last_name' => 'El Fassi', 'city' => 'Casablanca',
             'phone' => '+212611111101', 'desired_date' => now()->addDays(30)->toDateString(),
             'garment_type' => 'Caftan',
             'description' => 'Je souhaite un caftan brodé pour une cérémonie, avec essayage à l’atelier.',
             'measurements' => ['shoulders' => 44, 'chest' => 96, 'waist' => 80, 'hips' => 100,
                 'sleeve' => 62, 'neck' => 38, 'length' => 140, 'notes' => null]]
        );

        foreach ([[4, 4, 'pending', 'Takchita'], [5, 6, 'pending', 'Caftan'], [7, 1, 'accepted', 'Costume'], [9, 9, 'declined', 'Robe']] as [$ci, $ti, $status, $garment]) {
            TailoringRequest::firstOrCreate(
                ['client_id' => $clients[$ci]->id, 'tailor_id' => $tailors[$ti]->id, 'status' => $status],
                ['first_name' => $clients[$ci]->first_name, 'last_name' => $clients[$ci]->last_name,
                 'city' => $clients[$ci]->city, 'phone' => $clients[$ci]->phone,
                 'desired_date' => now()->addDays(21)->toDateString(), 'garment_type' => $garment,
                 'description' => $garment.' sur mesure pour une cérémonie familiale, essayage à l’atelier.',
                 'measurements' => ['shoulders' => 43, 'chest' => 94, 'waist' => 76, 'hips' => 99,
                     'sleeve' => 61, 'neck' => 37, 'length' => 142, 'notes' => null]]
            );
        }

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
            [4, 0, 5, 'Broderie magnifique, on sent le travail main.'],
            [6, 0, 4, 'Essayage agréable et conseils de tissu précieux.'],
            [5, 1, 5, 'Costume impeccable, tombé parfait.'],
            [8, 2, 5, 'Robe livrée avant la date prévue.'],
            [10, 3, 4, 'Djellaba confortable, finitions propres.'],
            [12, 4, 5, 'Takchita splendide pour mon mariage.'],
            [13, 5, 4, 'Bonne coupe, atelier accueillant.'],
            [14, 6, 5, 'Caftan en crêpe superbe, je recommande vivement.'],
            [7, 7, 4, 'Retouches rapides et soignées.'],
            [9, 8, 5, 'Mdamma brodée magnifique, travail sérieux.'],
            [11, 9, 5, 'Robe ajustée parfaitement après essayage.'],
            [3, 6, 4, 'Accueil chaleureux, délais respectés.'],
            [6, 8, 5, 'Finitions haut de gamme, prix honnête.'],
            [10, 9, 4, 'Très satisfaite de ma robe de cérémonie.'],
            [14, 2, 5, 'Caftan en soie magnifique, merci pour les conseils.'],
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
    /**
     * Stable Pexels CDN URL for a seeded photo (see docs/PHOTO_SOURCES.md).
     * Post photos default to a 3:4 entropy crop so the whole outfit
     * (head to hem) shows in portrait cards; avatars pass crop 'top'.
     */
    private static function photoUrl(int $pexelsId, int $width = 900, ?int $height = null, string $crop = 'entropy'): string
    {
        $height ??= (int) round($width * 4 / 3);
        return "https://images.pexels.com/photos/{$pexelsId}/pexels-photo-{$pexelsId}.jpeg?auto=compress&cs=tinysrgb&w={$width}&h={$height}&fit=crop&crop={$crop}";
    }
}
