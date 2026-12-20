<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Expired | TapLoop</title>
    <style>
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, sans-serif; background: #F7F8F6; color: #17221D; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 24px; }
        .card { max-width: 440px; width: 100%; background: #FFFFFF; border: 1px solid #E4E9E5; border-radius: 16px; padding: 32px; text-align: center; box-shadow: 0 4px 20px rgba(23, 34, 29, 0.04); }
        .badge { display: inline-flex; align-items: center; justify-content: center; height: 44px; width: 44px; border-radius: 12px; background: #C58A43; color: #FFFFFF; font-weight: 800; font-size: 16px; }
        .code { font-size: 12px; font-weight: 700; letter-spacing: 0.1em; color: #9E6829; margin-top: 16px; text-transform: uppercase; }
        h1 { font-size: 22px; font-weight: 800; margin: 8px 0 8px; }
        p { font-size: 14px; color: #66736D; line-height: 1.55; margin: 0 0 24px; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 10px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; }
        .btn-primary { background: #123C32; color: #FFFFFF; }
        .btn-secondary { border: 1px solid #E4E9E5; color: #17221D; background: #FFFFFF; }
    </style>
</head>
<body>
    <main class="card">
        <div class="badge">419</div>
        <div class="code">Security Token Expired</div>
        <h1>Please refresh and try again</h1>
        <p>Your form session timed out to protect your account. Refresh the page and submit your action once more.</p>
        <div class="actions">
            <button type="button" onclick="window.location.reload()" class="btn btn-primary">Refresh Page</button>
            <a href="{{ url('/login') }}" class="btn btn-secondary">Sign In</a>
        </div>
    </main>
</body>
</html>
