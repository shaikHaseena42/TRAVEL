<?php
/* =========================================================================
   HASEENA TRAVELS — Booking Form
   Adds to the base assignment: payment options, coupon codes, food/meal
   options, and a live price estimate — all validated server-side with
   $_POST and rendered on a "ticket" summary using echo.
   ========================================================================= */

$errors    = [];
$submitted = false;

$data = [
    'name'          => '',
    'email'         => '',
    'mobile'        => '',
    'destination'   => '',
    'travel_date'   => '',
    'passengers'    => '',
    'mode'          => '',
    'notes'         => '',
    'meal_pref'     => '',
    'food'          => [],
    'payment'       => '',
    'card_name'     => '',
    'card_number'   => '',
    'card_expiry'   => '',
    'card_cvv'      => '',
    'upi_id'        => '',
    'coupon'        => '',
];

/* key => [label, base fare in INR] */
$destinations = [
    'paris'    => ['label' => 'Paris, France',          'fare' => 68000],
    'tokyo'    => ['label' => 'Tokyo, Japan',            'fare' => 72000],
    'bali'     => ['label' => 'Bali, Indonesia',         'fare' => 42000],
    'newyork'  => ['label' => 'New York, USA',           'fare' => 85000],
    'capetown' => ['label' => 'Cape Town, South Africa', 'fare' => 76000],
    'sydney'   => ['label' => 'Sydney, Australia',       'fare' => 79000],
];

/* key => [label, icon, price multiplier applied to destination fare] */
$modes = [
    'flight' => ['label' => 'Flight', 'icon' => '✈️', 'mult' => 1.00],
    'train'  => ['label' => 'Train',  'icon' => '🚆', 'mult' => 0.35],
    'bus'    => ['label' => 'Bus',    'icon' => '🚌', 'mult' => 0.22],
    'cruise' => ['label' => 'Cruise', 'icon' => '🚢', 'mult' => 0.60],
];

/* key => [label, icon, price per passenger in INR] */
$foodOptions = [
    'breakfast' => ['label' => 'Breakfast',          'icon' => '🍳', 'price' => 500],
    'lunch'     => ['label' => 'Lunch',              'icon' => '🍛', 'price' => 700],
    'dinner'    => ['label' => 'Dinner',             'icon' => '🍽️', 'price' => 800],
    'snacks'    => ['label' => 'Snacks & Beverages', 'icon' => '🥤', 'price' => 300],
];

$mealPrefs = [
    'veg'    => 'Vegetarian',
    'nonveg' => 'Non-Vegetarian',
    'vegan'  => 'Vegan',
    'jain'   => 'Jain (no onion / garlic)',
];

/* key => [label, icon] */
$paymentMethods = [
    'card'       => ['label' => 'Credit / Debit Card', 'icon' => '💳'],
    'upi'        => ['label' => 'UPI',                 'icon' => '📲'],
    'netbanking' => ['label' => 'Net Banking',          'icon' => '🏦'],
    'wallet'     => ['label' => 'Wallet',               'icon' => '👛'],
    'cod'        => ['label' => 'Pay at Office',        'icon' => '🧾'],
];

/* code => [type: percent|flat, value, description] */
$coupons = [
    'HASEENA10'  => ['type' => 'percent', 'value' => 10, 'desc' => '10% off your trip'],
    'FIRST20'    => ['type' => 'percent', 'value' => 20, 'desc' => '20% off — first trip special'],
    'FLYAWAY500' => ['type' => 'flat',    'value' => 500, 'desc' => 'Flat ₹500 off'],
];

$couponApplied = false;
$couponWarning = '';
$discount      = 0;
$baseFare      = 0;
$foodTotal     = 0;
$subtotal      = 0;
$grandTotal    = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- retrieve values with $_POST -----------------------------------
    $data['name']        = trim($_POST['passenger_name'] ?? '');
    $data['email']       = trim($_POST['email'] ?? '');
    $data['mobile']      = trim($_POST['mobile'] ?? '');
    $data['destination'] = trim($_POST['destination'] ?? '');
    $data['travel_date'] = trim($_POST['travel_date'] ?? '');
    $data['passengers']  = trim($_POST['passengers'] ?? '');
    $data['mode']        = trim($_POST['travel_mode'] ?? '');
    $data['notes']       = trim($_POST['notes'] ?? '');
    $data['meal_pref']   = trim($_POST['meal_pref'] ?? '');
    $data['food']        = array_intersect(
        array_map('trim', $_POST['food'] ?? []),
        array_keys($foodOptions)
    );
    $data['payment']     = trim($_POST['payment'] ?? '');
    $data['card_name']   = trim($_POST['card_name'] ?? '');
    $data['card_number'] = trim($_POST['card_number'] ?? '');
    $data['card_expiry'] = trim($_POST['card_expiry'] ?? '');
    $data['card_cvv']    = trim($_POST['card_cvv'] ?? '');
    $data['upi_id']      = trim($_POST['upi_id'] ?? '');
    $data['coupon']      = strtoupper(trim($_POST['coupon'] ?? ''));

    // ---- core validation --------------------------------------------------
    if ($data['name'] === '') {
        $errors['name'] = 'Please enter your name.';
    } elseif (!preg_match("/^[A-Za-z\s.'-]{2,60}$/", $data['name'])) {
        $errors['name'] = 'Please enter a valid name.';
    }

    if ($data['email'] === '') {
        $errors['email'] = 'Please enter your email.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    if ($data['mobile'] === '') {
        $errors['mobile'] = 'Please enter your mobile number.';
    } elseif (!preg_match('/^[0-9]{10}$/', preg_replace('/\D/', '', $data['mobile']))) {
        $errors['mobile'] = 'Enter a valid 10-digit number.';
    }

    if ($data['destination'] === '' || !isset($destinations[$data['destination']])) {
        $errors['destination'] = 'Please select a destination.';
    }

    if ($data['travel_date'] === '') {
        $errors['travel_date'] = 'Please select a travel date.';
    } else {
        $today  = new DateTime('today');
        $chosen = DateTime::createFromFormat('Y-m-d', $data['travel_date']);
        if (!$chosen || $chosen < $today) {
            $errors['travel_date'] = 'Select today or a future date.';
        }
    }

    if ($data['passengers'] === '') {
        $errors['passengers'] = 'Enter number of passengers.';
    } elseif (!ctype_digit($data['passengers']) || (int)$data['passengers'] < 1 || (int)$data['passengers'] > 20) {
        $errors['passengers'] = 'Passengers must be between 1 and 20.';
    }

    if ($data['mode'] === '' || !isset($modes[$data['mode']])) {
        $errors['mode'] = 'Please select travel mode.';
    }

    // ---- food / meal validation --------------------------------------------
    if ($data['meal_pref'] === '' || !isset($mealPrefs[$data['meal_pref']])) {
        $errors['meal_pref'] = 'Please select a meal preference.';
    }

    // ---- payment validation -------------------------------------------------
    if ($data['payment'] === '' || !isset($paymentMethods[$data['payment']])) {
        $errors['payment'] = 'Please select a payment method.';
    } elseif ($data['payment'] === 'card') {

        $cardDigits = preg_replace('/\D/', '', $data['card_number']);

        if ($data['card_name'] === '') {
            $errors['card_name'] = 'Enter the name on the card.';
        }
        if ($cardDigits === '' || !preg_match('/^\d{16}$/', $cardDigits)) {
            $errors['card_number'] = 'Enter a valid 16-digit card number.';
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $data['card_expiry'])) {
            $errors['card_expiry'] = 'Use MM/YY format.';
        } else {
            [$expMonth, $expYear] = explode('/', $data['card_expiry']);
            $expiryDate = DateTime::createFromFormat('y-m-d', $expYear . '-' . $expMonth . '-01');
            $lastDay    = clone $expiryDate;
            $lastDay->modify('last day of this month');
            if ($lastDay < new DateTime('today')) {
                $errors['card_expiry'] = 'This card has expired.';
            }
        }
        if (!preg_match('/^\d{3,4}$/', $data['card_cvv'])) {
            $errors['card_cvv'] = 'Enter a valid CVV.';
        }

    } elseif ($data['payment'] === 'upi') {
        if (!preg_match('/^[\w.\-]{2,256}@[a-zA-Z]{2,64}$/', $data['upi_id'])) {
            $errors['upi_id'] = 'Enter a valid UPI ID, e.g. name@bank.';
        }
    }

    // ---- pricing (computed regardless, needed to redisplay estimate) -------
    $passengerCount = ctype_digit($data['passengers']) ? (int)$data['passengers'] : 0;

    if (isset($destinations[$data['destination']]) && isset($modes[$data['mode']])) {
        $baseFare = $destinations[$data['destination']]['fare'] * $modes[$data['mode']]['mult'] * $passengerCount;
    }

    foreach ($data['food'] as $foodKey) {
        if (isset($foodOptions[$foodKey])) {
            $foodTotal += $foodOptions[$foodKey]['price'] * $passengerCount;
        }
    }

    $subtotal = $baseFare + $foodTotal;

    // ---- coupon (non-blocking: invalid code just doesn't discount) --------
    if ($data['coupon'] !== '') {
        if (isset($coupons[$data['coupon']])) {
            $couponApplied = true;
            $c = $coupons[$data['coupon']];
            $discount = $c['type'] === 'percent'
                ? round($subtotal * ($c['value'] / 100))
                : $c['value'];
            $discount = min($discount, $subtotal);
        } else {
            $couponWarning = 'That coupon code isn\'t valid — booking will continue without a discount.';
        }
    }

    $grandTotal = max($subtotal - $discount, 0);

    if (empty($errors)) {
        $submitted = true;
    }
}

function old($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupees($amount) {
    return '₹' . number_format((float)$amount, 0);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Haseena Travels ✈️</title>

<link rel="preconnect" href="https://fonts.googleapis.com">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Pacifico&display=swap" rel="stylesheet">

<style>

/* =========================
   BASIC
========================= */

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

html{
    scroll-behavior:smooth;
}

body{
    font-family:'Poppins',sans-serif;
    min-height:100vh;
    color:white;
    overflow-x:hidden;

    background:
        radial-gradient(circle at 10% 20%,#ff4ecd33,transparent 25%),
        radial-gradient(circle at 90% 10%,#00eaff33,transparent 25%),
        radial-gradient(circle at 50% 80%,#7b2cff44,transparent 30%),
        linear-gradient(135deg,#09001f,#160052,#26005f,#05002b);

    background-size:200% 200%;
    animation:bgMove 12s ease infinite;
}

@keyframes bgMove{

    0%{ background-position:0% 50%; }
    50%{ background-position:100% 50%; }
    100%{ background-position:0% 50%; }
}


/* =========================
   STARS
========================= */

.stars{
    position:fixed;
    inset:0;
    pointer-events:none;
    z-index:-1;
}

.star{
    position:absolute;
    width:4px;
    height:4px;
    background:white;
    border-radius:50%;
    box-shadow:0 0 15px #fff;
    animation:twinkle 2s infinite alternate;
}

@keyframes twinkle{
    from{ opacity:.2; transform:scale(.5); }
    to{ opacity:1; transform:scale(1.5); }
}


/* =========================
   FLOATING DECORATION
========================= */

.float{
    position:fixed;
    font-size:35px;
    pointer-events:none;
    z-index:0;
    animation:floatAround 8s ease-in-out infinite;
}

.heart1{ left:5%; top:25%; }
.heart2{ right:7%; top:45%; animation-delay:2s; }
.butterfly{ left:8%; bottom:20%; animation-delay:1s; }
.cloud{ right:3%; bottom:10%; animation-delay:3s; }

@keyframes floatAround{
    0%,100%{ transform:translateY(0) rotate(-5deg); }
    50%{ transform:translateY(-35px) rotate(10deg); }
}


/* =========================
   NAVBAR
========================= */

.navbar{
    width:92%;
    max-width:1200px;
    margin:20px auto;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:15px 25px;
    background:rgba(255,255,255,.08);
    backdrop-filter:blur(20px);
    border:1px solid rgba(255,255,255,.2);
    border-radius:50px;
    box-shadow:0 0 30px #ff00cc22, inset 0 0 20px #ffffff08;
    position:relative;
    z-index:10;
}

.logo{
    font-family:'Pacifico',cursive;
    font-size:28px;
    background:linear-gradient(90deg,#fff,#ff6bea,#00eaff);
    -webkit-background-clip:text;
    color:transparent;
    animation:logoGlow 2s infinite alternate;
}

@keyframes logoGlow{
    from{ filter:drop-shadow(0 0 5px #ff4dd8); }
    to{ filter:drop-shadow(0 0 18px #ff4dd8); }
}

.nav-links{ display:flex; gap:30px; }

.nav-links a{
    color:white;
    text-decoration:none;
    font-size:14px;
    transition:.3s;
}

.nav-links a:hover{ color:#ff72e6; text-shadow:0 0 15px #ff00cc; }

.nav-btn{
    padding:12px 24px;
    border-radius:30px;
    color:white;
    text-decoration:none;
    background:linear-gradient(90deg,#00d9ff,#ff28d7);
    box-shadow:0 0 25px #ff20d966;
    transition:.3s;
}

.nav-btn:hover{ transform:scale(1.08); }


/* =========================
   HERO
========================= */

.hero{ text-align:center; padding:70px 20px 40px; position:relative; }

.hero-small{
    font-size:20px;
    color:#ff82ec;
    font-family:'Pacifico',cursive;
    animation:pulse 2s infinite;
}

.hero h1{
    font-size:clamp(42px,8vw,90px);
    line-height:1.05;
    margin:15px 0;
    background:linear-gradient(90deg,#fff,#ff6bea,#b88cff,#00eaff,#fff);
    background-size:300% auto;
    -webkit-background-clip:text;
    color:transparent;
    animation:gradientText 5s linear infinite, titleIn 1s ease;
}

@keyframes gradientText{ to{ background-position:300% center; } }

@keyframes titleIn{
    from{ opacity:0; transform:translateY(40px) scale(.9); }
    to{ opacity:1; transform:translateY(0) scale(1); }
}

.hero p{ font-size:18px; opacity:.9; }

.hero-line{
    width:180px;
    height:4px;
    margin:25px auto;
    background:linear-gradient(90deg,#00eaff,#ff3bd4);
    border-radius:10px;
    box-shadow:0 0 20px #ff00d4;
    animation:linePulse 2s infinite;
}

@keyframes linePulse{
    0%,100%{ width:150px; }
    50%{ width:280px; }
}


/* =========================
   FEATURES
========================= */

.features{
    max-width:1100px;
    margin:20px auto 50px;
    display:grid;
    grid-template-columns:repeat(5,1fr);
    gap:15px;
    padding:0 20px;
}

.feature{
    padding:20px 10px;
    text-align:center;
    border-radius:20px;
    background:rgba(255,255,255,.08);
    backdrop-filter:blur(15px);
    border:1px solid #ffffff22;
    transition:.4s;
    animation:cardFloat 4s ease-in-out infinite;
}

.feature:nth-child(2){ animation-delay:.5s; }
.feature:nth-child(3){ animation-delay:1s; }
.feature:nth-child(4){ animation-delay:1.5s; }
.feature:nth-child(5){ animation-delay:2s; }

@keyframes cardFloat{ 50%{ transform:translateY(-8px); } }

.feature:hover{
    transform:translateY(-12px) scale(1.05);
    border-color:#ff4ee5;
    box-shadow:0 0 25px #ff22d555, inset 0 0 20px #ffffff11;
}

.feature-icon{ font-size:30px; display:block; margin-bottom:8px; }
.feature h3{ font-size:14px; }
.feature p{ font-size:11px; opacity:.7; }


/* =========================
   MAIN AREA
========================= */

.main{
    max-width:1200px;
    margin:auto;
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:30px;
    padding:20px;
}


/* =========================
   GLASS CARD
========================= */

.glass{
    background:linear-gradient(135deg, rgba(255,255,255,.13), rgba(255,255,255,.04));
    backdrop-filter:blur(25px);
    border:1px solid rgba(255,255,255,.2);
    border-radius:30px;
    padding:35px;
    box-shadow:0 30px 80px #0008, inset 0 0 30px #ffffff08;
    position:relative;
    overflow:hidden;
    animation:cardAppear .9s ease;
}

@keyframes cardAppear{
    from{ opacity:0; transform:translateY(50px); }
    to{ opacity:1; transform:translateY(0); }
}

.glass::before{
    content:"";
    position:absolute;
    width:250px;
    height:250px;
    background:#ff00cc;
    filter:blur(100px);
    opacity:.12;
    top:-100px;
    right:-100px;
    animation:orb 5s infinite alternate;
}

@keyframes orb{ to{ transform:translate(-80px,80px); } }


/* =========================
   FORM
========================= */

.card-title{
    font-size:30px;
    margin-bottom:5px;
    background:linear-gradient(90deg,#fff,#ff72e6);
    -webkit-background-clip:text;
    color:transparent;
}

.card-subtitle{ opacity:.7; margin-bottom:25px; }

.section-label{
    font-size:12px;
    letter-spacing:.14em;
    text-transform:uppercase;
    color:#ff9be9;
    margin:26px 0 12px;
    display:flex;
    align-items:center;
    gap:8px;
}
.section-label::after{
    content:"";
    flex:1;
    height:1px;
    background:linear-gradient(90deg,#ff9be966,transparent);
}

.field{ margin-bottom:17px; }

label{ display:block; font-size:13px; margin-bottom:7px; }

.req{ color:#ff5acb; }

input,
select,
textarea{
    width:100%;
    padding:14px 16px;
    border-radius:14px;
    border:1px solid #ffffff33;
    background:rgba(255,255,255,.08);
    color:white;
    outline:none;
    font-family:'Poppins',sans-serif;
    transition:.3s;
}

select option{ background:#190044; color:white; }

textarea{ resize:vertical; min-height:90px; }

input::placeholder,
textarea::placeholder{ color:#ffffff88; }

input:focus,
select:focus,
textarea:focus{
    border-color:#ff54df;
    box-shadow:0 0 0 3px #ff22d522, 0 0 25px #ff22d533;
    transform:translateY(-2px);
}

.err{ border-color:#ff5252; }

.error-msg{
    color:#ff7a7a;
    font-size:12px;
    margin-top:5px;
    animation:shake .3s;
}

.warn-msg{
    color:#ffd27a;
    font-size:12px;
    margin-top:6px;
}

@keyframes shake{
    25%{ transform:translateX(-5px); }
    75%{ transform:translateX(5px); }
}


/* =========================
   TRAVEL MODE / FOOD / PAYMENT CARD GRIDS
========================= */

.mode-group,
.food-group,
.payment-group{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:10px;
}

.food-group{ grid-template-columns:repeat(4,1fr); }
.payment-group{ grid-template-columns:repeat(5,1fr); }

.mode-card,
.food-card,
.payment-card{ position:relative; }

.mode-card input,
.food-card input,
.payment-card input{
    position:absolute;
    opacity:0;
}

.mode-box,
.food-box,
.payment-box{
    text-align:center;
    padding:15px 5px;
    border-radius:15px;
    background:rgba(255,255,255,.06);
    border:1px solid #ffffff22;
    cursor:pointer;
    transition:.3s;
    height:100%;
}

.mode-box .icon,
.food-box .icon,
.payment-box .icon{
    display:block;
    font-size:25px;
    margin-bottom:5px;
}

.food-box .price,
.payment-box .sub{
    display:block;
    font-size:10px;
    opacity:.65;
    margin-top:3px;
}

.mode-card:hover .mode-box,
.food-card:hover .food-box,
.payment-card:hover .payment-box{
    transform:translateY(-5px);
    border-color:#00eaff;
    box-shadow:0 0 20px #00eaff44;
}

.mode-card input:checked + .mode-box,
.food-card input:checked + .food-box,
.payment-card input:checked + .payment-box{
    background:linear-gradient(135deg,#ff1ed655,#00d9ff33);
    border-color:#ff57e3;
    box-shadow:0 0 25px #ff27d655;
    transform:scale(1.05);
}

/* meal preference (radio pills) */
.pill-group{ display:flex; flex-wrap:wrap; gap:10px; }
.pill{ position:relative; }
.pill input{ position:absolute; opacity:0; }
.pill-box{
    padding:9px 16px;
    border-radius:30px;
    background:rgba(255,255,255,.06);
    border:1px solid #ffffff22;
    font-size:12.5px;
    cursor:pointer;
    transition:.25s;
}
.pill:hover .pill-box{ border-color:#00eaff; }
.pill input:checked + .pill-box{
    background:linear-gradient(90deg,#ff1ed6,#00d9ff);
    border-color:transparent;
    box-shadow:0 0 18px #ff27d666;
}

/* conditional payment detail panels */
.pay-detail{
    max-height:0;
    overflow:hidden;
    opacity:0;
    transition:max-height .4s ease, opacity .3s ease, margin .4s ease;
}
.pay-detail.open{
    max-height:400px;
    opacity:1;
    margin-top:14px;
}
.pay-detail-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
}

/* coupon box */
.coupon-row{ display:flex; gap:10px; }
.coupon-row input{ flex:1; text-transform:uppercase; }
.coupon-apply{
    padding:0 20px;
    border-radius:14px;
    border:1px solid #ffffff33;
    background:linear-gradient(90deg,#00d9ff44,#ff28d744);
    color:white;
    font-size:13px;
    font-weight:600;
    cursor:pointer;
    white-space:nowrap;
    transition:.25s;
}
.coupon-apply:hover{ border-color:#ff57e3; box-shadow:0 0 18px #ff27d655; }
.coupon-hint{ font-size:11px; opacity:.55; margin-top:6px; }
.coupon-msg{ font-size:12.5px; margin-top:7px; }
.coupon-msg.good{ color:#7fffcf; }
.coupon-msg.bad{ color:#ffd27a; }

/* live price estimate */
.price-box{
    margin-top:26px;
    padding:20px;
    border-radius:20px;
    background:rgba(255,255,255,.06);
    border:1px dashed #ffffff33;
}
.price-row{
    display:flex;
    justify-content:space-between;
    font-size:13px;
    padding:6px 0;
    opacity:.85;
}
.price-row.discount{ color:#7fffcf; }
.price-row.total{
    border-top:1px solid #ffffff33;
    margin-top:6px;
    padding-top:12px;
    font-size:18px;
    font-weight:700;
    opacity:1;
}
.price-row.total span:last-child{
    background:linear-gradient(90deg,#00eaff,#ff3bd4);
    -webkit-background-clip:text;
    color:transparent;
}


/* =========================
   BOOK BUTTON
========================= */

.book-btn{
    width:100%;
    border:none;
    padding:17px;
    margin-top:22px;
    border-radius:40px;
    font-size:17px;
    font-weight:700;
    color:white;
    cursor:pointer;
    background:linear-gradient(90deg,#00d9ff,#7b4dff,#ff20d4,#ff7b39);
    background-size:300% auto;
    box-shadow:0 0 25px #ff22d477, 0 10px 30px #0006;
    animation:buttonGradient 4s linear infinite;
    transition:.3s;
}

@keyframes buttonGradient{ to{ background-position:300% center; } }

.book-btn:hover{
    transform:translateY(-4px) scale(1.02);
    box-shadow:0 0 45px #ff22d4aa, 0 15px 40px #0008;
}

.book-btn:active{ transform:scale(.97); }


/* =========================
   CONFIRMATION
========================= */

.confirm-title{
    text-align:center;
    font-size:32px;
    font-family:'Pacifico',cursive;
    color:#ff72e6;
    text-shadow:0 0 10px #ff2bd8, 0 0 30px #ff2bd8;
    animation:heartbeat 1.4s infinite;
}

@keyframes heartbeat{ 50%{ transform:scale(1.05); } }

.success{ text-align:center; margin:15px 0 25px; color:#b9fff8; }

.ticket{
    background:linear-gradient(135deg,#fff8ff,#e9d7ff);
    color:#32105f;
    border-radius:25px;
    padding:25px;
    position:relative;
    box-shadow:0 0 35px #ff52e866;
    overflow:hidden;
    animation:ticketIn 1s cubic-bezier(.2,.8,.2,1);
}

@keyframes ticketIn{
    from{ opacity:0; transform:rotateX(60deg) translateY(80px); }
    to{ opacity:1; transform:rotateX(0) translateY(0); }
}

.ticket::before{
    content:"✈";
    position:absolute;
    font-size:150px;
    opacity:.05;
    right:-20px;
    top:50px;
    transform:rotate(-20deg);
}

.ticket-brand{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding-bottom:15px;
    border-bottom:2px dashed #7b42c5;
}

.ticket-brand h2{ font-family:'Pacifico',cursive; }

.ticket-badge{
    padding:7px 12px;
    border-radius:20px;
    background:#ffb8ed;
    font-size:11px;
    font-weight:bold;
}

.summary{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:15px;
    margin-top:20px;
}

.summary-item{ padding:10px; border-radius:12px; background:#ffffff88; }
.summary-item small{ display:block; font-size:10px; color:#7951a5; text-transform:uppercase; }
.summary-item strong{ font-size:14px; }

.invoice{
    margin-top:22px;
    padding:18px;
    border-radius:16px;
    background:#ffffffaa;
}
.invoice-row{
    display:flex;
    justify-content:space-between;
    font-size:13px;
    padding:5px 0;
}
.invoice-row.discount{ color:#1c8f6e; }
.invoice-row.total{
    border-top:2px dashed #7b42c5;
    margin-top:8px;
    padding-top:10px;
    font-size:19px;
    font-weight:800;
    color:#5a1caf;
}

.barcode{
    height:45px;
    margin-top:20px;
    background:repeating-linear-gradient(90deg,#241044 0 2px,transparent 2px 5px,#241044 5px 7px,transparent 7px 12px);
    border-radius:5px;
}

.safe{
    text-align:center;
    margin-top:20px;
    color:#ff65dc;
    font-family:'Pacifico',cursive;
    font-size:18px;
}


/* =========================
   DESTINATIONS
========================= */

.destinations{ max-width:1200px; margin:60px auto; padding:20px; }

.section-title{
    text-align:center;
    font-size:35px;
    font-family:'Pacifico',cursive;
    color:#ff8aeb;
    margin-bottom:30px;
    text-shadow:0 0 20px #ff1fcf;
}

.destination-grid{ display:grid; grid-template-columns:repeat(6,1fr); gap:15px; }

.destination{
    height:220px;
    border-radius:22px;
    position:relative;
    overflow:hidden;
    border:1px solid #ffffff33;
    cursor:pointer;
    transition:.5s;
    background-size:cover;
    background-position:center;
}

.destination::before{
    content:"";
    position:absolute;
    inset:0;
    background:linear-gradient(transparent 20%, #000b);
}

.destination:hover{
    transform:translateY(-15px) scale(1.04) rotate(-1deg);
    box-shadow:0 20px 40px #ff20d444, 0 0 25px #00eaff44;
}

.destination-content{ position:absolute; bottom:15px; left:15px; z-index:2; }
.destination h3{ font-family:'Pacifico',cursive; font-size:22px; }
.destination p{ font-size:11px; opacity:.8; }

.paris{ background-image:url("https://images.unsplash.com/photo-1502602898657-3e91760cbb34?auto=format&fit=crop&w=600&q=80"); }
.tokyo{ background-image:url("https://images.unsplash.com/photo-1540959733332-eab4deabeeaf?auto=format&fit=crop&w=600&q=80"); }
.bali{ background-image:url("https://images.unsplash.com/photo-1537996194471-e657df975ab4?auto=format&fit=crop&w=600&q=80"); }
.newyork{ background-image:url("https://images.unsplash.com/photo-1485871981521-5b1fd3805eee?auto=format&fit=crop&w=600&q=80"); }
.capetown{ background-image:url("https://images.unsplash.com/photo-1580060839134-75a5edca2e99?auto=format&fit=crop&w=600&q=80"); }
.sydney{ background-image:url("https://images.unsplash.com/photo-1506973035872-a4ec16b8e8d9?auto=format&fit=crop&w=600&q=80"); }


/* =========================
   FOOTER
========================= */

footer{
    margin-top:60px;
    padding:40px 20px;
    text-align:center;
    background:linear-gradient(180deg,transparent,#08001d);
    border-top:1px solid #ffffff22;
}

.footer-logo{ font-family:'Pacifico',cursive; font-size:30px; color:#ff6fe4; text-shadow:0 0 20px #ff22d4; }
.footer-text{ opacity:.7; margin:10px; }

.socials{ display:flex; justify-content:center; gap:15px; margin-top:20px; }
.socials span{
    width:40px; height:40px;
    display:flex; align-items:center; justify-content:center;
    border-radius:50%;
    background:#ffffff11;
    border:1px solid #ffffff33;
    cursor:pointer;
    transition:.3s;
}
.socials span:hover{
    transform:translateY(-5px) rotate(10deg);
    background:#ff25d755;
    box-shadow:0 0 20px #ff25d4;
}


/* =========================
   CONFETTI
========================= */

.confetti{
    position:fixed;
    width:10px; height:10px;
    top:-20px;
    z-index:100;
    animation:confettiFall 4s linear forwards;
}

@keyframes confettiFall{
    to{ transform:translateY(110vh) rotate(720deg); opacity:0; }
}


/* =========================
   RESPONSIVE
========================= */

@media(max-width:900px){
    .nav-links{ display:none; }
    .features{ grid-template-columns:repeat(3,1fr); }
    .main{ grid-template-columns:1fr; }
    .destination-grid{ grid-template-columns:repeat(3,1fr); }
    .payment-group{ grid-template-columns:repeat(3,1fr); }
}

@media(max-width:600px){
    .navbar{ padding:12px 15px; }
    .logo{ font-size:22px; }
    .hero{ padding-top:40px; }
    .hero h1{ font-size:45px; }
    .features{ grid-template-columns:repeat(2,1fr); }
    .glass{ padding:22px; }
    .mode-group,
    .food-group{ grid-template-columns:repeat(2,1fr); }
    .payment-group{ grid-template-columns:repeat(2,1fr); }
    .destination-grid{ grid-template-columns:repeat(2,1fr); }
    .destination{ height:180px; }
    .summary{ grid-template-columns:1fr; }
    .pay-detail-grid{ grid-template-columns:1fr; }
}

@media(max-width:400px){
    .features{ grid-template-columns:1fr; }
    .destination-grid{ grid-template-columns:1fr; }
}

</style>

</head>


<body>


<!-- STARS -->
<div class="stars">
    <span class="star" style="left:5%;top:10%"></span>
    <span class="star" style="left:15%;top:30%"></span>
    <span class="star" style="left:25%;top:15%"></span>
    <span class="star" style="left:35%;top:45%"></span>
    <span class="star" style="left:45%;top:20%"></span>
    <span class="star" style="left:55%;top:60%"></span>
    <span class="star" style="left:65%;top:25%"></span>
    <span class="star" style="left:75%;top:40%"></span>
    <span class="star" style="left:85%;top:15%"></span>
    <span class="star" style="left:95%;top:55%"></span>
</div>

<!-- FLOATING EMOJIS -->
<div class="float heart1">💖</div>
<div class="float heart2">💗</div>
<div class="float butterfly">🦋</div>
<div class="float cloud">☁️</div>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="logo">👑 Haseena Travels</div>
    <div class="nav-links">
        <a href="#">Home</a>
        <a href="#booking">Book</a>
        <a href="#destinations">Destinations</a>
        <a href="#about">About</a>
        <a href="#contact">Contact</a>
    </div>
    <a href="#booking" class="nav-btn">Book Now 💖</a>
</nav>

<!-- HERO -->
<section class="hero">
    <div class="hero-small">✨ Welcome to Haseena Travels ✨</div>
    <h1>Explore The World<br>With Haseena Travels</h1>
    <div class="hero-line"></div>
    <p>Your dream journey begins here... ✈️🌎💖</p>
</section>

<!-- FEATURES -->
<section class="features">
    <div class="feature"><span class="feature-icon">✈️</span><h3>Best Travel</h3><p>Amazing packages</p></div>
    <div class="feature"><span class="feature-icon">💰</span><h3>Budget Friendly</h3><p>Travel more</p></div>
    <div class="feature"><span class="feature-icon">🛡️</span><h3>Safe & Secure</h3><p>Travel safely</p></div>
    <div class="feature"><span class="feature-icon">🎧</span><h3>24/7 Support</h3><p>Always available</p></div>
    <div class="feature"><span class="feature-icon">💖</span><h3>Memorable Trips</h3><p>Beautiful memories</p></div>
</section>

<!-- BOOKING -->
<section class="main" id="booking">

<!-- FORM -->
<form class="glass" method="post" action="" id="bookingForm">

    <h2 class="card-title">✈️ Book Your Journey</h2>
    <p class="card-subtitle">Plan your next adventure with Haseena Travels 💕</p>

    <div class="section-label">Passenger details</div>

    <div class="field">
        <label>👤 Passenger Name <span class="req">*</span></label>
        <input type="text" name="passenger_name" value="<?= old($data['name']) ?>" placeholder="Enter your full name">
        <?php if(isset($errors['name'])): ?><div class="error-msg">⚠️ <?= old($errors['name']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label>📧 Email Address <span class="req">*</span></label>
        <input type="email" name="email" value="<?= old($data['email']) ?>" placeholder="Enter your email">
        <?php if(isset($errors['email'])): ?><div class="error-msg">⚠️ <?= old($errors['email']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label>📱 Mobile Number <span class="req">*</span></label>
        <input type="tel" id="mobile" name="mobile" value="<?= old($data['mobile']) ?>" placeholder="Enter 10-digit mobile number">
        <?php if(isset($errors['mobile'])): ?><div class="error-msg">⚠️ <?= old($errors['mobile']) ?></div><?php endif; ?>
    </div>

    <div class="section-label">Trip details</div>

    <div class="field">
        <label>📍 Destination <span class="req">*</span></label>
        <select name="destination" id="destination">
            <option value="">-- Select Destination --</option>
            <?php foreach($destinations as $key=>$d): ?>
                <option value="<?= old($key) ?>" data-fare="<?= (int)$d['fare'] ?>" <?= $data['destination']===$key ? 'selected':'' ?>>
                    <?= old($d['label']) ?> · <?= rupees($d['fare']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if(isset($errors['destination'])): ?><div class="error-msg">⚠️ <?= old($errors['destination']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label>📅 Travel Date <span class="req">*</span></label>
        <input type="date" name="travel_date" min="<?= date('Y-m-d') ?>" value="<?= old($data['travel_date']) ?>">
        <?php if(isset($errors['travel_date'])): ?><div class="error-msg">⚠️ <?= old($errors['travel_date']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label>👥 Number of Passengers <span class="req">*</span></label>
        <input type="number" id="passengers" name="passengers" min="1" max="20" value="<?= old($data['passengers']) ?>" placeholder="1 - 20">
        <?php if(isset($errors['passengers'])): ?><div class="error-msg">⚠️ <?= old($errors['passengers']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label>🚀 Travel Mode <span class="req">*</span></label>
        <div class="mode-group" id="modeGroup">
            <?php foreach($modes as $key=>$mode): ?>
                <label class="mode-card">
                    <input type="radio" name="travel_mode" value="<?= old($key) ?>" data-mult="<?= $mode['mult'] ?>" <?= $data['mode']===$key ? 'checked':'' ?>>
                    <span class="mode-box">
                        <span class="icon"><?= $mode['icon'] ?></span>
                        <?= old($mode['label']) ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if(isset($errors['mode'])): ?><div class="error-msg">⚠️ <?= old($errors['mode']) ?></div><?php endif; ?>
    </div>

    <div class="section-label">🍽️ Food &amp; meal options</div>

    <div class="field">
        <label>Meal preference <span class="req">*</span></label>
        <div class="pill-group">
            <?php foreach($mealPrefs as $key=>$label): ?>
                <label class="pill">
                    <input type="radio" name="meal_pref" value="<?= old($key) ?>" <?= $data['meal_pref']===$key ? 'checked':'' ?>>
                    <span class="pill-box"><?= old($label) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if(isset($errors['meal_pref'])): ?><div class="error-msg">⚠️ <?= old($errors['meal_pref']) ?></div><?php endif; ?>
    </div>

    <div class="field">
        <label>Add on-trip meals <span style="opacity:.6;font-weight:400;">(optional, priced per passenger)</span></label>
        <div class="food-group" id="foodGroup">
            <?php foreach($foodOptions as $key=>$f): ?>
                <label class="food-card">
                    <input type="checkbox" name="food[]" value="<?= old($key) ?>" data-price="<?= (int)$f['price'] ?>" <?= in_array($key,$data['food'],true) ? 'checked':'' ?>>
                    <span class="food-box">
                        <span class="icon"><?= $f['icon'] ?></span>
                        <?= old($f['label']) ?>
                        <span class="price"><?= rupees($f['price']) ?>/pax</span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="section-label">💳 Payment</div>

    <div class="field">
        <label>Payment method <span class="req">*</span></label>
        <div class="payment-group" id="paymentGroup">
            <?php foreach($paymentMethods as $key=>$p): ?>
                <label class="payment-card">
                    <input type="radio" name="payment" value="<?= old($key) ?>" <?= $data['payment']===$key ? 'checked':'' ?>>
                    <span class="payment-box">
                        <span class="icon"><?= $p['icon'] ?></span>
                        <?= old($p['label']) ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if(isset($errors['payment'])): ?><div class="error-msg">⚠️ <?= old($errors['payment']) ?></div><?php endif; ?>
    </div>

    <!-- CARD DETAILS -->
    <div class="pay-detail <?= $data['payment']==='card' ? 'open':'' ?>" id="cardDetail">
        <div class="pay-detail-grid">
            <div class="field" style="grid-column:1/-1;">
                <label>Name on card</label>
                <input type="text" name="card_name" value="<?= old($data['card_name']) ?>" placeholder="As printed on card">
                <?php if(isset($errors['card_name'])): ?><div class="error-msg">⚠️ <?= old($errors['card_name']) ?></div><?php endif; ?>
            </div>
            <div class="field" style="grid-column:1/-1;">
                <label>Card number</label>
                <input type="text" id="cardNumber" name="card_number" value="<?= old($data['card_number']) ?>" placeholder="1234 5678 9012 3456" maxlength="19" inputmode="numeric">
                <?php if(isset($errors['card_number'])): ?><div class="error-msg">⚠️ <?= old($errors['card_number']) ?></div><?php endif; ?>
            </div>
            <div class="field">
                <label>Expiry (MM/YY)</label>
                <input type="text" id="cardExpiry" name="card_expiry" value="<?= old($data['card_expiry']) ?>" placeholder="MM/YY" maxlength="5">
                <?php if(isset($errors['card_expiry'])): ?><div class="error-msg">⚠️ <?= old($errors['card_expiry']) ?></div><?php endif; ?>
            </div>
            <div class="field">
                <label>CVV</label>
                <input type="password" name="card_cvv" value="<?= old($data['card_cvv']) ?>" placeholder="•••" maxlength="4" inputmode="numeric">
                <?php if(isset($errors['card_cvv'])): ?><div class="error-msg">⚠️ <?= old($errors['card_cvv']) ?></div><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- UPI DETAILS -->
    <div class="pay-detail <?= $data['payment']==='upi' ? 'open':'' ?>" id="upiDetail">
        <div class="field">
            <label>UPI ID</label>
            <input type="text" name="upi_id" value="<?= old($data['upi_id']) ?>" placeholder="yourname@bank">
            <?php if(isset($errors['upi_id'])): ?><div class="error-msg">⚠️ <?= old($errors['upi_id']) ?></div><?php endif; ?>
        </div>
    </div>

    <div class="section-label">🏷️ Coupon</div>

    <div class="field">
        <label>Have a coupon code?</label>
        <div class="coupon-row">
            <input type="text" id="couponInput" name="coupon" value="<?= old($data['coupon']) ?>" placeholder="e.g. HASEENA10">
            <button type="button" class="coupon-apply" id="couponApplyBtn">Apply</button>
        </div>
        <div class="coupon-hint">Try HASEENA10, FIRST20 or FLYAWAY500</div>
        <?php if ($couponApplied): ?>
            <div class="coupon-msg good">✅ <?= old($coupons[$data['coupon']]['desc']) ?> applied!</div>
        <?php elseif ($couponWarning !== ''): ?>
            <div class="coupon-msg bad">⚠️ <?= old($couponWarning) ?></div>
        <?php endif; ?>
        <div id="couponJsMsg" class="coupon-msg"></div>
    </div>

    <!-- LIVE PRICE ESTIMATE -->
    <div class="price-box">
        <div class="price-row"><span>Base fare</span><span id="pxBase">₹0</span></div>
        <div class="price-row"><span>Food & meals</span><span id="pxFood">₹0</span></div>
        <div class="price-row discount"><span>Coupon discount</span><span id="pxDiscount">-₹0</span></div>
        <div class="price-row total"><span>Estimated total</span><span id="pxTotal">₹0</span></div>
    </div>

    <div class="field" style="margin-top:17px;">
        <label>📝 Additional Notes</label>
        <textarea name="notes" placeholder="Any special requests...">
<?= old($data['notes']) ?></textarea>
    </div>

    <button class="book-btn" type="submit">✈️ BOOK MY TRIP 💖</button>

</form>

<!-- CONFIRMATION -->
<div class="glass">

<?php if($submitted): ?>

    <h2 class="confirm-title">💖 Thank You! 💖</h2>
    <p class="success">🎉 Your travel booking has been submitted successfully!</p>

    <div class="ticket">

        <div class="ticket-brand">
            <h2>👑 Haseena Travels</h2>
            <span class="ticket-badge">BOOKING CONFIRMED</span>
        </div>

        <div class="summary">
            <div class="summary-item"><small>Name</small><strong><?= old($data['name']) ?></strong></div>
            <div class="summary-item"><small>Email</small><strong><?= old($data['email']) ?></strong></div>
            <div class="summary-item"><small>Mobile</small><strong><?= old($data['mobile']) ?></strong></div>
            <div class="summary-item"><small>Destination</small><strong><?= old($destinations[$data['destination']]['label']) ?></strong></div>
            <div class="summary-item"><small>Travel Date</small><strong><?= old(date('d M Y', strtotime($data['travel_date']))) ?></strong></div>
            <div class="summary-item"><small>Passengers</small><strong><?= old($data['passengers']) ?></strong></div>
            <div class="summary-item"><small>Travel Mode</small><strong><?= old($modes[$data['mode']]['label']) ?></strong></div>
            <div class="summary-item"><small>Meal Preference</small><strong><?= old($mealPrefs[$data['meal_pref']]) ?></strong></div>
            <div class="summary-item" style="grid-column:1/-1;">
                <small>Meals on trip</small>
                <strong>
                    <?php
                        if (!empty($data['food'])) {
                            $labels = array_map(fn($k) => $foodOptions[$k]['label'], $data['food']);
                            echo old(implode(', ', $labels));
                        } else {
                            echo 'No meals added';
                        }
                    ?>
                </strong>
            </div>
            <div class="summary-item">
                <small>Payment method</small>
                <strong>
                    <?= old($paymentMethods[$data['payment']]['label']) ?>
                    <?php if ($data['payment'] === 'card'): ?>
                        (•••• <?= old(substr(preg_replace('/\D/', '', $data['card_number']), -4)) ?>)
                    <?php elseif ($data['payment'] === 'upi'): ?>
                        (<?= old($data['upi_id']) ?>)
                    <?php endif; ?>
                </strong>
            </div>
            <div class="summary-item">
                <small>Notes</small>
                <strong><?= $data['notes'] !== '' ? nl2br(old($data['notes'])) : 'No special requests' ?></strong>
            </div>
        </div>

        <div class="invoice">
            <div class="invoice-row"><span>Base fare (<?= old($data['passengers']) ?> × <?= old($modes[$data['mode']]['label']) ?>)</span><span><?= rupees($baseFare) ?></span></div>
            <div class="invoice-row"><span>Food & meals</span><span><?= rupees($foodTotal) ?></span></div>
            <?php if ($discount > 0): ?>
                <div class="invoice-row discount"><span>Coupon (<?= old($data['coupon']) ?>)</span><span>-<?= rupees($discount) ?></span></div>
            <?php endif; ?>
            <div class="invoice-row total"><span>Total paid</span><span><?= rupees($grandTotal) ?></span></div>
        </div>

        <div class="barcode"></div>

    </div>

    <div class="safe">✨ Have a Safe & Beautiful Journey! ✈️ 💕</div>

<?php else: ?>

    <h2 class="confirm-title">💕 Your Adventure Awaits</h2>
    <p class="success">Fill the form and your beautiful travel ticket will appear here ✈️</p>

    <div style="text-align:center;font-size:100px;padding:70px 20px;animation:floatAround 4s infinite;">🌎✈️💖</div>

    <p style="text-align:center;opacity:.7;">Collect beautiful moments around the world.</p>

<?php endif; ?>

</div>

</section>

<!-- DESTINATIONS -->
<section class="destinations" id="destinations">
    <h2 class="section-title">🌎 Top Destinations 💖</h2>
    <div class="destination-grid">
        <div class="destination paris"><div class="destination-content"><h3>Paris</h3><p>France 🇫🇷</p></div></div>
        <div class="destination tokyo"><div class="destination-content"><h3>Tokyo</h3><p>Japan 🇯🇵</p></div></div>
        <div class="destination bali"><div class="destination-content"><h3>Bali</h3><p>Indonesia 🇮🇩</p></div></div>
        <div class="destination newyork"><div class="destination-content"><h3>New York</h3><p>USA 🇺🇸</p></div></div>
        <div class="destination capetown"><div class="destination-content"><h3>Cape Town</h3><p>South Africa 🇿🇦</p></div></div>
        <div class="destination sydney"><div class="destination-content"><h3>Sydney</h3><p>Australia 🇦🇺</p></div></div>
    </div>
</section>

<!-- FOOTER -->
<footer id="contact">
    <div class="footer-logo">👑 Haseena Travels</div>
    <p class="footer-text">Travel More ✈️ Live More 💖</p>
    <p>Explore • Dream • Discover 🌎</p>
    <div class="socials"><span>📸</span><span>▶️</span><span>🐦</span><span>📘</span></div>
    <p style="margin-top:25px;font-size:12px;opacity:.5;">© <?= date('Y') ?> Haseena Travels. All Rights Reserved.</p>
</footer>

<script>

/* =========================
   COUPON DATA (mirrors PHP $coupons, for the live estimate only —
   the server always recalculates the real total on submit)
========================= */
const COUPONS = <?= json_encode(array_map(fn($c) => ['type'=>$c['type'],'value'=>$c['value']], $coupons)) ?>;

/* =========================
   MOBILE FORMAT
========================= */
const mobile = document.getElementById("mobile");
if (mobile) {
    mobile.addEventListener("input", function(){
        this.value = this.value.replace(/\D/g,"").slice(0,10);
    });
}

/* =========================
   CARD NUMBER / EXPIRY FORMATTING
========================= */
const cardNumber = document.getElementById("cardNumber");
if (cardNumber) {
    cardNumber.addEventListener("input", function(){
        this.value = this.value.replace(/\D/g,"").slice(0,16).replace(/(\d{4})(?=\d)/g,"$1 ");
    });
}
const cardExpiry = document.getElementById("cardExpiry");
if (cardExpiry) {
    cardExpiry.addEventListener("input", function(){
        let v = this.value.replace(/\D/g,"").slice(0,4);
        if (v.length > 2) v = v.slice(0,2) + "/" + v.slice(2);
        this.value = v;
    });
}

/* =========================
   TOGGLE PAYMENT DETAIL PANELS
========================= */
const paymentRadios = document.querySelectorAll('input[name="payment"]');
const cardDetail = document.getElementById("cardDetail");
const upiDetail = document.getElementById("upiDetail");
function togglePaymentDetails() {
    const checked = document.querySelector('input[name="payment"]:checked');
    const val = checked ? checked.value : "";
    cardDetail.classList.toggle("open", val === "card");
    upiDetail.classList.toggle("open", val === "upi");
}
paymentRadios.forEach(r => r.addEventListener("change", togglePaymentDetails));
togglePaymentDetails();

/* =========================
   LIVE PRICE ESTIMATE
========================= */
const destSelect   = document.getElementById("destination");
const passengers    = document.getElementById("passengers");
const modeInputs    = document.querySelectorAll('input[name="travel_mode"]');
const foodInputs    = document.querySelectorAll('input[name="food[]"]');
const couponInput   = document.getElementById("couponInput");
const couponJsMsg   = document.getElementById("couponJsMsg");

function formatRupees(n) {
    return "₹" + Math.round(n).toLocaleString("en-IN");
}

function recalcPrice() {
    const fare = destSelect && destSelect.selectedOptions[0] ? (parseFloat(destSelect.selectedOptions[0].dataset.fare) || 0) : 0;
    const pax = Math.max(parseInt(passengers.value, 10) || 0, 0);

    let mult = 0;
    modeInputs.forEach(m => { if (m.checked) mult = parseFloat(m.dataset.mult) || 0; });

    const base = fare * mult * pax;

    let food = 0;
    foodInputs.forEach(f => { if (f.checked) food += (parseFloat(f.dataset.price) || 0) * pax; });

    const subtotal = base + food;

    let discount = 0;
    const code = couponInput.value.trim().toUpperCase();
    if (code && COUPONS[code]) {
        const c = COUPONS[code];
        discount = c.type === "percent" ? Math.round(subtotal * (c.value / 100)) : c.value;
        discount = Math.min(discount, subtotal);
        couponJsMsg.textContent = "✅ Coupon looks valid — discount applied to your estimate.";
        couponJsMsg.className = "coupon-msg good";
    } else if (code) {
        couponJsMsg.textContent = "This code isn't recognised yet.";
        couponJsMsg.className = "coupon-msg bad";
    } else {
        couponJsMsg.textContent = "";
    }

    const total = Math.max(subtotal - discount, 0);

    document.getElementById("pxBase").textContent = formatRupees(base);
    document.getElementById("pxFood").textContent = formatRupees(food);
    document.getElementById("pxDiscount").textContent = "-" + formatRupees(discount);
    document.getElementById("pxTotal").textContent = formatRupees(total);
}

[destSelect, passengers, couponInput].forEach(el => {
    if (el) { el.addEventListener("input", recalcPrice); el.addEventListener("change", recalcPrice); }
});
modeInputs.forEach(m => m.addEventListener("change", recalcPrice));
foodInputs.forEach(f => f.addEventListener("change", recalcPrice));

const couponApplyBtn = document.getElementById("couponApplyBtn");
if (couponApplyBtn) {
    couponApplyBtn.addEventListener("click", recalcPrice);
}

recalcPrice();

/* =========================
   CONFETTI
========================= */
<?php if($submitted): ?>
function createConfetti(){
    const emojis = ["💖","✨","🎉","💕","🌟","✈️","🦋"];
    for (let i=0;i<80;i++){
        const piece = document.createElement("div");
        piece.className = "confetti";
        piece.innerHTML = emojis[Math.floor(Math.random()*emojis.length)];
        piece.style.left = Math.random()*100+"vw";
        piece.style.animationDelay = Math.random()*2+"s";
        piece.style.fontSize = (10+Math.random()*20)+"px";
        document.body.appendChild(piece);
        setTimeout(() => piece.remove(), 6000);
    }
}
window.addEventListener("load", createConfetti);
<?php endif; ?>

/* =========================
   CREATE MORE STARS
========================= */
const stars = document.querySelector(".stars");
for (let i=0;i<40;i++){
    const s = document.createElement("span");
    s.className = "star";
    s.style.left = Math.random()*100+"%";
    s.style.top = Math.random()*100+"%";
    s.style.animationDelay = Math.random()*3+"s";
    stars.appendChild(s);
}

/* =========================
   BUTTON RIPPLE / SUBMIT LABEL
========================= */
const button = document.querySelector(".book-btn");
if (button) {
    button.addEventListener("click", function(){
        this.innerHTML = "✨ Processing Your Journey... ✈️";
    });
}

/* =========================
   SCROLL ANIMATION
========================= */
const cards = document.querySelectorAll(".feature,.destination,.glass");
const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = "1";
            entry.target.style.transform = "translateY(0)";
        }
    });
}, { threshold:.15 });
cards.forEach(card => observer.observe(card));

</script>

</body>
</html>