@extends('layouts.admin')

@section('content')
    <div class="uk-margin-medium">
        <h1 class="uk-heading-medium">{{ $head }}</h1>
    </div>
    @if (session('Success'))
        <script>
            Swal.fire({
                position: 'center',
                icon: 'success',
                title: '{{session('Success')}}',
                showConfirmButton: false,
                timer: 1500
            })
        </script>
    @endif
    <table class="uk-table uk-table-divider">
        <thead>
        <tr>
            <th>持有人名稱</th>
            <th>邀請碼</th>
            <th>折扣內容</th>
            <th>優惠商品限制</th>
            <th>使用次數</th>
            <th>邀請碼訂單總計</th>
            <th>動作</th>
        </tr>
        </thead>
        <tbody>
        @foreach($allInviteCodes as $inviteCode)
            <tr>
                <td>{{ $inviteCode->holder_name }}</td>
                <td>{{ $inviteCode->code }}</td>
                <td>{{ $inviteCode->display_discount }}</td>
                <td>{{ $inviteCode->exclude_discounted_products ? '排除優惠商品' : '無限制' }}</td>
                <td>{{ $inviteCode->usage_count }}</td>
                <td>NT${{ number_format($inviteCode->order_total) }}</td>
                <td><a href="{{ route('admin.invite_codes.edit', $inviteCode) }}" class="uk-button custom-button-1">修改</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>

@endsection

