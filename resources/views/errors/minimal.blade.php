{{--
    Self-contained error page shell — deliberately does NOT touch the database
    (no SiteSetting, no auth() queries) since a 500/503 page must still render
    correctly when the database itself is what's down.
--}}
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Error' }} — Smart Market</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            background: linear-gradient(135deg, #6b1809 0%, #b83208 55%, #d97706 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
        }
        .card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 24px 64px rgba(0,0,0,.4), 0 4px 16px rgba(0,0,0,.2);
            text-align: center;
        }
        .stripe { height: 3px; background: linear-gradient(90deg,#7f1d1d,#ea580c,#d97706,#0d9488); }
        .body { padding: 2.5rem 2rem; }
        .code {
            font-size: 3.25rem;
            font-weight: 800;
            color: #e07b0f;
            line-height: 1;
            margin: 0 0 .75rem;
        }
        .heading { font-size: 1.15rem; font-weight: 700; color: #292524; margin: 0 0 .5rem; }
        .message { font-size: .9rem; color: #78716c; line-height: 1.5; margin: 0 0 1.75rem; }
        .btn {
            display: inline-block;
            background: #e07b0f;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            font-size: .875rem;
            padding: .65rem 1.5rem;
            border-radius: .75rem;
            transition: background .15s;
        }
        .btn:hover { background: #b85e08; }
    </style>
</head>
<body>
    <div class="card">
        <div class="stripe"></div>
        <div class="body">
            <p class="code">{{ $code ?? '' }}</p>
            <p class="heading">{{ $heading ?? 'Something went wrong' }}</p>
            <p class="message">{{ $message ?? "We couldn't complete that request." }}</p>
            <a href="/" class="btn">Back to Smart Market</a>
        </div>
    </div>
</body>
</html>
