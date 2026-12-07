@extends('layouts.admin')

@section('content')
    <div class="uk-margin-medium">
        <h1 class="uk-heading-medium">{{ $head }}</h1>
    </div>
    @if ($errors->any())
        <div class="uk-alert-danger" uk-alert>
            <ul class="uk-list">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form class="uk-form-stacked" method="POST" action="{{ route('admin.invite_codes.update', $inviteCode) }}">
        @csrf
        <div class="uk-width-1-2">
            <div class="uk-margin">
                <label class="uk-form-label">邀請碼持有人名稱</label>
                <div class="uk-inline uk-form-controls uk-width-1-1">
                    <span class="uk-form-icon" uk-icon="icon: user"></span>
                    <input type="text" class="uk-input" name="holder_name" value="{{ old('holder_name', $inviteCode->holder_name) }}" required>
                </div>
            </div>
            <div class="uk-margin">
                <label class="uk-form-label">邀請碼</label>
                <div class="uk-inline uk-form-controls uk-width-1-1">
                    <span class="uk-form-icon" uk-icon="icon: thumbnails"></span>
                    <input type="text" class="uk-input" name="code" value="{{ old('code', $inviteCode->code) }}" required>
                </div>
            </div>
            <div class="uk-margin">
                <label class="uk-form-label">折扣金額 / 折數</label>
                <div class="uk-inline uk-form-controls uk-width-1-1">
                    <span class="uk-form-icon" uk-icon="icon: tag"></span>
                    <input type="number" step="0.01" min="0.01" class="uk-input" name="discount" value="{{ old('discount', floatval($inviteCode->discount)) }}" required>
                </div>
                <small class="uk-text-muted">輸入大於等於 1 為折抵固定金額（例：100 = 折 NT$100）；輸入 0～1 之間的小數為打折（例：0.9 = 9 折、0.95 = 95 折、0.6 = 6 折）</small>
            </div>
            <div class="uk-margin">
                <label>
                    <input type="hidden" name="exclude_discounted_products" value="0">
                    <input type="checkbox" class="uk-checkbox" name="exclude_discounted_products" value="1" {{ old('exclude_discounted_products', $inviteCode->exclude_discounted_products) ? 'checked' : '' }}>
                    不與優惠商品同用（如勾選，購物車含有優惠商品無法套用此優惠碼）
                </label>
            </div>
            <div class="uk-margin">
                <button type="submit" class="uk-button custom-color-group-1">修改</button>
            </div>
        </div>
    </form>
@endsection
