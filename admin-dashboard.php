<?php
// ============================================================
//  admin-dashboard.php — NIBS Portal (Admin)
//  Panels: Overview, Students, Internships, Applications,
//          Documents, Evaluations, Notifications, Settings
// ============================================================
session_start();
include 'db.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ── 1. SESSION GUARD — admins only


$admin_name = $_SESSION['name'] ?? 'Administrator';
$admin_id   = $_SESSION['admno'];

// Avatar initials
$admin_parts    = explode(' ', trim($admin_name));
$admin_initials = strtoupper(substr($admin_parts[0], 0, 1));
if (isset($admin_parts[1])) $admin_initials .= strtoupper(substr($admin_parts[1], 0, 1));

// ── 2. SUMMARY COUNTS
$total_students    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM students"))['c'];
$total_internships = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM internships"))['c'];
$total_apps        = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications"))['c'];
$total_docs        = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM documents"))['c'];
$count_approved    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications WHERE status='Approved'"))['c'];
$count_pending     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications WHERE status='Pending'"))['c'];
$count_review      = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications WHERE status='Under Review'"))['c'];
$count_rejected    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM applications WHERE status='Rejected'"))['c'];
$total_evals       = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM evaluations"))['c'];
$pending_notifs    = $count_pending + $count_review;

// ── 3. DATA SETS
$students_result    = mysqli_query($conn, "SELECT * FROM students ORDER BY username ASC");
$internships_result = mysqli_query($conn, "SELECT * FROM internships ORDER BY deadline ASC");
$apps_result        = mysqli_query($conn,
    "SELECT a.*, s.username AS student_name FROM applications a
     LEFT JOIN students s ON a.adm_no = s.adm_no
     ORDER BY a.date_applied DESC");
$docs_result        = mysqli_query($conn,
    "SELECT d.*, s.username AS student_name FROM documents d
     LEFT JOIN students s ON d.adm_no = s.adm_no
     ORDER BY d.uploaded_at DESC");
$evals_result       = mysqli_query($conn,
    "SELECT e.*, s.username AS student_name FROM evaluations e
     LEFT JOIN students s ON e.adm_no = s.adm_no
     ORDER BY e.eval_date DESC");
$recent_apps        = mysqli_query($conn,
    "SELECT a.*, s.username AS student_name FROM applications a
     LEFT JOIN students s ON a.adm_no = s.adm_no
     ORDER BY a.date_applied DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>NIBS – Admin Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    :root {
      --black:     #0c0c0e;
      --red:       #cc2200;
      --red2:      #e63000;
      --red-soft:  rgba(204,34,0,.08);
      --blue:      #1a3a8f;
      --blue2:     #1e4dbf;
      --blue-soft: rgba(26,58,143,.08);
      --offwhite:  #f5f3f0;
      --surface:   #ffffff;
      --border:    #e8e5e1;
      --muted:     #6b7280;
      --dark-txt:  #1a1a2e;
      --success:   #059669;
      --warning:   #d97706;
      --sidebar-w: 265px;
      --topbar-h:  68px;
      --r:         12px;
      --sh:        0 2px 16px rgba(0,0,0,.07);
      --sh-md:     0 8px 32px rgba(0,0,0,.10);
    }
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html { scroll-behavior: smooth; }
    body {
      font-family: 'Outfit', sans-serif;
      background: var(--offwhite);
      color: var(--dark-txt);
      display: flex;
      min-height: 100vh;
      overflow-x: hidden;
    }
    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

    /* ═══════════ SIDEBAR ═══════════ */
    .sidebar {
      width: var(--sidebar-w);
      background: #1a3a8f;
      min-height: 100vh;
      display: flex; flex-direction: column;
      position: fixed; top: 0; left: 0; bottom: 0;
      z-index: 500;
      transition: transform .3s ease;
    }
    .sidebar-brand {
      padding: 22px 20px 18px;
      border-bottom: 1px solid rgba(255,255,255,.2);
      display: flex; align-items: center; gap: 11px;
    }
    .brand-txt strong {
      display: block;
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.05rem; font-weight: 800;
      color: #fff; line-height: 1.2;
    }
    .brand-txt span {
      font-size: .6rem; color: rgba(255,255,255,.85);
      letter-spacing: 1.8px; text-transform: uppercase;
    }
    .admin-badge {
      display: inline-block;
      background: var(--red);
      color: #fff;
      font-size: .55rem;
      font-weight: 700;
      letter-spacing: 1.5px;
      text-transform: uppercase;
      padding: 2px 8px;
      border-radius: 50px;
      margin-top: 4px;
    }
    .sidebar-admin {
      margin: 16px 14px;
      background: rgba(255,255,255,.05);
      border: 1px solid rgba(255,255,255,.15);
      border-radius: 10px;
      padding: 14px;
      display: flex; align-items: center; gap: 11px;
    }
    .admin-avatar {
      width: 40px; height: 40px; border-radius: 50%;
      background: rgb(207,17,17);
      display: grid; place-items: center;
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.1rem; font-weight: 800;
      color: #fff; flex-shrink: 0;
    }
    .admin-info strong {
      display: block; font-size: .82rem;
      color: #fff; font-weight: 600;
      white-space: nowrap; overflow: hidden;
      text-overflow: ellipsis; max-width: 150px;
    }
    .admin-info span { font-size: .7rem; color: rgba(255,255,255,.7); }
    .admin-status {
      margin-left: auto; flex-shrink: 0;
      width: 8px; height: 8px; border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 0 2px rgba(34,197,94,.25);
    }
    .sidebar-nav { flex: 1; overflow-y: auto; padding: 8px 0 16px; }
    .nav-section-label {
      font-size: .75rem; font-weight: 700;
      letter-spacing: 2px; text-transform: uppercase;
      color: #fff; padding: 18px 20px 6px;
    }
    .nav-item {
      display: flex; align-items: center; gap: 15px;
      padding: 11px 20px;
      color: rgba(255,255,255,.7);
      font-size: .85rem; font-weight: 500;
      cursor: pointer; border: none; background: none;
      width: 100%; text-align: left;
      transition: color .2s, background .2s;
      position: relative; text-decoration: none;
    }
    .nav-item i { width: 18px; font-size: .9rem; text-align: center; flex-shrink: 0; }
    .nav-item:hover { color: #fff; background: rgba(255,255,255,.05); }
    .nav-item.active { color: #fff; background: rgba(255,255,255,.15); }
    .nav-item.active::before {
      content: ''; position: absolute; left: 0; top: 0; bottom: 0;
      width: 3px; background: var(--red2); border-radius: 0 2px 2px 0;
    }
    .nav-item.active i { color: var(--red2); }
    .nav-badge {
      margin-left: auto; min-width: 20px; height: 20px;
      background: var(--red); color: #fff;
      border-radius: 10px; font-size: .65rem; font-weight: 700;
      display: grid; place-items: center; padding: 0 5px;
    }
    .sidebar-footer {
      padding: 14px 14px 20px;
      border-top: 1px solid rgba(255,255,255,.2);
    }
    .logout-btn {
      display: flex; align-items: center; gap: 10px;
      width: 100%; padding: 10px 14px;
      background: rgb(207,17,17); border-radius: 8px;
      color: #fff; font-size: .9rem; font-weight: 600;
      cursor: pointer; text-decoration: none;
      transition: transform .25s; border: none;
    }
    .logout-btn:hover { transform: translateY(-2px); }

    /* ═══════════ MAIN AREA ═══════════ */
    .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-height: 100vh; }
    .topbar {
      height: 85px; background: var(--surface);
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center;
      padding: 0 28px; gap: 16px;
      position: sticky; top: 0; z-index: 100;
      box-shadow: 0 1px 8px rgba(0,0,0,.05);
    }
    .topbar-toggle { display: none; background: none; border: none; font-size: 1.2rem; color: var(--muted); cursor: pointer; }
    .nav-logo-img { height: 78px; width: auto; }
    .topbar-title {
      font-family: 'Cormorant Garamond', serif;
      font-size: 1.2rem; font-weight: 800; color: var(--dark-txt);
    }
    .topbar-title span { color: var(--red); }
    .topbar-search {
      margin-left: auto;
      display: flex; align-items: center; gap: 10px;
      background: var(--offwhite); border: 1.5px solid var(--border);
      border-radius: 50px; padding: 8px 16px;
      min-width: 220px; transition: border-color .2s;
    }
    .topbar-search:focus-within { border-color: var(--blue); }
    .topbar-search i { color: var(--muted); font-size: .85rem; }
    .topbar-search input { border: none; background: none; outline: none; font-family: 'Outfit', sans-serif; font-size: .85rem; color: var(--dark-txt); width: 100%; }
    .topbar-search input::placeholder { color: var(--muted); }
    .topbar-actions { display: flex; align-items: center; gap: 10px; }
    .topbar-icon-btn {
      width: 38px; height: 38px; border-radius: 10px;
      border: 1.5px solid var(--border); background: var(--surface);
      display: grid; place-items: center;
      color: var(--muted); font-size: .9rem;
      cursor: pointer; position: relative;
      transition: border-color .2s, color .2s;
    }
    .topbar-icon-btn:hover { border-color: var(--blue); color: var(--blue); }
    .topbar-icon-btn .notif-dot {
      position: absolute; top: 6px; right: 6px;
      width: 7px; height: 7px; border-radius: 50%;
      background: var(--red); border: 1.5px solid #fff;
    }
    .topbar-avatar {
      width: 38px; height: 38px; border-radius: 50%;
      background: #15317e;
      display: grid; place-items: center;
      font-family: 'Cormorant Garamond', serif;
      font-size: 1rem; font-weight: 800;
      color: #fff; cursor: pointer;
      border: 2px solid var(--border);
    }

    /* ═══════════ CONTENT ═══════════ */
    .content { padding: 28px; flex: 1; }
    .panel { display: none; animation: panelIn .4s ease both; }
    .panel.active { display: block; }
    @keyframes panelIn { from { opacity:0; transform:translateY(14px); } to { opacity:1; transform:none; } }

    /* ── WELCOME BANNER ── */
    .welcome-banner {
      background: #1a3a8f; border-radius: 12px;
      padding: 30px 36px;
      display: flex; align-items: center; justify-content: space-between;
      gap: 20px; margin-bottom: 26px;
      position: relative; overflow: hidden;
    }
    .welcome-banner::before {
      content: ''; position: absolute; right: -60px; top: -60px;
      width: 260px; height: 260px; border-radius: 50%;
      background: rgba(255,255,255,.04);
    }
    .welcome-banner::after {
      content: ''; position: absolute; right: 80px; bottom: -80px;
      width: 200px; height: 200px; border-radius: 50%;
      background: rgba(255,255,255,.03);
    }
    .wb-text { position: relative; z-index: 1; }
    .wb-text h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.7rem; font-weight: 800; color: #fff; margin-bottom: 6px; }
    .wb-text h2 em { color: var(--red2); font-style: normal; }
    .wb-text p { font-size: .88rem; color: rgba(255,255,255,.65); max-width: 420px; line-height: 1.6; }
    .wb-action { position: relative; z-index: 1; flex-shrink: 0; }

    /* ── STATS GRID ── */
    .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 26px; }
    .stat-card {
      background: var(--surface); border-radius: var(--r);
      border: 1px solid var(--border); box-shadow: var(--sh);
      padding: 20px; display: flex; align-items: center; gap: 16px;
      transition: transform .25s, box-shadow .25s;
    }
    .stat-card:hover { transform: translateY(-3px); box-shadow: var(--sh-md); }
    .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 1.2rem; flex-shrink: 0; }
    .stat-icon.red   { background: var(--red-soft);             color: var(--red); }
    .stat-icon.blue  { background: var(--blue-soft);            color: var(--blue); }
    .stat-icon.green { background: rgba(5,150,105,.09);         color: var(--success); }
    .stat-icon.amber { background: rgba(217,119,6,.09);         color: var(--warning); }
    .stat-body { flex: 1; min-width: 0; }
    .stat-body h4 { font-family: 'Cormorant Garamond', serif; font-size: 1.8rem; font-weight: 800; color: var(--dark-txt); line-height: 1; }
    .stat-body p  { font-size: .78rem; color: var(--muted); margin-top: 3px; }

    /* ── LAYOUT GRIDS ── */
    .two-col   { display: grid; grid-template-columns: 1.3fr 1fr; gap: 20px; margin-bottom: 26px; }
    .three-col { display: grid; grid-template-columns: repeat(3,1fr); gap: 16px; margin-bottom: 26px; }

    /* ── CARDS ── */
    .card { background: var(--surface); border-radius: var(--r); border: 1px solid var(--border); box-shadow: var(--sh); overflow: hidden; }
    .card-header { padding: 18px 22px 14px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid var(--border); }
    .card-header h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.1rem; font-weight: 700; color: var(--dark-txt); }
    .card-header h3 i { color: var(--red); margin-right: 7px; font-size: .9rem; }
    .card-body { padding: 18px 22px; }
    .view-all { font-size: .75rem; font-weight: 600; color: var(--blue); cursor: pointer; background: none; border: none; text-decoration: none; transition: color .2s; }
    .view-all:hover { color: var(--red); }

    /* ── TABLE ── */
    .data-table { width: 100%; border-collapse: collapse; }
    .data-table thead tr { background: var(--offwhite); }
    .data-table th { padding: 12px 18px; text-align: left; font-size: .72rem; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; color: var(--muted); border-bottom: 1px solid var(--border); white-space: nowrap; }
    .data-table td { padding: 13px 18px; font-size: .85rem; color: var(--dark-txt); border-bottom: 1px solid var(--border); vertical-align: middle; }
    .data-table tbody tr:last-child td { border-bottom: none; }
    .data-table tbody tr:hover { background: rgba(26,58,143,.02); }

    /* ── BADGES ── */
    .app-badge { padding: 4px 10px; border-radius: 50px; font-size: .7rem; font-weight: 700; white-space: nowrap; }
    .badge-pending  { background: rgba(217,119,6,.1);  color: var(--warning); }
    .badge-approved { background: rgba(5,150,105,.1);  color: var(--success); }
    .badge-review   { background: var(--blue-soft);    color: var(--blue); }
    .badge-rejected { background: rgba(204,34,0,.09);  color: var(--red); }

    /* ── APP LOGO INITIAL ── */
    .app-logo {
      width: 34px; height: 34px; border-radius: 8px;
      display: grid; place-items: center;
      font-size: .72rem; font-weight: 700;
      color: #fff; flex-shrink: 0;
    }

    /* ── BUTTONS ── */
    .btn-primary {
      padding: 10px 22px; background: rgb(207,17,17);
      color: #fff; border: none; border-radius: 50px;
      font-weight: 700; font-size: .83rem; cursor: pointer;
      transition: transform .2s, box-shadow .2s;
      display: inline-flex; align-items: center; gap: 8px;
    }
    .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(204,34,0,.3); }
    .btn-outline-blue {
      padding: 10px 22px; background: transparent;
      color: var(--blue); border: 1.5px solid var(--blue);
      border-radius: 50px; font-weight: 700; font-size: .83rem;
      cursor: pointer; transition: background .2s, color .2s;
      display: inline-flex; align-items: center; gap: 8px;
    }
    .btn-outline-blue:hover { background: var(--blue); color: #fff; }
    .save-btn {
      padding: 11px 28px;
      background: linear-gradient(135deg, var(--blue), var(--blue2));
      color: #fff; border: none; border-radius: 50px;
      font-weight: 700; font-size: .88rem; cursor: pointer;
      box-shadow: 0 4px 16px rgba(26,58,143,.3);
      transition: transform .2s, box-shadow .2s;
    }
    .save-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(26,58,143,.4); }
    .btn-sm {
      padding: 5px 12px; border-radius: 6px;
      font-size: .72rem; font-weight: 700;
      border: none; cursor: pointer;
      transition: opacity .2s;
      display: inline-flex; align-items: center; gap: 5px;
    }
    .btn-sm:hover { opacity: .85; }
    .btn-sm.approve { background: rgba(5,150,105,.12);  color: var(--success); }
    .btn-sm.review  { background: var(--blue-soft);      color: var(--blue); }
    .btn-sm.reject  { background: rgba(204,34,0,.1);     color: var(--red); }
    .btn-sm.pending { background: rgba(217,119,6,.1);    color: var(--warning); }
    .btn-sm.delete  { background: rgba(204,34,0,.1);     color: var(--red); }
    .btn-sm.edit    { background: var(--blue-soft);      color: var(--blue); }
    .btn-sm.view    { background: rgba(5,150,105,.1);    color: var(--success); }

    /* ── FORMS ── */
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    .form-group { display: flex; flex-direction: column; gap: 5px; }
    .form-group.full { grid-column: 1 / -1; }
    .form-group label { font-size: .78rem; font-weight: 600; color: var(--muted); text-transform: uppercase; letter-spacing: .8px; }
    .form-group input, .form-group select, .form-group textarea {
      padding: 10px 14px;
      border: 1.5px solid var(--border); border-radius: 8px;
      font-family: 'Outfit', sans-serif; font-size: .88rem;
      color: var(--dark-txt); background: var(--surface);
      outline: none; transition: border-color .2s; resize: none;
    }
    .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: var(--blue); }

    /* ── FILTER BAR ── */
    .filter-bar { display: flex; align-items: center; gap: 10px; margin-bottom: 22px; flex-wrap: wrap; }
    .filter-select {
      padding: 8px 14px; border-radius: 8px;
      border: 1.5px solid var(--border);
      background: var(--surface); color: var(--dark-txt);
      font-family: 'Outfit', sans-serif; font-size: .83rem;
      outline: none; cursor: pointer; transition: border-color .2s;
    }
    .filter-select:focus { border-color: var(--blue); }
    .search-bar {
      display: flex; align-items: center; gap: 8px;
      background: var(--surface); border: 1.5px solid var(--border);
      border-radius: 8px; padding: 8px 14px;
      flex: 1; min-width: 200px; transition: border-color .2s;
    }
    .search-bar:focus-within { border-color: var(--blue); }
    .search-bar input { border: none; outline: none; background: none; font-family: 'Outfit', sans-serif; font-size: .83rem; color: var(--dark-txt); width: 100%; }
    .search-bar i { color: var(--muted); font-size: .83rem; }

    /* ── PAGE HEADER ── */
    .page-header { margin-bottom: 24px; }
    .page-header h2 { font-family: 'Cormorant Garamond', serif; font-size: 1.6rem; font-weight: 800; color: var(--dark-txt); }
    .page-header p  { font-size: .87rem; color: var(--muted); margin-top: 4px; }
    .page-header-row { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 24px; }
    .breadcrumb { display: flex; align-items: center; gap: 6px; font-size: .78rem; color: var(--muted); margin-bottom: 6px; }
    .breadcrumb span { color: var(--muted); }
    .breadcrumb a { color: var(--blue); text-decoration: none; }
    .section-label {
      font-size: .72rem; font-weight: 700; letter-spacing: 1.8px;
      text-transform: uppercase; color: var(--muted);
      margin-bottom: 14px; margin-top: 24px;
      display: flex; align-items: center; gap: 8px;
    }
    .section-label::after { content: ''; flex: 1; height: 1px; background: var(--border); }

    /* ── INTERNSHIP CARD ── */
    .internship-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px,1fr)); gap: 18px; }
    .internship-card {
      background: var(--surface); border-radius: var(--r);
      border: 1px solid var(--border); box-shadow: var(--sh);
      padding: 20px; transition: transform .25s, box-shadow .25s, border-color .25s;
    }
    .internship-card:hover { transform: translateY(-4px); box-shadow: var(--sh-md); border-color: rgba(26,58,143,.25); }
    .ic-top { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 14px; }
    .ic-logo { width: 46px; height: 46px; border-radius: 12px; display: grid; place-items: center; font-size: .95rem; font-weight: 700; color: #fff; flex-shrink: 0; }
    .ic-company { font-size: .75rem; color: var(--muted); margin-bottom: 3px; }
    .ic-title { font-size: .95rem; font-weight: 700; color: var(--dark-txt); margin-bottom: 10px; line-height: 1.3; }
    .ic-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .ic-tag { padding: 3px 9px; border-radius: 50px; font-size: .7rem; font-weight: 600; background: var(--offwhite); color: var(--muted); border: 1px solid var(--border); }
    .ic-tag.blue { background: var(--blue-soft); color: var(--blue); border-color: transparent; }
    .ic-footer { display: flex; align-items: center; justify-content: space-between; padding-top: 12px; border-top: 1px solid var(--border); }
    .ic-deadline { font-size: .73rem; color: var(--muted); }
    .ic-deadline strong { color: var(--warning); }

    /* ── DOCUMENTS ── */
    .doc-list { display: flex; flex-direction: column; gap: 10px; }
    .doc-item { display: flex; align-items: center; gap: 14px; padding: 14px 16px; background: var(--offwhite); border-radius: 10px; border: 1px solid var(--border); }
    .doc-icon { width: 38px; height: 38px; border-radius: 8px; display: grid; place-items: center; font-size: 1rem; flex-shrink: 0; }
    .doc-icon.pdf { background: rgba(204,34,0,.1); color: var(--red); }
    .doc-icon.doc { background: var(--blue-soft); color: var(--blue); }
    .doc-icon.img { background: rgba(5,150,105,.1); color: var(--success); }
    .doc-info { flex: 1; }
    .doc-info strong { display: block; font-size: .85rem; color: var(--dark-txt); }
    .doc-info span   { font-size: .75rem; color: var(--muted); }
    .doc-actions { display: flex; gap: 8px; }
    .doc-btn {
      width: 30px; height: 30px; border-radius: 7px;
      border: 1.5px solid var(--border); background: var(--surface);
      display: grid; place-items: center;
      font-size: .75rem; cursor: pointer; color: var(--muted);
      transition: all .2s;
    }
    .doc-btn:hover { border-color: var(--blue); color: var(--blue); }
    .doc-btn.del:hover { border-color: var(--red); color: var(--red); }

    /* ── EVALUATIONS ── */
    .eval-card {
      background: var(--surface); border-radius: var(--r);
      border: 1px solid var(--border); box-shadow: var(--sh);
      padding: 22px; margin-bottom: 16px;
    }
    .eval-header { display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 16px; }
    .eval-header h4 { font-family: 'Cormorant Garamond', serif; font-size: 1.1rem; font-weight: 700; color: var(--dark-txt); }
    .eval-header span { font-size: .75rem; color: var(--muted); }
    .star { color: #f59e0b; font-size: 1rem; }
    .eval-comment { font-size: .85rem; color: var(--muted); line-height: 1.7; padding: 14px; background: var(--offwhite); border-radius: 8px; border-left: 3px solid var(--blue); margin-top: 12px; }

    /* ── NOTIFICATIONS ── */
    .notif-full-item {
      background: var(--surface); border-radius: 10px;
      border: 1px solid var(--border); padding: 16px 18px;
      display: flex; align-items: flex-start; gap: 14px;
      margin-bottom: 10px; transition: border-color .2s;
    }
    .notif-full-item.unread { border-left: 3px solid var(--red); background: rgba(204,34,0,.02); }
    .notif-full-item:hover { border-color: rgba(26,58,143,.25); }
    .notif-icon { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; font-size: .85rem; flex-shrink: 0; }
    .notif-icon.red   { background: var(--red-soft);            color: var(--red); }
    .notif-icon.blue  { background: var(--blue-soft);           color: var(--blue); }
    .notif-icon.green { background: rgba(5,150,105,.1);         color: var(--success); }
    .notif-icon.amber { background: rgba(217,119,6,.1);         color: var(--warning); }
    .notif-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--red); margin-top: 6px; flex-shrink: 0; }

    /* ── MODAL OVERLAY ── */
    .modal-overlay {
      display: none; position: fixed; inset: 0;
      background: rgba(0,0,0,.45); z-index: 900;
      align-items: center; justify-content: center;
    }
    .modal-overlay.open { display: flex; }
    .modal {
      background: var(--surface); border-radius: 16px;
      box-shadow: var(--sh-md); padding: 32px;
      width: 90%; max-width: 560px;
      animation: panelIn .3s ease both;
    }
    .modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
    .modal-header h3 { font-family: 'Cormorant Garamond', serif; font-size: 1.3rem; font-weight: 800; color: var(--dark-txt); }
    .modal-close { background: none; border: none; font-size: 1.2rem; color: var(--muted); cursor: pointer; }
    .modal-footer { display: flex; gap: 12px; justify-content: flex-end; margin-top: 24px; }

    /* ── EMPTY STATE ── */
    .empty-state { text-align: center; padding: 50px 20px; }
    .empty-state i { font-size: 3rem; color: var(--border); margin-bottom: 14px; display: block; }
    .empty-state h4 { font-size: 1rem; color: var(--dark-txt); margin-bottom: 6px; }
    .empty-state p  { font-size: .85rem; color: var(--muted); }

    /* ── STUDENTS PANEL ── */
    .student-avatar-sm {
      width: 34px; height: 34px; border-radius: 50%;
      background: var(--blue); color: #fff;
      display: grid; place-items: center;
      font-family: 'Cormorant Garamond', serif;
      font-size: .9rem; font-weight: 800; flex-shrink: 0;
    }

    /* ── SETTINGS ── */
    .setting-row { display: flex; align-items: center; justify-content: space-between; padding: 16px 0; border-bottom: 1px solid var(--border); }
    .setting-row:last-child { border-bottom: none; }
    .setting-info strong { display: block; font-size: .9rem; color: var(--dark-txt); }
    .setting-info span   { font-size: .8rem; color: var(--muted); }
    .toggle-switch { position: relative; width: 44px; height: 24px; }
    .toggle-switch input { opacity: 0; width: 0; height: 0; }
    .toggle-track {
      position: absolute; inset: 0;
      background: var(--border); border-radius: 12px;
      cursor: pointer; transition: background .3s;
    }
    .toggle-track::after {
      content: ''; position: absolute;
      width: 18px; height: 18px; border-radius: 50%;
      background: #fff; top: 3px; left: 3px;
      transition: transform .3s;
      box-shadow: 0 1px 4px rgba(0,0,0,.2);
    }
    .toggle-switch input:checked + .toggle-track { background: var(--blue); }
    .toggle-switch input:checked + .toggle-track::after { transform: translateX(20px); }

    /* ══════════════════════════════════════════
       RESPONSIVE — full mobile-first overhaul
    ══════════════════════════════════════════ */

    /* Sidebar overlay backdrop (mobile) */
    .sidebar-backdrop {
      display: none;
      position: fixed; inset: 0;
      background: rgba(0,0,0,.45);
      z-index: 499;
    }
    .sidebar-backdrop.open { display: block; }

    /* ── 1100px — tablets landscape ── */
    @media (max-width: 1100px) {
      .stats-row   { grid-template-columns: 1fr 1fr; }
      .two-col     { grid-template-columns: 1fr; }
      .three-col   { grid-template-columns: 1fr 1fr; }
    }

    /* ── 860px — tablets portrait & large phones ── */
    @media (max-width: 860px) {
      /* Sidebar slides off-canvas */
      .sidebar {
        transform: translateX(-100%);
        box-shadow: none;
        transition: transform .3s ease, box-shadow .3s ease;
      }
      .sidebar.open {
        transform: translateX(0);
        box-shadow: 4px 0 32px rgba(0,0,0,.25);
      }
      .main          { margin-left: 0; }
      .topbar-toggle { display: block; }

      /* Topbar: hide search on mid-size, keep actions */
      .topbar-search { display: none; }
      .topbar-title  { font-size: 1rem; }

      /* Grids */
      .stats-row  { grid-template-columns: 1fr 1fr; }
      .three-col  { grid-template-columns: 1fr; }
      .form-grid  { grid-template-columns: 1fr; }
      .form-group.full { grid-column: 1; }

      /* Welcome banner stacks */
      .welcome-banner {
        flex-direction: column;
        align-items: flex-start;
        padding: 22px 20px;
        gap: 14px;
      }

      /* Tables: enable horizontal scroll */
      .card { overflow-x: auto; }
      .data-table { min-width: 600px; }

      /* Doc items stack nicely */
      .doc-item { flex-wrap: wrap; gap: 10px; }

      /* Eval header stacks */
      .eval-header { flex-direction: column; gap: 10px; }

      /* Modal: full-width on tablets */
      .modal {
        width: 95%;
        max-width: 95%;
        padding: 24px 18px;
        max-height: 90vh;
        overflow-y: auto;
      }

      /* Page header row stacks */
      .page-header-row {
        flex-direction: column;
        align-items: flex-start;
      }
    }

    /* ── 600px — phones ── */
    @media (max-width: 600px) {
      .content { padding: 14px 12px; }
      .topbar  { padding: 0 14px; height: 60px; }
      .nav-logo-img { height: 52px; }

      /* Stats: single column */
      .stats-row { grid-template-columns: 1fr; gap: 12px; }

      /* Stat card compact */
      .stat-card { padding: 16px; }
      .stat-icon { width: 42px; height: 42px; font-size: 1rem; }
      .stat-body h4 { font-size: 1.5rem; }

      /* Welcome banner */
      .welcome-banner { padding: 18px 16px; border-radius: 10px; }
      .wb-text h2 { font-size: 1.3rem; }
      .wb-text p  { font-size: .82rem; }

      /* Cards */
      .card-header { padding: 14px 14px 12px; }
      .card-header h3 { font-size: 1rem; }

      /* Tables: allow horizontal scroll, hide less-critical columns */
      .data-table { min-width: 520px; }
      .data-table th,
      .data-table td { padding: 10px 12px; font-size: .8rem; }

      /* Internship grid: 1 col */
      .internship-grid { grid-template-columns: 1fr; }

      /* Filter bar wraps */
      .filter-bar { flex-direction: column; align-items: stretch; }
      .filter-select { width: 100%; }
      .search-bar { width: 100%; }

      /* Modals full screen */
      .modal-overlay { align-items: flex-end; }
      .modal {
        width: 100%;
        max-width: 100%;
        border-radius: 18px 18px 0 0;
        padding: 22px 16px 32px;
        max-height: 92vh;
        overflow-y: auto;
      }
      .modal-footer { flex-direction: column-reverse; }
      .modal-footer button,
      .modal-footer a { width: 100%; justify-content: center; }

      /* Buttons full-width in page header row */
      .page-header-row .btn-primary { width: 100%; justify-content: center; }

      /* Notification items */
      .notif-full-item { padding: 12px 14px; gap: 10px; }

      /* Sidebar width slightly narrower on very small screens */
      .sidebar { width: 240px; }

      /* Two-col settings: stack */
      .two-col { grid-template-columns: 1fr; }

      /* Topbar: compress */
      .topbar-title { font-size: .88rem; }
      .topbar-actions { gap: 6px; }
      .topbar-icon-btn { width: 34px; height: 34px; }
      .topbar-avatar   { width: 34px; height: 34px; font-size: .85rem; }
    }

    /* ── 400px — very small phones ── */
    @media (max-width: 400px) {
      .content { padding: 10px 8px; }
      .topbar  { padding: 0 10px; }
      .sidebar { width: 220px; }
      .stat-card { gap: 10px; padding: 14px; }
      .data-table { min-width: 460px; }
    }
  </style>
</head>
<body>

<!-- Backdrop (mobile sidebar overlay) -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- ═══════ SIDEBAR ═══════ -->
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-txt">
      <strong>INTERNSHIP Portal</strong>
      <span>Admin Dashboard</span>
      <div><span class="admin-badge">Admin</span></div>
    </div>
  </div>

  <div class="sidebar-admin">
    <div class="admin-avatar"><?= htmlspecialchars($admin_initials) ?></div>
    <div class="admin-info">
      <strong><?= htmlspecialchars($admin_name) ?></strong>
      <span>System Administrator</span>
    </div>
    <div class="admin-status"></div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Main Menu</div>
    <button class="nav-item active" data-panel="overview"><i class="fas fa-th-large"></i> Overview</button>
    <button class="nav-item" data-panel="students">
      <i class="fas fa-user-graduate"></i> Manage Students
      <?php if ($total_students > 0): ?><span class="nav-badge"><?= $total_students ?></span><?php endif; ?>
    </button>
    <button class="nav-item" data-panel="internships"><i class="fas fa-briefcase"></i> Internship Listings</button>
    <button class="nav-item" data-panel="applications">
      <i class="fas fa-file-alt"></i> Applications
      <?php if ($pending_notifs > 0): ?><span class="nav-badge"><?= $pending_notifs ?></span><?php endif; ?>
    </button>
    <button class="nav-item" data-panel="documents">
      <i class="fas fa-folder-open"></i> Documents
      <?php if ($total_docs > 0): ?><span class="nav-badge"><?= $total_docs ?></span><?php endif; ?>
    </button>

    <div class="nav-section-label">Assessment</div>
    <button class="nav-item" data-panel="evaluations"><i class="fas fa-star-half-alt"></i> Evaluations</button>

    <div class="nav-section-label">System</div>
    <button class="nav-item" data-panel="notifications">
      <i class="fas fa-bell"></i> Notifications
      <?php if ($pending_notifs > 0): ?><span class="nav-badge"><?= $pending_notifs ?></span><?php endif; ?>
    </button>
    <button class="nav-item" data-panel="settings"><i class="fas fa-cog"></i> Settings</button>
  </nav>

  <div class="sidebar-footer">
    <a href="admin-logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
  </div>
</aside>

<!-- ═══════ MAIN ═══════ -->
<div class="main">

  <header class="topbar">
    <button class="topbar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
    <img src="images/logo.png" alt="NIBS" class="nav-logo-img" onerror="this.style.display='none'"/>
    <span class="topbar-title" id="topbarTitle">Dashboard <span>Overview</span></span>
    <div class="topbar-search">
      <i class="fas fa-search"></i>
      <input type="text" placeholder="Search students, applications…" id="globalSearch"/>
    </div>
    <div class="topbar-actions">
      <button class="topbar-icon-btn" onclick="switchPanel('notifications')">
        <i class="fas fa-bell"></i>
        <?php if ($pending_notifs > 0): ?><span class="notif-dot"></span><?php endif; ?>
      </button>
      <div class="topbar-avatar" onclick="switchPanel('settings')"><?= htmlspecialchars($admin_initials) ?></div>
    </div>
  </header>

  <div class="content">

    <!-- ══════════════════════════════
         PANEL: OVERVIEW
    ══════════════════════════════ -->
    <div class="panel active" id="panel-overview">

      <div class="welcome-banner">
        <div class="wb-text">
          <h2>Welcome back, <em><?= htmlspecialchars(explode(' ', $admin_name)[0]) ?></em> 👋</h2>
          <p>Here's a snapshot of the NIBS Internship Portal. Review pending applications, manage students, and monitor overall progress.</p>
        </div>
        <div class="wb-action">
          <button class="btn-primary" onclick="switchPanel('applications')"><i class="fas fa-tasks"></i> Review Applications</button>
        </div>
      </div>

      <!-- Stats Row -->
      <div class="stats-row">
        <div class="stat-card">
          <div class="stat-icon blue"><i class="fas fa-user-graduate"></i></div>
          <div class="stat-body">
            <h4><?= $total_students ?></h4>
            <p>Total Students</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon red"><i class="fas fa-file-alt"></i></div>
          <div class="stat-body">
            <h4><?= $total_apps ?></h4>
            <p>Total Applications</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
          <div class="stat-body">
            <h4><?= $count_approved ?></h4>
            <p>Approved Placements</p>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
          <div class="stat-body">
            <h4><?= $count_pending + $count_review ?></h4>
            <p>Awaiting Review</p>
          </div>
        </div>
      </div>

      <!-- Second row -->
      <div class="two-col">
        <!-- Recent Applications -->
        <div class="card">
          <div class="card-header">
            <h3><i class="fas fa-file-alt"></i> Recent Applications</h3>
            <button class="view-all" onclick="switchPanel('applications')">View All →</button>
          </div>
          <div class="card-body" style="padding:0;">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Student</th>
                  <th>Company</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $recent_apps = mysqli_query($conn,
                  "SELECT a.*, s.username AS student_name FROM applications a
                   LEFT JOIN students s ON a.adm_no = s.adm_no
                   ORDER BY a.date_applied DESC LIMIT 5");
                if (mysqli_num_rows($recent_apps) > 0):
                  while ($a = mysqli_fetch_assoc($recent_apps)):
                    $bc = 'badge-pending';
                    if ($a['status']==='Approved')     $bc='badge-approved';
                    elseif ($a['status']==='Under Review') $bc='badge-review';
                    elseif ($a['status']==='Rejected') $bc='badge-rejected';
                    $parts = explode(' ', trim($a['student_name'] ?? 'NA'));
                    $ini   = strtoupper(substr($parts[0],0,1)) . (isset($parts[1]) ? strtoupper(substr($parts[1],0,1)) : '');
                ?>
                <tr>
                  <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                      <div class="student-avatar-sm"><?= $ini ?></div>
                      <div>
                        <strong style="display:block;font-size:.85rem;"><?= htmlspecialchars($a['student_name'] ?? '—') ?></strong>
                        <span style="font-size:.72rem;color:var(--muted);"><?= htmlspecialchars($a['adm_no']) ?></span>
                      </div>
                    </div>
                  </td>
                  <td><?= htmlspecialchars($a['company'] ?? '—') ?></td>
                  <td><span class="app-badge <?= $bc ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                  <td>
                    <form method="POST" action="admin_update_status.php" style="display:inline;">
                      <input type="hidden" name="app_id" value="<?= $a['id'] ?>">
                      <select name="status" onchange="this.form.submit()" class="filter-select" style="padding:4px 8px;font-size:.72rem;">
                        <option value="">Change…</option>
                        <option value="Pending">Pending</option>
                        <option value="Under Review">Under Review</option>
                        <option value="Approved">Approve</option>
                        <option value="Rejected">Reject</option>
                      </select>
                    </form>
                  </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="4" style="padding:30px;text-align:center;color:var(--muted);">No applications yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Quick Stats -->
        <div>
          <div class="card" style="margin-bottom:16px;">
            <div class="card-header"><h3><i class="fas fa-chart-pie"></i> Application Breakdown</h3></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:14px;">
              <?php
              $breakdown = [
                ['label'=>'Approved',    'count'=>$count_approved, 'color'=>'var(--success)', 'total'=>max($total_apps,1)],
                ['label'=>'Under Review','count'=>$count_review,   'color'=>'var(--blue)',    'total'=>max($total_apps,1)],
                ['label'=>'Pending',     'count'=>$count_pending,  'color'=>'var(--warning)', 'total'=>max($total_apps,1)],
                ['label'=>'Rejected',    'count'=>$count_rejected, 'color'=>'var(--red)',      'total'=>max($total_apps,1)],
              ];
              foreach ($breakdown as $b):
                $pct = $total_apps > 0 ? round($b['count'] / $b['total'] * 100) : 0;
              ?>
              <div>
                <div style="display:flex;justify-content:space-between;font-size:.8rem;margin-bottom:5px;">
                  <span><?= $b['label'] ?></span>
                  <strong><?= $b['count'] ?> (<?= $pct ?>%)</strong>
                </div>
                <div style="height:6px;background:var(--border);border-radius:3px;overflow:hidden;">
                  <div style="height:100%;width:<?= $pct ?>%;background:<?= $b['color'] ?>;border-radius:3px;transition:width 1s;"></div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="card">
            <div class="card-header"><h3><i class="fas fa-info-circle"></i> Portal Summary</h3></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:10px;">
              <div style="display:flex;justify-content:space-between;font-size:.85rem;padding:6px 0;border-bottom:1px solid var(--border);">
                <span style="color:var(--muted);">Total Internship Listings</span><strong><?= $total_internships ?></strong>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:.85rem;padding:6px 0;border-bottom:1px solid var(--border);">
                <span style="color:var(--muted);">Uploaded Documents</span><strong><?= $total_docs ?></strong>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:.85rem;padding:6px 0;">
                <span style="color:var(--muted);">Total Evaluations</span><strong><?= $total_evals ?></strong>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div><!-- /panel-overview -->


    <!-- ══════════════════════════════
         PANEL: STUDENTS
    ══════════════════════════════ -->
    <div class="panel" id="panel-students">
      <div class="page-header-row">
        <div class="page-header">
          <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Manage Students</div>
          <h2>Manage Students</h2>
          <p>View, add, edit and remove student records</p>
        </div>
        <button class="btn-primary" onclick="openModal('modalAddStudent')"><i class="fas fa-plus"></i> Add Student</button>
      </div>

      <div class="filter-bar">
        <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Search by name or admission no…" id="studentSearch"/></div>
        <select class="filter-select" id="studentProgrammeFilter">
          <option value="">All Programmes</option>
          <?php
          $progs_res = mysqli_query($conn, "SELECT DISTINCT programme FROM students WHERE programme IS NOT NULL AND programme != '' ORDER BY programme");
          while ($pr = mysqli_fetch_assoc($progs_res)):
          ?>
          <option value="<?= htmlspecialchars($pr['programme']) ?>"><?= htmlspecialchars($pr['programme']) ?></option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="card" style="overflow:visible;">
        <div class="card-body" style="padding:0;">
          <table class="data-table" id="studentsTable">
            <thead>
              <tr>
                <th>Student</th>
                <th>Adm No</th>
                <th>Programme</th>
                <th>Year</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $students_result = mysqli_query($conn, "SELECT * FROM students ORDER BY username ASC");
              if (mysqli_num_rows($students_result) > 0):
                while ($stu = mysqli_fetch_assoc($students_result)):
                  $sparts = explode(' ', trim($stu['username']));
                  $sini   = strtoupper(substr($sparts[0],0,1)) . (isset($sparts[1]) ? strtoupper(substr($sparts[1],0,1)) : '');
              ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:10px;">
                    <div class="student-avatar-sm"><?= $sini ?></div>
                    <strong style="font-size:.87rem;"><?= htmlspecialchars($stu['username']) ?></strong>
                  </div>
                </td>
                <td style="color:var(--muted);"><?= htmlspecialchars($stu['adm_no']) ?></td>
                <td><?= htmlspecialchars($stu['programme'] ?? '—') ?></td>
                <td><?= htmlspecialchars($stu['year_of_study'] ?? '—') ?></td>
                <td style="color:var(--muted);"><?= htmlspecialchars($stu['phone'] ?? '—') ?></td>
                <td style="color:var(--muted);font-size:.8rem;"><?= htmlspecialchars($stu['email']) ?></td>
                <td>
                  <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button class="btn-sm edit"
                      onclick="openEditStudent(
                        '<?= htmlspecialchars($stu['adm_no'],ENT_QUOTES) ?>',
                        '<?= htmlspecialchars($stu['username'],ENT_QUOTES) ?>',
                        '<?= htmlspecialchars($stu['email'],ENT_QUOTES) ?>',
                        '<?= htmlspecialchars($stu['phone'] ?? '',ENT_QUOTES) ?>',
                        '<?= htmlspecialchars($stu['programme'] ?? '',ENT_QUOTES) ?>',
                        '<?= htmlspecialchars($stu['year_of_study'] ?? '',ENT_QUOTES) ?>'
                      )"><i class="fas fa-edit"></i> Edit</button>
                    <form method="POST" action="admin_delete_student.php" style="display:inline;"
                          onsubmit="return confirm('Delete <?= htmlspecialchars($stu['username'],ENT_QUOTES) ?>? This cannot be undone.')">
                      <input type="hidden" name="adm_no" value="<?= $stu['adm_no'] ?>">
                      <button type="submit" class="btn-sm delete"><i class="fas fa-trash"></i> Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="7" style="padding:30px;text-align:center;color:var(--muted);">No students found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div><!-- /panel-students -->


    <!-- ══════════════════════════════
         PANEL: INTERNSHIPS
    ══════════════════════════════ -->
    <div class="panel" id="panel-internships">
      <div class="page-header-row">
        <div class="page-header">
          <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Internship Listings</div>
          <h2>Internship Listings</h2>
          <p>Add, edit and remove available internship opportunities</p>
        </div>
        <button class="btn-primary" onclick="openModal('modalAddInternship')"><i class="fas fa-plus"></i> Add Internship</button>
      </div>

      <div class="internship-grid">
        <?php
        $internships_result = mysqli_query($conn, "SELECT * FROM internships ORDER BY deadline ASC");
        $colors = ['#1a3a8f','#cc2200','#059669','#d97706','#7c3aed'];
        $ci = 0;
        if (mysqli_num_rows($internships_result) > 0):
          while ($intern = mysqli_fetch_assoc($internships_result)):
            $col = $colors[$ci % count($colors)]; $ci++;
        ?>
        <div class="internship-card">
          <div class="ic-top">
            <div>
              <div class="ic-logo" style="background:<?= $col ?>;"><?= strtoupper(substr($intern['company']??'IN',0,2)) ?></div>
            </div>
            <div style="display:flex;gap:6px;">
              <button class="btn-sm edit"
                onclick="openEditInternship(
                  '<?= $intern['id'] ?>',
                  '<?= htmlspecialchars($intern['company']??'',ENT_QUOTES) ?>',
                  '<?= htmlspecialchars($intern['title']??'',ENT_QUOTES) ?>',
                  '<?= htmlspecialchars($intern['location']??'',ENT_QUOTES) ?>',
                  '<?= htmlspecialchars($intern['type']??'',ENT_QUOTES) ?>',
                  '<?= htmlspecialchars($intern['deadline']??'',ENT_QUOTES) ?>',
                  '<?= htmlspecialchars($intern['description']??'',ENT_QUOTES) ?>'
                )"><i class="fas fa-edit"></i></button>
              <form method="POST" action="admin_delete_internship.php" style="display:inline;"
                    onsubmit="return confirm('Delete this internship listing?')">
                <input type="hidden" name="id" value="<?= $intern['id'] ?>">
                <button type="submit" class="btn-sm delete"><i class="fas fa-trash"></i></button>
              </form>
            </div>
          </div>
          <p class="ic-company"><?= htmlspecialchars($intern['company'] ?? '—') ?></p>
          <p class="ic-title"><?= htmlspecialchars($intern['title'] ?? '—') ?></p>
          <div class="ic-tags">
            <?php if (!empty($intern['location'])): ?><span class="ic-tag"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($intern['location']) ?></span><?php endif; ?>
            <?php if (!empty($intern['type'])): ?><span class="ic-tag blue"><?= htmlspecialchars($intern['type']) ?></span><?php endif; ?>
          </div>
          <div class="ic-footer">
            <p class="ic-deadline">Deadline: <strong><?= htmlspecialchars($intern['deadline'] ?? '—') ?></strong></p>
          </div>
        </div>
        <?php endwhile; else: ?>
        <div class="empty-state" style="grid-column:1/-1;">
          <i class="fas fa-briefcase"></i>
          <h4>No Internship Listings</h4>
          <p>Add your first internship listing using the button above.</p>
        </div>
        <?php endif; ?>
      </div>
    </div><!-- /panel-internships -->


    <!-- ══════════════════════════════
         PANEL: APPLICATIONS
    ══════════════════════════════ -->
    <div class="panel" id="panel-applications">
      <div class="page-header-row">
        <div class="page-header">
          <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Applications</div>
          <h2>All Applications</h2>
          <p>Review, approve or reject student internship applications</p>
        </div>
      </div>

      <div class="filter-bar">
        <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Search student or company…" id="appSearch"/></div>
        <select class="filter-select" id="appStatusFilter">
          <option value="">All Statuses</option>
          <option value="Pending">Pending</option>
          <option value="Under Review">Under Review</option>
          <option value="Approved">Approved</option>
          <option value="Rejected">Rejected</option>
        </select>
      </div>

      <div class="card" style="overflow:visible;">
        <div class="card-body" style="padding:0;">
          <table class="data-table" id="appsTable">
            <thead>
              <tr>
                <th>Student</th>
                <th>Company</th>
                <th>Position</th>
                <th>Date Applied</th>
                <th>Status</th>
                <th>Change Status</th>
              </tr>
            </thead>
            <tbody>
              <?php
              $apps_result = mysqli_query($conn,
                "SELECT a.*, s.username AS student_name FROM applications a
                 LEFT JOIN students s ON a.adm_no = s.adm_no
                 ORDER BY a.date_applied DESC");
              if (mysqli_num_rows($apps_result) > 0):
                while ($app = mysqli_fetch_assoc($apps_result)):
                  $bc = 'badge-pending';
                  if ($app['status']==='Approved')     $bc='badge-approved';
                  elseif ($app['status']==='Under Review') $bc='badge-review';
                  elseif ($app['status']==='Rejected') $bc='badge-rejected';
                  $aparts = explode(' ', trim($app['student_name']??'NA'));
                  $aini   = strtoupper(substr($aparts[0],0,1)) . (isset($aparts[1]) ? strtoupper(substr($aparts[1],0,1)) : '');
              ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:8px;">
                    <div class="student-avatar-sm"><?= $aini ?></div>
                    <div>
                      <strong style="display:block;font-size:.85rem;"><?= htmlspecialchars($app['student_name']??'—') ?></strong>
                      <span style="font-size:.72rem;color:var(--muted);"><?= htmlspecialchars($app['adm_no']) ?></span>
                    </div>
                  </div>
                </td>
                <td>
                  <div style="display:flex;align-items:center;gap:8px;">
                    <div class="app-logo" style="background:<?= $colors[crc32($app['company']??'')%count($colors)] ?>;"><?= strtoupper(substr($app['company']??'NA',0,2)) ?></div>
                    <?= htmlspecialchars($app['company']??'—') ?>
                  </div>
                </td>
                <td style="color:var(--muted);"><?= htmlspecialchars($app['position']??'—') ?></td>
                <td style="color:var(--muted);font-size:.82rem;"><?= htmlspecialchars($app['date_applied']??'—') ?></td>
                <td><span class="app-badge <?= $bc ?>"><?= htmlspecialchars($app['status']) ?></span></td>
                <td>
                  <form method="POST" action="admin_update_status.php">
                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                      <button type="submit" name="status" value="Approved"    class="btn-sm approve"><i class="fas fa-check"></i> Approve</button>
                      <button type="submit" name="status" value="Under Review" class="btn-sm review"><i class="fas fa-eye"></i> Review</button>
                      <button type="submit" name="status" value="Rejected"    class="btn-sm reject"><i class="fas fa-times"></i> Reject</button>
                    </div>
                  </form>
                </td>
              </tr>
              <?php endwhile; else: ?>
              <tr><td colspan="6" style="padding:30px;text-align:center;color:var(--muted);">No applications found.</td></tr>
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
      <div class="page-header">
        <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Documents</div>
        <h2>Student Documents</h2>
        <p>View and manage all uploaded student documents</p>
      </div>

      <div class="filter-bar">
        <div class="search-bar"><i class="fas fa-search"></i><input type="text" placeholder="Search by student or filename…" id="docSearch"/></div>
      </div>

      <div class="doc-list" id="docList">
        <?php
        $docs_result = mysqli_query($conn,
          "SELECT d.*, s.username AS student_name FROM documents d
           LEFT JOIN students s ON d.adm_no = s.adm_no
           ORDER BY d.uploaded_at DESC");
        if (mysqli_num_rows($docs_result) > 0):
          while ($doc = mysqli_fetch_assoc($docs_result)):
            $ext = strtolower(pathinfo($doc['file_name']??'', PATHINFO_EXTENSION));
            $ic  = in_array($ext,['jpg','jpeg','png','gif']) ? 'img' : ($ext==='pdf' ? 'pdf' : 'doc');
            $fa  = in_array($ext,['jpg','jpeg','png','gif']) ? 'fa-file-image' : ($ext==='pdf' ? 'fa-file-pdf' : 'fa-file-word');
        ?>
        <div class="doc-item">
          <div class="doc-icon <?= $ic ?>"><i class="fas <?= $fa ?>"></i></div>
          <div class="doc-info">
            <strong><?= htmlspecialchars($doc['file_name']??'') ?></strong>
            <span>
              <?= htmlspecialchars($doc['student_name']??$doc['adm_no']) ?> ·
              Uploaded: <?= htmlspecialchars($doc['uploaded_at']??'') ?>
            </span>
          </div>
          <div class="doc-actions">
            <a href="uploads/<?= htmlspecialchars($doc['file_name']??'') ?>" target="_blank" class="doc-btn" title="View"><i class="fas fa-eye"></i></a>
            <form action="admin_delete_document.php" method="POST" style="display:inline;"
                  onsubmit="return confirm('Delete this document?')">
              <input type="hidden" name="id" value="<?= $doc['id'] ?>">
              <input type="hidden" name="file_name" value="<?= htmlspecialchars($doc['file_name']??'') ?>">
              <button type="submit" class="doc-btn del" title="Delete"><i class="fas fa-trash"></i></button>
            </form>
          </div>
        </div>
        <?php endwhile; else: ?>
        <div class="empty-state">
          <i class="fas fa-folder-open"></i>
          <h4>No Documents Uploaded</h4>
          <p>Student documents will appear here once uploaded.</p>
        </div>
        <?php endif; ?>
      </div>
    </div><!-- /panel-documents -->


    <!-- ══════════════════════════════
         PANEL: EVALUATIONS
    ══════════════════════════════ -->
    <div class="panel" id="panel-evaluations">
      <div class="page-header-row">
        <div class="page-header">
          <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Evaluations</div>
          <h2>Student Evaluations</h2>
          <p>Submit and manage internship performance evaluations</p>
        </div>
        <button class="btn-primary" onclick="openModal('modalAddEval')"><i class="fas fa-plus"></i> Add Evaluation</button>
      </div>

      <?php
      $evals_result = mysqli_query($conn,
        "SELECT e.*, s.username AS student_name FROM evaluations e
         LEFT JOIN students s ON e.adm_no = s.adm_no
         ORDER BY e.eval_date DESC");
      if (mysqli_num_rows($evals_result) > 0):
        while ($ev = mysqli_fetch_assoc($evals_result)):
          $score = intval($ev['score'] ?? 0);
      ?>
      <div class="eval-card">
        <div class="eval-header">
          <div>
            <h4><?= htmlspecialchars($ev['eval_title'] ?? 'Evaluation') ?></h4>
            <span>
              Student: <strong><?= htmlspecialchars($ev['student_name'] ?? $ev['adm_no']) ?></strong> ·
              By: <?= htmlspecialchars($ev['evaluated_by'] ?? '—') ?> ·
              <?= htmlspecialchars($ev['eval_date'] ?? '') ?>
            </span>
          </div>
          <div style="display:flex;gap:6px;align-items:center;">
            <span class="app-badge badge-approved">Submitted</span>
            <form method="POST" action="admin_delete_eval.php" style="display:inline;"
                  onsubmit="return confirm('Delete this evaluation?')">
              <input type="hidden" name="id" value="<?= $ev['id'] ?>">
              <button type="submit" class="btn-sm delete"><i class="fas fa-trash"></i></button>
            </form>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:6px;margin-bottom:12px;">
          <?php for ($s=1;$s<=5;$s++): ?>
          <i class="fas fa-star star" style="<?= $s>$score?'color:var(--border)':'' ?>"></i>
          <?php endfor; ?>
          <span style="font-size:.85rem;font-weight:700;color:var(--dark-txt);"><?= $score ?> / 5.0</span>
        </div>
        <?php if (!empty($ev['comments'])): ?>
        <div class="eval-comment"><?= htmlspecialchars($ev['comments']) ?></div>
        <?php endif; ?>
      </div>
      <?php endwhile; else: ?>
      <div class="eval-card" style="border:2px dashed var(--border);background:var(--offwhite);box-shadow:none;">
        <div class="empty-state">
          <i class="fas fa-clipboard-list"></i>
          <h4>No Evaluations Yet</h4>
          <p>Use the button above to submit the first evaluation.</p>
        </div>
      </div>
      <?php endif; ?>
    </div><!-- /panel-evaluations -->


    <!-- ══════════════════════════════
         PANEL: NOTIFICATIONS
    ══════════════════════════════ -->
    <div class="panel" id="panel-notifications">
      <div class="page-header">
        <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Notifications</div>
        <h2>Notifications</h2>
        <p>System alerts and activity requiring your attention</p>
      </div>

      <?php if ($count_pending > 0): ?>
      <div class="notif-full-item unread">
        <div class="notif-icon amber"><i class="fas fa-hourglass-half"></i></div>
        <div style="flex:1;">
          <p style="font-size:.9rem;"><strong>Pending Applications</strong></p>
          <p style="font-size:.85rem;margin-top:4px;"><?= $count_pending ?> application(s) are pending and require your review.</p>
        </div>
        <div class="notif-dot"></div>
      </div>
      <?php endif; ?>

      <?php if ($count_review > 0): ?>
      <div class="notif-full-item unread">
        <div class="notif-icon blue"><i class="fas fa-search"></i></div>
        <div style="flex:1;">
          <p style="font-size:.9rem;"><strong>Applications Under Review</strong></p>
          <p style="font-size:.85rem;margin-top:4px;"><?= $count_review ?> application(s) are currently under review. Approve or reject to finalise.</p>
        </div>
        <div class="notif-dot"></div>
      </div>
      <?php endif; ?>

      <?php if ($total_docs > 0): ?>
      <div class="notif-full-item">
        <div class="notif-icon green"><i class="fas fa-file-upload"></i></div>
        <div style="flex:1;">
          <p style="font-size:.9rem;"><strong>Documents Available</strong></p>
          <p style="font-size:.85rem;margin-top:4px;"><?= $total_docs ?> document(s) have been uploaded by students and are available for review.</p>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($count_approved > 0): ?>
      <div class="notif-full-item">
        <div class="notif-icon green"><i class="fas fa-check-circle"></i></div>
        <div style="flex:1;">
          <p style="font-size:.9rem;"><strong>Approved Placements</strong></p>
          <p style="font-size:.85rem;margin-top:4px;"><?= $count_approved ?> student(s) have approved internship placements.</p>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($count_pending === 0 && $count_review === 0): ?>
      <div class="empty-state">
        <i class="fas fa-bell-slash"></i>
        <h4>No urgent notifications</h4>
        <p>All applications are up to date. Great work!</p>
      </div>
      <?php endif; ?>
    </div><!-- /panel-notifications -->


    <!-- ══════════════════════════════
         PANEL: SETTINGS
    ══════════════════════════════ -->
    <div class="panel" id="panel-settings">
      <div class="page-header">
        <div class="breadcrumb"><a href="#">Dashboard</a><span>/</span> Settings</div>
        <h2>System Settings</h2>
        <p>Manage your admin account and portal preferences</p>
      </div>

      <div class="two-col">
        <div>
          <!-- Admin Profile -->
          <div class="card" style="margin-bottom:20px;">
            <div class="card-header"><h3><i class="fas fa-user-shield"></i> Admin Profile</h3></div>
            <div class="card-body">
              <div style="display:flex;align-items:center;gap:18px;margin-bottom:22px;">
                <div style="width:70px;height:70px;border-radius:50%;background:var(--blue);display:grid;place-items:center;font-family:'Cormorant Garamond',serif;font-size:1.8rem;font-weight:800;color:#fff;border:4px solid var(--border);box-shadow:var(--sh-md);">
                  <?= htmlspecialchars($admin_initials) ?>
                </div>
                <div>
                  <strong style="display:block;font-size:1rem;color:var(--dark-txt);"><?= htmlspecialchars($admin_name) ?></strong>
                  <span style="font-size:.82rem;color:var(--muted);">System Administrator</span>
                </div>
              </div>
              <form action="admin_update_profile.php" method="POST">
                <input type="hidden" name="admin_id" value="<?= htmlspecialchars($admin_id) ?>">
                <div class="form-grid" style="grid-template-columns:1fr;">
                  <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="admin_name" value="<?= htmlspecialchars($admin_name) ?>"/>
                  </div>
                  <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="admin_email" value="<?= htmlspecialchars($_SESSION['admin_email'] ?? '') ?>"/>
                  </div>
                </div>
                <button type="submit" class="save-btn" style="margin-top:16px;"><i class="fas fa-save"></i> Save Changes</button>
              </form>
            </div>
          </div>

          <!-- Change Password -->
          <div class="card">
            <div class="card-header"><h3><i class="fas fa-lock"></i> Change Password</h3></div>
            <div class="card-body">
              <form action="admin_change_password.php" method="POST">
                <input type="hidden" name="admin_id" value="<?= htmlspecialchars($admin_id) ?>">
                <div class="form-grid" style="grid-template-columns:1fr;">
                  <div class="form-group"><label>Current Password</label><input type="password" name="current_password" required/></div>
                  <div class="form-group"><label>New Password</label><input type="password" name="new_password" minlength="8" required/></div>
                  <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" minlength="8" required/></div>
                </div>
                <button type="submit" class="save-btn" style="margin-top:14px;"><i class="fas fa-key"></i> Update Password</button>
              </form>
            </div>
          </div>
        </div>

        <div>
          <!-- Portal Preferences -->
          <div class="card">
            <div class="card-header"><h3><i class="fas fa-sliders-h"></i> Portal Preferences</h3></div>
            <div class="card-body">
              <div class="setting-row">
                <div class="setting-info">
                  <strong>Email Notifications</strong>
                  <span>Receive email alerts for new applications</span>
                </div>
                <label class="toggle-switch">
                  <input type="checkbox" checked>
                  <span class="toggle-track"></span>
                </label>
              </div>
              <div class="setting-row">
                <div class="setting-info">
                  <strong>Auto-Review Reminder</strong>
                  <span>Remind admin of pending reviews after 3 days</span>
                </div>
                <label class="toggle-switch">
                  <input type="checkbox">
                  <span class="toggle-track"></span>
                </label>
              </div>
              <div class="setting-row">
                <div class="setting-info">
                  <strong>Document Upload Alerts</strong>
                  <span>Get notified when students upload documents</span>
                </div>
                <label class="toggle-switch">
                  <input type="checkbox" checked>
                  <span class="toggle-track"></span>
                </label>
              </div>
              <div class="setting-row">
                <div class="setting-info">
                  <strong>Maintenance Mode</strong>
                  <span>Disable student portal access temporarily</span>
                </div>
                <label class="toggle-switch">
                  <input type="checkbox">
                  <span class="toggle-track"></span>
                </label>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div><!-- /panel-settings -->

  </div><!-- /content -->
</div><!-- /main -->


<!-- ══════════════════════════════
     MODALS
══════════════════════════════ -->

<!-- Add Student Modal -->
<div class="modal-overlay" id="modalAddStudent">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-user-plus" style="color:var(--blue);margin-right:8px;"></i> Add New Student</h3>
      <button class="modal-close" onclick="closeModal('modalAddStudent')"><i class="fas fa-times"></i></button>
    </div>
    <form action="admin_add_student.php" method="POST">
      <div class="form-grid">
        <div class="form-group full"><label>Full Name</label><input type="text" name="username" required/></div>
        <div class="form-group"><label>Admission No</label><input type="text" name="adm_no" required/></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" required/></div>
        <div class="form-group"><label>Phone</label><input type="tel" name="phone"/></div>
        <div class="form-group"><label>Programme</label><input type="text" name="programme"/></div>
        <div class="form-group"><label>Year of Study</label>
          <select name="year_of_study">
            <option value="1">Year 1</option>
            <option value="2">Year 2</option>
            <option value="3">Year 3</option>
          </select>
        </div>
        <div class="form-group full"><label>Password</label><input type="password" name="password" minlength="6" required/></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-outline-blue" onclick="closeModal('modalAddStudent')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Student</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Student Modal -->
<div class="modal-overlay" id="modalEditStudent">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-user-edit" style="color:var(--blue);margin-right:8px;"></i> Edit Student</h3>
      <button class="modal-close" onclick="closeModal('modalEditStudent')"><i class="fas fa-times"></i></button>
    </div>
    <form action="admin_edit_student.php" method="POST">
      <input type="hidden" name="adm_no" id="editStuAdm"/>
      <div class="form-grid">
        <div class="form-group full"><label>Full Name</label><input type="text" name="username" id="editStuName" required/></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" id="editStuEmail" required/></div>
        <div class="form-group"><label>Phone</label><input type="tel" name="phone" id="editStuPhone"/></div>
        <div class="form-group"><label>Programme</label><input type="text" name="programme" id="editStuProg"/></div>
        <div class="form-group"><label>Year of Study</label>
          <select name="year_of_study" id="editStuYear">
            <option value="1">Year 1</option>
            <option value="2">Year 2</option>
            <option value="3">Year 3</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-outline-blue" onclick="closeModal('modalEditStudent')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Update Student</button>
      </div>
    </form>
  </div>
</div>

<!-- Add Internship Modal -->
<div class="modal-overlay" id="modalAddInternship">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-briefcase" style="color:var(--blue);margin-right:8px;"></i> Add Internship Listing</h3>
      <button class="modal-close" onclick="closeModal('modalAddInternship')"><i class="fas fa-times"></i></button>
    </div>
    <form action="admin_add_internship.php" method="POST">
      <div class="form-grid">
        <div class="form-group"><label>Company</label><input type="text" name="company" required/></div>
        <div class="form-group"><label>Position Title</label><input type="text" name="title" required/></div>
        <div class="form-group"><label>Location</label><input type="text" name="location"/></div>
        <div class="form-group"><label>Type</label>
          <select name="type">
            <option value="Full-time">Full-time</option>
            <option value="Part-time">Part-time</option>
            <option value="Remote">Remote</option>
            <option value="Hybrid">Hybrid</option>
          </select>
        </div>
        <div class="form-group"><label>Application Deadline</label><input type="date" name="deadline"/></div>
        <div class="form-group full"><label>Description</label><textarea name="description" rows="3"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-outline-blue" onclick="closeModal('modalAddInternship')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save Listing</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Internship Modal -->
<div class="modal-overlay" id="modalEditInternship">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-edit" style="color:var(--blue);margin-right:8px;"></i> Edit Internship</h3>
      <button class="modal-close" onclick="closeModal('modalEditInternship')"><i class="fas fa-times"></i></button>
    </div>
    <form action="admin_edit_internship.php" method="POST">
      <input type="hidden" name="id" id="editIntId"/>
      <div class="form-grid">
        <div class="form-group"><label>Company</label><input type="text" name="company" id="editIntCompany" required/></div>
        <div class="form-group"><label>Position Title</label><input type="text" name="title" id="editIntTitle" required/></div>
        <div class="form-group"><label>Location</label><input type="text" name="location" id="editIntLocation"/></div>
        <div class="form-group"><label>Type</label>
          <select name="type" id="editIntType">
            <option value="Full-time">Full-time</option>
            <option value="Part-time">Part-time</option>
            <option value="Remote">Remote</option>
            <option value="Hybrid">Hybrid</option>
          </select>
        </div>
        <div class="form-group"><label>Deadline</label><input type="date" name="deadline" id="editIntDeadline"/></div>
        <div class="form-group full"><label>Description</label><textarea name="description" rows="3" id="editIntDesc"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-outline-blue" onclick="closeModal('modalEditInternship')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Update Listing</button>
      </div>
    </form>
  </div>
</div>

<!-- Add Evaluation Modal -->
<div class="modal-overlay" id="modalAddEval">
  <div class="modal">
    <div class="modal-header">
      <h3><i class="fas fa-star" style="color:var(--blue);margin-right:8px;"></i> Submit Evaluation</h3>
      <button class="modal-close" onclick="closeModal('modalAddEval')"><i class="fas fa-times"></i></button>
    </div>
    <form action="admin_add_evaluation.php" method="POST">
      <div class="form-grid">
        <div class="form-group">
          <label>Student (Adm No)</label>
          <select name="adm_no" required>
            <option value="">Select student…</option>
            <?php
            $stu_opts = mysqli_query($conn, "SELECT adm_no, username FROM students ORDER BY username");
            while ($so = mysqli_fetch_assoc($stu_opts)):
            ?>
            <option value="<?= htmlspecialchars($so['adm_no']) ?>"><?= htmlspecialchars($so['username']) ?> (<?= $so['adm_no'] ?>)</option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group"><label>Evaluation Title</label><input type="text" name="eval_title" placeholder="e.g. Mid-term Evaluation" required/></div>
        <div class="form-group"><label>Evaluated By</label><input type="text" name="evaluated_by" value="<?= htmlspecialchars($admin_name) ?>" required/></div>
        <div class="form-group"><label>Score (1–5)</label>
          <select name="score" required>
            <option value="5">5 – Excellent</option>
            <option value="4">4 – Good</option>
            <option value="3">3 – Average</option>
            <option value="2">2 – Below Average</option>
            <option value="1">1 – Poor</option>
          </select>
        </div>
        <div class="form-group"><label>Evaluation Date</label><input type="date" name="eval_date" required/></div>
        <div class="form-group full"><label>Comments / Feedback</label><textarea name="comments" rows="4" placeholder="Write detailed feedback…"></textarea></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn-outline-blue" onclick="closeModal('modalAddEval')">Cancel</button>
        <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Submit Evaluation</button>
      </div>
    </form>
  </div>
</div>


<script>
  console.log("js loaded");
document.addEventListener('DOMContentLoaded', function () {

  /* ════════════════════════════════
     HELPER — safe getElementById
     Returns null without throwing if
     the element doesn't exist yet.
  ════════════════════════════════ */
  function el(id) { return document.getElementById(id); }
  function on(id, evt, fn) { var e = el(id); if (e) e.addEventListener(evt, fn); }

  /* ════════════════════════════════
     PANEL SWITCHING
  ════════════════════════════════ */
  var panelTitles = {
    overview:      'Dashboard Overview',
    students:      'Manage Students',
    internships:   'Internship Listings',
    applications:  'All Applications',
    documents:     'Student Documents',
    evaluations:   'Evaluations',
    notifications: 'Notifications',
    settings:      'Settings'
  };

  function switchPanel(id) {
    // hide all panels
    document.querySelectorAll('.panel').forEach(function(p) {
      p.classList.remove('active');
    });
    // deactivate all nav items
    document.querySelectorAll('.nav-item').forEach(function(n) {
      n.classList.remove('active');
    });

    var panel  = el('panel-' + id);
    var navBtn = document.querySelector('[data-panel="' + id + '"]');

    if (panel)  panel.classList.add('active');
    if (navBtn) navBtn.classList.add('active');

    // update topbar title
    var titleEl = el('topbarTitle');
    if (titleEl && panelTitles[id]) {
      var words = panelTitles[id].split(' ');
      var last  = words.pop();
      titleEl.innerHTML = (words.length ? words.join(' ') + ' ' : '') + '<span>' + last + '</span>';
    }

    closeSidebar();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  // Attach nav button clicks
  document.querySelectorAll('.nav-item[data-panel]').forEach(function(btn) {
    btn.addEventListener('click', function() {
      switchPanel(btn.getAttribute('data-panel'));
    });
  });

  // Make switchPanel globally callable (used by inline onclick="switchPanel(...)")
  window.switchPanel = switchPanel;

  /* ════════════════════════════════
     SIDEBAR TOGGLE (mobile)
  ════════════════════════════════ */
  var sidebar  = el('sidebar');
  var backdrop = el('sidebarBackdrop');

  function openSidebar() {
    if (sidebar)  sidebar.classList.add('open');
    if (backdrop) backdrop.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    if (sidebar)  sidebar.classList.remove('open');
    if (backdrop) backdrop.classList.remove('open');
    document.body.style.overflow = '';
  }

  on('sidebarToggle', 'click', function() {
    if (sidebar && sidebar.classList.contains('open')) {
      closeSidebar();
    } else {
      openSidebar();
    }
  });

  if (backdrop) {
    backdrop.addEventListener('click', closeSidebar);
  }

  // Escape key closes sidebar and any open modal
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeSidebar();
      document.querySelectorAll('.modal-overlay.open').forEach(function(m) {
        m.classList.remove('open');
      });
      document.body.style.overflow = '';
    }
  });

  /* ════════════════════════════════
     MODALS
  ════════════════════════════════ */
  function openModal(id) {
    var m = el(id);
    if (!m) return;
    m.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeModal(id) {
    var m = el(id);
    if (!m) return;
    m.classList.remove('open');
    document.body.style.overflow = '';
  }

  // Close on clicking the dark overlay background
  document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
    overlay.addEventListener('click', function(e) {
      if (e.target === overlay) {
        overlay.classList.remove('open');
        document.body.style.overflow = '';
      }
    });
  });

  // Expose globally — used by inline onclick attributes in PHP HTML
  window.openModal  = openModal;
  window.closeModal = closeModal;

  /* ════════════════════════════════
     EDIT STUDENT — prefill modal
  ════════════════════════════════ */
  window.openEditStudent = function(adm, name, email, phone, prog, year) {
    var fields = {
      editStuAdm:   adm,
      editStuName:  name,
      editStuEmail: email,
      editStuPhone: phone,
      editStuProg:  prog,
      editStuYear:  year
    };
    Object.keys(fields).forEach(function(id) {
      var f = el(id);
      if (f) f.value = fields[id];
    });
    openModal('modalEditStudent');
  };

  /* ════════════════════════════════
     EDIT INTERNSHIP — prefill modal
  ════════════════════════════════ */
  window.openEditInternship = function(id, company, title, location, type, deadline, desc) {
    var fields = {
      editIntId:       id,
      editIntCompany:  company,
      editIntTitle:    title,
      editIntLocation: location,
      editIntType:     type,
      editIntDeadline: deadline,
      editIntDesc:     desc
    };
    Object.keys(fields).forEach(function(fid) {
      var f = el(fid);
      if (f) f.value = fields[fid];
    });
    openModal('modalEditInternship');
  };

  /* ════════════════════════════════
     LIVE SEARCH — Students table
  ════════════════════════════════ */
  on('studentSearch', 'input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('#studentsTable tbody tr').forEach(function(row) {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });

  /* ════════════════════════════════
     FILTER — Student Programme
  ════════════════════════════════ */
  on('studentProgrammeFilter', 'change', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('#studentsTable tbody tr').forEach(function(row) {
      row.style.display = (!q || row.textContent.toLowerCase().includes(q)) ? '' : 'none';
    });
  });

  /* ════════════════════════════════
     LIVE SEARCH + FILTER — Applications
  ════════════════════════════════ */
  function filterApps() {
    var qEl  = el('appSearch');
    var stEl = el('appStatusFilter');
    var q    = qEl  ? qEl.value.toLowerCase()  : '';
    var st   = stEl ? stEl.value.toLowerCase() : '';

    document.querySelectorAll('#appsTable tbody tr').forEach(function(row) {
      var txt    = row.textContent.toLowerCase();
      var matchQ  = !q  || txt.includes(q);
      var matchSt = !st || txt.includes(st);
      row.style.display = (matchQ && matchSt) ? '' : 'none';
    });
  }

  on('appSearch',        'input',  filterApps);
  on('appStatusFilter',  'change', filterApps);

  /* ════════════════════════════════
     LIVE SEARCH — Documents
  ════════════════════════════════ */
  on('docSearch', 'input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('#docList .doc-item').forEach(function(item) {
      item.style.display = item.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });

  /* ════════════════════════════════
     FLASH MESSAGE auto-dismiss
  ════════════════════════════════ */
  var flash = el('flashMessage');
  if (flash) {
    flash.style.transition = 'opacity 0.5s ease';
    setTimeout(function() { flash.style.opacity = '0'; }, 3500);
    setTimeout(function() { flash.style.display = 'none'; }, 4100);
  }

}); // end DOMContentLoaded
</script>
</body>
</html>
