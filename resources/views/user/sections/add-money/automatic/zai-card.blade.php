@extends('user.layouts.master')

@push('css')
    <style>
        .dash-payment-item-wrapper{
            width: 474px;
        }
        @media only screen and (max-width: 500px) {
            .dash-payment-item-wrapper{
                width: 100%;
            }
        }
    </style>
@endpush

@section('breadcrumb')
    @include('user.components.breadcrumb',['breadcrumbs' => [
        [
            'name'  => __("Dashboard"),
            'url'   => setRoute("user.dashboard"),
        ]
    ], 'active' => __(@$page_title)])
@endsection

@section('content')
<div class="body-wrapper">
    <div class="dash-payment-item-wrapper">
        <div class="dash-payment-item active">
            <div class="dash-payment-title-area">
                <span class="dash-payment-badge">!</span>
                <h5 class="title">{{__($page_title)}}</h5>
            </div>
            <div class="dash-payment-body">
                <div id="container">
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script src="https://hosted.assemblypay.com/assembly.js"></script>
<script>
    let mode = '{{ $mode }}';
    let environment = mode === 'sandbox' ? 'prelive' : 'live';
    let returnUrl = '{{ setRoute("user.add.money.index") }}';
    let dropinHandler = Dropin.create({
        cardTokenAuth: '{{ $token }}',
        environment: environment,
        targetElementId: '#container',
        cardAccountCreationCallback: function(cardAccountResult) {
            // alert(`Card Account ID received: ${cardAccountResult.id}`);

            $.ajax({
                url: '{{ setRoute("user.add.money.process.card.account") }}',
                method: 'POST',
                data: {
                    card_account: cardAccountResult,
                    identifier : '{{ $identifier }}',
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    window.location.href = returnUrl;
                },
                error: function(xhr, status, error) {
                    console.error(xhr.responseText);
                }
            });
        }
    }, function (error, instance) {
        if(error) {
            alert(`Error: ${error}`);
        }
    });
</script>
@endpush
