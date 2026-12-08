<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RestaurantSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Herb roasted chicken', 'Mains', 'Lemon, garden herbs, silky potato purée', 1850, 'https://images.unsplash.com/photo-1532550907401-a500c9a57435?w=900&q=80'],
            ['Wild mushroom risotto', 'Mains', 'Arborio rice, parmesan, fresh thyme', 1650, 'https://images.unsplash.com/photo-1476124369491-e7addf5db371?w=900&q=80'],
            ['Burrata & heirloom tomato', 'Starters', 'Basil, olive oil, toasted sourdough', 1250, 'https://images.unsplash.com/photo-1608897013039-887f21d8c804?w=900&q=80'],
            ['Crispy calamari', 'Starters', 'Lemon aioli, parsley, sea salt', 1350, 'https://images.unsplash.com/photo-1599487488170-d11ec9c172f0?w=900&q=80'],
            ['Dark chocolate torte', 'Desserts', 'Vanilla cream, seasonal berries', 950, 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?w=900&q=80'],
            ['Citrus cooler', 'Drinks', 'Fresh orange, lime, mint, sparkling water', 650, 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=900&q=80'],
        ];
        foreach ($items as [$name,$category,$description,$price,$photo]) {
            DB::table('menu_items')->insert(compact('name', 'category', 'description', 'price', 'photo'));
        }
    }
}
