@extends('user.layouts.user_auth')
@push('css')
    <style>
        .kyc-verification-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .verification-box {
            background: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 500px;
            width: 100%;
        }

        .title {
            font-size: 24px;
            margin-bottom: 15px;
            color: #333;
        }

        .description {
            color: #666;
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .verify-button-wrapper {
            margin: 20px auto;
        }
    </style>
@endpush
@section('content')
    <div class="kyc-verification-container">
        <div class="verification-box">
            <h3 class="title">{{ __('KYC Verification Required') }}</h3>
            <p class="description">{{ __('Please verify your identity using Digital ID to access all features.') }}</p>
            <div id="digitalid-verify" class="verify-button-wrapper"></div>
        </div>
    </div>
@endsection

@push('script')
    <script src="{{ $url }}/sdk/app.js" async defer></script>
    <script>
        window.digitalIdAsyncInit = function() {
            digitalId.init({
                clientId: '{{ $api->credentials->client_id }}',
                onComplete: function(response) {
                    console.log(response);

                    if (response.code) {
                        $.ajax({
                            url: '{{ setRoute('api.user.kyc.submit') }}',
                            method: 'POST',
                            data: {
                                code: response.code,
                                user_id: '{{ $user_id }}',
                                _token: '{{ csrf_token() }}'
                            },
                            success: function(response) {
                                window.location.href = '{{ route('api.user.kyc.success') }}';
                            },
                            error: function(xhr, status, error) {
                                console.error(xhr.responseText);
                                window.location.href = '{{ route('api.user.kyc.success') }}';
                            }
                        });
                    } else {
                        window.location.href = '{{ route('api.user.kyc.failed') }}';
                    }
                }
            });
        };
    </script>
@endpush
