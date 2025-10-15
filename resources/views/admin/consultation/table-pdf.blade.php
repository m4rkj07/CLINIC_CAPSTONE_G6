<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Consultation List</title>
    <style>
        body { font-family: sans-serif; font-size: 11px; }
        h1 { font-size: 18px; margin-bottom: 10px; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 6px; border: 1px solid #ccc; text-align: left; }
        th { background-color: #f0f0f0; }
    </style>
</head>
<body>
    <h1>Consultation List</h1>

    <table>
        <thead>
            <tr>
                <th>Consultation ID</th>
                <th>Student No.</th>
                <th>Patient</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($consultations as $c)
                <tr>
                    <td>{{ 10000 + $c->id }}</td>
                    <td>{{ $c->user->username }}</td>
                    <td>
                        {{
                            trim(
                                implode(' ', array_filter([
                                    $c->user->name ? ucwords(strtolower($c->user->name)) : null,
                                    $c->user->middle_name ? ucwords(strtolower($c->user->middle_name)) : null,
                                    $c->user->last_name ? ucwords(strtolower($c->user->last_name)) : null,
                                    $c->user->suffix ? ucwords(strtolower($c->user->suffix)) : null,
                                ]))
                            )
                        }}
                    </td>
                    <td>{{ $c->created_at->format('F j, Y - g:i A') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
