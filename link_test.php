<?php
// Test page to check if links are working properly
echo "<h1>Link Test Page</h1>";
echo "<p>Testing all navigation links...</p>";

echo "<h2>Navigation Tests:</h2>";
echo "<p><a href='index.php'>Homepage (index.php)</a></p>";
echo "<p><a href='register.php'>Registration Page (register.php)</a></p>";
echo "<p><a href='login.php'>Login Page (login.php)</a></p>";
echo "<p><a href='debug.php'>Debug Page (debug.php)</a></p>";
echo "<p><a href='test_register.php'>Test Registration (test_register.php)</a></p>";

echo "<h2>Current Server Info:</h2>";
echo "<p>Current URL: " . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . "</p>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p>Script Path: " . $_SERVER['SCRIPT_FILENAME'] . "</p>";

echo "<h2>File Existence Check:</h2>";
$files_to_check = ['index.php', 'register.php', 'login.php', 'debug.php'];
foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<p>✅ $file exists</p>";
    } else {
        echo "<p>❌ $file NOT found</p>";
    }
}

echo "<h2>JavaScript Test Links:</h2>";
echo "<button onclick='testRegisterLink()'>Test Register Link</button>";
echo "<div id='result'></div>";

echo "<script>
function testRegisterLink() {
    const result = document.getElementById('result');
    result.innerHTML = 'Testing register.php...';
    
    fetch('register.php')
    .then(response => {
        if (response.ok) {
            result.innerHTML = '<p style=\"color: green;\">✅ register.php is accessible!</p>';
        } else {
            result.innerHTML = '<p style=\"color: red;\">❌ register.php returned error: ' + response.status + '</p>';
        }
    })
    .catch(error => {
        result.innerHTML = '<p style=\"color: red;\">❌ Error accessing register.php: ' + error.message + '</p>';
    });
}
</script>";

echo "<hr>";
echo "<h2>Browser Console Check:</h2>";
echo "<p>Please open browser console (F12) and check for any JavaScript errors when clicking links.</p>";
?>
