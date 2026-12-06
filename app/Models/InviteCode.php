<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InviteCode extends Model
{
    use HasFactory;
    protected $guarded = ['id'];
    protected $casts = [
        'exclude_discounted_products' => 'boolean',
    ];

    /**
     * 折扣數值介於 0 與 1 之間代表百分比打折（例如 0.9 = 9 折、0.6 = 6 折）；>= 1 代表固定折抵金額。
     */
    public function isPercentageDiscount(): bool
    {
        $val = floatval($this->discount);
        return $val > 0 && $val < 1;
    }

    public function getDisplayDiscountAttribute(): string
    {
        $val = floatval($this->discount);
        if ($this->isPercentageDiscount()) {
            $zhe = round($val * 10, 2);
            return $zhe . ' 折 (× ' . $val . ')';
        }
        return 'NT$' . number_format($val);
    }
}
