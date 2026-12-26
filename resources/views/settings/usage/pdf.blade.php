<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('settings.usage_report') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px; text-align: left; }
    </style>
</head>
<body>
    <h1>{{ __('settings.usage_report') }}</h1>
    <p>{{ $report['organisation']->name }} · {{ $report['month'] }}</p>
    <p>{{ __('settings.usage_help') }}</p>
    <table>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                @foreach ($headers as $header)
                    <td>{{ $row[$header] ?? '' }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>
</body>
</html>
