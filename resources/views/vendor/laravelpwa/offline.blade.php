<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>You're offline — Smart Market</title>
    {{-- Deliberately no external CSS/JS here — this page is the last-resort
         fallback the service worker serves when nothing else is cached
         (see public/serviceworker.js), so it can't depend on Vite assets
         that may not have loaded yet on a first-ever offline visit. --}}
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #6b1809 0%, #b83208 55%, #d97706 100%);
        }
        .card {
            width: 100%;
            max-width: 400px;
            background: #fff;
            border-radius: 1rem;
            padding: 2.25rem 2rem;
            text-align: center;
            box-shadow: 0 24px 64px rgba(0, 0, 0, 0.4), 0 4px 16px rgba(0, 0, 0, 0.2);
        }
        .badge {
            width: 56px;
            height: 56px;
            margin: 0 auto 1.25rem;
            border-radius: 14px;
            background: linear-gradient(135deg, #9a3412, #ea580c);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 800;
            font-size: 1.1rem;
            letter-spacing: -0.02em;
        }
        h1 { font-size: 1.25rem; font-weight: 800; color: #1c1917; margin-bottom: 0.5rem; }
        p { font-size: 0.9rem; color: #78716c; line-height: 1.6; margin-bottom: 1.5rem; }
        button {
            font: inherit;
            font-weight: 700;
            font-size: 0.875rem;
            color: #fff;
            background: linear-gradient(135deg, #9a3412, #ea580c);
            border: none;
            border-radius: 0.75rem;
            padding: 0.75rem 1.5rem;
            cursor: pointer;
        }
        button:active { opacity: 0.9; }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">SM</div>
        <h1>You're offline</h1>
        <p>Smart Market can't reach the network right now. Check your connection and try again — any pages you've already visited may still be available.</p>
        <button onclick="window.location.reload()">Try Again</button>
    </div>
</body>
</html>
