<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h1>🔍 COMPLETE ASSESSMENT QUESTIONS DEBUG</h1>";
    echo "<style>
        table { border-collapse: collapse; width: 100%; margin: 10px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .highlight { background-color: #fff3cd; }
        .error { background-color: #f8d7da; color: #721c24; }
        .success { background-color: #d4edda; color: #155724; }
        .info { background-color: #d1ecf1; color: #0c5460; }
    </style>";
    
    // 1. Show ALL questions in database
    echo "<h2>1. 📋 ALL QUESTIONS IN DATABASE (including inactive)</h2>";
    $stmt = $pdo->query("
        SELECT id, question_text, category, is_active, created_by, created_at 
        FROM assessment_questions 
        ORDER BY id
    ");
    $all_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Question Text</th><th>Category</th><th>Active</th><th>Created By</th><th>Created At</th></tr>";
    foreach ($all_questions as $q) {
        $class = $q['is_active'] ? '' : 'error';
        echo "<tr class='$class'>";
        echo "<td>" . $q['id'] . "</td>";
        echo "<td>" . htmlspecialchars($q['question_text']) . "</td>";
        echo "<td>" . htmlspecialchars($q['category']) . "</td>";
        echo "<td>" . ($q['is_active'] ? '✅ YES' : '❌ NO') . "</td>";
        echo "<td>" . $q['created_by'] . "</td>";
        echo "<td>" . $q['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<p><strong>Total questions found: " . count($all_questions) . "</strong></p>";
    
    // 2. Show choices for each question
    echo "<h2>2. 🎯 CHOICES FOR EACH QUESTION</h2>";
    foreach ($all_questions as $q) {
        echo "<h3>Question ID {$q['id']}: \"" . htmlspecialchars($q['question_text']) . "\"</h3>";
        
        $stmt = $pdo->prepare("
            SELECT id, choice_text, choice_value, is_active 
            FROM question_choices 
            WHERE question_id = ? 
            ORDER BY choice_value
        ");
        $stmt->execute([$q['id']]);
        $choices = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($choices)) {
            echo "<div class='error'>❌ NO CHOICES FOUND! This question will NOT appear in assessment.</div>";
        } else {
            echo "<table style='width: 60%;'>";
            echo "<tr><th>Choice ID</th><th>Choice Text</th><th>Value</th><th>Active</th></tr>";
            foreach ($choices as $choice) {
                $class = $choice['is_active'] ? 'success' : 'error';
                echo "<tr class='$class'>";
                echo "<td>" . $choice['id'] . "</td>";
                echo "<td>" . htmlspecialchars($choice['choice_text']) . "</td>";
                echo "<td>" . $choice['choice_value'] . "</td>";
                echo "<td>" . ($choice['is_active'] ? '✅' : '❌') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        echo "<hr>";
    }
    
    // 3. Test the EXACT assessment query
    echo "<h2>3. 🧪 TESTING EXACT ASSESSMENT QUERY</h2>";
    $assessment_query = "
        SELECT q.id, q.question_text, q.category,
               GROUP_CONCAT(
                   CONCAT(c.id, ':', c.choice_text, ':', c.choice_value) 
                   SEPARATOR '|'
               ) as choices
        FROM assessment_questions q
        LEFT JOIN question_choices c ON q.id = c.question_id AND c.is_active = 1
        WHERE q.is_active = 1
        GROUP BY q.id, q.question_text, q.category
        HAVING choices IS NOT NULL AND choices != ''
        ORDER BY q.id ASC
    ";
    
    echo "<div class='info'><strong>Query being used:</strong><br><pre>" . htmlspecialchars($assessment_query) . "</pre></div>";
    
    $stmt = $pdo->query($assessment_query);
    $assessment_questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Questions that WILL appear in assessment: <strong>" . count($assessment_questions) . "</strong></h3>";
    
    if (empty($assessment_questions)) {
        echo "<div class='error'>❌ NO QUESTIONS WILL APPEAR IN ASSESSMENT!</div>";
    } else {
        echo "<table>";
        echo "<tr><th>ID</th><th>Question Text</th><th>Category</th><th>Choices Data</th></tr>";
        foreach ($assessment_questions as $q) {
            echo "<tr>";
            echo "<td>" . $q['id'] . "</td>";
            echo "<td>" . htmlspecialchars($q['question_text']) . "</td>";
            echo "<td>" . htmlspecialchars($q['category']) . "</td>";
            echo "<td style='font-size: 0.8em;'>" . htmlspecialchars($q['choices']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 4. Find missing questions
    echo "<h2>4. 🔍 QUESTIONS NOT APPEARING IN ASSESSMENT</h2>";
    $active_questions = array_filter($all_questions, function($q) { return $q['is_active']; });
    $assessment_ids = array_column($assessment_questions, 'id');
    
    $missing_questions = array_filter($active_questions, function($q) use ($assessment_ids) {
        return !in_array($q['id'], $assessment_ids);
    });
    
    if (empty($missing_questions)) {
        echo "<div class='success'>✅ All active questions are appearing in assessment!</div>";
    } else {
        echo "<div class='error'>❌ These active questions are NOT appearing in assessment:</div>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Question Text</th><th>Reason</th></tr>";
        foreach ($missing_questions as $q) {
            // Check why it's missing
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM question_choices WHERE question_id = ? AND is_active = 1");
            $stmt->execute([$q['id']]);
            $choice_count = $stmt->fetch()['count'];
            
            $reason = $choice_count == 0 ? "No active choices" : "Unknown";
            
            echo "<tr>";
            echo "<td>" . $q['id'] . "</td>";
            echo "<td>" . htmlspecialchars($q['question_text']) . "</td>";
            echo "<td class='error'>" . $reason . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 5. Check for duplicates
    echo "<h2>5. 🔄 DUPLICATE QUESTIONS CHECK</h2>";
    $stmt = $pdo->query("
        SELECT question_text, GROUP_CONCAT(id ORDER BY id) as ids, COUNT(*) as count
        FROM assessment_questions 
        WHERE is_active = 1 
        GROUP BY question_text 
        HAVING count > 1
        ORDER BY count DESC
    ");
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($duplicates)) {
        echo "<div class='success'>✅ No duplicate questions found!</div>";
    } else {
        echo "<div class='error'>❌ Found duplicate questions:</div>";
        echo "<table>";
        echo "<tr><th>Question Text</th><th>Question IDs</th><th>Count</th><th>Action</th></tr>";
        foreach ($duplicates as $dup) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($dup['question_text']) . "</td>";
            echo "<td>" . $dup['ids'] . "</td>";
            echo "<td>" . $dup['count'] . "</td>";
            echo "<td><a href='?remove_duplicates=" . urlencode($dup['question_text']) . "' onclick='return confirm(\"Remove duplicates?\")'>Remove Duplicates</a></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // 6. Handle duplicate removal
    if (isset($_GET['remove_duplicates'])) {
        $question_text = $_GET['remove_duplicates'];
        echo "<h3>🧹 Removing duplicates for: " . htmlspecialchars($question_text) . "</h3>";
        
        $stmt = $pdo->prepare("SELECT id FROM assessment_questions WHERE question_text = ? AND is_active = 1 ORDER BY id");
        $stmt->execute([$question_text]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (count($ids) > 1) {
            $keep_id = array_shift($ids); // Keep the first one
            echo "<p>Keeping question ID: $keep_id</p>";
            echo "<p>Deactivating question IDs: " . implode(', ', $ids) . "</p>";
            
            foreach ($ids as $id) {
                $stmt = $pdo->prepare("UPDATE assessment_questions SET is_active = 0 WHERE id = ?");
                $stmt->execute([$id]);
            }
            echo "<div class='success'>✅ Duplicates removed! <a href='comprehensive_debug.php'>Refresh page</a></div>";
        }
    }
    
    // 7. Auto-fix button
    echo "<h2>6. 🛠️ AUTO-FIX OPTIONS</h2>";
    echo "<a href='?add_choices=1' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Add Default Choices to Questions Without Choices</a>";
    echo "<a href='comprehensive_debug.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Refresh Debug</a>";
    echo "<a href='assessment.php' style='background: #17a2b8; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin: 5px;'>Test Assessment</a>";
    
    // Handle auto-fix
    if (isset($_GET['add_choices'])) {
        echo "<h3>🔧 Adding default choices to questions without choices...</h3>";
        
        foreach ($missing_questions as $q) {
            echo "<p>Adding choices to question ID {$q['id']}: " . htmlspecialchars($q['question_text']) . "</p>";
            
            $default_choices = [
                ['text' => 'Strongly Agree', 'value' => 5],
                ['text' => 'Agree', 'value' => 4],
                ['text' => 'Neutral', 'value' => 3],
                ['text' => 'Disagree', 'value' => 2],
                ['text' => 'Strongly Disagree', 'value' => 1]
            ];
            
            $stmt = $pdo->prepare("INSERT INTO question_choices (question_id, choice_text, choice_value, is_active) VALUES (?, ?, ?, 1)");
            foreach ($default_choices as $choice) {
                $stmt->execute([$q['id'], $choice['text'], $choice['value']]);
            }
        }
        echo "<div class='success'>✅ Default choices added! <a href='comprehensive_debug.php'>Refresh to see changes</a></div>";
    }
    
} catch (PDOException $e) {
    echo "<div class='error'>Database error: " . $e->getMessage() . "</div>";
}
?>
