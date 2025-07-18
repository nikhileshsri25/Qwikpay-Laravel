<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Redirect To Dashboard</title>
    <style>
        .content .img {
            width: 25%;
            height: auto;
            object-fit: cover;
            margin: 0 auto;
        }
        .content .img img {
            width: 100%;
            height: 100%;
        }
        .info{
            text-align: center;
        }
        .container {
            padding: 40px 20px;
        }
        .info h3 {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 18px;
            font-weight: bold;
            color: #129990;
        }
        .info p {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 14px;
            font-weight: normal;
            color: #183B4E;
        }
        .info .button a {
            padding: 8px 12px;
            background-color: #129990;
            color: #FFFFFF;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 14px;
            font-weight: normal;
            border-radius: 8px;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <section>
        <div class="container">
            <div class="content">
                <div class="img">
                    <img src="{{ get_image('redirect.jpg','site-section') }}" alt="image">
                </div>
                <div class="info">
                    <div class="title">
                        <h3>
                            @if($type == 'success')
                                Successfully Added Money
                            @else
                                Add Money Canceled Successfully
                            @endif
                        </h3>
                    </div>
                    {{-- <div class="sub-title">
                        <p>
                            Your Envato account has been successfully connected. You now have access to all demo products, the ability to track your purchases, manage licenses, and explore all available features within the app. Click the button below to Go to Dashboard.
                        </p>
                    </div> --}}
                    <div class="button">
                        <a href="app://qwikpay/">Go to Dashboard</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</body>
</html>
