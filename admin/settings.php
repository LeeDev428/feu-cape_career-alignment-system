<?php
require_once '../config.php';

$current_page = 'settings';
$page_title = 'System Settings';
$page_subtitle = 'Configure system preferences and options';

ob_start();
?>

<div class="settings-section">
    <h2><i class="fas fa-cog"></i> System Settings</h2>
    <p>This page is under construction. Settings features will be available soon.</p>
    
    <div class="coming-soon">
        <i class="fas fa-sliders-h"></i>
        <h3>Coming Soon</h3>
        <ul>
            <li>Assessment timing settings</li>
            <li>Email notification preferences</li>
            <li>System maintenance options</li>
            <li>Backup and restore</li>
            <li>User permission settings</li>
            <li>Site configuration</li>
        </ul>
    </div>
</div>

<style>
.coming-soon {
    background: #f8f9fa;
    padding: 2rem;
    border-radius: 10px;
    text-align: center;
    margin-top: 2rem;
}

.coming-soon i {
    font-size: 3rem;
    color: #3498db;
    margin-bottom: 1rem;
}

.coming-soon h3 {
    color: #2c3e50;
    margin-bottom: 1rem;
}

.coming-soon ul {
    text-align: left;
    display: inline-block;
    color: #7f8c8d;
}

.coming-soon li {
    margin-bottom: 0.5rem;
}
</style>

<?php
$content = ob_get_clean();
include 'layout.php';
?>
            </div>
        </main>
    </div>
</body>
</html>
