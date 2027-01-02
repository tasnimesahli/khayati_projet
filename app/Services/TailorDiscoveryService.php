<?php

namespace App\Services;

use App\Models\TailorProfile;
use App\Models\User;
use App\Support\Cities;
use App\Support\LikePattern;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class TailorDiscoveryService
{
    /** @return Collection<int, User> */
    public function featured(int $limit = 6): Collection
    {
        return $this->baseQuery()
            ->orderByRaw('tailor_profiles.average_rating IS NULL')
            ->orderByDesc('tailor_profiles.average_rating')
            ->orderByDesc('tailor_profiles.reviews_count')
            ->orderBy('users.name')
            ->limit($limit)
            ->get();
    }

    /** @param array<string, mixed> $filters */
    public function search(array $filters, int $perPage = 9): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        $term = trim((string) ($filters['q'] ?? ''));
        if ($term !== '') {
            $query->where(function (Builder $inner) use ($term) {
                LikePattern::whereContains($inner, 'users.name', $term);
                LikePattern::whereContains($inner, 'tailor_profiles.shop_name', $term, 'or');
                LikePattern::whereContains($inner, 'tailor_profiles.specialty', $term, 'or');
            });
        }

        $city = (string) ($filters['city'] ?? '');
        if (in_array($city, Cities::ALL, true)) {
            $query->where('tailor_profiles.city', $city);
        }

        $specialty = trim((string) ($filters['specialty'] ?? ''));
        if ($specialty !== '') {
            $query->where('tailor_profiles.specialty', $specialty);
        }

        if (isset($filters['min_rating']) && is_numeric($filters['min_rating'])) {
            $minRating = max(0, min(5, (float) $filters['min_rating']));
            if ($minRating > 0) {
                $query->where('tailor_profiles.average_rating', '>=', $minRating);
            }
        }

        match ($filters['sort'] ?? 'rating') {
            'name' => $query->orderBy('users.name'),
            'reviews' => $query->orderByDesc('tailor_profiles.reviews_count')
                ->orderByRaw('tailor_profiles.average_rating IS NULL')
                ->orderByDesc('tailor_profiles.average_rating')
                ->orderBy('users.name'),
            default => $query->orderByRaw('tailor_profiles.average_rating IS NULL')
                ->orderByDesc('tailor_profiles.average_rating')
                ->orderByDesc('tailor_profiles.reviews_count')
                ->orderBy('users.name'),
        };

        return $query->paginate($perPage)->withQueryString();
    }

    /** @return Collection<int, string> */
    public function specialties(): Collection
    {
        return TailorProfile::query()
            ->whereNotNull('specialty')
            ->where('specialty', '!=', '')
            ->distinct()
            ->orderBy('specialty')
            ->pluck('specialty');
    }

    public function findBySlug(string $slug): User
    {
        return $this->baseQuery()
            ->where('tailor_profiles.slug', $slug)
            ->firstOrFail();
    }

    private function baseQuery(): Builder
    {
        return User::query()
            ->tailors()
            ->join('tailor_profiles', 'tailor_profiles.user_id', '=', 'users.id')
            ->with(['tailorProfile', 'coverPortfolioItem'])
            ->select('users.*');
    }
}
