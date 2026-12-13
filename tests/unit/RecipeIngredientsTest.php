<?php

use App\Libraries\RecipeIngredients;
use PHPUnit\Framework\TestCase;

final class RecipeIngredientsTest extends TestCase
{
    public function testCatalogNamesBecomeUniqueBasketItems(): void
    {
        $items = RecipeIngredients::fromProducts([
            '  Garam   Dapur 250g ', '1 bungkus garam 250gr', 'Minyak Goreng 1L',
            'Minyak Goreng 2L', 'Udang Segar Sedang 1kg', 'Bawang Putih Segar 1kg',
            'Telur Ayam Kiloan 1kg', 'Kecap Manis 520ml', 'Cabai Keriting Merah 1kg',
        ]);

        self::assertSame(['garam', 'minyak goreng', 'udang', 'bawang putih', 'telur', 'kecap manis', 'cabai'], $items);
    }

    public function testNonFoodItemsAreExcludedWithoutDroppingSimilarFoodNames(): void
    {
        $items = RecipeIngredients::fromProducts([
            'Garam Industri Halus 500g', 'Sabun Cuci Piring Jeruk Nipis', 'Baterai AA (Pair)',
            'Deterjen Bubuk 800g', 'Pasta Gigi 125g', 'Spageti Pasta 500g',
            'Minyak Wijen Botol', 'Bawang Putih Bubuk 100g', 'Tepung Terigu 1kg',
            '', null, ['garam'],
        ]);

        self::assertSame(['spageti pasta', 'minyak wijen', 'bawang putih bubuk', 'tepung terigu'], $items);
    }
}
