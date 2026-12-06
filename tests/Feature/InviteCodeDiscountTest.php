<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Discount;
use App\Models\InviteCode;
use App\Models\Order;
use App\Models\Product;
use App\Models\Sku;
use App\Models\User;
use App\Services\InviteCodeService;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

class InviteCodeDiscountTest extends TestCase
{
    use DatabaseTransactions;

    protected $inviteCodeService;
    protected $orderService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inviteCodeService = app(InviteCodeService::class);
        $this->orderService = app(OrderService::class);
    }

    private function createProductWithSku(int $regularPrice, ?int $discountPrice = null, ?Carbon $startAt = null, ?Carbon $endAt = null, int $minQty = 1): Sku
    {
        $product = Product::create([
            'name' => '測試商品-' . uniqid(),
            'type' => 'general',
            'visible' => 1,
        ]);

        $sku = Sku::create([
            'product_id' => $product->id,
            'number' => 'SKU-' . uniqid(),
            'regular_price' => $regularPrice,
            'inventory' => 100,
            'visible' => 1,
            'discount_start_at' => $startAt ? $startAt->toDateTimeString() : null,
            'discount_end_at' => $endAt ? $endAt->toDateTimeString() : null,
        ]);

        if ($discountPrice !== null) {
            Discount::create([
                'sku_id' => $sku->id,
                'min' => $minQty,
                'max' => null,
                'discount' => $discountPrice,
            ]);
        }

        return $sku->fresh();
    }

    public function test_percentage_and_fixed_discount_calculation_with_rounding()
    {
        $code60 = InviteCode::create([
            'holder_name' => '特約商店A',
            'code' => 'STORE60',
            'discount' => 0.6,
            'exclude_discounted_products' => false,
        ]);

        $code90 = InviteCode::create([
            'holder_name' => '特約商店B',
            'code' => 'STORE90',
            'discount' => 0.9,
            'exclude_discounted_products' => false,
        ]);

        $codeFixed = InviteCode::create([
            'holder_name' => '固定折抵',
            'code' => 'FIXED100',
            'discount' => 100,
            'exclude_discounted_products' => false,
        ]);

        // 0.6 折：1000 * (1 - 0.6) = 折抵 400
        $this->assertTrue($code60->isPercentageDiscount());
        $this->assertEquals(400, $this->inviteCodeService->calculateDiscountAmount($code60, 1000));

        // 四捨五入：1115 打 9 折（折抵 111.5 -> 四捨五入為 112）
        $this->assertTrue($code90->isPercentageDiscount());
        $this->assertEquals(112, $this->inviteCodeService->calculateDiscountAmount($code90, 1115));

        // 固定金額 >= 1：直接折抵 100
        $this->assertFalse($codeFixed->isPercentageDiscount());
        $this->assertEquals(100, $this->inviteCodeService->calculateDiscountAmount($codeFixed, 1000));
    }

    public function test_ajax_get_invite_code_discount_and_way_a_exclusion()
    {
        $regularSku = $this->createProductWithSku(1000);
        $discountedSku = $this->createProductWithSku(1000, 800);
        $expiredDiscountSku = $this->createProductWithSku(
            1000,
            800,
            Carbon::now()->subDays(10),
            Carbon::now()->subDay()
        );
        $tieredSku = $this->createProductWithSku(500, 450, null, null, 3);

        InviteCode::create([
            'holder_name' => '特約商店嚴格版',
            'code' => 'PARTNER90',
            'discount' => 0.9,
            'exclude_discounted_products' => true,
        ]);

        // 1. 查無邀請碼
        $resNotFound = $this->getJson('/ajax/getInviteCodeDiscount/INVALID');
        $resNotFound->assertStatus(200)->assertJson([
            'valid' => false,
            'reason' => 'not_found',
        ]);

        // 2. 只有原價商品 -> 可享 9 折（折 100）
        $resRegular = $this->getJson('/ajax/getInviteCodeDiscount/PARTNER90?' . http_build_query([
            'skuIds' => [$regularSku->id],
            'quantities' => [1],
        ]));
        $resRegular->assertStatus(200)->assertJson([
            'valid' => true,
            'type' => 'percentage',
            'rate' => 0.9,
            'discount_amount' => 100,
        ]);

        // 3. 方式 A：購物車含 1 件原價 + 1 件優惠商品 -> 整筆不可用
        $resMixed = $this->getJson('/ajax/getInviteCodeDiscount/PARTNER90?' . http_build_query([
            'skuIds' => [$regularSku->id, $discountedSku->id],
            'quantities' => [1, 1],
        ]));
        $resMixed->assertStatus(200)->assertJson([
            'valid' => false,
            'reason' => 'has_discounted_product',
        ]);

        // 4. 商品限時優惠已過期（恢復原價）-> 可正常使用
        $resExpiredPromo = $this->getJson('/ajax/getInviteCodeDiscount/PARTNER90?' . http_build_query([
            'skuIds' => [$expiredDiscountSku->id],
            'quantities' => [1],
        ]));
        $resExpiredPromo->assertStatus(200)->assertJson([
            'valid' => true,
            'discount_amount' => 100,
        ]);

        // 5. 多件階梯優惠：買 1 件（未達優惠數量，原價 500）-> 可用，折 50
        $resTierNotMet = $this->getJson('/ajax/getInviteCodeDiscount/PARTNER90?' . http_build_query([
            'skuIds' => [$tieredSku->id],
            'quantities' => [1],
        ]));
        $resTierNotMet->assertStatus(200)->assertJson([
            'valid' => true,
            'discount_amount' => 50,
        ]);

        // 6. 多件階梯優惠：買 3 件（觸發優惠價 450）-> 整筆不可用
        $resTierMet = $this->getJson('/ajax/getInviteCodeDiscount/PARTNER90?' . http_build_query([
            'skuIds' => [$tieredSku->id],
            'quantities' => [3],
        ]));
        $resTierMet->assertStatus(200)->assertJson([
            'valid' => false,
            'reason' => 'has_discounted_product',
        ]);
    }

    public function test_store_order_validates_exclusion_and_allows_stacking_with_coupon_and_points()
    {
        $user = User::factory()->create(['point' => 50]);
        $this->actingAs($user);

        $regularSku = $this->createProductWithSku(1115);
        $discountedSku = $this->createProductWithSku(1000, 800);

        $partnerCode = InviteCode::create([
            'holder_name' => '特約商店',
            'code' => 'VIP90',
            'discount' => 0.9,
            'exclude_discounted_products' => true,
        ]);

        $coupon = Coupon::create([
            'type' => 2,
            'name' => '會員折價券',
            'discount_price' => 100,
            'min_spend' => 0,
            'is_accumulative' => false,
            'assigned' => 1,
            'usage_count' => 0,
            'expired' => 0,
            'start_at' => Carbon::now()->startOfDay(),
            'end_at' => Carbon::now()->addDays(30)->endOfDay(),
        ]);
        $user->coupons()->attach($coupon->id);

        // 1. 嘗試對含優惠商品的訂單結帳使用排除優惠商品的邀請碼 -> 後端阻擋 400
        $blockedRequest = new Request([
            'subtotal' => 800,
            'deliveryFee' => 60,
            'inviteCode' => 'VIP90',
            'inviteCodeDiscount' => 80,
            'total' => 780,
            'logisticsType' => 'home-delivery',
            'paymentMethod' => 'COD',
            'receiverName' => 'Tester',
            'receiverCellPhone' => '0912345678',
            'itemNames' => ['優惠商品'],
            'skuIds' => [$discountedSku->id],
            'discountPrices' => [800],
            'quantities' => [1],
            'productSubtotals' => [800],
        ]);

        $blocked = false;
        try {
            $this->orderService->storeOrder($blockedRequest);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertEquals(400, $e->getStatusCode());
            $blocked = true;
        }
        $this->assertTrue($blocked);

        // 2. 原價 1115 商品：9折（四捨五入折 112）+ 折價券 100 + 購物金 50，運費 60
        // 實付：1115 + 60 - 112 - 100 - 50 = 913
        $validRequest = new Request([
            'subtotal' => 1115,
            'deliveryFee' => 60,
            'inviteCode' => 'VIP90',
            'inviteCodeDiscount' => 112,
            'coupon' => $coupon->id,
            'couponCount' => 1,
            'couponDiscount' => 100,
            'pointDiscount' => 50,
            'total' => 913,
            'logisticsType' => 'home-delivery',
            'paymentMethod' => 'COD',
            'receiverName' => 'Tester',
            'receiverCellPhone' => '0912345678',
            'itemNames' => ['原價商品'],
            'skuIds' => [$regularSku->id],
            'discountPrices' => [1115],
            'quantities' => [1],
            'productSubtotals' => [1115],
        ]);

        $order = $this->orderService->storeOrder($validRequest);
        $this->assertEquals('VIP90', $order->invite_code);
        $this->assertEquals(112, intval($order->invite_discount));
        $this->assertEquals(100, intval($order->coupon_discount));
        $this->assertEquals(50, intval($order->point_discount));
        $this->assertEquals(913, intval($order->total));
    }

    public function test_admin_can_create_and_edit_percentage_invite_code()
    {
        $admin = User::factory()->create(['role' => 0]);
        $this->actingAs($admin);

        // 建立 0.6 折且排除優惠商品的邀請碼
        $resCreate = $this->post(route('admin.invite_codes.store'), [
            'holder_name' => '合作咖啡廳',
            'code' => 'CAFE60',
            'discount' => 0.6,
            'exclude_discounted_products' => '1',
        ]);
        $resCreate->assertRedirect(route('admin.invite_codes.index'));

        $inviteCode = InviteCode::where('code', 'CAFE60')->first();
        $this->assertNotNull($inviteCode);
        $this->assertEquals(0.6, floatval($inviteCode->discount));
        $this->assertTrue($inviteCode->exclude_discounted_products);
        $this->assertEquals('6 折 (× 0.6)', $inviteCode->display_discount);

        // 後台列表顯示
        $resIndex = $this->get(route('admin.invite_codes.index'));
        $resIndex->assertStatus(200);
        $resIndex->assertSee('6 折 (× 0.6)');
        $resIndex->assertSee('排除優惠商品');

        // 編輯更新為 0.95 折且不排除優惠商品
        $resUpdate = $this->post(route('admin.invite_codes.update', $inviteCode), [
            'holder_name' => '合作咖啡廳',
            'code' => 'CAFE95',
            'discount' => 0.95,
            'exclude_discounted_products' => '0',
        ]);
        $resUpdate->assertRedirect(route('admin.invite_codes.index'));

        $updated = $inviteCode->fresh();
        $this->assertEquals('CAFE95', $updated->code);
        $this->assertEquals(0.95, floatval($updated->discount));
        $this->assertFalse($updated->exclude_discounted_products);
    }
}
