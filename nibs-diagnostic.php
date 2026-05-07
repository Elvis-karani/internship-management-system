<!DOCTYPE html>
<?php
// ============================================================
//  nibs_diagnostic.php
//  Drop this file in the same folder as dashboard.php and
//  open it in your browser: http://localhost/nibs_diagnostic.php
//  It will tell you exactly what is broken.
// ============================================================

// Force error display ON
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$results = [];
$pass = '✅';
$fail = '❌';
$warn = '⚠️';

// ── TEST 1: PHP Version
$phpVersion = phpversion();
$results[] = [
    'label' => 'PHP Version',
    'status' => version_compare($phpVersion, '7.4', '>=') ? $pass : $warn,
    'detail' => "Running PHP $phpVersion " . (version_compare($phpVersion, '7.4', '>=') ? '(OK)' : '— Upgrade recommended (7.4+)')
];

// ── TEST 2: session_start() — check for output before headers
ob_start();
session_start();
$sessionOutput = ob_get_clean();
$results[] = [
    'label' => 'session_start()',
    'status' => empty($sessionOutput) ? $pass : $fail,
    'detail' => empty($sessionOutput)
        ? 'No output before session_start() — OK'
        : 'Output detected before session_start(): ' . htmlspecialchars($sessionOutput) . ' — This will break JS!'
];

// ── TEST 3: db.php exists
$dbPath = __DIR__ . '/db.php';
$results[] = [
    'label' => 'db.php file exists',
    'status' => file_exists($dbPath) ? $pass : $fail,
    'detail' => file_exists($dbPath)
        ? 'db.php found at: ' . $dbPath
        : 'db.php NOT found at: ' . $dbPath . ' — Check the file path!'
];

// ── TEST 4: db.php loads without fatal errors
if (file_exists($dbPath)) {
    ob_start();
    $dbLoadError = null;
    try {
        include $dbPath;
        $dbOutput = ob_get_clean();
    } catch (Throwable $e) {
        $dbOutput = ob_get_clean();
        $dbLoadError = $e->getMessage();
    }

    $results[] = [
        'label' => 'db.php loads cleanly',
        'status' => (empty($dbOutput) && !$dbLoadError) ? $pass : $fail,
        'detail' => $dbLoadError
            ? 'Fatal error in db.php: ' . htmlspecialchars($dbLoadError)
            : (empty($dbOutput)
                ? 'db.php loaded with no stray output — OK'
                : 'db.php is printing output: [' . htmlspecialchars($dbOutput) . '] — Remove any echo/whitespace from db.php!')
    ];

    // ── TEST 5: $conn variable exists after db.php
    $results[] = [
        'label' => '$conn variable set',
        'status' => isset($conn) ? $pass : $fail,
        'detail' => isset($conn)
            ? '$conn is set after including db.php — OK'
            : '$conn is NOT set — Your db.php may not be assigning the connection to $conn'
    ];

    // ── TEST 6: MySQL connection is valid
    if (isset($conn)) {
        $connOk = ($conn instanceof mysqli) ? !$conn->connect_error : (is_resource($conn) && mysqli_ping($conn));
        $connErr = ($conn instanceof mysqli) ? $conn->connect_error : mysqli_error($conn);
        $results[] = [
            'label' => 'MySQL connection valid',
            'status' => $connOk ? $pass : $fail,
            'detail' => $connOk
                ? 'Connected to MySQL successfully — OK'
                : 'MySQL connection FAILED: ' . htmlspecialchars($connErr ?? 'Unknown error') . ' — Check credentials in db.php'
        ];

        // ── TEST 7: Required tables exist
        if ($connOk) {
            $required_tables = ['students', 'internships', 'applications', 'documents', 'evaluations'];
            $tables_result = mysqli_query($conn, "SHOW TABLES");
            $existing_tables = [];
            if ($tables_result) {
                while ($row = mysqli_fetch_array($tables_result)) {
                    $existing_tables[] = strtolower($row[0]);
                }
            }
            foreach ($required_tables as $table) {
                $exists = in_array(strtolower($table), $existing_tables);
                $results[] = [
                    'label' => "Table: `$table`",
                    'status' => $exists ? $pass : $fail,
                    'detail' => $exists
                        ? "`$table` table exists — OK"
                        : "`$table` table is MISSING — Run your SQL schema to create it"
                ];
            }

            // ── TEST 8: Check column structure of key tables
            $col_checks = [
                'students'     => ['id', 'username', 'adm_no', 'email', 'password', 'programme', 'year_of_study', 'phone'],
                'applications' => ['id', 'adm_no', 'company', 'position', 'status', 'date_applied'],
                'evaluations'  => ['id', 'adm_no', 'eval_title', 'evaluated_by', 'score', 'eval_date', 'comments'],
                'documents'    => ['id', 'adm_no', 'file_name', 'uploaded_at'],
                'internships'  => ['id', 'company', 'title', 'location', 'type', 'deadline', 'description'],
            ];

            foreach ($col_checks as $table => $expected_cols) {
                if (!in_array(strtolower($table), $existing_tables)) continue;
                $col_res = mysqli_query($conn, "DESCRIBE `$table`");
                $actual_cols = [];
                if ($col_res) {
                    while ($col = mysqli_fetch_assoc($col_res)) {
                        $actual_cols[] = strtolower($col['Field']);
                    }
                }
                $missing_cols = array_diff($expected_cols, $actual_cols);
                $results[] = [
                    'label' => "`$table` columns",
                    'status' => empty($missing_cols) ? $pass : $warn,
                    'detail' => empty($missing_cols)
                        ? "All expected columns present in `$table` — OK"
                        : "Missing columns in `$table`: " . implode(', ', $missing_cols) . " — These may cause query errors"
                ];
            }

            // ── TEST 9: admins table (for admin dashboard)
            $admins_exists = in_array('admins', $existing_tables);
            $results[] = [
                'label' => 'Table: `admins`',
                'status' => $admins_exists ? $pass : $warn,
                'detail' => $admins_exists
                    ? '`admins` table exists — OK'
                    : '`admins` table is MISSING — Admin login will not work. Create it or check your schema.'
            ];

            // ── TEST 10: uploads directory
            $uploadsDir = __DIR__ . '/uploads';
            $uploadsExists   = is_dir($uploadsDir);
            $uploadsWritable = $uploadsExists && is_writable($uploadsDir);
            $results[] = [
                'label' => '/uploads/ directory',
                'status' => $uploadsWritable ? $pass : ($uploadsExists ? $warn : $fail),
                'detail' => $uploadsWritable
                    ? '/uploads/ exists and is writable — OK'
                    : ($uploadsExists
                        ? '/uploads/ exists but is NOT writable — chmod 755 or 775'
                        : '/uploads/ directory does NOT exist — Create it: mkdir uploads')
            ];
        }
    }
}

// ── TEST 11: Check dashboard.php for BOM or whitespace before <?php
$dashPath = __DIR__ . '/dashboard.php';
if (file_exists($dashPath)) {
    $dashContent = file_get_contents($dashPath, false, null, 0, 10);
    $bom = (substr($dashContent, 0, 3) === "\xEF\xBB\xBF");
    $leadingSpace = (!$bom && ltrim($dashContent) !== $dashContent);
    $results[] = [
        'label' => 'dashboard.php — no BOM/whitespace',
        'status' => (!$bom && !$leadingSpace) ? $pass : $fail,
        'detail' => $bom
            ? 'BOM (Byte Order Mark) detected at start of dashboard.php! Save the file as UTF-8 WITHOUT BOM in your editor.'
            : ($leadingSpace
                ? 'Whitespace/newline detected before <?php in dashboard.php — Remove it!'
                : 'No BOM or leading whitespace detected — OK')
    ];
}

// ── TEST 12: PHP output buffering
$bufferingOn = ob_get_level() > 0;
$results[] = [
    'label' => 'Output buffering',
    'status' => $bufferingOn ? $pass : $warn,
    'detail' => $bufferingOn
        ? 'Output buffering is active — OK (helps catch accidental output)'
        : 'Output buffering is OFF — Consider adding ob_start() at top of dashboard.php as a safety net'
];

?>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NIBS — PHP Diagnostic</title>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&display=swap" rel="stylesheet"/>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Outfit', sans-serif; background: #f5f3f0; color: #1a1a2e; padding: 30px 16px; }
    .container { max-width: 780px; margin: 0 auto; }
    h1 { font-size: 1.6rem; font-weight: 700; color: #1a3a8f; margin-bottom: 6px; }
    .subtitle { font-size: .88rem; color: #6b7280; margin-bottom: 28px; }
    .card { background: #fff; border-radius: 12px; border: 1px solid #e8e5e1; box-shadow: 0 2px 12px rgba(0,0,0,.06); overflow: hidden; margin-bottom: 24px; }
    .card-header { background: #1a3a8f; color: #fff; padding: 14px 20px; font-weight: 700; font-size: .9rem; letter-spacing: .5px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #f5f3f0; padding: 10px 16px; text-align: left; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1.2px; color: #6b7280; border-bottom: 1px solid #e8e5e1; }
    td { padding: 13px 16px; font-size: .85rem; border-bottom: 1px solid #f0ede9; vertical-align: top; }
    tr:last-child td { border-bottom: none; }
    tr:hover td { background: rgba(26,58,143,.02); }
    .status { font-size: 1.1rem; text-align: center; }
    .detail { color: #4b5563; line-height: 1.6; }
    .detail code { background: #f5f3f0; border: 1px solid #e8e5e1; border-radius: 4px; padding: 1px 6px; font-size: .8rem; font-family: monospace; color: #cc2200; }
    .summary { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 24px; }
    .summary-box { flex: 1; min-width: 140px; background: #fff; border-radius: 10px; border: 1px solid #e8e5e1; padding: 16px 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,.05); }
    .summary-box .num { font-size: 2rem; font-weight: 700; line-height: 1; }
    .summary-box .lbl { font-size: .75rem; color: #6b7280; margin-top: 4px; }
    .num.green { color: #059669; }
    .num.red   { color: #cc2200; }
    .num.amber { color: #d97706; }
    .fix-box { background: #fff; border-radius: 12px; border: 1px solid #e8e5e1; box-shadow: 0 2px 12px rgba(0,0,0,.06); padding: 20px 24px; }
    .fix-box h2 { font-size: 1rem; font-weight: 700; color: #cc2200; margin-bottom: 14px; }
    .fix-item { background: #fef2f2; border-left: 3px solid #cc2200; border-radius: 6px; padding: 12px 14px; margin-bottom: 10px; font-size: .85rem; line-height: 1.7; }
    .fix-item strong { display: block; color: #1a1a2e; margin-bottom: 4px; }
    .all-good { background: #f0fdf4; border-left: 3px solid #059669; border-radius: 6px; padding: 14px 18px; font-size: .9rem; color: #065f46; font-weight: 600; }
  </style>
</head>
<body>
<div class="container">
  <h1>🔍 NIBS Portal — PHP Diagnostic</h1>
  <p class="subtitle">Run this file on your localhost to identify exactly what is breaking dashboard.php</p>

  <?php
  $total  = count($results);
  $passed = count(array_filter($results, fn($r) => $r['status'] === $pass));
  $failed = count(array_filter($results, fn($r) => $r['status'] === $fail));
  $warned = count(array_filter($results, fn($r) => $r['status'] === $warn));
  ?>

  <!-- Summary -->
  <div class="summary">
    <div class="summary-box"><div class="num green"><?= $passed ?></div><div class="lbl">Passed</div></div>
    <div class="summary-box"><div class="num red"><?= $failed ?></div><div class="lbl">Failed</div></div>
    <div class="summary-box"><div class="num amber"><?= $warned ?></div><div class="lbl">Warnings</div></div>
    <div class="summary-box"><div class="num"><?= $total ?></div><div class="lbl">Total Checks</div></div>
  </div>

  <!-- Results Table -->
  <div class="card">
    <div class="card-header">Diagnostic Results</div>
    <table>
      <thead><tr><th>Status</th><th>Check</th><th>Detail</th></tr></thead>
      <tbody>
        <?php foreach ($results as $r): ?>
        <tr>
          <td class="status"><?= $r['status'] ?></td>
          <td><strong><?= htmlspecialchars($r['label']) ?></strong></td>
          <td class="detail"><?= $r['detail'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Fix Suggestions -->
  <?php
  $failures = array_filter($results, fn($r) => $r['status'] === $fail);
  $warnings = array_filter($results, fn($r) => $r['status'] === $warn);

  $fixes = [
    'session_start()'           => 'Make sure <code>session_start()</code> is the very first line of dashboard.php — no blank lines, no spaces, no HTML before it.',
    'db.php file exists'        => 'Create a <code>db.php</code> file in the same folder as dashboard.php with your mysqli_connect() credentials.',
    'db.php loads cleanly'      => 'Open db.php and remove any <code>echo</code>, <code>print</code>, or stray whitespace outside of PHP tags.',
    '$conn variable set'        => 'In db.php, make sure the connection is stored as <code>$conn = mysqli_connect(...);</code>',
    'MySQL connection valid'    => 'Check your hostname, username, password, and database name in db.php. Make sure MySQL is running in XAMPP/WAMP.',
    'dashboard.php — no BOM/whitespace' => 'Open dashboard.php in VS Code or Notepad++ → Save As → select <strong>UTF-8 without BOM</strong> encoding.',
  ];

  foreach (['students','internships','applications','documents','evaluations','admins'] as $t) {
    $fixes["Table: `$t`"] = "The <code>$t</code> table doesn't exist. Run your SQL CREATE TABLE script in phpMyAdmin to create it.";
  }
  ?>

  <div class="fix-box">
    <h2>🔧 Action Items</h2>
    <?php if (empty($failures) && empty($warnings)): ?>
    <div class="all-good">🎉 All checks passed! The issue may be in your session logic or login redirect. Make sure you are logged in as admin before accessing dashboard.php.</div>
    <?php else:
      foreach (array_merge($failures, $warnings) as $r):
        $label = $r['label'];
        $fixMsg = $fixes[$label] ?? 'Review the detail above and fix the flagged issue.';
    ?>
    <div class="fix-item">
      <strong><?= $r['status'] ?> <?= htmlspecialchars($label) ?></strong>
      <?= $fixMsg ?>
    </div>
    <?php endforeach; endif; ?>
  </div>

</div>
</body>
</html>