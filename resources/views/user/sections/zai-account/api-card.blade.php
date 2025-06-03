{{-- @extends('user.layouts.user_auth')

@push('css')
<style>
    .credit-card-authorization-section{
        height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }
    @media only screen and (max-height: 575px) {
        .credit-card-authorization-section{
            height: 100vh;
            display: block;
            flex-direction: unset;
            justify-content: unset;
            align-items: unset;
        }
    }
    .credit-card-authorization{
        background-color: #fff;
        border: 1px solid #ded7e9;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        padding: 20px 20px 0 20px;
        border-radius: 8px;
    }
</style>
@endpush

@section('content')
<section class="credit-card-authorization-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-4 col-md-7 col-sm-8 text-center">
                <div class="credit-card-authorization">
                    <h3 class="title">{{__($page_title)}}</h3>
                    <div id="container"></div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('script')
<script src="https://hosted.assemblypay.com/assembly.js"></script>
<script>
    let mode = '{{ $mode }}';
    let userId = '{{ $id }}';
    let environment = mode === 'sandbox' ? 'prelive' : 'live';
    let returnUrl = '{{ setRoute("api.user.zai.account.store.success") }}';
    let dropinHandler = Dropin.create({
        cardTokenAuth: '{{ $card_token }}',
        environment: environment,
        targetElementId: '#container',
        cardAccountCreationCallback: function(cardAccountResult) {
            // alert(`Card Account ID received: ${cardAccountResult.id}`);

            $.ajax({
                url: '{{ setRoute("api.user.zai.account.card.store") }}',
                method: 'POST',
                data: {
                    card_account: cardAccountResult,
                    env: mode,
                    user_id: userId,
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
@endpush --}}
