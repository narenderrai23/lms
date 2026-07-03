<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Certificate') }} · {{ $certificate->certificate_no }}</title>
    <style>
        :root { --gold: #b8860b; --ink: #1f2937; --muted: #6b7280; }
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 32px 16px;
            font-family: Georgia, 'Times New Roman', serif;
            background: #f3f4f6; color: var(--ink);
        }
        .toolbar { max-width: 900px; margin: 0 auto 16px; display: flex; gap: 8px; justify-content: flex-end; }
        .btn {
            font-family: system-ui, sans-serif; font-size: 14px; cursor: pointer;
            border: 1px solid #d1d5db; background: #fff; color: var(--ink);
            padding: 8px 14px; border-radius: 6px; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-primary { background: var(--ink); color: #fff; border-color: var(--ink); }
        .certificate {
            position: relative; max-width: 900px; margin: 0 auto; background: #fff;
            border: 2px solid var(--gold); padding: 56px 64px; text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,.08);
        }
        .certificate::before {
            content: ''; position: absolute; inset: 12px; border: 1px solid #e5c98a; pointer-events: none;
        }
        .org { font-size: 15px; letter-spacing: 3px; text-transform: uppercase; color: var(--muted); }
        .title { font-size: 40px; margin: 18px 0 6px; color: var(--gold); letter-spacing: 2px; }
        .subtitle { font-size: 14px; color: var(--muted); margin-bottom: 34px; }
        .awarded { font-size: 14px; color: var(--muted); }
        .name { font-size: 34px; margin: 10px 0; border-bottom: 2px solid #e5e7eb; display: inline-block; padding: 0 24px 8px; }
        .course { font-size: 20px; margin: 20px 0 8px; }
        .meta { font-size: 14px; color: var(--muted); }
        .footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 56px; gap: 24px; }
        .sig { text-align: center; flex: 1; }
        .sig .line { border-top: 1px solid #9ca3af; margin: 0 auto 6px; width: 180px; }
        .sig small { color: var(--muted); }
        .certno { font-family: system-ui, monospace; font-size: 13px; color: var(--muted); }
        .revoked {
            position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
            font-family: system-ui, sans-serif; font-size: 90px; font-weight: 800; letter-spacing: 8px;
            color: rgba(220, 38, 38, .16); transform: rotate(-22deg); pointer-events: none; text-transform: uppercase;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .certificate { box-shadow: none; border-color: var(--gold); margin: 0; max-width: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('trainer.certificates.index') }}" class="btn">&larr; {{ __('Back') }}</a>
        <button class="btn btn-primary" onclick="window.print()">🖨 {{ __('Print / Save PDF') }}</button>
    </div>

    <div class="certificate">
        @if ($certificate->isRevoked())
            <div class="revoked">{{ __('Revoked') }}</div>
        @endif

        <div class="org">{{ app_name() }}</div>
        <div class="title">{{ __('Certificate of Completion') }}</div>
        <div class="subtitle">{{ __('This is to certify that') }}</div>

        <div class="awarded">{{ __('This certificate is proudly presented to') }}</div>
        <div class="name">{{ $certificate->student?->name }}</div>
        @if ($certificate->student?->enrollment_number)
            <div class="meta">{{ __('Enrollment No.') }}: {{ $certificate->student->enrollment_number }}</div>
        @endif

        <div class="course">
            {{ __('for successfully completing the course') }}<br>
            <strong>{{ $certificate->course?->title }}</strong>
        </div>

        @if ($certificate->final_percentage !== null)
            <div class="meta">{{ __('Final Score') }}: {{ rtrim(rtrim(number_format($certificate->final_percentage, 2), '0'), '.') }}%</div>
        @endif
        @if ($certificate->batch)
            <div class="meta">{{ __('Batch') }}: {{ $certificate->batch->name }}</div>
        @endif

        <div class="footer">
            <div class="sig">
                <div class="certno">{{ $certificate->certificate_no }}</div>
                <small>{{ __('Certificate No.') }}</small>
            </div>
            <div class="sig">
                <div class="line"></div>
                <small>{{ $certificate->issued_by_name ?: __('Trainer') }}<br>{{ __('Issued') }}: {{ $certificate->issued_at?->format('d M Y') }}</small>
            </div>
        </div>
    </div>
</body>
</html>
