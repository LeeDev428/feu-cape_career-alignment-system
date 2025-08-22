<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Navigation</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }
        .debug-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .test-link {
            display: block;
            margin: 10px 0;
            padding: 10px;
            background: #4CAF50;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            text-align: center;
        }
        .test-link:hover {
            background: #45a049;
        }
        .info {
            background: #e3f2fd;
            padding: 10px;
            border-radius: 4px;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="debug-container">
        <h1>🔧 Navigation Debug Page</h1>
        
        <div class="info">
            <strong>Current URL:</strong> <?php echo $_SERVER['REQUEST_URI']; ?><br>
            <strong>Document Root:</strong> <?php echo $_SERVER['DOCUMENT_ROOT']; ?><br>
            <strong>Script Name:</strong> <?php echo $_SERVER['SCRIPT_NAME']; ?>
        </div>

        <h2>Test Links:</h2>
        <a href="index.php" class="test-link">Go to Index.php</a>
        <a href="./index.php" class="test-link">Go to ./Index.php</a>
        <a href="register.php" class="test-link">Go to Register.php</a>
        <a href="./register.php" class="test-link">Go to ./Register.php</a>
        <a href="dashboard.php" class="test-link">Go to Dashboard.php</a>
        
        <h2>File Existence Check:</h2>
        <div class="info">
            <strong>index.php exists:</strong> <?php echo file_exists('index.php') ? '✅ Yes' : '❌ No'; ?><br>
            <strong>register.php exists:</strong> <?php echo file_exists('register.php') ? '✅ Yes' : '❌ No'; ?><br>
            <strong>dashboard.php exists:</strong> <?php echo file_exists('dashboard.php') ? '✅ Yes' : '❌ No'; ?><br>
        </div>

        <h2>Session Info:</h2>
        <div class="info">
            <?php
            session_start();
            if (empty($_SESSION)) {
                echo "No session data";
            } else {
                echo "<pre>";
                print_r($_SESSION);
                echo "</pre>";
            }
            ?>
        </div>

        <h2>JavaScript Test:</h2>
        <button onclick="testJS()" style="padding: 10px 20px; background: #2196F3; color: white; border: none; border-radius: 4px; cursor: pointer;">
            Test JavaScript Navigation
        </button>
        
        <div id="result" style="margin-top: 10px; padding: 10px; background: #fff3cd; border-radius: 4px; display: none;"></div>
    </div>

    <script>
        function testJS() {
            const result = document.getElementById('result');
            result.style.display = 'block';
            result.innerHTML = '<strong>JavaScript Test:</strong><br>' +
                              'Current Location: ' + window.location.href + '<br>' +
                              'Attempting to navigate to register.php...';
            
            setTimeout(() => {
                window.location.href = './register.php';
            }, 2000);
        }
    </script>
</body>
</html>
