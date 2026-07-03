<?php
session_start();
// If theme is already in query string, set it directly and go to index
if (isset($_GET['select'])) {
    $theme = $_GET['select'] === 'male' ? 'male' : 'female';
    $_SESSION['selected_theme'] = $theme;
    setcookie('selected_theme', $theme, time() + (86400 * 30), "/");
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Elegance Luxury Salon</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body, html {
            height: 100%;
            font-family: 'Montserrat', sans-serif;
            overflow: hidden;
            background: #111;
        }
        .split-container {
            display: flex;
            height: 100%;
            width: 100%;
            flex-direction: row;
        }
        .split-side {
            flex: 1;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.7s cubic-bezier(0.25, 1, 0.5, 1);
            cursor: pointer;
            overflow: hidden;
            text-decoration: none;
        }
        .split-side::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-size: cover;
            background-position: center;
            transition: transform 1.2s ease;
            z-index: 1;
        }
        .split-side::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 2;
            transition: background 0.7s ease;
        }
        
        /* Left Side: Men */
        .side-men::before {
            background-image: url('https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=1000');
        }
        .side-men::after {
            background: rgba(17, 17, 18, 0.75);
        }
        
        /* Right Side: Women */
        .side-women::before {
            background-image: url('https://images.unsplash.com/photo-1560066984-138dadb4c035?w=1000');
        }
        .side-women::after {
            background: rgba(255, 107, 139, 0.45);
            background: linear-gradient(135deg, rgba(255, 154, 158, 0.6) 0%, rgba(254, 207, 239, 0.65) 100%);
        }

        /* Hover Expansion */
        .split-side:hover {
            flex: 1.4;
        }
        .split-side:hover::before {
            transform: scale(1.08);
        }
        .side-men:hover::after {
            background: rgba(17, 17, 18, 0.5);
        }
        .side-women:hover::after {
            background: linear-gradient(135deg, rgba(255, 107, 139, 0.4) 0%, rgba(232, 67, 110, 0.5) 100%);
        }

        .side-content {
            position: relative;
            z-index: 3;
            text-align: center;
            color: #fff;
            padding: 30px;
            max-width: 480px;
            transform: translateY(20px);
            opacity: 0.85;
            transition: all 0.5s ease;
        }
        .split-side:hover .side-content {
            transform: translateY(0);
            opacity: 1;
        }

        .side-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            display: inline-block;
            transition: transform 0.5s ease;
        }
        .side-men .side-icon {
            color: #f5c76a;
            text-shadow: 0 0 15px rgba(245, 199, 106, 0.4);
        }
        .side-women .side-icon {
            color: #ffffff;
            text-shadow: 0 0 15px rgba(255, 255, 255, 0.4);
        }
        
        .split-side:hover .side-icon {
            transform: translateY(-8px) scale(1.1) rotate(5deg);
        }

        .side-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        .side-men .side-title {
            color: #f5c76a;
        }
        .side-desc {
            font-size: 1.1rem;
            margin-bottom: 30px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 400;
            line-height: 1.6;
        }

        .btn-enter {
            display: inline-block;
            font-weight: 600;
            font-size: 15px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 14px 40px;
            border-radius: 50px;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
            border: 2px solid transparent;
            text-decoration: none;
        }
        
        .side-men .btn-enter {
            background: #f5c76a;
            color: #111;
        }
        .side-men .btn-enter:hover {
            background: transparent;
            color: #f5c76a;
            border-color: #f5c76a;
            box-shadow: 0 8px 30px rgba(245, 199, 106, 0.4);
        }
        
        .side-women .btn-enter {
            background: #ffffff;
            color: #ff6b8b;
        }
        .side-women .btn-enter:hover {
            background: transparent;
            color: #ffffff;
            border-color: #ffffff;
            box-shadow: 0 8px 30px rgba(255, 255, 255, 0.4);
        }

        /* Central Badge Overlay */
        .center-badge {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #fff;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            z-index: 10;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.5);
            border: 4px solid #111;
            pointer-events: none;
        }
        .center-badge h3 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: #111;
            margin: 0;
        }
        .center-badge span {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #888;
            text-transform: uppercase;
            margin-top: 4px;
        }
        
        @media (max-width: 768px) {
            .split-container {
                flex-direction: column;
            }
            .split-side:hover {
                flex: 1.3;
            }
            .side-title {
                font-size: 2.5rem;
            }
            .center-badge {
                width: 100px;
                height: 100px;
                border-width: 3px;
            }
            .center-badge h3 {
                font-size: 1.1rem;
            }
            .center-badge span {
                font-size: 7px;
            }
        }
    </style>
</head>
<body>

    <div class="center-badge">
        <h3>ELEGANCE</h3>
        <span>LUXURY</span>
    </div>

    <div class="split-container">
        <!-- MEN SALON -->
        <a class="split-side side-men" href="welcome.php?select=male" id="selectMen">
            <div class="side-content">
                <div class="side-icon"><i class="bi bi-scissors"></i></div>
                <h2 class="side-title">Men Salon</h2>
                <p class="side-desc">Haircuts, beard styling, shaving, hair coloring & facial — modern grooming for the gentleman.</p>
                <div class="d-flex justify-content-center gap-3 mb-3 opacity-75">
                    <i class="bi bi-scissors fs-4" title="Scissors"></i>
                    <i class="bi bi-droplet fs-4" title="Razor"></i>
                    <i class="bi bi-gender-male fs-4" title="Beard"></i>
                    <i class="bi bi-stars fs-4" title="Styling"></i>
                </div>
                <div class="btn-enter">Enter Grooming</div>
            </div>
        </a>

        <!-- WOMEN SALON -->
        <a class="split-side side-women" href="welcome.php?select=female" id="selectWomen">
            <div class="side-content">
                <div class="side-icon"><i class="bi bi-flower2"></i></div>
                <h2 class="side-title">Women Salon</h2>
                <p class="side-desc">Hair styling, makeup, nail art, bridal services & hair spa — elegant beauty care.</p>
                <div class="d-flex justify-content-center gap-3 mb-3 opacity-75">
                    <i class="bi bi-brush fs-4" title="Makeup"></i>
                    <i class="bi bi-hand-index-thumb fs-4" title="Nail Art"></i>
                    <i class="bi bi-wind fs-4" title="Hair Dryer"></i>
                    <i class="bi bi-bag-heart fs-4" title="Beauty"></i>
                </div>
                <div class="btn-enter">Enter Beauty</div>
            </div>
        </a>
    </div>

</body>
</html>
