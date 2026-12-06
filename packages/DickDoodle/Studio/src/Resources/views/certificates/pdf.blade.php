<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Certificate {{ $snapshot['certificate_uuid'] }}</title>
    <style>
        body { border: 8px double #000080; color: #111; font-family: DejaVu Serif, serif; padding: 38px; }
        h1 { color: #000080; font-size: 32px; text-align: center; }
        .serial { font-family: DejaVu Sans Mono, monospace; font-size: 10px; }
        .signature { color: #063e9b; font-size: 25px; font-style: italic; margin-top: 45px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #bbb; padding: 8px; text-align: left; }
        th { width: 36%; }
    </style>
</head>
<body>
    <h1>Certificate of Authenticity</h1>
    <p>This certifies that the original artwork described below was made by Richard Doodle.</p>
    <table>
        @foreach ($snapshot as $key => $value)
            <tr><th>{{ str($key)->replace('_', ' ')->title() }}</th><td>{{ $value }}</td></tr>
        @endforeach
    </table>
    <p class="signature">Best wishes, Dick.</p>
    <p class="serial">Certificate UUID: {{ $snapshot['certificate_uuid'] }}</p>
</body>
</html>
