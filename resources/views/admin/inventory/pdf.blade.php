<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Inventory Export PDF</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h2>Inventory Report</h2>

    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Status</th>
                <th>Purchase Date</th>
                <th>Expiration Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
                <tr>
                    <td>{{ ucfirst($item->name) }}</td>
                    <td>{{ $item->category }}</td>
                    <td>{{ $item->category === 'Equipment' ? 'x' . $item->quantity : $item->quantity }}</td>
                    <td>{{ $item->category === 'Equipment' ? 'N/A' : $item->unit }}</td>
                    <td>{{ $item->category === 'Equipment' ? ucfirst($item->status) : 'N/A' }}</td>
                    <td>{{ $item->purchase_date }}</td>
                    <td>{{ $item->expiration_date ?? 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
