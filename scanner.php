<?php
session_start();
// Database configuration
$host = 'localhost';
$dbname = 'skywing_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>SkyWings | QR Code Scanner</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- HTML5 QR Code Library -->
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 1rem;
        }

        /* Simple Header */
        .header {
            text-align: center;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .logo {
            font-size: 2.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #fff, #ffd89b);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .logo span {
            font-size: 1rem;
            display: block;
            color: rgba(255,255,255,0.8);
            background: none;
            -webkit-background-clip: unset;
            background-clip: unset;
            margin-top: 0.3rem;
        }

        /* Main Scanner Container */
        .scanner-container {
            max-width: 550px;
            margin: 0 auto;
        }

        .scanner-card {
            background: white;
            border-radius: 2rem;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .scanner-title {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .scanner-title h2 {
            font-size: 1.6rem;
            color: #0a2540;
            margin-bottom: 0.5rem;
        }

        .scanner-title p {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .scanner-tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 0.5rem;
        }

        .scanner-tab {
            flex: 1;
            padding: 0.7rem;
            background: none;
            border: none;
            font-weight: 600;
            cursor: pointer;
            color: #6b7280;
            transition: 0.3s;
            border-radius: 50px;
            font-size: 1rem;
        }

        .scanner-tab.active {
            background: #ffb347;
            color: #0a2540;
        }

        .scanner-content {
            display: none;
        }

        .scanner-content.active {
            display: block;
        }

        #qr-reader {
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            border: 2px solid #ffb347;
            border-radius: 1rem;
            overflow: hidden;
        }

        .upload-area {
            border: 2px dashed #ffb347;
            border-radius: 1rem;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: 0.3s;
            background: #f8f9fa;
        }

        .upload-area:hover {
            background: #fef9e7;
            border-color: #ff8c00;
        }

        .upload-area i {
            font-size: 3rem;
            color: #ffb347;
            margin-bottom: 1rem;
        }

        .upload-area p {
            color: #6b7280;
        }

        #file-input {
            display: none;
        }

        .scan-result {
            margin-top: 1.5rem;
            padding: 1rem;
            background: #f0fdf4;
            border-radius: 1rem;
            display: none;
            border-left: 4px solid #27ae60;
        }

        .scan-result.show {
            display: block;
        }

        .scan-result h4 {
            color: #27ae60;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .scan-result pre {
            background: white;
            padding: 1rem;
            border-radius: 0.5rem;
            overflow-x: auto;
            font-size: 0.8rem;
            white-space: pre-wrap;
            word-break: break-all;
            font-family: monospace;
            max-height: 300px;
            overflow-y: auto;
            border: 1px solid #e5e7eb;
        }

        .btn-copy {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 0.5rem;
            transition: 0.3s;
        }

        .btn-copy:hover {
            transform: scale(1.02);
        }

        .btn-clear {
            background: #95a5a6;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 2rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 0.5rem;
            margin-left: 0.5rem;
            transition: 0.3s;
        }

        .btn-clear:hover {
            background: #7f8c8d;
        }

        .toast-message {
            position: fixed;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            background: #1e293b;
            color: white;
            padding: 0.8rem 1.8rem;
            border-radius: 60px;
            font-weight: 500;
            opacity: 0;
            transition: 0.3s;
            z-index: 1100;
            white-space: nowrap;
        }

        .toast-show {
            opacity: 1;
        }

        .footer {
            text-align: center;
            margin-top: 2rem;
            color: rgba(255,255,255,0.6);
            font-size: 0.8rem;
        }

        @media (max-width: 680px) {
            .scanner-card {
                padding: 1.5rem;
            }
            .toast-message {
                white-space: normal;
                width: 90%;
                text-align: center;
            }
            .scanner-tab {
                font-size: 0.9rem;
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="logo">
            ✈️ SKYWINGS AIRLINE
            <span>QR Code Scanner</span>
        </div>
    </div>

    <div class="scanner-container">
        <div class="scanner-card">
            <div class="scanner-title">
                <h2><i class="fas fa-qrcode"></i> Scan QR Code</h2>
                <p>Scan boarding pass QR code to verify booking details</p>
            </div>

            <div class="scanner-tabs">
                <button class="scanner-tab active" data-tab="camera">📷 Camera</button>
                <button class="scanner-tab" data-tab="upload">🖼️ Upload Image</button>
            </div>

            <!-- Camera Scan Tab -->
            <div class="scanner-content active" id="camera-tab">
                <div id="qr-reader"></div>
                <div id="qr-reader-results" class="scan-result"></div>
            </div>

            <!-- Upload Image Tab -->
            <div class="scanner-content" id="upload-tab">
                <div class="upload-area" onclick="document.getElementById('file-input').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click to upload QR Code image</p>
                    <p style="font-size:0.8rem; color:#6b7280;">Supports PNG, JPG, JPEG</p>
                </div>
                <input type="file" id="file-input" accept="image/*">
                <div id="upload-result" class="scan-result"></div>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>Scan QR Code from your boarding pass</p>
    </div>

    <div id="toastMsg" class="toast-message">✨ Message</div>

    <script>
        let html5QrCode;
        let isScanning = false;

        function showToast(message, isError = false) {
            const toast = document.getElementById('toastMsg');
            toast.textContent = message;
            toast.style.background = isError ? '#e74c3c' : '#27ae60';
            toast.classList.add('toast-show');
            setTimeout(() => toast.classList.remove('toast-show'), 3000);
        }

        // Initialize QR Code Scanner
        function initQrScanner() {
            if (isScanning) {
                return;
            }
            
            const readerElement = document.getElementById('qr-reader');
            if (!readerElement) return;
            
            readerElement.innerHTML = '';
            
            html5QrCode = new Html5Qrcode("qr-reader");
            const qrCodeSuccessCallback = (decodedText, decodedResult) => {
                console.log(`Scan result: ${decodedText}`);
                displayScanResult(decodedText, 'qr-reader-results');
                // Stop scanning after successful scan
                if (html5QrCode) {
                    html5QrCode.stop().catch(err => console.log('Stop error:', err));
                    isScanning = false;
                }
            };
            
            const config = { fps: 10, qrbox: { width: 250, height: 250 } };
            
            html5QrCode.start({ facingMode: "environment" }, config, qrCodeSuccessCallback)
                .then(() => {
                    isScanning = true;
                    console.log("Scanner started successfully");
                })
                .catch(err => {
                    console.log("Unable to start scanning:", err);
                    showToast("Camera access denied. Please use Upload option.", true);
                });
        }

        // Stop scanner
        function stopScanner() {
            if (html5QrCode && isScanning) {
                html5QrCode.stop().catch(err => console.log('Stop error:', err));
                isScanning = false;
            }
        }

        // Display scan result
        function displayScanResult(decodedText, resultDivId) {
            const resultDiv = document.getElementById(resultDivId);
            resultDiv.classList.add('show');
            
            // Try to parse as JSON and format nicely
            let formattedText = decodedText;
            try {
                const jsonData = JSON.parse(decodedText);
                formattedText = JSON.stringify(jsonData, null, 2);
            } catch(e) {
                // Not JSON, keep as is
                formattedText = decodedText;
            }
            
            // Extract booking reference if present
            let bookingRef = '';
            const refMatch = decodedText.match(/Booking Reference:\s*([A-Z0-9]+)/i);
            if (refMatch) bookingRef = refMatch[1];
            
            resultDiv.innerHTML = `
                <h4><i class="fas fa-check-circle"></i> Scan Successful!</h4>
                ${bookingRef ? `<p><strong>📌 Booking Reference:</strong> ${bookingRef}</p>` : ''}
                <pre>${escapeHtml(formattedText)}</pre>
                <div style="display: flex; gap: 0.5rem; justify-content: center; flex-wrap: wrap;">
                    <button onclick="copyToClipboard('${escapeHtml(decodedText).replace(/'/g, "\\'")}')" class="btn-copy">
                        <i class="fas fa-copy"></i> Copy to Clipboard
                    </button>
                    <button onclick="clearResult('${resultDivId}')" class="btn-clear">
                        <i class="fas fa-trash-alt"></i> Clear
                    </button>
                    <button onclick="restartScanner()" class="btn-clear" style="background:#ffb347; color:#0a2540;">
                        <i class="fas fa-camera"></i> Scan Again
                    </button>
                </div>
            `;
            
            showToast('✅ QR Code scanned successfully!', false);
        }

        // Restart scanner
        function restartScanner() {
            clearResult('qr-reader-results');
            stopScanner();
            setTimeout(() => initQrScanner(), 500);
        }

        // Clear result
        function clearResult(resultDivId) {
            const resultDiv = document.getElementById(resultDivId);
            resultDiv.classList.remove('show');
            resultDiv.innerHTML = '';
        }

        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Upload image QR scan
        function uploadQrScan(file) {
            const resultDiv = document.getElementById('upload-result');
            resultDiv.classList.remove('show');
            
            const html5QrCodeScanner = new Html5Qrcode("upload-result");
            const imageFile = file;
            
            html5QrCodeScanner.scanFile(imageFile, true)
                .then(decodedText => {
                    console.log(`Upload scan result: ${decodedText}`);
                    displayScanResult(decodedText, 'upload-result');
                    showToast('✅ QR Code from image scanned successfully!', false);
                })
                .catch(err => {
                    console.log(`Error scanning file: ${err}`);
                    resultDiv.classList.add('show');
                    resultDiv.innerHTML = `
                        <h4><i class="fas fa-exclamation-triangle"></i> Scan Failed</h4>
                        <p>Could not read QR Code from this image. Please try another image.</p>
                        <button onclick="clearResult('upload-result')" class="btn-clear">
                            <i class="fas fa-trash-alt"></i> Clear
                        </button>
                    `;
                    showToast('❌ Could not read QR Code from image', true);
                });
        }

        // Copy to clipboard function
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                showToast('✅ Copied to clipboard!', false);
            }).catch(() => {
                showToast('❌ Failed to copy', true);
            });
        }

        // Tab switching for scanner
        document.querySelectorAll('.scanner-tab').forEach(tab => {
            tab.addEventListener('click', () => {
                document.querySelectorAll('.scanner-tab').forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                
                const tabId = tab.getAttribute('data-tab');
                document.querySelectorAll('.scanner-content').forEach(content => {
                    content.classList.remove('active');
                });
                document.getElementById(`${tabId}-tab`).classList.add('active');
                
                if (tabId === 'camera') {
                    setTimeout(() => initQrScanner(), 100);
                } else {
                    stopScanner();
                }
            });
        });

        // Handle file upload
        const fileInput = document.getElementById('file-input');
        if (fileInput) {
            fileInput.addEventListener('change', (e) => {
                if (e.target.files && e.target.files[0]) {
                    uploadQrScan(e.target.files[0]);
                    fileInput.value = ''; // Reset file input
                }
            });
        }

        // Initialize scanner on page load
        setTimeout(() => initQrScanner(), 500);
        
        // Clean up on page unload
        window.addEventListener('beforeunload', () => {
            stopScanner();
        });

        // Make functions globally available
        window.copyToClipboard = copyToClipboard;
        window.clearResult = clearResult;
        window.restartScanner = restartScanner;
    </script>
</body>
</html>