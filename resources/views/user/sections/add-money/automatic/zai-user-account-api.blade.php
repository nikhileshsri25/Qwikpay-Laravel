@extends('user.layouts.user_auth')

@push('css')
    <style>
        .account-wrapper{
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    </style>
@endpush

@section('content')
<div class="account-wrapper">
    <div class="row justify-content-center">
        <div class="col-lg-3 col-md-4">
            <div class="dash-payment-item active">
                <div class="dash-payment-title-area">
                    <span class="dash-payment-badge">!</span>
                    <h5 class="title">{{__(@$page_title)}}</h5>
                </div>

                @if($mode == 'sandbox') {{ __("Application payment mode is Sandbox. So, You can put anything in zai user id field.") }} @endif
                <div class="dash-payment-body">
                    <form class="card-form" id="account" action="{{ setRoute('api.user.add.money.zai.account.store') }}" method="POST">
                        <div class="row">
                            @csrf
                            <input type="hidden" name="identifier" value="{{ $identifier }}">
                            <div class="col-xl-12 col-lg-12 form-group">
                                <label>{{ __("Zai User Id") }}</label>
                                <input type="text" class="form--control" name="account" placeholder="{{ __("Enter your zai user account") }}" required>
                            </div>
                            <div class="col-xl-12 col-lg-12">
                                <button type="submit" class="btn--base w-100 btn-loading">{{ __("Submit") }} <i class="las la-arrow-right"></i></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
$(document).ready(function() {
    let csrfToken = '{{ csrf_token() }}';
    let returnUrl = '{{ setRoute("api.user.add.money.zai.credit.account", ["token" => $token, "identifier" => $identifier]) }}';
    let cancelUrl = '{{ setRoute("api.user.add.money.payment.global.cancel", ["gateway" => $alias]) }}';
    //handle the identity form submission
    $('#account').on('submit', function(e){
        e.preventDefault();
        let userId = $('input[name="account"]').val()

        //Ajax request
        $.ajax({
            url: $(this).attr('action'),
            type: 'POST',
            data: {
                _token: csrfToken,
                account: userId,
                identifier: '{{ $identifier }}'
            },
            success: function(response) {
                window.location.href = returnUrl;
            },
            error: function(xhr) {
                let response = JSON.parse(xhr.responseText);
                let errorMessage = response.message.error.error[0];
                throwMessage('error', [errorMessage]);
                window.location.href = cancelUrl;
            }
        });
    });

});
</script>

@endpush
