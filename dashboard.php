<?php
// ============================================================
//  student-dashboard.php — NIBS Portal
//  Fixed: session variables, DB queries, panel structure,
//         dynamic profile info, avatar initials
// ============================================================
session_start();
include 'db.php';

// ── 1. SESSION GUARD — redirect to login if not logged in
if (!isset($_SESSION['name']) || !isset($_SESSION['admno'])) {
    header("Location: login.php");
    exit();
}

// ── 2. FETCH LOGGED-IN STUDENT FROM DATABASE
//       Uses $_SESSION['name'] which your login.php sets
$student_name = $_SESSION['name'];
$student_admno = $_SESSION['admno'];

$stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE adm_no = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $student_admno);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);


// Safety: if user not found, logout
if (!$student) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// ── 3. HANDY VARIABLES (used throughout the page)
$student_name  = $student['username'];          // full name from DB
$student_admno = $student['adm_no'];            // admission number
$student_email = $student['email'];             // email
$student_phone = $student['phone']       ?? '—';
$student_prog  = $student['programme']   ?? '—';
$student_year  = $student['year_of_study'] ?? '—';

// Avatar initials — first letters of first two words in name
$name_parts = explode(' ', trim($student_name));
$initials    = strtoupper(substr($name_parts[0], 0, 1));
if (isset($name_parts[1])) $initials .= strtoupper(substr($name_parts[1], 0, 1));

// ── 4. FETCH APPLICATIONS for this student
$apps_result = mysqli_query($conn,
    "SELECT * FROM applications WHERE adm_no='$student_admno' ORDER BY date_applied DESC"
);
$total_apps     = mysqli_num_rows($apps_result);
$apps_result    = mysqli_query($conn, "SELECT * FROM applications WHERE adm_no='$student_admno' ORDER BY date_applied DESC"); // re-run for iteration
// Count by status
$count_approved = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications WHERE adm_no='$student_admno' AND status='Approved'"))['c'];
$count_review   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications WHERE adm_no='$student_admno' AND status='Under Review'"))['c'];
$count_pending  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications WHERE adm_no='$student_admno' AND status='Pending'"))['c'];
$count_rejected = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications WHERE adm_no='$student_admno' AND status='Rejected'"))['c'];
// Recent 4 applications for overview panel
$recent_apps_result = mysqli_query($conn,
    "SELECT * FROM applications WHERE adm_no='$student_admno' ORDER BY date_applied DESC LIMIT 4"
);
// ── 5. FETCH DOCUMENTS for this student
$docs_result = mysqli_query($conn,
    "SELECT * FROM documents WHERE adm_no='$student_admno' ORDER BY uploaded_at DESC"
);
$total_docs = mysqli_num_rows($docs_result);
$docs_result = mysqli_query($conn, "SELECT * FROM documents WHERE adm_no='$student_admno' ORDER BY uploaded_at DESC");

// ── 6. FETCH INTERNSHIPS (all available listings)
$internships_result = mysqli_query($conn, "SELECT * FROM internships ORDER BY deadline ASC");

// ── 8. FETCH EVALUATION for this student
$eval_result = mysqli_query($conn,
    "SELECT * FROM evaluations WHERE adm_no='$student_admno' ORDER BY eval_date DESC LIMIT 1"
);
$evaluation = mysqli_fetch_assoc($eval_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NIBS – <?= htmlspecialchars($student_name) ?>'s Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    :root {
      --black:    #0c0c0e;
      --red:      #cc2200;
      --red2:     #e63000;
      --red-soft: rgba(204,34,0,.08);
      --blue:     #1a3a8f;
      --blue2:    #1e4dbf;
      --blue-soft:rgba(26,58,143,.08);
      --offwhite: #f5f3f0;
      --surface:  #ffffff;
      --border:   #e8e5e1;
      --muted:    #6b7280;
      --dark-txt: #1a1a2e;
      --success:  #059669;
      --warning:  #d97706;
      --sidebar-w:265px;
      --topbar-h: 68px;
      --r:        12px;
      --sh:       0 2px 16px rgba(0,0,0,.07);
      --sh-md:    0 8px 32px rgba(0,0,0,.10);
    }
   *, *::before, *::after { 
      box-sizing: border-box; 
      margin: 0; 
      padding: 0; 
    }
    html {
       scroll-behavior: smooth; 
      }
    body {
      font-family: 'Outfit', sans-serif;
      background: var(--offwhite);
      color: var(--dark-txt);
      display: flex; 
      min-height: 100vh;
      overflow-x: hidden;
    }

    ::-webkit-scrollbar { 
      width: 5px; 
      height: 5px; 
    }
    ::-webkit-scrollbar-track { 
      background: transparent; 
    }
    ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

    /* ═══════════════════════════════
       SIDEBAR
    ═══════════════════════════════ */
    .sidebar {
      width: var(--sidebar-w);
      background:#1a3a8f;
      min-height: 100vh;
      display: flex; flex-direction: column;
      position: fixed; top: 0; left: 0; bottom: 0;
      z-index: 500;
      transition: transform .3s ease;
    }

    .sidebar-brand {
      padding: 22px 20px 18px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.212);
      display: flex; 
      align-items: center; 
      gap: 11px;
    }
    .sidebar-brand img {
      height: 42px; 
      width: auto;
      filter: drop-shadow(0 0 6px rgba(204,34,0,.35));
    }
    .brand-txt strong {
      display: block;
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.05rem; 
      font-weight: 800;
      color: var(--surface); 
      line-height: 1.2;
    }
    .brand-txt span {
      font-size: .6rem; 
      color: rgba(255, 255, 255, 0.856);
      letter-spacing: 1.8px; 
      text-transform: uppercase;
    }

    /* Student info strip */
    .sidebar-student {
      margin: 16px 14px;
      background: rgba(255,255,255,.04);
      border: 1px solid rgba(255, 255, 255, 0.274);
      border-radius: 10px;
      padding: 14px 14px;
      display: flex; 
      align-items: center; 
      gap: 11px;
    }
    .stu-avatar {
      width: 40px; 
      height: 40px; 
      border-radius: 50%;
      background: rgb(207, 17, 17);
      display: grid; 
      place-items: center;
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.1rem; 
      font-weight: 800;
      color:white; 
      flex-shrink: 0;
    }
    .stu-info strong {
      display: block; 
      font-size: .82rem;
      color: white; 
      font-weight: 600;
      white-space: nowrap; 
      overflow: hidden;
      text-overflow: ellipsis;
       max-width: 150px;
    }
    .stu-info span {
      font-size: .7rem; 
      color: rgba(255, 255, 255, 0.842);
    }
    .stu-status {
      margin-left: auto; 
      flex-shrink: 0;
      width: 8px; 
      height: 8px; 
      border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 0 2px rgba(34,197,94,.25);
    }

    /* Nav */
    .sidebar-nav {
      flex: 1; 
      overflow-y: auto;
      padding: 8px 0 16px;
    }
    .nav-section-label {
      font-size: .75rem; 
      font-weight: 700;
      letter-spacing: 2px; 
      text-transform: uppercase;
      color: rgb(255, 255, 255);
      padding: 18px 20px 6px;
    }
    .nav-item {
      display: flex; align-items: center; 
      gap: 15px;
      padding: 11px 20px;
      color: rgba(255, 255, 255, 0.712);
      font-size: .85rem; font-weight: 500;
      cursor: pointer; border: none; 
      background: none;
      width: 100%; text-align: left;
      border-radius: 0;
      transition: color .2s, background .2s;
      position: relative;
      text-decoration: none;
    }
    .nav-item i {
       width: 18px; 
       font-size: .9rem; 
       text-align: center; 
       flex-shrink: 0; 
      }
    .nav-item:hover {
       color: var(--surface); 
      background: rgba(255,255,255,.05);
     }
    .nav-item.active {
      color: var(--surface);
      background: rgba(255, 255, 255, 0.178);
    }
    .nav-item.active::before {
      content: '';
      position: absolute; left: 0; 
      top: 0; bottom: 0;
      width: 3px; 
      background: var(--red2);
      border-radius: 0 2px 2px 0;
    }
    .nav-item.active i { 
      color: var(--red2); 
    }
    .nav-badge {
      margin-left: auto;
       min-width: 20px; 
       height: 20px;
      background: var(--red); 
      color: var(--surface);
      border-radius: 10px; font-size: .65rem; 
      font-weight: 700;
      display: grid; place-items: center; 
      padding: 0 5px;
    }

    .sidebar-footer {
      padding: 14px 14px 20px;
      border-top: 1px solid rgba(255, 255, 255, 0.233);
    }
    .logout-btn {
      display: flex; 
      align-items: center; 
      gap: 10px;
      width: 100%; 
      padding: 10px 14px;
      background: rgb(207, 17, 17);
      border-radius: 8px;
      color: rgb(255, 255, 255);
       font-size: .90rem; 
      font-weight: 600;
      cursor: pointer; 
      text-decoration: none;
      transition: transform .25s;
    }
    .logout-btn:hover {
       transform: translateY(-2px); 
      box-shadow: none;
       }

    /* ═══════════════════════════════
       MAIN AREA
    ═══════════════════════════════ */
    .main {
      margin-left: var(--sidebar-w);
      flex: 1; display: flex; flex-direction: column;
      min-height: 100vh;
    }

    /* TOP BAR */
    .topbar {
      height: 85px;
      background: var(--surface);
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center;
      padding: 0 28px; gap: 16px;
      position: sticky; top: 0; z-index: 100;
      box-shadow: 0 1px 8px rgba(0,0,0,.05);
    }
    .topbar-toggle {
      display: none; background: none; 
      border: none;
      font-size: 1.2rem; color: var(--muted); 
      cursor: pointer;
    }
    .nav-logo-img { 
        height: 78px; 
        width: auto;
        filter: none;
    }
    .topbar-search {
      margin-left: auto;
      display: flex; 
      align-items: center; 
      gap: 10px;
      background: var(--offwhite); 
      border: 1.5px solid var(--border);
      border-radius: 50px; 
      padding: 8px 16px;
      min-width: 220px;
      transition: border-color .2s;
    }
    .topbar-search:focus-within { 
      border-color: var(--blue); 
    }
    .topbar-search i {
       color: var(--muted); 
      font-size: .85rem; 
    }
    .topbar-search input {
      border: none; 
      background: none; 
      outline: none;
      font-family: 'Outfit', sans-serif; 
      font-size: .85rem;
      color: var(--dark-txt); 
      width: 100%;
    }
    .topbar-search input::placeholder { 
      color: var(--muted); }

    .topbar-actions {
      display: flex; 
      align-items: center; 
      gap: 10px; 
    }
    .topbar-icon-btn {
      width: 38px;
       height: 38px; 
       border-radius: 10px;
      border: 1.5px solid var(--border);
      background: var(--surface);
      display: grid; 
      place-items: center;
      color: var(--muted); 
      font-size: .9rem;
      cursor: pointer; 
      position: relative;
      transition: 
      border-color .2s, color .2s;
    }
    .topbar-icon-btn:hover { 
      border-color: var(--blue); 
      color: var(--blue); 
    }
    .topbar-icon-btn .notif-dot {
       position: absolute; 
      top: 6px; right: 6px;
      width: 7px; height: 7px; 
      border-radius: 50%;
      background: var(--red); 
      border: 1.5px solid var(--surface);
    }
    .topbar-avatar {
      width: 38px; height: 38px; 
      border-radius: 50%;
      background:#15317e ;
      display: grid; 
      place-items: center;
      font-family: 'Cormorant Garamond', serif;
      font-size: 1rem; 
      font-weight: 800;
      color: var(--surface); cursor: pointer;
      border: 2px solid var(--border);
    }

    /* ═══════════════════════════════
       PAGE CONTENT
    ═══════════════════════════════ */
    .content { padding: 28px; 
      flex: 1; }

    /* Panels — only active shown */
    .panel { 
      display: none; animation: panelIn .4s ease both; 
    }
    .panel.active { display: block; 
    }
    @keyframes panelIn { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:none; } }

    /* ── WELCOME BANNER ── */
    .welcome-banner {
      background:#1a3a8f;
      border-radius: 12px;
      padding: 30px 36px;
      display: flex; align-items: center; 
      justify-content: space-between;
      gap: 20px; margin-bottom: 26px;
      position: relative; overflow: hidden;
    }
    .welcome-banner::before {
      content: '';
      position: absolute; right: -60px; 
      top: -60px;
      width: 260px; height: 260px;
       border-radius: 50%;
      background: rgba(255,255,255,.04);
    }
    .welcome-banner::after {
      content: '';
      position: absolute; right: 80px; bottom: -80px;
      width: 200px; height: 200px; border-radius: 50%;
      background: rgba(255,255,255,.03);
    }
    .wb-text { position: relative; z-index: 1; }
    .wb-text h2 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.7rem; font-weight: 800;
      color: var(--surface); margin-bottom: 6px;
    }
    .wb-text h2 em { 
      color: var(--red2); 
      font-style: normal; 
    }
    .wb-text p {
       font-size: .88rem; 
       color: rgba(255,255,255,.65); 
       max-width: 420px; 
       line-height: 1.6; 
      }
    .wb-action {
      position: relative; 
      z-index: 1;
      padding: 11px 26px;
      background:rgba(255, 0, 0, 0.692);
      color: var(--surface); 
      border: none;
      border-radius: 50px; font-weight: 700; 
      font-size: .85rem;
      cursor: pointer; 
      white-space: nowrap;
      box-shadow: none;
      transition: transform .2s, box-shadow .2s;
    }
    .wb-action:hover {
      transform: translateY(-2px);  
    }

    /* ── STAT CARDS ── */
    .stats-row {
      display: grid; 
      grid-template-columns: repeat(4,1fr);
      gap: 16px; 
      margin-bottom: 26px;
    }
    .stat-card {
      background: var(--surface); 
      border-radius: var(--r);
      padding: 20px 22px; 
      border: 1px solid var(--border);
      box-shadow: var(--sh);
      display: flex; align-items: flex-start; 
      gap: 14px;
      transition: transform .25s, box-shadow .25s;
    }
    .stat-card:hover { 
      transform: translateY(-3px); 
      box-shadow: var(--sh-md); 
    }
    .stat-icon {
      width: 46px; height: 46px; 
      border-radius: 12px;
      display: grid; place-items: center; 
      font-size: 1.1rem;
      flex-shrink: 0;
    }
    .stat-icon.red   { background: var(--red-soft);  color: var(--red); }
    .stat-icon.blue  { background: var(--blue-soft);  color: var(--blue); }
    .stat-icon.green { background: rgba(5,150,105,.09); color: var(--success); }
    .stat-icon.amber { background: rgba(217,119,6,.09); color: var(--warning); }
    .stat-body { flex: 1; min-width: 0; }
    .stat-body h4 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.8rem; font-weight: 800;
      color: var(--dark-txt); line-height: 1;
    }
    .stat-body p {
       font-size: .78rem; 
      color: var(--muted);
       margin-top: 3px; 
    }
    .stat-trend {
      font-size: .72rem; 
      font-weight: 600; 
      margin-top: 6px;
      display: flex; 
      align-items: center; gap: 4px;
    }
    .stat-trend.up   { color: var(--success); }
    .stat-trend.down { color: var(--red); }

    /* ── TWO COLUMN ROW ── */
    .two-col { 
      display: grid; 
      grid-template-columns: 1.3fr 1fr; 
      gap: 20px; margin-bottom: 26px; 
    }
    .three-col { display: grid;
       grid-template-columns: repeat(3,1fr);
        gap: 16px; 
        margin-bottom: 26px; }

    /* ── CARDS ── */
    .card {
      background: var(--surface); 
      border-radius: var(--r);
      border: 1px solid var(--border); 
      box-shadow: var(--sh);
      overflow: hidden;
    }
    .card-header {
      padding: 18px 22px 14px;
      display: flex; 
      align-items: center; 
      justify-content: space-between;
      border-bottom: 1px solid var(--border);
    }
    .card-header h3 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.1rem; 
      font-weight: 700; 
      color: var(--dark-txt);
    }
    .card-header h3 i { 
      color: var(--red); 
      margin-right: 7px; 
      font-size: .9rem; }
    .card-body { padding: 18px 22px; }
    .view-all {
      font-size: .75rem; 
      font-weight: 600; 
      color: var(--blue);
      cursor: pointer; 
      background: none; 
      border: none;
      text-decoration: none; 
      transition: color .2s;
    }
    .view-all:hover {
       color: var(--red);
       }

    /* Application item */
    .app-item {
      display: flex;
       align-items: center; 
       gap: 14px;
      padding: 12px 0; 
      border-bottom: 1px solid var(--border);
    }
    .app-item:last-child {
       border-bottom: none; 
       padding-bottom: 0; 
      }
    .app-logo {

      width: 40px; height: 40px; 
      border-radius: 10px;
      display: grid; place-items: center;
      font-size: .85rem; font-weight: 700;
      color: var(--surface); flex-shrink: 0;
    }
    .app-info { 
      flex: 1; min-width: 0; 
    }
    .app-info strong { 
      display: block; font-size: .87rem; 
      font-weight: 600; color: var(--dark-txt); 
      white-space: nowrap; overflow: hidden; 
      text-overflow: ellipsis; 
    }
    .app-info span {
       font-size: .75rem; color: var(--muted); 
      }
    .app-badge {
      padding: 4px 10px; border-radius: 50px;
      font-size: .7rem; font-weight: 700;
       white-space: nowrap;
    }
    .badge-pending  {
       background: rgba(217,119,6,.1);  color: var(--warning); 
      }
    .badge-approved {
       background: rgba(5,150,105,.1);  color: var(--success); 
      }
    .badge-review   {
       background: var(--blue-soft);    color: var(--blue); 
      }
    .badge-rejected {
       background: rgba(204,34,0,.09);  color: var(--red); 
  }
.btn-group{
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;  
}
.app-tab{
 padding: 10px 18px;
    border: none;
    background: white;
    border-radius: 8px;
    box-shadow: var(--r);
    font-size: 9px;
    cursor: pointer;
    transition: transform .25s, box-shadow .25s;
}
.app-tab:hover{
  transform: translateY(-2px); 
      box-shadow: var(--sh-md);
}
    /* Notification item */
    .notif-item {
      display: flex; align-items: flex-start; 
      gap: 12px;
      padding: 12px 0; border-bottom: 1px solid var(--border);
    }
    .notif-item:last-child { border-bottom: none; }
    .notif-icon {
      width: 34px; height: 34px; 
      border-radius: 50%;
      display: grid; place-items: center; 
      font-size: .8rem;
      flex-shrink: 0; margin-top: 2px;
    }
    .notif-icon.red   { 
      background: var(--red-soft); color: var(--red); 
    }
    .notif-icon.blue  { 
      background: var(--blue-soft); color: var(--blue); 
    }
    .notif-icon.green { 
      background: rgba(5,150,105,.1); color: var(--success); 
    }
    .notif-icon.amber {
       background: rgba(217,119,6,.1); color: var(--warning); 
      }
    .notif-body {
       flex: 1; 
    }
    .notif-body p {
       font-size: .82rem; color: var(--dark-txt); 
       line-height: 1.5; }
    .notif-body span { 
      font-size: .72rem; color: var(--muted); 
    }
    .notif-dot { width: 7px; height: 7px;
       border-radius: 50%; background: var(--red);
        margin-top: 6px; flex-shrink: 0; 
      }

    /* Internship card (grid) */
    .internship-grid {
       display: grid; 
      grid-template-columns: repeat(auto-fill, minmax(280px,1fr)); 
      gap: 18px; 
    }
    .internship-card {
      background: var(--surface); 
      border-radius: var(--r);
      border: 1px solid var(--border); 
      box-shadow: var(--sh);
      padding: 20px; transition: transform .25s, box-shadow .25s, border-color .25s;
      cursor: pointer;
    }
    .internship-card:hover {
       transform: translateY(-4px);
        box-shadow: var(--sh-md); 
        border-color: rgba(26,58,143,.25); 
      }
    .ic-top {
       display: flex; align-items: flex-start; 
       justify-content: space-between; margin-bottom: 14px; 
      }
    .ic-logo { 
      width: 46px; height: 46px; 
      border-radius: 12px; display: grid; place-items: center; 
      font-size: .95rem; font-weight: 700; color: var(--surface); 
      flex-shrink: 0; 
    }
    .ic-save {
       background: none; border: 1.5px solid var(--border);
        border-radius: 8px; width: 32px; height: 32px; display: grid;
         place-items: center; cursor: pointer;
          color: var(--muted); transition: border-color .2s, color .2s; 
        }
    .ic-save:hover {
       border-color: var(--red); color: var(--red); 
      }
    .ic-save.saved {
       border-color: var(--red);
        color: var(--red); background: var(--red-soft); 
      }
    .ic-company {
       font-size: .75rem; 
       color: var(--muted); 
       margin-bottom: 3px; 
      }
    .ic-title { 
      font-size: .95rem; font-weight: 700; 
      color: var(--dark-txt); margin-bottom: 10px; 
      line-height: 1.3; 
    }
    .ic-tags { display: flex; 
      flex-wrap: wrap; gap: 6px; 
      margin-bottom: 14px; 
    }
    .ic-tag { 
      padding: 3px 9px; 
      border-radius: 50px; font-size: .7rem; 
      font-weight: 600; background: var(--offwhite); 
      color: var(--muted); border: 1px solid var(--border); 
    }
    .ic-tag.blue {
       background: var(--blue-soft);
        color: var(--blue); border-color: transparent;
       }
    .ic-footer {
       display: flex; 
      align-items: center; justify-content: space-between; 
      padding-top: 12px; border-top: 1px solid var(--border);
     }
    .ic-deadline {
       font-size: .73rem; 
      color: var(--muted); 
    }
    .ic-deadline strong { 
      color: var(--warning);
     }
    .apply-btn {
      padding: 7px 18px; background: var(--blue);
      color: var(--surface); border: none; border-radius: 50px;
      font-size: .78rem; font-weight: 700; cursor: pointer;
      transition: background .2s;
    }
    .apply-btn:hover { background: var(--blue2); }

    /* Filter bar */
    .filter-bar {
      display: flex; align-items: center; gap: 10px;
      margin-bottom: 22px; flex-wrap: wrap;
    }
    .filter-select {
      padding: 8px 14px; border-radius: 8px;
      border: 1.5px solid var(--border);
      background: var(--surface); color: var(--dark-txt);
      font-family: 'Outfit', sans-serif; font-size: .83rem;
      outline: none; cursor: pointer;
      transition: border-color .2s;
    }
    .filter-select:focus { border-color: var(--blue); }
    .search-bar {
      display: flex; align-items: center; gap: 8px;
      background: var(--surface);
       border: 1.5px solid var(--border);
      border-radius: 8px; padding: 8px 14px; 
      flex: 1; min-width: 200px;
      transition: border-color .2s;
    }
    .search-bar:focus-within { 
      border-color: var(--blue); 
    }
    .search-bar input {
       border: none; outline: none; 
       background: none; font-family: 'Outfit', sans-serif; 
       font-size: .83rem; color: var(--dark-txt); width: 100%; 
      }
    .search-bar i {
       color: var(--muted); font-size: .83rem; 
    }

    /* Timeline (logbook / progress) */
    .timeline {
       position: relative; padding-left: 24px; 
      }
    .timeline::before {
       content: ''; position: absolute; 
       left: 7px; top: 6px; bottom: 6px; 
       width: 2px; background: var(--border); 
      }
    .tl-item {
       position: relative; padding: 0 0 20px 16px; 
      }
    .tl-item:last-child { padding-bottom: 0; }
    .tl-dot { 
      position: absolute; left: -18px; top: 4px; 
      width: 14px; height: 14px; border-radius: 50%; 
      border: 2px solid var(--surface); box-shadow: 0 0 0 2px var(--border);
     }
    .tl-dot.red  {
       background: var(--red); 
      box-shadow: 0 0 0 2px rgba(204,34,0,.25); 
    }
    .tl-dot.blue {
       background: var(--blue); 
      box-shadow: 0 0 0 2px rgba(26,58,143,.25); 
    }
    .tl-dot.green{
       background: var(--success); 
      box-shadow: 0 0 0 2px rgba(5,150,105,.25); 
    }
    .tl-dot.amber{
       background: var(--warning);
       box-shadow: 0 0 0 2px rgba(217,119,6,.25); 
      }
    .tl-date { 
      font-size: .72rem; 
      color: var(--muted);
       margin-bottom: 3px; 
      }
    .tl-title {
       font-size: .88rem; 
       font-weight: 600;
        color: var(--dark-txt); 
        margin-bottom: 3px; 
      }
    .tl-desc  {
       font-size: .8rem; color: var(--muted); 
       line-height: 1.5; 
      }

    /* Progress ring */
    .progress-ring-wrap {
       display: flex; 
       flex-direction: column; 
       align-items: center; 
       gap: 8px; 
      }
    .progress-ring-wrap p {
       font-size: .78rem; 
       color: var(--muted); 
       text-align: center; 
      }
    .progress-ring-wrap strong {
       font-size: .85rem; 
       color: var(--dark-txt); }

    /* ── DOCUMENTS PANEL ── */
    .doc-upload-area {
      border: 2px dashed var(--border);
       border-radius: var(--r);
      padding: 36px; text-align: center;
       margin-bottom: 22px;
      background: var(--offwhite);
       cursor: pointer;
      transition: border-color .25s, background .25s;
    }
    .doc-upload-area:hover {
       border-color: var(--blue); 
       background: var(--blue-soft); 
      }
    .doc-upload-area i {
       font-size: 2.2rem; 
       color: var(--muted); 
       margin-bottom: 12px; 
       display: block; 
      }
    .doc-upload-area h4 {
       font-size: .95rem; 
       color: var(--dark-txt);
        margin-bottom: 6px; 
      }
    .doc-upload-area p {
       font-size: .8rem; 
      color: var(--muted); 
    }
    .doc-upload-area span {
       color: var(--blue); 
       font-weight: 600; 
       cursor: pointer; 
      }

    .doc-list { 
      display: flex; 
      flex-direction: column; 
      gap: 10px; 
    }
    .doc-item {
      display: flex; align-items: center; gap: 14px;
      padding: 14px 16px;
      background: var(--offwhite); border-radius: 10px;
      border: 1px solid var(--border);
    }
    .doc-icon {
       width: 38px; height: 38px; 
       border-radius: 8px; display: grid; 
       place-items: center; font-size: 1rem; 
       flex-shrink: 0; 
      }
    .doc-icon.pdf  {
       background: rgba(204,34,0,.1); 
       color: var(--red); 
      }
    .doc-icon.doc  { 
      background: var(--blue-soft); 
      color: var(--blue); 
    }
    .doc-icon.img  {
       background: rgba(5,150,105,.1);
        color: var(--success); 
      }
    .doc-info {
       flex: 1; 
      }
    .doc-info strong {
       display: block; 
       font-size: .85rem; 
       color: var(--dark-txt); 
      }
    .doc-info span {
       font-size: .75rem;
        color: var(--muted); 
      }
    .doc-actions {
       display: flex; 
       gap: 8px; 
      }
    .doc-btn {
       width: 30px; height: 30px;
        border-radius: 7px; 
        border: 1.5px solid var(--border); 
        background: var(--surface); 
        display: grid; place-items: center;
         font-size: .75rem; cursor: pointer; 
         color: var(--muted); 
         transition: all .2s; 
        }
    .doc-btn:hover { 
      border-color: var(--blue);
       color: var(--blue); 
      }
    .doc-btn.del:hover { 
      border-color: var(--red); 
      color: var(--red); 
    }
    .doc-status-chip {
       padding: 3px 10px; border-radius: 50px;
        font-size: .68rem; font-weight: 700; 
      }

    /* ── PROFILE PANEL ── */
    .profile-cover {
      height: 140px;
      background: #1a3a8f;
      border-radius: var(--r) var(--r) 0 0;
      position: relative;
    }
    .profile-cover-edit { position: absolute; top: 14px; right: 14px; }
    .profile-avatar-wrap {
      position: absolute; bottom: -36px; left: 28px;
    }
    .profile-big-avatar {
      width: 80px; height: 80px; border-radius: 50%;
      background: rgb(165, 9, 9);
      display: grid; place-items: center;
      font-family: 'Cormorant Garamond', serif;
      font-size: 2rem; font-weight: 800; color: var(--surface);
      border: 4px solid var(--surface);
      box-shadow: var(--sh-md);
    }
    .profile-card {
       border-radius: var(--r); 
       overflow: hidden; border: 1px solid var(--border); 
       box-shadow: var(--sh); 
       margin-bottom: 20px; }
    .profile-info {
       padding: 50px 28px 22px; 
       background: var(--surface); 
      }
    .profile-info h2 {
       font-family: 'Cormorant Garamond', serif; 
       font-size: 1.5rem;
        font-weight: 800; 
        color: var(--dark-txt); 
      }
    .profile-info p { 
      font-size: .85rem; 
      color: var(--muted); 
    }
    .profile-chips { 
      display: flex; 
      gap: 8px; flex-wrap: wrap; 
      margin-top: 10px; 
    }
    .profile-chip {
       padding: 4px 12px; 
       border-radius: 50px; 
       font-size: .72rem; 
       font-weight: 600; }
    .profile-chip.blue {
       background: var(--blue-soft); 
       color: var(--blue); 
      }
    .profile-chip.red  {
       background: var(--red-soft);  
       color: var(--red); 
      }
    .profile-chip.green{
       background: rgba(5,150,105,.1);
        color: var(--success); 
      }

    .form-grid {
       display: grid; grid-template-columns: 1fr 1fr;
        gap: 16px; 
      }
    .form-group {
       display: flex; flex-direction: column;
        gap: 5px; 
      }
    .form-group.full {
       grid-column: 1 / -1; }
    .form-group label {
       font-size: .78rem; 
       font-weight: 600; 
       color: var(--muted); 
       text-transform: uppercase; 
       letter-spacing: .8px; 
      }
    .form-group input,
    .form-group select,
    .form-group textarea {
      padding: 10px 14px;
      border: 1.5px solid var(--border); border-radius: 8px;
      font-family: 'Outfit', sans-serif; font-size: .88rem;
      color: var(--dark-txt); background: var(--surface);
      outline: none; transition: border-color .2s;
      resize: none;
    }
    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus { border-color: var(--blue); }
    .save-btn {
      padding: 11px 28px;
      background: linear-gradient(135deg, var(--blue), var(--blue2));
      color: var(--surface); border: none; border-radius: 50px;
      font-weight: 700; font-size: .88rem; cursor: pointer;
      box-shadow: 0 4px 16px rgba(26,58,143,.3);
      transition: transform .2s, box-shadow .2s;
    }
    .save-btn:hover {
       transform: translateY(-2px); 
       box-shadow: 0 8px 24px rgba(26,58,143,.4); 
      }

    /* ── EVALUATION ── */
    .eval-card {
      background: var(--surface); 
      border-radius: var(--r);
      border: 1px solid var(--border); 
      box-shadow: var(--sh);
      padding: 22px; margin-bottom: 16px;
    }
    .eval-header { 
      display: flex; 
      align-items: flex-start; 
      justify-content: space-between;
       margin-bottom: 16px; 
      }
    .eval-header h4 {
       font-family: 'Cormorant Garamond', 
       serif; font-size: 1.1rem;
        font-weight: 700; color: var(--dark-txt); 
      }
    .eval-header span {
       font-size: .75rem; color: var(--muted); 
      }
    .eval-score {
      display: flex; 
      gap: 4px;
       margin-bottom: 14px;
    }
    .star { 
      color: #f59e0b; 
      font-size: 1rem; 
    }
    .star.empty {
       color: var(--border); 
      }
    .progress-bar-wrap {
       margin-bottom: 10px; 
      }
    .progress-bar-wrap label {
       display: flex; 
       justify-content: space-between; 
       font-size: .78rem; 
       margin-bottom: 5px; 
      }
    .progress-bar-wrap label span {
       color: var(--muted); 
      }
    .progress-bar-wrap label strong {
       color: var(--dark-txt); 
      }
    .prog-track {
       height: 6px; background: var(--border); 
       border-radius: 3px; overflow: hidden; 
      }
    .prog-fill { 
      height: 100%; border-radius: 3px;
       background: linear-gradient(90deg, var(--blue), var(--red)); 
       transition: width 1s ease; 
      }
    .eval-comment {
       font-size: .85rem; color: var(--muted); 
       line-height: 1.7; padding: 14px; background: var(--offwhite); 
       border-radius: 8px; border-left: 3px solid var(--blue); 
       margin-top: 12px; 
      }

    /* ── PAGE HEADER ── */
    .page-header {
       margin-bottom: 24px; 
      }
    .page-header h2 {
       font-family: 'Cormorant Garamond', serif; 
       font-size: 1.6rem; font-weight: 800; color: var(--dark-txt); 
      }
    .page-header p {
       font-size: .87rem; 
       color: var(--muted); 
       margin-top: 4px; 
      }
    .page-header-row {
       display: flex; align-items: center; 
       justify-content: space-between; flex-wrap: wrap;
        gap: 12px; margin-bottom: 24px; 
      }

    /* Breadcrumb */
    .breadcrumb {
       display: flex; align-items: center; 
       gap: 6px; font-size: .78rem; color: var(--muted);
        margin-bottom: 6px; 
      }
    .breadcrumb span {
       color: var(--muted); 
      }
    .breadcrumb a { color: var(--blue); text-decoration: none; }

    /* ── SECTION LABEL ── */
    .section-label {
      font-size: .72rem; font-weight: 700;
      letter-spacing: 1.8px; 
      text-transform: uppercase;
      color: var(--muted); margin-bottom: 14px;
       margin-top: 24px;
      display: flex; align-items: center; gap: 8px;
    }
    .section-label::after {
       content: ''; flex: 1; height: 1px;
        background: var(--border); 
      }

    /* Primary btn generic */
    .btn-primary {
      padding: 10px 22px;
      background: rgb(207, 17, 17);
      color: white; 
      border: none;
       border-radius: 50px;
      font-weight: 700; 
      font-size: .83rem; 
      cursor: pointer;
      transition: transform .2s, 
      box-shadow .2s;
      display: inline-flex; 
      align-items: center; gap: 8px;
    }
    .btn-primary:hover {
       transform: translateY(-2px); 
      }
    .btn-outline-blue {
      padding: 10px 22px;
      background: transparent;
      color: var(--blue); border: 1.5px solid var(--blue);
      border-radius: 50px; font-weight: 700; font-size: .83rem;
      cursor: pointer; transition: background .2s, color .2s;
      display: inline-flex; align-items: center; gap: 8px;
    }
    .btn-outline-blue:hover { 
      background: var(--blue); 
      color: var(--surface); 
    }

    /* ── EMPTY STATE ── */
    .empty-state { text-align: center; padding: 50px 20px; }
    .empty-state i { font-size: 3rem; color: var(--border); margin-bottom: 14px; display: block; }
    .empty-state h4 { font-size: 1rem; color: var(--dark-txt); margin-bottom: 6px; }
    .empty-state p { font-size: .85rem; color: var(--muted); }

    /* ── NOTIFICATIONS FULL PAGE ── */
    .notif-full-item {
      background: var(--surface); 
      border-radius: 10px;
      border: 1px solid var(--border); 
      padding: 16px 18px;
      display: flex; align-items: flex-start; 
      gap: 14px;
      margin-bottom: 10px; 
      transition: border-color .2s;
    }
    .notif-full-item.unread {
       border-left: 3px solid var(--red); 
       background: rgba(204,34,0,.02); 
      }
    .notif-full-item:hover {
       border-color: rgba(26,58,143,.25); 
      }

    /* ── SVG RING ── */
    .ring-svg {
       width: 90px; height: 90px; 
    }
    .ring-bg   { 
      fill: none; 
      stroke: var(--red2); stroke-width: 8; 
    }
    .ring-fill { 
      fill: none; 
      stroke-width: 8; stroke-linecap: round;
       transform: rotate(-90deg); 
       transform-origin: 50% 50%; }

    /* RESPONSIVE */
    @media (max-width: 1100px) { .stats-row { grid-template-columns: 1fr 1fr; } .two-col { grid-template-columns: 1fr; } }
    @media (max-width: 860px)  {
      .sidebar { transform: translateX(-100%); }
      .sidebar.open { transform: translateX(0); }
      .main { margin-left: 0; }
      .topbar-toggle { display: block; }
      .stats-row { grid-template-columns: 1fr 1fr; }
      .three-col { grid-template-columns: 1fr; }
      .form-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 560px)  { .stats-row { grid-template-columns: 1fr; } .content { padding: 16px; } .topbar { padding: 0 16px; } }
  </style>
</head>
<body>

<!-- ═══════ SIDEBAR ═══════ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-txt">
      <strong>INTERNSHIP Portal</strong>
      <span>Student Dashboard</span>
    </div>
  </div>

  <!-- Dynamic student info -->
  <div class="sidebar-student">
    <div class="stu-avatar"><?= htmlspecialchars($initials) ?></div>
    <div class="stu-info">
      <strong><?= htmlspecialchars($student_name) ?></strong>
      <span> AdmNo <?= htmlspecialchars($student_admno) ?></span>
    </div>
    <div class="stu-status"></div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main Menu</div>
    <button class="nav-item active" data-panel="overview"><i class="fas fa-th-large"></i> Overview</button>
    <button class="nav-item" data-panel="internships"><i class="fas fa-search"></i> Browse Internships</button>
    <button class="nav-item" data-panel="applications">
      <i class="fas fa-file-alt"></i> My Applications
      <?php if ($total_apps > 0): ?><span class="nav-badge"><?= $total_apps ?></span><?php endif; ?>
    </button>
    <button class="nav-item" data-panel="documents">
      <i class="fas fa-folder-open"></i> My Documents
      <?php if ($total_docs > 0): ?><span class="nav-badge"><?= $total_docs ?></span><?php endif; ?>
    </button>

    <div class="nav-section-label">Progress</div>
    <button class="nav-item" data-panel="evaluation"><i class="fas fa-star-half-alt"></i> Evaluations</button>

    <div class="nav-section-label">Account</div>
    <button class="nav-item" data-panel="notifications"><i class="fas fa-bell"></i> Notifications</button>
    <button class="nav-item" data-panel="profile"><i class="fas fa-user-circle"></i> My Profile</button>
  </nav>

  <div class="sidebar-footer">
    <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</aside>

<!-- ═══════ MAIN ═══════ -->
<div class="main">

  <header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
<img src="images/logo.png" alt="NIBS Technical College" class="nav-logo-img" onerror="this.style.display='none'"/>
    <div class="topbar-search">
      <i class="fas fa-search"></i>
      <input type="text" placeholder="Search internships, companies…"/>
    </div>
    <div class="topbar-actions">
      <button class="topbar-icon-btn" onclick="switchPanel('notifications')">
        <i class="fas fa-bell"></i>
        <span class="notif-dot-top"></span>
      </button>
      <div class="topbar-avatar" onclick="switchPanel('profile')"><?= htmlspecialchars($initials) ?></div>
    </div>
  </header>

  <div class="content">

    <!-- ══════════════════════════════
         PANEL: OVERVIEW
    ══════════════════════════════ -->
    <div class="panel active" id="panel-overview">

      <div class="welcome-banner">
        <div class="wb-text">
          <h2>Welcome back, <em><?= htmlspecialchars($student_name) ?>!</em> 👋</h2>
          <p>You have <?= $total_apps ?> application(s) on record. Keep pushing forward!</p>
        </div>
        <button class="wb-action" onclick="switchPanel('internships')"><i class="fas fa-search"></i> Browse Internships</button>
      </div>

      <div class="stats-row">
        <div class="stat-card">
          <div class="stat-icon blue"><i class="fas fa-paper-plane"></i></div>
          <div class="stat-body">
            <h4><?= $total_apps ?></h4>
            <p>Total Applications</p>
            <div class="stat-trend up"><i class="fas fa-arrow-up"></i> All time</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
          <div class="stat-body">
            <h4><?= $count_approved ?></h4>
            <p>Approved</p>
            <div class="stat-trend up"><i class="fas fa-check"></i> Confirmed</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
          <div class="stat-body">
            <h4><?= $count_pending ?></h4>
            <p>Pending Review</p>
            <div class="stat-trend down"><i class="fas fa-hourglass-half"></i> Awaiting</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon red"><i class="fas fa-file-upload"></i></div>
          <div class="stat-body">
            <h4><?= $total_docs ?></h4>
            <p>Docs Uploaded</p>
            <div class="stat-trend up"><i class="fas fa-arrow-up"></i> On record</div>
          </div>
        </div>
      </div>

      <div class="two-col">
        <!-- Recent Applications -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-file-alt"></i> Recent Applications</h3>
            <button class="view-all" onclick="switchPanel('applications')">View All →</button>
          </div>
          <div class="card-body">
            <?php if (mysqli_num_rows($recent_apps_result) > 0):
              while ($app = mysqli_fetch_assoc($recent_apps_result)):
                $bc = 'badge-pending';
                if ($app['status'] === 'Approved')     $bc = 'badge-approved';
                elseif ($app['status'] === 'Under Review') $bc = 'badge-review';
                elseif ($app['status'] === 'Rejected') $bc = 'badge-rejected';
            ?>
            <div class="app-item">
              <div class="app-logo"><?= strtoupper(substr($app['company'] ?? 'NA', 0, 2)) ?></div>
              <div class="app-info">
                <strong><?= htmlspecialchars($app['company'] ?? '—') ?></strong>
                <span><?= htmlspecialchars($app['position'] ?? '—') ?></span>
              </div>
              <span class="app-badge <?= $bc ?>"><?= htmlspecialchars($app['status']) ?></span>
            </div>
            <?php endwhile; else: ?>
            <div class="empty-state" style="padding:20px;">
              <i class="fas fa-file-alt"></i>
              <h4>No applications yet</h4>
              <p>Browse internships and apply to get started.</p>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Notifications preview -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-bell"></i> Notifications</h3>
            <button class="view-all" onclick="switchPanel('notifications')">View All →</button>
          </div>
          <div class="card-body">
            <?php if ($count_approved > 0): ?>
            <div class="notif-item">
              <div class="notif-icon green"><i class="fas fa-check"></i></div>
              <div class="notif-body"><p>You have <strong><?= $count_approved ?> approved</strong> internship placement(s).</p><span>Check My Applications</span></div>
              <div class="notif-dot"></div>
            </div>
            <?php endif; ?>
            <?php if ($count_pending > 0): ?>
            <div class="notif-item">
              <div class="notif-icon amber"><i class="fas fa-hourglass-half"></i></div>
              <div class="notif-body"><p><strong><?= $count_pending ?> application(s)</strong> are still pending review.</p><span>Stay tuned</span></div>
            </div>
            <?php endif; ?>
            <?php if ($total_docs == 0): ?>
            <div class="notif-item">
              <div class="notif-icon red"><i class="fas fa-exclamation"></i></div>
              <div class="notif-body"><p>You have not uploaded any documents yet. <strong>Upload now</strong> to complete your profile.</p><span>Action required</span></div>
              <div class="notif-dot"></div>
            </div>
            <?php endif; ?>
            <?php if ($count_approved == 0 && $count_pending == 0 && $total_docs > 0): ?>
            <div class="empty-state" style="padding:20px;">
              <i class="fas fa-bell"></i><h4>All caught up!</h4><p>No new notifications.</p>
            </div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="three-col">
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-bolt"></i> Quick Actions</h3></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:10px;">
            <button class="btn-primary"      style="justify-content:center;border-radius:8px;" onclick="switchPanel('internships')"><i class="fas fa-search"></i> Search Internships</button>
            <button class="btn-outline-blue" style="justify-content:center;border-radius:8px;" onclick="switchPanel('documents')"><i class="fas fa-upload"></i> Upload Document</button>
            <button class="btn-outline-blue" style="justify-content:center;border-radius:8px;" onclick="switchPanel('logbook')"><i class="fas fa-book"></i> Submit Logbook</button>
            <button class="btn-outline-blue" style="justify-content:center;border-radius:8px;" onclick="switchPanel('profile')"><i class="fas fa-user-edit"></i> Edit Profile</button>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-chart-pie"></i> Application Summary</h3></div>
          <div class="card-body">
            <div class="progress-bar-wrap">
              <label><span>Approved</span><strong><?= $count_approved ?></strong></label>
              <div class="prog-track"><div class="prog-fill" style="width:<?= $total_apps > 0 ? round($count_approved/$total_apps*100) : 0 ?>%"></div></div>
            </div>
            <div class="progress-bar-wrap">
              <label><span>Under Review</span><strong><?= $count_review ?></strong></label>
              <div class="prog-track"><div class="prog-fill" style="width:<?= $total_apps > 0 ? round($count_review/$total_apps*100) : 0 ?>%"></div></div>
            </div>
            <div class="progress-bar-wrap">
              <label><span>Pending</span><strong><?= $count_pending ?></strong></label>
              <div class="prog-track"><div class="prog-fill" style="width:<?= $total_apps > 0 ? round($count_pending/$total_apps*100) : 0 ?>%"></div></div>
            </div>
            <div class="progress-bar-wrap">
              <label><span>Not Selected</span><strong><?= $count_rejected ?></strong></label>
              <div class="prog-track"><div class="prog-fill" style="width:<?= $total_apps > 0 ? round($count_rejected/$total_apps*100) : 0 ?>%"></div></div>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-header"><h3><i class="fas fa-user"></i> My Details</h3></div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:10px;">
            <div style="display:flex;justify-content:space-between;font-size:.85rem;"><span style="color:var(--muted);">Name</span><strong><?= htmlspecialchars($student_name) ?></strong></div>
            <div style="display:flex;justify-content:space-between;font-size:.85rem;"><span style="color:var(--muted);">Adm No.</span><strong><?= htmlspecialchars($student_admno) ?></strong></div>
            <div style="display:flex;justify-content:space-between;font-size:.85rem;"><span style="color:var(--muted);">Programme</span><strong><?= htmlspecialchars($student_prog) ?></strong></div>
            <div style="display:flex;justify-content:space-between;font-size:.85rem;"><span style="color:var(--muted);">Year</span><strong><?= htmlspecialchars($student_year) ?></strong></div>
            <div style="display:flex;justify-content:space-between;font-size:.85rem;"><span style="color:var(--muted);">Email</span><strong style="font-size:.78rem;"><?= htmlspecialchars($student_email) ?></strong></div>
          </div>
        </div>
      </div>
    </div><!-- /panel-overview -->

    <!-- ══════════════════════════════
         PANEL: BROWSE INTERNSHIPS
    ══════════════════════════════ -->
    <div class="panel" id="panel-internships">
      <div class="page-header-row">
        <div class="page-header">
          <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Browse Internships</div>
          <h2>Browse Internships</h2>
          <p>Discover opportunities that match your skills and career goals</p>
        </div>
      </div>
      <div class="filter-bar">
        <div class="search-bar" style="max-width:320px;">
          <i class="fas fa-search"></i>
          <input type="text" placeholder="Search by title, company…" id="internshipSearch"/>
        </div>
        <select class="filter-select"><option>All Industries</option><option>Finance</option><option>ICT</option><option>Marketing</option><option>Engineering</option></select>
        <select class="filter-select"><option>All Locations</option><option>Nairobi</option><option>Mombasa</option><option>Kisumu</option><option>Remote</option></select>
      </div>
      <div class="internship-grid">
        <?php if ($internships_result && mysqli_num_rows($internships_result) > 0):
          while ($int = mysqli_fetch_assoc($internships_result)):
            $co_init = strtoupper(substr($int['company'] ?? 'CO', 0, 3));
        ?>
        <div class="internship-card">
          <div class="ic-top">
            <div class="ic-logo"><?= $co_init ?></div>
          </div>
          <div class="ic-company"><?= htmlspecialchars($int['company'] ?? '') ?></div>
          <div class="ic-title"><?= htmlspecialchars($int['title'] ?? '') ?></div>
          <div class="ic-tags">
            <?php if (!empty($int['industry'])): ?><span class="ic-tag blue"><?= htmlspecialchars($int['industry']) ?></span><?php endif; ?>
            <?php if (!empty($int['location'])): ?><span class="ic-tag"><?= htmlspecialchars($int['location']) ?></span><?php endif; ?>
            <?php if (!empty($int['duration'])): ?><span class="ic-tag"><?= htmlspecialchars($int['duration']) ?></span><?php endif; ?>
            <?php if (!empty($int['stipend'])): ?><span class="ic-tag"><?= htmlspecialchars($int['stipend']) ?></span><?php endif; ?>
          </div>
          <div class="ic-footer">
            <div class="ic-deadline">Deadline: <strong><?= htmlspecialchars($int['deadline'] ?? 'TBA') ?></strong></div>
            <form method="POST" action="apply.php">
              <input type="hidden" name="internship_id" value="<?= $int['id'] ?>">
              <input type="hidden" name="adm_no" value="<?= htmlspecialchars($student_admno) ?>">
              <button type="submit" class="apply-btn">Apply Now</button>
            </form>
          </div>
        </div>
        <?php endwhile; else: ?>
        <div class="empty-state" style="grid-column:1/-1;">
          <i class="fas fa-briefcase"></i>
          <h4>No internships available yet</h4>
          <p>Check back soon — new listings are added regularly.</p>
        </div>
        <?php endif; ?>
      </div>
    </div><!-- /panel-internships -->

    <!-- ══════════════════════════════
         PANEL: MY APPLICATIONS
    ══════════════════════════════ -->
    <div class="panel" id="panel-applications">
      <div class="page-header-row">
        <div class="page-header">
          <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> My Applications</div>
          <h2>My Applications</h2>
          <p>Track the status of all your internship applications</p>
        </div>
        <button class="btn-primary" onclick="switchPanel('internships')"><i class="fas fa-plus"></i> New Application</button>
      </div>
      <div class="btn-group">
        <button class="app-tab active-tab">All (<?= $total_apps ?>)</button>
        <button class="app-tab">Approved (<?= $count_approved ?>)</button>
        <button class="app-tab">Under Review (<?= $count_review ?>)</button>
        <button class="app-tab">Pending (<?= $count_pending ?>)</button>
        <button class="app-tab">Not Selected (<?= $count_rejected ?>)</button>
      </div>
      <div class="card" style="overflow:visible;">
        <div class="card-body" style="padding:0;">
          <table style="width:100%;border-collapse:collapse;">
            <thead>
              <tr style="background:var(--offwhite);">
                <th style="padding:12px 20px;text-align:left;font-size:.72rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border);">Company</th>
                <th style="padding:12px 20px;text-align:left;font-size:.72rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border);">Position</th>
                <th style="padding:12px 20px;text-align:left;font-size:.72rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border);">Date Applied</th>
                <th style="padding:12px 20px;text-align:left;font-size:.72rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border);">Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (mysqli_num_rows($apps_result) > 0):
                while ($app = mysqli_fetch_assoc($apps_result)):
                  $bc = 'badge-pending';
                  if ($app['status'] === 'Approved')       $bc = 'badge-approved';
                  elseif ($app['status'] === 'Under Review') $bc = 'badge-review';
                  elseif ($app['status'] === 'Rejected')   $bc = 'badge-rejected';
              ?>
              <tr style="border-bottom:1px solid var(--border);">
                <td style="padding:14px 20px;">
                  <div style="display:flex;align-items:center;gap:10px;">
                    <div class="app-logo" style="width:34px;height:34px;border-radius:8px;font-size:.72rem;"><?= strtoupper(substr($app['company'] ?? 'NA', 0, 2)) ?></div>
                    <strong style="font-size:.87rem;"><?= htmlspecialchars($app['company'] ?? '—') ?></strong>
                  </div>
                </td>
                <td style="padding:14px 20px;font-size:.85rem;color:var(--muted);"><?= htmlspecialchars($app['position'] ?? '—') ?></td>
                <td style="padding:14px 20px;font-size:.82rem;color:var(--muted);"><?= htmlspecialchars($app['date_applied'] ?? '—') ?></td>
                <td style="padding:14px 20px;"><span class="app-badge <?= $bc ?>"><?= htmlspecialchars($app['status']) ?></span></td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="4" style="padding:30px;text-align:center;color:var(--muted);">You have not applied to any internships yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div><!-- /panel-applications -->

    <!-- ══════════════════════════════
         PANEL: DOCUMENTS
    ══════════════════════════════ -->
    <div class="panel" id="panel-documents">
      <div class="page-header-row">
        <div class="page-header">
          <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> My Documents</div>
          <h2>My Documents</h2>
          <p>Upload and manage your internship documents</p>
        </div>
      </div>
      <div class="two-col">
        <div>
          <!-- Upload form -->
          <form action="upload_document.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="adm_no" value="<?= htmlspecialchars($student_admno) ?>">
            <div class="doc-upload-area" onclick="document.getElementById('fileInput').click()">
              <i class="fas fa-cloud-upload-alt"></i>
              <h4>Click to Upload a Document</h4>
              <p>Supported: PDF, DOC, DOCX, JPG, PNG · Max 10MB</p>
              <input type="file" id="fileInput" name="document" style="display:none;" onchange="this.form.submit()"/>
            </div>
          </form>

          <div class="section-label">Uploaded Documents</div>
          <div class="doc-list">
            <?php if (mysqli_num_rows($docs_result) > 0):
              while ($doc = mysqli_fetch_assoc($docs_result)):
                $ext = strtolower(pathinfo($doc['file_name'] ?? '', PATHINFO_EXTENSION));
                $icon_class = in_array($ext, ['jpg','jpeg','png','gif']) ? 'img' : ($ext === 'pdf' ? 'pdf' : 'doc');
                $icon_fa    = in_array($ext, ['jpg','jpeg','png','gif']) ? 'fa-file-image' : ($ext === 'pdf' ? 'fa-file-pdf' : 'fa-file-word');
            ?>
            <div class="doc-item">
              <div class="doc-icon <?= $icon_class ?>"><i class="fas <?= $icon_fa ?>"></i></div>
              <div class="doc-info">
                <strong><?= htmlspecialchars($doc['file_name'] ?? '') ?></strong>
                <span>Uploaded: <?= htmlspecialchars($doc['uploaded_at'] ?? '') ?></span>
              </div>
              <div class="doc-actions">
                <form action="delete_document.php" method="POST" style="display:inline;" onsubmit="return confirm('Delete this document?')">
                  <input type="hidden" name="id" value="<?= $doc['id'] ?>">
                  <input type="hidden" name="file_name" value="<?= htmlspecialchars($doc['file_name'] ?? '') ?>">
                  <button type="submit" class="doc-btn del" title="Delete"><i class="fas fa-trash"></i></button>
                </form>
              </div>
            </div>
            <?php endwhile; else: ?>
            <div class="empty-state">
              <i class="fas fa-folder-open"></i>
              <h4>No documents uploaded yet</h4>
              <p>Upload your CV, cover letter, and other required documents above.</p>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <div>
          <div class="card">
            <div class="card-header"><h3><i class="fas fa-tasks"></i> Document Checklist</h3></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:12px;">
              <div style="display:flex;align-items:center;gap:10px;"><i class="fas fa-circle-info" style="color:var(--blue);width:18px;"></i><span style="font-size:.87rem;">Curriculum Vitae (CV)</span></div>
              <div style="display:flex;align-items:center;gap:10px;"><i class="fas fa-circle-info" style="color:var(--blue);width:18px;"></i><span style="font-size:.87rem;">Cover Letter</span></div>
              <div style="display:flex;align-items:center;gap:10px;"><i class="fas fa-circle-info" style="color:var(--blue);width:18px;"></i><span style="font-size:.87rem;">Academic Transcript</span></div>
              <div style="display:flex;align-items:center;gap:10px;"><i class="fas fa-circle-info" style="color:var(--blue);width:18px;"></i><span style="font-size:.87rem;">National ID / Passport</span></div>
              <div style="display:flex;align-items:center;gap:10px;"><i class="fas fa-circle-info" style="color:var(--blue);width:18px;"></i><span style="font-size:.87rem;">Recommendation Letter</span></div>
              <div style="border-top:1px solid var(--border);padding-top:12px;margin-top:4px;font-size:.82rem;color:var(--muted);">
                <?= $total_docs ?> document(s) uploaded so far.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div><!-- /panel-documents -->

   
    <!-- ══════════════════════════════
         PANEL: EVALUATION
    ══════════════════════════════ -->
    <div class="panel" id="panel-evaluation">
      <div class="page-header">
        <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Evaluations</div>
        <h2>My Evaluations & Feedback</h2>
        <p>View performance feedback from your supervisor and the attachment office</p>
      </div>
      <?php if ($evaluation): ?>
      <div class="section-label">Latest Evaluation</div>
      <div class="eval-card">
        <div class="eval-header">
          <div>
            <h4><?= htmlspecialchars($evaluation['eval_title'] ?? 'Supervisor Evaluation') ?></h4>
            <span>Evaluated by: <?= htmlspecialchars($evaluation['evaluated_by'] ?? '—') ?> · <?= htmlspecialchars($evaluation['eval_date'] ?? '') ?></span>
          </div>
          <span class="app-badge badge-approved">Submitted</span>
        </div>
        <?php $score = $evaluation['score'] ?? 0; ?>
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:16px;">
          <?php for ($s = 1; $s <= 5; $s++): ?>
            <i class="fas fa-star star" style="<?= $s > $score ? 'color:var(--border)' : '' ?>"></i>
          <?php endfor; ?>
          <span style="font-size:.85rem;font-weight:700;color:var(--dark-txt);"><?= $score ?> / 5.0</span>
        </div>
        <?php if (!empty($evaluation['comments'])): ?>
        <div class="eval-comment"><?= htmlspecialchars($evaluation['comments']) ?></div>
        <?php endif; ?>
      </div>
      <?php else: ?>
      <div class="eval-card" style="border:2px dashed var(--border);background:var(--offwhite);box-shadow:none;">
        <div class="empty-state">
          <i class="fas fa-clipboard-list"></i>
          <h4>No Evaluation Yet</h4>
          <p>Your evaluation will appear here once your supervisor submits it.</p>
        </div>
      </div>
      <?php endif; ?>
    </div><!-- /panel-evaluation -->

    <!-- ══════════════════════════════
         PANEL: NOTIFICATIONS
    ══════════════════════════════ -->
    <div class="panel" id="panel-notifications">
      <div class="page-header">
        <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Notifications</div>
        <h2>Notifications</h2>
        <p>Stay up to date with your application activity and deadlines</p>
      </div>
      <?php if ($count_approved > 0): ?>
      <div class="notif-full-item unread">
        <div class="notif-icon green" style="width:40px;height:40px;"><i class="fas fa-check"></i></div>
        <div class="notif-body" style="flex:1;">
          <p style="font-size:.9rem;"><strong>Placement Approved</strong></p>
          <p style="font-size:.85rem;margin-top:4px;">You have <?= $count_approved ?> approved internship placement(s). Check My Applications for details.</p>
        </div>
        <div class="notif-dot"></div>
      </div>
      <?php endif; ?>
      <?php if ($count_review > 0): ?>
      <div class="notif-full-item unread">
        <div class="notif-icon blue" style="width:40px;height:40px;"><i class="fas fa-hourglass-half"></i></div>
        <div class="notif-body" style="flex:1;">
          <p style="font-size:.9rem;"><strong>Applications Under Review</strong></p>
          <p style="font-size:.85rem;margin-top:4px;"><?= $count_review ?> of your applications are currently being reviewed by employers.</p>
        </div>
        <div class="notif-dot"></div>
      </div>
      <?php endif; ?>
      <?php if ($total_docs == 0): ?>
      <div class="notif-full-item unread">
        <div class="notif-icon red" style="width:40px;height:40px;"><i class="fas fa-file-upload"></i></div>
        <div class="notif-body" style="flex:1;">
          <p style="font-size:.9rem;"><strong>Documents Required</strong></p>
          <p style="font-size:.85rem;margin-top:4px;">You have not uploaded any documents yet. Please upload your CV and other required documents to complete your profile.</p>
        </div>
        <div class="notif-dot"></div>
      </div>
      <?php endif; ?>
      <?php if ($count_approved == 0 && $count_review == 0 && $total_docs > 0): ?>
      <div class="empty-state">
        <i class="fas fa-bell-slash"></i>
        <h4>No new notifications</h4>
        <p>You are all caught up!</p>
      </div>
      <?php endif; ?>
    </div><!-- /panel-notifications -->

    <!-- ══════════════════════════════
         PANEL: PROFILE
    ══════════════════════════════ -->
    <div class="panel" id="panel-profile">
      <div class="page-header">
        <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> My Profile</div>
        <h2>My Profile</h2>
        <p>Your personal and academic information</p>
      </div>
      <div class="two-col">
        <div>
          <!-- Profile card -->
          <div class="profile-card">
            <div class="profile-cover">
              <div class="profile-avatar-wrap">
                <div class="profile-big-avatar"><?= htmlspecialchars($initials) ?></div>
              </div>
            </div>
            <div class="profile-info">
              <h2><?= htmlspecialchars($student_name) ?></h2>
              <p>Adm No: <?= htmlspecialchars($student_admno) ?></p>
              <p>Email: <?= htmlspecialchars($student_email) ?></p>
              <div class="profile-chips">
                <?php if ($student_prog !== '—'): ?>
                <span class="profile-chip blue"><?= htmlspecialchars($student_prog) ?></span>
                <?php endif; ?>
                <?php if ($student_year !== '—'): ?>
                <span class="profile-chip red">Year <?= htmlspecialchars($student_year) ?></span>
                <?php endif; ?>
                <?php if ($count_approved > 0): ?>
                <span class="profile-chip green">Placement Approved</span>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <!-- Edit personal info -->
          <div class="card" style="margin-top:20px;">
            <div class="card-header"><h3><i class="fas fa-user-edit"></i> Update Personal Info</h3></div>
            <div class="card-body">
              <form action="update_profile.php" method="POST">
                <input type="hidden" name="adm_no" value="<?= htmlspecialchars($student_admno) ?>">
                <div class="form-grid">
                  <div class="form-group full">
                    <label>Full Name</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($student_name) ?>"/>
                  </div>
                  <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($student_email) ?>"/>
                  </div>
                  <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($student_phone) ?>"/>
                  </div>
                </div>
                <button type="submit" class="save-btn" style="margin-top:16px;"><i class="fas fa-save"></i> Save Changes</button>
              </form>
            </div>
          </div>
        </div>

        <div>
          <!-- Academic details (read-only from DB) -->
          <div class="card" style="margin-bottom:18px;">
            <div class="card-header"><h3><i class="fas fa-graduation-cap"></i> Academic Details</h3></div>
            <div class="card-body">
              <div class="form-grid" style="grid-template-columns:1fr;">
                <div class="form-group">
                  <label>Admission Number</label>
                  <input type="text" value="<?= htmlspecialchars($student_admno) ?>" readonly style="background:var(--offwhite);"/>
                </div>
                <div class="form-group">
                  <label>Programme</label>
                  <input type="text" value="<?= htmlspecialchars($student_prog) ?>" readonly style="background:var(--offwhite);"/>
                </div>
                <div class="form-group">
                  <label>Year of Study</label>
                  <input type="text" value="Year <?= htmlspecialchars($student_year) ?>" readonly style="background:var(--offwhite);"/>
                </div>
                <div class="form-group">
                  <label>Email</label>
                  <input type="text" value="<?= htmlspecialchars($student_email) ?>" readonly style="background:var(--offwhite);"/>
                </div>
              </div>
            </div>
          </div>

          <!-- Change password -->
          <div class="card">
            <div class="card-header"><h3><i class="fas fa-lock"></i> Change Password</h3></div>
            <div class="card-body">
              <form action="change_password.php" method="POST">
                <input type="hidden" name="adm_no" value="<?= htmlspecialchars($student_admno) ?>">
                <div class="form-grid" style="grid-template-columns:1fr;">
                  <div class="form-group"><label>Current Password</label><input type="password" name="current_password" required/></div>
                  <div class="form-group"><label>New Password</label><input type="password" name="new_password" minlength="6" required/></div>
                  <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" minlength="6" required/></div>
                </div>
                <button type="submit" class="save-btn" style="margin-top:14px;"><i class="fas fa-key"></i> Update Password</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div><!-- /panel-profile -->

  </div><!-- /content -->
</div><!-- /main -->

<script>
  const panelTitles = {
    overview:'Dashboard Overview', internships:'Browse Internships',
    applications:'My Applications', documents:'My Documents',
    evaluation:'Evaluations',
    notifications:'Notifications', profile:'My Profile'
  };

  function switchPanel(id) {
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    const panel = document.getElementById('panel-' + id);
    const navBtn = document.querySelector('[data-panel="' + id + '"]');
    if (panel)  panel.classList.add('active');
    if (navBtn) navBtn.classList.add('active');
    const words = panelTitles[id].split(' ');
    const last  = words.pop();
    document.getElementById('topbarTitle').innerHTML = words.join(' ') + ' <span>' + last + '</span>';
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  document.querySelectorAll('.nav-item[data-panel]').forEach(btn => {
    btn.addEventListener('click', () => switchPanel(btn.dataset.panel));
  });

  document.getElementById('sidebarToggle').addEventListener('click', () => {
    document.getElementById('sidebar').classList.toggle('open');
  });
</script>
</body>
</html>