<?php

namespace App\Services;

use App\Models\InviteCode;
use App\Repositories\InviteCodeRepository;

class InviteCodeService extends InviteCodeRepository
{
    public function getDiscount($inviteCode)
    {
        $inviteCode = InviteCode::where('code', $inviteCode)->first();
        if($inviteCode === null) {
            return 'false';
        } else {
            return $inviteCode->discount;
        }
    }

    /**
     * 計算邀請碼實際折抵金額（小數為百分比折數；>= 1 為固定金額），採四捨五入
     */
    public function calculateDiscountAmount(InviteCode $inviteCode, $subtotal): int
    {
        if ($inviteCode->isPercentageDiscount()) {
            $discountRate = round(1 - floatval($inviteCode->discount), 4);
            return intval(round(max(0, floatval($subtotal)) * $discountRate));
        }

        return intval(round(floatval($inviteCode->discount)));
    }

    public function storeInviteCode($request)
    {
        $input = [
            'holder_name' => $request->holder_name,
            'code' => $request->code,
            'discount' => $request->discount,
            'exclude_discounted_products' => filter_var($request->input('exclude_discounted_products', false), FILTER_VALIDATE_BOOLEAN),
        ];
        return InviteCodeRepository::create($input);
    }

    public function getInviteCode($id)
    {
        return InviteCodeRepository::find($id);
    }

    public function updateInviteCode($request, $id)
    {
        $input = [
            'holder_name' => $request->holder_name,
            'code' => $request->code,
            'discount' => $request->discount,
            'exclude_discounted_products' => filter_var($request->input('exclude_discounted_products', false), FILTER_VALIDATE_BOOLEAN),
        ];
        return InviteCodeRepository::update($input, $id);
    }

    public function getAllInviteCodes()
    {
        return InviteCodeRepository::all();
    }

    public function getInviteCodeByCode($inviteCode)
    {
        return InviteCode::where('code', $inviteCode)->first();
    }

    public function useInviteCode($inviteCode, $total)
    {
        $inviteCode = $this->getInviteCodeByCode($inviteCode);
        $usageCount = $inviteCode->usage_count;
        $orderTotal = $inviteCode->order_total;
        $input['usage_count'] = $usageCount+1;
        $input['order_total'] = intval($orderTotal)+$total;

        InviteCodeRepository::update($input, $inviteCode->id);
    }

    public function reductionInviteCode($inviteCode, $total)
    {
        $inviteCode = $this->getInviteCodeByCode($inviteCode);
        $usageCount = $inviteCode->usage_count;
        $orderTotal = $inviteCode->order_total;
        $input['usage_count'] = $usageCount-1;
        $input['order_total'] = intval($orderTotal)-$total;

        InviteCodeRepository::update($input, $inviteCode->id);
    }
}
