<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 — Temporary Server Error | TapLoop</title>
    <style>
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, sans-serif; background: #F7F8F6; color: #17221D; display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 24px; }
        .card { max-width: 440px; width: 100%; background: #FFFFFF; border: 1px solid #E4E9E5; border-radius: 16px; padding: 32px; text-align: center; box-shadow: 0 4px 20px rgba(23, 34, 29, 0.04); }
        .badge { display: inline-flex; align-items: center; justify-content: center; height: 44px; width: 44px; border-radius: 12px; background: #123C32; color: #FFFFFF; font-weight: 800; font-size: 16px; }
        .code { font-size: 12px; font-weight: 700; letter-spacing: 0.1em; color: #9F1239; margin-top: 16px; text-transform: uppercase; }
        h1 { font-size: 22px; font-weight: 800; margin: 8px 0 8px; }
        p { font-size: 14px; color: #66736D; line-height: 1.55; margin: 0 0 24px; }
        .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn { display: inline-block; padding: 10px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration: none; }
        .btn-primary { background: #123C32; color: #FFFFFF; }
        .btn-secondary { border: 1px solid #E4E9E5; color: #17221D; background: #FFFFFF; }
    </style>
</head>
<body>
    <main class="card">
        <div class="badge">TL</div>
        <div class="code">Error 500</div>
        <h1>Something went wrong on our side</h1>
        <p>Your existing workspace data is safe. Please retry in a few moments or return to the dashboard.</p>
        <div class="actions">
            <a href="{{ url('/') }}" class="btn btn-primary">Return Home</a>
            <a href="javascript:history.back()" class="btn btn-secondary">Previous Page</a>
        </div>
    </main>
</body>
</html>
