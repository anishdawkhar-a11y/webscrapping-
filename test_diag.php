<?php
echo "<h1>PriceCompare — Scraper Diagnostics</h1>";

// 1. Basic Info
echo "<h3>1. Environment Info</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Current Directory: " . __DIR__ . "<br>";
echo "Running as User: " . get_current_user() . "<br>";

// 2. Python Check
echo "<h3>2. Python Check</h3>";
$pyVer = shell_exec("python --version 2>&1");
echo "Standard 'python' command: " . ($pyVer ?: "Not found or no output") . "<br>";

$storePyPath = "C:\\Users\\anish\\AppData\\Local\\Microsoft\\WindowsApps\\python.exe";
if (file_exists($storePyPath)) {
    echo "Store Python exists at: $storePyPath<br>";
    $storePyVer = shell_exec("$storePyPath --version 2>&1");
    echo "Store 'python.exe' command: " . ($storePyVer ?: "Permission denied or no output") . "<br>";
} else {
    echo "Store Python NOT found at expected path: $storePyPath<br>";
}

// 3. Scrapper.py Check
echo "<h3>3. Scrapper.py Check</h3>";
$scraperFile = __DIR__ . DIRECTORY_SEPARATOR . "scrapper.py";
if (file_exists($scraperFile)) {
    echo "Scrapper.py found: $scraperFile<br>";
    echo "Size: " . filesize($scraperFile) . " bytes<br>";
} else {
    echo "Scrapper.py NOT found at: $scraperFile<br>";
}

// 4. Test Run
echo "<h3>4. Test Run (apple)</h3>";
$cmd = "python " . escapeshellarg($scraperFile) . " apple 2>&1";
echo "Executing: $cmd <br>";
$output = shell_exec($cmd);
echo "<pre>Output:\n" . htmlspecialchars($output) . "</pre>";

if (strpos($output, '{') !== false) {
    echo "<p style='color:green'>Success! Scraper is returning JSON.</p>";
} else {
    echo "<p style='color:red'>Failure. No JSON detected.</p>";
}
?>
