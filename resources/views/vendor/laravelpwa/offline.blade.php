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
        .logo {
            width: 64px;
            height: 64px;
            margin: 0 auto 1.25rem;
            display: block;
            border-radius: 50%;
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
        .saved { margin-top: 1.5rem; text-align: left; }
        .saved h2 { font-size: 0.85rem; font-weight: 700; color: #44403c; margin-bottom: 0.5rem; }
        .saved ul { list-style: none; max-height: 40vh; overflow-y: auto; }
        .saved a { display: block; padding: 0.7rem 0.85rem; margin-bottom: 0.4rem; border: 1px solid #e7e5e4; border-radius: 0.75rem;
                   color: #9a3412; font-size: 0.875rem; font-weight: 600; text-decoration: none; min-height: 44px; }
        .saved a small { display: block; color: #a8a29e; font-weight: 400; font-size: 0.75rem; }
    </style>
</head>
<body>
    <div class="card">
        {{-- The logo is embedded in the page itself: offline, a separate image file can't be fetched. --}}
        <img class="logo" alt="Smart Market"
             src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('images/icons/favicon-96x96.png'))) }}">
        <h1>You're offline</h1>
        <p>Smart Market can't reach the network right now. Check your connection and try again — any pages you've already visited may still be available.</p>
        <button onclick="window.location.reload()">Try Again</button>

        {{-- Pages saved for offline reading (public/serviceworker.js, "pages" cache) --}}
        <div class="saved" id="saved" hidden>
            <h2>Saved pages you can open now / Mga page nga maablihan karon</h2>
            <ul id="saved-list"></ul>
        </div>
    </div>
    <script>
        (async function () {
            if (!('caches' in window)) return;
            try {
                const cache = await caches.open('smart-market-pages-v1');
                const requests = (await cache.keys()).reverse().slice(0, 20);
                const list = document.getElementById('saved-list');
                for (const req of requests) {
                    const res = await cache.match(req);
                    const html = res ? await res.text() : '';
                    const title = (html.match(/<title>([^<]*)<\/title>/i) || [])[1] || new URL(req.url).pathname;
                    const li = document.createElement('li');
                    const a = document.createElement('a');
                    a.href = req.url;
                    a.textContent = title.replace(/&amp;/g, '&').replace(/&#039;/g, "'").trim();
                    const small = document.createElement('small');
                    small.textContent = new URL(req.url).pathname;
                    a.appendChild(small);
                    li.appendChild(a);
                    list.appendChild(li);
                }
                if (requests.length) document.getElementById('saved').hidden = false;
            } catch (e) { /* nothing saved yet */ }
        })();
    </script>
</body>
</html>
