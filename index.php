<?php
$result = null;
$error = null;

// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Your live Render API endpoint
    $url = 'https://diabetes-6h0o.onrender.com/predict';

    // Format the data exactly as your FastAPI backend expects
    $data = [
        'gender' => $_POST['gender'] ?? 'Female',
        'pregnancies' => (int)($_POST['pregnancies'] ?? 0),
        'glucose' => (float)($_POST['glucose'] ?? 0),
        'blood_pressure' => (float)($_POST['blood_pressure'] ?? 0),
        'weight' => (float)($_POST['weight'] ?? 0),
        'height' => (float)($_POST['height'] ?? 0),
        'skin_thickness_method' => $_POST['skin_thickness_method'] ?? 'Automatic',
        'skin_thickness' => (float)($_POST['skin_thickness'] ?? 0),
        'insulin' => (float)($_POST['insulin'] ?? 0),
        'family_history' => $_POST['family_history'] ?? 'None',
        'age' => (int)($_POST['age'] ?? 0)
    ];

    // Initialize cURL
    $ch = curl_init($url);
    $payload = json_encode($data);

    // Set cURL options for a POST request with JSON
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($payload)
    ]);

    // Execute the request
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if (curl_errno($ch)) {
        $error = 'Error connecting to the API: ' . curl_error($ch);
    } else {
        if ($httpCode >= 400) {
            $error = 'API Error (HTTP ' . $httpCode . '): ' . $response;
        } else {
            $result = json_decode($response, true);
        }
    }
    curl_close($ch);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diabetes Prediction System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Simple JS to toggle Skin Thickness input state based on dropdown
        function toggleSkinThickness() {
            const method = document.getElementById('skin_thickness_method').value;
            const input = document.getElementById('skin_thickness');
            if (method === 'Automatic') {
                input.value = '';
                input.disabled = true;
                input.classList.add('bg-gray-100');
            } else {
                input.disabled = false;
                input.classList.remove('bg-gray-100');
            }
        }
    </script>
</head>
<body class="min-h-screen bg-blue-50 flex items-center justify-center p-4 font-sans">

    <div class="bg-white/80 backdrop-blur-md shadow-xl rounded-2xl p-8 w-full max-w-lg border border-blue-100">
        
        <h2 class="text-3xl font-bold text-center text-pink-500 mb-6 flex items-center justify-center gap-2">
            <span>🩺</span> Diabetes Prediction
        </h2>

        <form method="POST" action="" class="space-y-4">
            
            <div>
                <label class="block font-semibold mb-1 text-gray-700 text-sm">Gender</label>
                <select name="gender" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300">
                    <option value="Female" <?= (isset($_POST['gender']) && $_POST['gender'] === 'Female') ? 'selected' : '' ?>>Female</option>
                    <option value="Male" <?= (isset($_POST['gender']) && $_POST['gender'] === 'Male') ? 'selected' : '' ?>>Male</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold mb-1 text-gray-700 text-sm">Pregnancies</label>
                <input type="number" name="pregnancies" value="<?= htmlspecialchars($_POST['pregnancies'] ?? '') ?>" placeholder="Number of pregnancies" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300">
                <span class="text-xs text-gray-500">Applicable only for females</span>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold mb-1 text-gray-700 text-sm">Glucose Level (mg/dL)</label>
                    <input type="number" step="0.1" name="glucose" value="<?= htmlspecialchars($_POST['glucose'] ?? '') ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300" required>
                </div>
                <div>
                    <label class="block font-semibold mb-1 text-gray-700 text-sm">Blood Pressure</label>
                    <input type="number" step="0.1" name="blood_pressure" value="<?= htmlspecialchars($_POST['blood_pressure'] ?? '') ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300" required>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold mb-1 text-gray-700 text-sm">Weight (kg)</label>
                    <input type="number" step="0.1" name="weight" value="<?= htmlspecialchars($_POST['weight'] ?? '') ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300" required>
                </div>
                <div>
                    <label class="block font-semibold mb-1 text-gray-700 text-sm">Height (cm)</label>
                    <input type="number" step="0.1" name="height" value="<?= htmlspecialchars($_POST['height'] ?? '') ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300" required>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold mb-1 text-gray-700 text-sm">Skin Thickness Method</label>
                    <select name="skin_thickness_method" id="skin_thickness_method" onchange="toggleSkinThickness()" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300">
                        <option value="Automatic" <?= (isset($_POST['skin_thickness_method']) && $_POST['skin_thickness_method'] === 'Automatic') ? 'selected' : '' ?>>Automatic (Median)</option>
                        <option value="Manual" <?= (isset($_POST['skin_thickness_method']) && $_POST['skin_thickness_method'] === 'Manual') ? 'selected' : '' ?>>Manual Input</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1 text-gray-700 text-sm">Skin Thickness (mm)</label>
                    <input type="number" step="0.1" name="skin_thickness" id="skin_thickness" value="<?= htmlspecialchars($_POST['skin_thickness'] ?? '') ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300 bg-gray-100" disabled>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold mb-1 text-gray-700 text-sm">Insulin Level</label>
                    <input type="number" step="0.1" name="insulin" value="<?= htmlspecialchars($_POST['insulin'] ?? '') ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300" required>
                </div>
                <div>
                    <label class="block font-semibold mb-1 text-gray-700 text-sm">Age</label>
                    <input type="number" name="age" value="<?= htmlspecialchars($_POST['age'] ?? '') ?>" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300" required>
                </div>
            </div>

            <div>
                <label class="block font-semibold mb-1 text-gray-700 text-sm">Family History of Diabetes</label>
                <select name="family_history" class="w-full p-2 border rounded focus:ring-2 focus:ring-blue-300">
                    <option value="None" <?= (isset($_POST['family_history']) && $_POST['family_history'] === 'None') ? 'selected' : '' ?>>None</option>
                    <option value="Parent" <?= (isset($_POST['family_history']) && $_POST['family_history'] === 'Parent') ? 'selected' : '' ?>>Parent</option>
                    <option value="Sibling" <?= (isset($_POST['family_history']) && $_POST['family_history'] === 'Sibling') ? 'selected' : '' ?>>Sibling</option>
                    <option value="Both Parents / Siblings" <?= (isset($_POST['family_history']) && $_POST['family_history'] === 'Both Parents / Siblings') ? 'selected' : '' ?>>Both Parents / Siblings</option>
                </select>
            </div>

            <button type="submit" class="w-full bg-teal-500 hover:bg-teal-600 text-white font-bold py-3 px-4 rounded transition-colors mt-6">
                Predict Diabetes
            </button>
        </form>

        <?php if ($error): ?>
            <div class="mt-6 p-4 bg-red-100 border border-red-300 text-red-700 rounded-lg text-center">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($result && isset($result['success']) && $result['success']): ?>
            <?php 
                $isDiabetic = $result['prediction'] === 'Diabetic';
                $bgColor = $isDiabetic ? 'bg-red-50 border-red-200' : 'bg-green-50 border-green-200';
                $textColor = $isDiabetic ? 'text-red-600' : 'text-green-600';
            ?>
            <div class="mt-8 p-6 rounded-lg border text-center shadow-sm <?= $bgColor ?>">
                <h3 class="text-xl font-bold text-gray-800 mb-2">Prediction Result</h3>
                <p class="text-3xl font-black mb-2 <?= $textColor ?>">
                    <?= htmlspecialchars($result['prediction']) ?>
                </p>
                <p class="text-gray-600">Risk Probability: <span class="font-bold text-gray-900"><?= htmlspecialchars($result['risk_score']) ?></span></p>
            </div>
        <?php endif; ?>

    </div>
</body>
</html>