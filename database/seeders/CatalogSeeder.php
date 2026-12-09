<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Publisher;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $fiction = Genre::updateOrCreate(
            ['name' => 'الخيال العلمي'],
            ['description' => 'كتب الخيال والعلوم المستقبلية']
        );

        $business = Genre::updateOrCreate(
            ['name' => 'الأعمال'],
            ['description' => 'كتب الإدارة والتجارة وريادة الأعمال']
        );

        $authorOne = Author::updateOrCreate(
            ['name' => 'سارة محمود'],
            ['bio' => 'كاتبة تجريبية لاستخدام بيانات المشروع']
        );

        $authorTwo = Author::updateOrCreate(
            ['name' => 'عمر خالد'],
            ['bio' => 'كاتب تجريبي لاستخدام بيانات المشروع']
        );

        $publisher = Publisher::updateOrCreate(
            ['name' => 'دار الكتب التجريبية'],
            ['country' => 'الأردن']
        );

        $bookOne = Book::updateOrCreate(
            ['isbn' => '9780000000001'],
            [
                'title' => 'رحلة إلى المريخ',
                'language' => 'ar',
                'genre_id' => $fiction->id,
                'publisher_id' => $publisher->id,
                'cost_price_fils' => 4000,
                'selling_price_fils' => 6000,
                'is_active' => true,
            ]
        );

        $bookTwo = Book::updateOrCreate(
            ['isbn' => '9780000000002'],
            [
                'title' => 'أساسيات إدارة المشاريع',
                'language' => 'ar',
                'genre_id' => $business->id,
                'publisher_id' => $publisher->id,
                'cost_price_fils' => 5500,
                'selling_price_fils' => 8000,
                'is_active' => true,
            ]
        );

        $bookOne->authors()->sync([$authorOne->id]);
        $bookTwo->authors()->sync([$authorTwo->id]);
    }
}