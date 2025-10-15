<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Laboratory Result</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        .header { text-align: center; font-size: 18px; font-weight: bold; color: #0e7490; border-bottom: 1px solid #ccc; margin-bottom: 20px; padding-bottom: 5px; }
        .info p { margin: 5px 0; }
        .info span { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table th, table td { border: 1px solid #000; padding: 5px; text-align: left; }
        table th { background-color: #0e7490; color: white; }
        .section-title { font-size: 16px; font-weight: bold; margin-top: 20px; margin-bottom: 10px; }
        .page-break { page-break-before: always; }
        .xray-container {
            position: relative;
            width: 100%;
            height: 100vh;
            margin: 0;
            padding: 0;
        }

        .xray-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

    </style>
</head>
<body>

    <div class="header">Laboratory Result</div>

    <!-- Student Info -->
    <div class="info">
        <p><span>Test Code:</span> {{ $labTest->test_code }}</p>
        <p><span>Student Name:</span> {{ ucwords(strtolower($labTest->student_name)) }}</p>
        <p><span>Sex:</span> {{ $labTest->sex }}</p>
        <p><span>Age:</span> {{ $labTest->age }}</p>
        <p><span>Blood Type:</span> {{ $labTest->blood_type }}</p>
    </div>

    <!-- Hematology -->
    <div class="section-title">Hematology</div>
    <table>
        <thead>
            <tr>
                <th>Test</th>
                <th>Result</th>
                <th>Normal Values</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Hemoglobin</td><td>{{ $labTest->hemoglobin }}</td><td>M: 140–180 / F: 120–160 g/L</td></tr>
            <tr><td>Hematocrit</td><td>{{ $labTest->hematocrit }}</td><td>M: 0.40–0.54 / F: 0.37–0.47</td></tr>
            <tr><td>RBC</td><td>{{ $labTest->rbc }}</td><td>M: 4.5–5.0 / F: 4.0–4.5 ×10¹²/L</td></tr>
            <tr><td>WBC</td><td>{{ $labTest->wbc }}</td><td>4.0–10 ×10⁹/L</td></tr>
            <tr><td>Platelet Count</td><td>{{ $labTest->platelet_count }}</td><td>150–450 ×10⁹/L</td></tr>
            <tr><td>Neutrophils</td><td>{{ $labTest->neutrophils }}</td><td>50–70%</td></tr>
            <tr><td>Lymphocytes</td><td>{{ $labTest->lymphocytes }}</td><td>20–40%</td></tr>
            <tr><td>Monocytes</td><td>{{ $labTest->monocytes }}</td><td>2–6%</td></tr>
            <tr><td>Eosinophils</td><td>{{ $labTest->eosinophils }}</td><td>1–4%</td></tr>
            <tr><td>Basophils</td><td>{{ $labTest->basophils }}</td><td>0–0.5%</td></tr>
        </tbody>
    </table>

    <!-- Urinalysis -->
    <div class="section-title">Urinalysis</div>
    <table>
        <thead>
            <tr>
                <th>Test</th>
                <th>Result</th>
                <th>Normal Values</th>
            </tr>
        </thead>
        <tbody>
            <tr><td>Color</td><td>{{ $labTest->color }}</td><td>Yellow</td></tr>
            <tr><td>Transparency</td><td>{{ $labTest->transparency }}</td><td>Clear</td></tr>
            <tr><td>Protein</td><td>{{ $labTest->protein }}</td><td>Negative</td></tr>
            <tr><td>Specific Gravity</td><td>{{ $labTest->specific_gravity }}</td><td>1.005–1.030</td></tr>
            <tr><td>Glucose</td><td>{{ $labTest->glucose }}</td><td>Negative</td></tr>
        </tbody>
    </table>

    <!-- X-ray Image Page -->
    @if($labTest->xray_image_path)
    <div class="page-break"></div>
    <div class="xray-container">
        <img src="{{ public_path('storage/' . $labTest->xray_image_path) }}" class="xray-image" alt="X-Ray Image">
    </div>
    @endif

</body>
</html>
