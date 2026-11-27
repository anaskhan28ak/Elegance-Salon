<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Admin Panel - Elegance Salon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ===== ROOT VARIABLES ===== */
        :root {
            --primary: #ff6b8b;
            --primary-dark: #e8436e;
            --primary-light: #ffd4dc;
            --sidebar-width: 260px;
            --sidebar-collapsed: 70px;
            --header-height: 70px;
            --bg-main: #f0f2f5;
            --card-shadow: 0 2px 12px rgba(0,0,0,0.06);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-main);
            overflow-x: hidden;
        }

        /* ===== SIDEBAR ===== */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            bottom: 0;
            width: var(--sidebar-width);
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 50%, #0f0f1f 100%);
            color: white;
            padding: 0;
            z-index: 1050;
            transition: var(--transition);
            overflow-y: auto;
            overflow-x: hidden;
            box-shadow: 4px 0 30px rgba(0,0,0,0.15);
        }

        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: transparent; }
        .sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }

        .sidebar .brand {
            padding: 20px 24px 18px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .sidebar .brand h4 {
            font-weight: 800;
            font-size: 20px;
            margin: 0;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sidebar .brand h4 i { font-size: 24px; }
        .sidebar .brand small {
            color: rgba(255,255,255,0.35);
            font-size: 10px;
            font-weight: 400;
            letter-spacing: 1px;
            text-transform: uppercase;
            display: block;
            margin-top: 2px;
        }

        .sidebar .nav-section {
            padding: 16px 20px 8px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255,255,255,0.25);
            font-weight: 600;
        }

        .sidebar .nav-item {
            padding: 0 12px;
            margin-bottom: 2px;
        }

        .sidebar .nav-item a {
            color: rgba(255,255,255,0.55);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 10px 14px;
            border-radius: 12px;
            transition: var(--transition);
            font-size: 14px;
            font-weight: 500;
            gap: 12px;
            position: relative;
        }

        .sidebar .nav-item a:hover {
            background: rgba(255,255,255,0.07);
            color: white;
        }

        .sidebar .nav-item a.active {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            box-shadow: 0 4px 20px rgba(255,107,139,0.3);
        }

        .sidebar .nav-item a i {
            width: 22px;
            font-size: 18px;
            text-align: center;
            flex-shrink: 0;
        }

        .sidebar .nav-item a .badge {
            margin-left: auto;
            background: rgba(255,255,255,0.15);
            color: white;
            font-size: 10px;
            padding: 2px 10px;
            border-radius: 20px;
            font-weight: 600;
        }

        .sidebar .nav-item a.active .badge {
            background: rgba(255,255,255,0.25);
        }

        .sidebar .nav-divider {
            height: 1px;
            background: rgba(255,255,255,0.05);
            margin: 12px 24px;
        }

        /* ===== USER CARD IN SIDEBAR ===== */
        .sidebar .user-card {
            padding: 16px 20px;
            border-top: 1px solid rgba(255,255,255,0.06);
            margin-top: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            position: sticky;
            bottom: 0;
            background: rgba(26,26,46,0.95);
            backdrop-filter: blur(10px);
        }

        .sidebar .user-card img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,0.15);
            flex-shrink: 0;
        }

        .sidebar .user-card .info {
            flex: 1;
            min-width: 0;
        }
        .sidebar .user-card .info .name {
            font-size: 14px;
            font-weight: 600;
            color: white;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar .user-card .info .role {
            font-size: 11px;
            color: rgba(255,255,255,0.4);
        }
        .sidebar .user-card .logout-btn {
            color: rgba(255,255,255,0.3);
            font-size: 18px;
            transition: var(--transition);
            padding: 6px;
        }
        .sidebar .user-card .logout-btn:hover {
            color: #ff6b8b;
        }

        /* ===== TOGGLE BUTTON ===== */
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 14px;
            left: 14px;
            z-index: 1060;
            background: white;
            border: none;
            width: 44px;
            height: 44px;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
            font-size: 20px;
            color: #333;
            transition: var(--transition);
            cursor: pointer;
        }
        .sidebar-toggle:hover {
            background: var(--primary);
            color: white;
        }

        /* ===== OVERLAY ===== */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1040;
            backdrop-filter: blur(4px);
        }
        .sidebar-overlay.active {
            display: block;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px 25px 40px;
            min-height: 100vh;
            transition: var(--transition);
        }

        /* ===== TOP BAR ===== */
        .top-bar {
            background: white;
            border-radius: 16px;
            padding: 16px 24px;
            margin-bottom: 25px;
            box-shadow: var(--card-shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .top-bar .page-title h4 {
            font-weight: 700;
            font-size: 20px;
            margin: 0;
            color: #1a1a2e;
        }
        .top-bar .page-title small {
            color: #999;
            font-size: 13px;
        }

        .top-bar .actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .top-bar .actions .btn-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            border: none;
            background: #f5f5f5;
            color: #666;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .top-bar .actions .btn-icon:hover {
            background: var(--primary);
            color: white;
        }

        /* ===== STAT CARDS ===== */
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px 22px;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            border: 1px solid rgba(0,0,0,0.03);
            height: 100%;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.08);
        }

        .stat-card .icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .stat-card .icon.pink { background: #fce4ec; color: #e8436e; }
        .stat-card .icon.blue { background: #e3f2fd; color: #1976d2; }
        .stat-card .icon.green { background: #e8f5e9; color: #388e3c; }
        .stat-card .icon.orange { background: #fff3e0; color: #f57c00; }
        .stat-card .icon.purple { background: #f3e5f5; color: #7b1fa2; }

        .stat-card .number {
            font-size: 26px;
            font-weight: 700;
            color: #1a1a2e;
            margin: 4px 0 0;
            line-height: 1.2;
        }
        .stat-card .label {
            color: #999;
            font-size: 13px;
            font-weight: 500;
        }
        .stat-card .trend {
            font-size: 12px;
            font-weight: 600;
        }
        .stat-card .trend.up { color: #388e3c; }
        .stat-card .trend.down { color: #d32f2f; }

        /* ===== CARDS ===== */
        .card-custom {
            background: white;
            border-radius: 16px;
            border: none;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            margin-bottom: 24px;
        }

        .card-custom .card-header {
            background: transparent;
            border-bottom: 1px solid #f0f0f0;
            padding: 16px 22px;
            font-weight: 600;
            font-size: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .card-custom .card-body {
            padding: 20px 22px;
        }

        /* ===== TABLES ===== */
        .table-responsive-custom {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table-custom {
            width: 100%;
            margin: 0;
            font-size: 14px;
        }

        .table-custom th {
            font-weight: 600;
            color: #666;
            border-bottom: 2px solid #f0f0f0;
            padding: 12px 14px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .table-custom td {
            padding: 11px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #f5f5f5;
        }

        .table-custom tr:hover { background: #fafafa; }

        /* ===== BADGES ===== */
        .badge-status {
            padding: 4px 14px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 11px;
            white-space: nowrap;
        }
        .badge-status.completed { background: #e8f5e9; color: #2e7d32; }
        .badge-status.confirmed { background: #e3f2fd; color: #1565c0; }
        .badge-status.pending { background: #fff3e0; color: #e65100; }
        .badge-status.cancelled { background: #fce4ec; color: #c62828; }
        .badge-status.rescheduled { background: #f3e5f5; color: #6a1b9a; }

        .badge-role {
            padding: 3px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-role.admin { background: #fce4ec; color: #c62828; }
        .badge-role.stylist { background: #e3f2fd; color: #1565c0; }
        .badge-role.customer { background: #e8f5e9; color: #2e7d32; }
        .badge-role.receptionist { background: #fff3e0; color: #e65100; }

        /* ===== BUTTONS ===== */
        .btn-pink {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border: none;
            color: white;
            border-radius: 50px;
            padding: 8px 22px;
            font-weight: 600;
            font-size: 14px;
            transition: var(--transition);
        }
        .btn-pink:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(255,107,139,0.4);
            color: white;
        }

        .btn-outline-pink {
            border: 2px solid var(--primary);
            color: var(--primary);
            background: transparent;
            border-radius: 50px;
            padding: 6px 18px;
            font-weight: 500;
            font-size: 13px;
            transition: var(--transition);
        }
        .btn-outline-pink:hover {
            background: var(--primary);
            color: white;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1200px) {
            .stat-card .number { font-size: 22px; }
        }

        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); width: 280px; }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 15px; }
            .sidebar-toggle { display: flex; align-items: center; justify-content: center; }
            .sidebar-overlay.active { display: block; }
            .top-bar { padding: 14px 18px; flex-direction: column; align-items: stretch; }
            .top-bar .actions { justify-content: flex-start; }
        }

        @media (max-width: 768px) {
            .stat-card .number { font-size: 20px; }
            .stat-card { padding: 16px 18px; }
            .card-custom .card-header { padding: 14px 16px; font-size: 14px; }
            .card-custom .card-body { padding: 14px 16px; }
            .table-custom { font-size: 13px; }
            .table-custom th, .table-custom td { padding: 8px 10px; }
            .top-bar .page-title h4 { font-size: 17px; }
            .top-bar .page-title small { font-size: 12px; }
            .btn-pink { padding: 6px 16px; font-size: 13px; }
            .sidebar .brand h4 { font-size: 17px; }
        }

        @media (max-width: 576px) {
            .main-content { padding: 10px; }
            .top-bar { padding: 12px 14px; border-radius: 12px; }
            .stat-card .number { font-size: 18px; }
            .stat-card .icon { width: 40px; height: 40px; font-size: 18px; }
            .table-custom { font-size: 12px; }
            .table-custom th, .table-custom td { padding: 6px 8px; }
            .badge-status { font-size: 10px; padding: 3px 10px; }
            .sidebar { width: 100%; max-width: 300px; }
            .sidebar .brand { padding: 14px 18px; }
            .sidebar .nav-item a { padding: 8px 12px; font-size: 13px; }
            .sidebar-toggle { width: 38px; height: 38px; font-size: 16px; top: 10px; left: 10px; }
        }

        /* ===== SCROLLBAR STYLING ===== */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f0f0f0; border-radius: 10px; }
        ::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--primary); }

        /* ===== UTILITY ===== */
        .text-pink { color: var(--primary); }
        .bg-pink { background: var(--primary); }
        .gap-2 { gap: 8px; }
        .gap-3 { gap: 12px; }
        .flex-wrap { flex-wrap: wrap; }
        .d-flex { display: flex; }
        .align-center { align-items: center; }
        .justify-between { justify-content: space-between; }
    </style>
</head>
<body>
