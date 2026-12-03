<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Pending Verification — IBNCC</title>
    <link rel="stylesheet" href="{{ asset('asset/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f4f7fb 0%, #e9f0fa 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding: 24px;
        }
        .pending-card {
            max-width: 560px;
            width: 100%;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, 0.08);
            padding: 40px 36px;
            text-align: center;
            border: 1px solid rgba(15, 23, 42, 0.06);
        }
        .pending-icon {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: #fffbeb;
            color: #d97706;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            margin-bottom: 20px;
            border: 2px solid #fde68a;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #fef3c7;
            color: #92400e;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 6px 14px;
            border-radius: 999px;
            margin-bottom: 18px;
        }
    </style>
</head>
<body>
    <div class="pending-card">
        <div class="mb-3">
            <img src="{{ asset('assets/images/logo_full.png') }}" alt="IBNCC" style="height: 54px;">
        </div>
        <div class="pending-icon">
            <i class="fa-solid fa-hourglass-half"></i>
        </div>
        <div>
            <span class="status-pill"><i class="fa-solid fa-clock"></i> Verification Pending</span>
        </div>
        <h2 class="fw-bold text-dark mb-3" style="font-size: 1.45rem;">
            Your registration has been submitted successfully.
        </h2>
        <p class="text-muted mb-4" style="line-height: 1.65;">
            Your account is currently under verification by your parish approval team. You will be notified once your account has been reviewed.
        </p>

        @if(session('pending_parish'))
            <div class="alert alert-light border text-start small mb-4">
                <div class="fw-semibold text-dark mb-1"><i class="fa-solid fa-church text-primary me-1"></i> Submitted Parish Details</div>
                <div class="text-muted">{{ session('pending_parish') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-warning small mb-4">
                {{ session('error') }}
            </div>
        @endif

        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ url('/') }}" class="btn btn-primary px-4">
                <i class="fa-solid fa-house me-1"></i> Return to Home
            </a>
            <a href="{{ route('trading') }}" class="btn btn-outline-secondary px-4">
                <i class="fa-solid fa-store me-1"></i> Browse Marketplace
            </a>
        </div>
    </div>
</body>
</html>
