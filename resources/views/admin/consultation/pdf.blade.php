<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Consultation Report</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.6;
            padding: 30px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }

        .section {
            margin-bottom: 20px;
        }

        .section-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 4px;
        }

        .field {
            margin-bottom: 6px;
        }

        .label {
            display: inline-block;
            font-weight: bold;
            min-width: 130px;
        }

        ul {
            margin: 0;
            padding-left: 20px;
        }

        .notes-box {
            border: 1px solid #ccc;
            padding: 10px;
            background-color: #f9f9f9;
            white-space: pre-wrap;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Consultation Report</h1>
    </div>

    <div class="section">
        <div class="section-title">Patient Information</div>

        <div class="field">
            <span class="label">Consultation ID:</span>
            {{ 10000 + $consultation->id }}
        </div>

        <div class="field">
            <span class="label">Username:</span>
            {{ $consultation->user->username }}
        </div>

        <div class="field">
            <span class="label">Name:</span>
            {{ ucwords(strtolower(
                trim(implode(' ', array_filter([
                    $consultation->user->name,
                    $consultation->user->middle_name,
                    $consultation->user->last_name,
                    $consultation->user->suffix,
                ])))
            )) }}
        </div>

        <div class="field">
            <span class="label">Date:</span>
            {{ $consultation->created_at->format('F j, Y \a\t g:i A') }}
        </div>
    </div>

    <div class="section">
        <div class="section-title">Notes</div>
        <div class="notes-box">
            {{ $consultation->notes ?? 'No notes provided.' }}
        </div>
    </div>

    <div class="section">
        <div class="section-title">Items Given</div>
        @if($consultation->inventories->isEmpty())
            <p>No items given.</p>
        @else
            <ul>
                @foreach($consultation->inventories as $item)
                    <li>{{ $item->pivot->quantity_given }} {{ $item->unit }} of {{ $item->name }}</li>
                @endforeach
            </ul>
        @endif
    </div>
</body>
</html>
