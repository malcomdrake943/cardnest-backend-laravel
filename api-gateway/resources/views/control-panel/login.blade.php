<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Restricted Access</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #0b0f17;
            color: #e2e8f0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            padding: 24px;
        }
        .card {
            width: 100%;
            max-width: 380px;
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 14px;
            padding: 32px 28px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
        }
        .lock-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: #1e293b;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 18px;
            color: #94a3b8;
        }
        h1 {
            margin: 0 0 6px;
            font-size: 18px;
            font-weight: 600;
            color: #f8fafc;
            letter-spacing: -0.01em;
        }
        p.sub {
            margin: 0 0 22px;
            font-size: 13px;
            color: #64748b;
        }
        .alert {
            margin-bottom: 16px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
        }
        label {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: 500;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .input-wrap {
            position: relative;
            margin-bottom: 18px;
        }
        input[type="password"], input[type="text"] {
            width: 100%;
            padding: 11px 64px 11px 13px;
            background: #0b0f17;
            border: 1px solid #334155;
            border-radius: 8px;
            color: #f1f5f9;
            font-size: 14px;
            outline: none;
            transition: border-color 0.15s ease;
        }
        input:focus {
            border-color: #38bdf8;
        }
        .toggle-vis {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #64748b;
            font-size: 12px;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
        }
        .toggle-vis:hover { color: #cbd5e1; }
        button.submit {
            width: 100%;
            padding: 11px 16px;
            background: #e2e8f0;
            color: #0b0f17;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, opacity 0.15s ease;
        }
        button.submit:hover { background: #ffffff; }
        button.submit:disabled { opacity: 0.45; cursor: not-allowed; }
    </style>
</head>
<body>
    <main class="card">
        <div class="lock-icon" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>
        <h1>Restricted Access</h1>
        <p class="sub">Enter passcode to continue.</p>

        @if (!empty($error))
            <div class="alert" role="alert">{{ $error }}</div>
        @endif

        @if (!empty($unavailable))
            <div class="alert" role="alert">Access is currently unavailable.</div>
        @else
            <form method="POST" action="{{ $baseUrl }}/login" autocomplete="off">
                <input type="hidden" name="_token" value="{{ $csrfToken }}">
                <label for="password">Passcode</label>
                <div class="input-wrap">
                    <input id="password" name="password" type="password" required autofocus placeholder="••••••••••••">
                    <button type="button" class="toggle-vis" id="toggleVis" aria-label="Show passcode">Show</button>
                </div>
                <button type="submit" class="submit">Unlock</button>
            </form>
        @endif
    </main>

    <script>
        (function () {
            var btn = document.getElementById('toggleVis');
            var input = document.getElementById('password');
            if (!btn || !input) return;
            btn.addEventListener('click', function () {
                var isPwd = input.type === 'password';
                input.type = isPwd ? 'text' : 'password';
                btn.textContent = isPwd ? 'Hide' : 'Show';
            });
        })();
    </script>
</body>
</html>
