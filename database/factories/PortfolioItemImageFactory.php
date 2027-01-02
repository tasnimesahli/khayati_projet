<?php

namespace Database\Factories;

use App\Models\PortfolioItem;
use App\Models\PortfolioItemImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PortfolioItemImage> */
class PortfolioItemImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'portfolio_item_id' => PortfolioItem::factory(),
            'image_path' => 'images/portfolio-1.svg',
            'sort_order' => 0,
        ];
    }
}
