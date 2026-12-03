<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Models\Product;
use App\Models\User;
use App\Support\Products\ProductType;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductRecommendationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommendation_options_show_catalog_as_secondary_description(): void
    {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $home = Product::factory()->create(['name' => 'Refining Lotion', 'slug' => 'refining-lotion', 'type' => ProductType::Product]);
        $professional = Product::factory()->create(['name' => 'Refining Lotion', 'slug' => 'refining-lotion-professional', 'type' => ProductType::Treatment]);
        $unsafeName = Product::factory()->create(['name' => 'Unsafe <script>alert(1)</script>', 'slug' => 'unsafe-name']);
        $homePage = Product::factory()->create(['name' => 'Home page product', 'type' => ProductType::Product]);
        $professionalPage = Product::factory()->create(['name' => 'Professional page product', 'type' => ProductType::Treatment]);

        $undoRepeaterFake = Repeater::fake();

        try {
            foreach ([
                $homePage,
                $professionalPage,
            ] as $pageProduct) {
                Livewire::test(EditProduct::class, ['record' => $pageProduct->getRouteKey()])
                    ->set('data.productRecommendations', [['related_product_id' => null]])
                    ->assertSchemaComponentExists(
                        'productRecommendations.0.related_product_id',
                        'form',
                        function (Select $field) use ($home, $professional, $unsafeName): bool {
                            $options = $field->getOptions();
                            $searchResults = $field->getSearchResults('Refining');

                            $this->assertTrue($field->isHtmlAllowed());

                            foreach ([$options, $searchResults] as $labels) {
                                $this->assertSame('Refining Lotion - <small style="color: #9ca3af; font-size: 0.8em;">Products</small>', $labels[$home->getKey()]);
                                $this->assertSame('Refining Lotion - <small style="color: #9ca3af; font-size: 0.8em;">Treatments</small>', $labels[$professional->getKey()]);
                            }

                            $this->assertStringContainsString('Unsafe &lt;script&gt;alert(1)&lt;/script&gt; - <small', $options[$unsafeName->getKey()]);
                            $this->assertStringNotContainsString('<script>', $options[$unsafeName->getKey()]);

                            return true;
                        },
                    );
            }
        } finally {
            $undoRepeaterFake();
        }
    }
}
