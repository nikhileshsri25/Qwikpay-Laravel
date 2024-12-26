@extends('user.layouts.user_auth')
@section('content')
<div id="digitalid-verify"></div>
@endsection

@push('script')
    <script src="{{ $url }}/sdk/app.js" async defer></script>
    <script>
        window.digitalIdAsyncInit = function() {
            digitalId.init({
                clientId: '{{ $api->credentials->client_id }}',
                onComplete: function(response) {
                    console.log(response);

                    console.log(`Grant code: ${response.code}`);
                    console.log(`Transaction ID: ${response.transaction_id}`);

                    $.ajax({
                        url: '{{ setRoute('api.user.kyc.submit') }}',
                        method: 'POST',
                        data: {
                            code: response.code,
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            console.log(response);
                        },
                        error: function(xhr, status, error) {
                            console.error(xhr.responseText);
                        }
                    });
                }
            });
        };
    </script>
@endpush
