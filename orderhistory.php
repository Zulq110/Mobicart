<?php
session_start();

require 'vendor/autoload.php';

use Predis\Client;

// Check login
if (!isset($_SESSION['user']['email'])) {
    echo "Please login to view your order history.";
    exit;
}

// Setup Redis
$redis = new Client('rediss://default:ASSuAAIjcDFmOWM3OGZkYWEzYTU0ZmY4YjAwYTM4YmQxY2ZkY2JiNHAxMA@relaxed-toad-9390.upstash.io:6379');

$userEmail = $_SESSION['user']['email'];
$key = 'orders:' . $userEmail;

$orders = $redis->lrange($key, 0, -1); // all orders

?>



<!DOCTYPE html>
<html lang="en" x-data="{ dark: false }" :class="{ 'dark': dark }">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <title>Orders History | MobiCart</title>

  <script src="https://unpkg.com/alpinejs" defer></script>
  <script src="https://unpkg.com/htmx.org@1.9.10" defer></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
  <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>


  <style>
    body {
      margin: 0;
      font-family: 'Segoe UI', sans-serif;
      transition: background-color 0.3s, color 0.3s;
    }

   

    header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem 2rem;
      background: linear-gradient(90deg, #e0e0e0, #f5f5f5);
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .logo {
      font-size: 1.5rem;
      font-weight: bold;
      color: #00aa88;
    }

    .btn {
      background-color: #333;
      border: none;
      color: white;
      padding: 8px 16px;
      margin-left: 0.5rem;
      border-radius: 6px;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }

    .btn-cancel{
      background-color: #ccc;
      border: none;
      color: black;
      padding: 8px 16px;
      margin-left: 0.5rem;
      border-radius: 6px;
      cursor: pointer;
      transition: background-color 0.3s ease;
    }
    
.main {
  flex: 1;
  padding: 2rem;
}

.footer {
  background: #222;
  color: #ccc;
  padding: 1.5rem 2rem;
  text-align: center;
  margin-top: 170px;
  
}

.footer-content p {
  margin: 5px 0;
  font-size: 0.9rem;
}

.footer-content .link {
  color: #00ccaa;
  text-decoration: none;
  margin: 0 5px;
}

.footer-content .link:hover {
  text-decoration: underline;
}


.scroll-top {
  position: fixed;
  bottom: 30px;
  right: 30px;
  z-index: 100;
}

.scroll-btn {
  background-color: #333;
  color: white;
  border: none;
  padding: 12px 14px;
  font-size: 20px;
  border-radius: 50%;
  cursor: pointer;
  box-shadow: 0 4px 8px rgba(0,0,0,0.3);
  transition: background-color 0.3s;
}

.scroll-btn:hover {
  background-color: #00aa88;
}

    .order-card {
      background: white;
      border-radius: 16px;
      padding: 20px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.06);
      margin-bottom: 25px;
      transition: 0.3s;
    }
    .order-item {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
      padding: 8px;
      background: #f8f9fa;
      border-radius: 8px;
    }
    .order-item img {
      width: 60px;
      height: 60px;
      object-fit: cover;
      border-radius: 8px;
      margin-right: 12px;
    }
    /* Hide buttons & header in print */
    @media print {
      button, .no-print {
        display: none !important;
      }
      body {
        background: white;
        padding: 0;
      }
      .order-card {
        page-break-inside: avoid;
        border: 1px solid #ccc;
        box-shadow: none;
        margin: 20px;
      }
      .order-item img {
        width: 50px !important;
        height: 50px !important;
      }
    }
  </style>
</head>


<body  class="layout" x-data="{ dark: false }" :class="{ 'dark': dark }">
    <div class="page-wrapper">

  <header>
    <!-- Logo (Left) -->
    <div class="logo">
        <img src="images/logo.png" alt="MobiCart Logo" style="height: 70px;">
      </div>
      

    
    <!-- Controls (Right) -->
    <div class="controls">

    <div class="flex" style="display: flex; align-items: center; justify-content: flex-end; gap: 12px;">

  <?php if (isset($_SESSION['user'])): ?>

    <!-- Profile Dropdown -->
    <div x-data="{ open: false }" style="position: relative;">
      <button 
        @click="open = !open" 
        style="display: flex; align-items: center; border: none; background: none; cursor: pointer; padding: 4px;"
      >
        <img 
          src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['user']['name']) ?>&background=00aa89&color=fff" 
          alt="Profile" 
          style="width: 36px; height: 36px; border-radius: 50%; border: 2px solid #333;"
        >
        <svg 
          :class="{ 'rotated': open }" 
          style="width: 16px; height: 16px; margin-left: 4px; transition: transform 0.3s;"
          fill="none" stroke="currentColor" viewBox="0 0 24 24"
        >
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
        </svg>
      </button>

      <!-- Dropdown -->
      <div 
        x-show="open" 
        @click.away="open = false" 
        x-transition 
        style="
          position: absolute;
          right: 0;
          margin-top: 8px;
          width: 200px;
          background: #fff;
          border: 1px solid #ddd;
          border-radius: 8px;
          box-shadow: 0 2px 8px rgba(0,0,0,0.1);
          z-index: 1000;
        "
      >
        <!-- Header Info -->
        <div style="padding: 12px 16px; border-bottom: 1px solid #eee;">
          
          <div style="font-weight: bold; font-size: 14px;">
          
          <i class="fa-solid fa-circle-user"></i>
            <?= htmlspecialchars($_SESSION['user']['name']) ?>
          </div>
          <div style="font-size: 14px; color: #00aa88;">
          <i class="fa-solid fa-envelope"></i>
            <?= htmlspecialchars($_SESSION['user']['email']) ?>
          </div>
        </div>
        <form action="orderhistory.php" method="post">
          <button 
            type="submit" 
            style="
              display: block;
              width: 100%;
              padding: 10px 16px;
              text-align: left;
              font-size: 14px;
              color: #333;
              background: none;
              border: none;
              cursor: pointer;
            "
            onmouseover="this.style.background='#00aa88'" 
            onmouseout="this.style.background='transparent'"
          >
          <i class="fas fa-clock-rotate-left"></i> Order History
          
          </button>
        </form>
        <form action="signout.php" method="post">
          <button 
            type="submit" 
            style="
              display: block;
              width: 100%;
              padding: 10px 16px;
              text-align: left;
              font-size: 14px;
              color: #c00;
              background: none;
              border: none;
              cursor: pointer;
            "
            onmouseover="this.style.background='#fbeaea'" 
            onmouseout="this.style.background='transparent'"
          >
          <i class="fas fa-right-from-bracket"></i> Sign Out
          
          </button>
        </form>
      </div>
    </div>
  
  <?php else: ?>
    <!-- Sign In Button with Tooltip -->
    <div x-data="{ showTip: false }" style="position: relative; display: inline-block;">
      <a href="signin.php">
        <button class="btn"
          @mouseenter="showTip = true" 
          @mouseleave="showTip = false"
          
        >
        <i class="fas fa-right-to-bracket"></i>
        </button>
      </a>
      <div 
        x-show="showTip" 
        x-transition 
        style="
          position: absolute;
          top: -35px;
          left: 05%;
          background: #333;
          color: #fff;
          padding: 6px 10px;
          border-radius: 4px;
          font-size: 13px;
          white-space: nowrap;
          opacity: 0.95;
          z-index: 10;
        "
      >
        Sign in
      </div>
    </div>
  <?php endif; ?>

  <!-- Cart Button with Tooltip -->
  <div x-data="{ showTip: false }" style="position: relative; display: inline-block;">
  <a href="index.php">
    <button class="btn"
      @mouseenter="showTip = true" 
      @mouseleave="showTip = false"
    >
    <i class="fa-solid fa-house"></i>
    </button>
  </a>
    <div 
      x-show="showTip"
      x-transition
      style="
        position: absolute;
        top: -35px;
        left: -10%;
        background: #333;
        color: #fff;
        padding: 6px 10px;
        border-radius: 4px;
        font-size: 13px;
        white-space: nowrap;
        opacity: 0.95;
        z-index: 10;
      "
    >
      Home
    </div>
  </div>

  <!-- Fullscreen Toggle with Tooltip -->
  <div x-data="{ showTip: false }" style="position: relative; display: inline-block;">
    <button class="btn"
      @mouseenter="showTip = true" 
      @mouseleave="showTip = false"
      @click="document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()"
     
    >
    <i class="fa-solid fa-expand"></i>
    </button>

    <div 
      x-show="showTip"
      x-transition
      style="
        position: absolute;
        top: -35px;
        left: -20%;
        background: #333;
        color: #fff;
        padding: 6px 10px;
        border-radius: 4px;
        font-size: 13px;
        white-space: nowrap;
        opacity: 0.95;
        z-index: 10;
      "
    >
      Fullscreen
    </div>
  </div>
</div>

  </header>


 <!-- Alpine.js for filtering -->
<script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

<!-- Header -->
<div class="no-print" style="display: flex; flex-direction: column; align-items: center; margin: 40px 0 30px 0;">
  <h1 style="font-size: 32px; font-weight: 700; color: #111; margin-bottom: 16px; text-align: center;">
    🧾 Orders History
  </h1>

  <button onclick="printAllOrders()"
          style="background: #111; color: #fff; padding: 10px 24px; font-size: 16px; border: none; border-radius: 10px; cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.1); transition: 0.3s;">
    🖨️ Print All Orders
  </button>
</div>

<!-- Alpine Component -->
<div x-data="{
      search: '',
      filteredOrders() {
        if (!this.search.trim()) return [...document.querySelectorAll('.order-card')];
        return [...document.querySelectorAll('.order-card')].filter(card =>
          card.textContent.toLowerCase().includes(this.search.toLowerCase())
        );
      },
      updateView() {
        [...document.querySelectorAll('.order-card')].forEach(card => card.style.display = 'none');
        this.filteredOrders().forEach(card => card.style.display = 'block');
      }
    }"
    x-init="$watch('search', () => updateView())"
    style="margin-bottom: 20px; display: flex; justify-content: center;"
>
  <!-- Search Field -->
  <div style="position: relative; width: 90%; max-width: 400px;">
    <input
      type="text"
      placeholder=" Search by name, location, or voucher..."
      x-model="search"
      style="
        width: 100%;
        padding: 14px 48px 14px 16px;
        border: 1px solid #ddd;
        border-radius: 12px;
        font-size: 16px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        transition: 0.3s ease;
        outline: none;
      "
      @focus="$el.style.borderColor='#666'"
      @blur="$el.style.borderColor='#ddd'"
    >
    <svg xmlns="http://www.w3.org/2000/svg" fill="none"
         viewBox="0 0 24 24" stroke="currentColor"
         style="position: absolute; right: -47px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; color: #888;">
      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1110.5 3a7.5 7.5 0 016.15 13.65z"/>
    </svg>
  </div>
</div>


<!-- Orders -->
<div>
  <?php if (empty($orders)): ?>
    <p style="font-size: 18px; color: #666;"><i class="fas fa-box-open"></i> No orders found.</p>
  <?php else: ?>
    <div id="printableOrders">
    <?php foreach (array_reverse($orders) as $index => $orderJson): ?>
      <?php $order = json_decode($orderJson, true); ?>

      <!-- Order Card -->
      <div class="order-card" id="order-<?= $index ?>" style="background: #fff; border: 1px solid #ddd; border-radius: 12px; width: 90%; margin-left: 50px; padding: 20px; margin-bottom: 24px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
        <!-- Top: Order Number & Date -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
          <div>
            <h2 style="font-size: 22px; margin: 0; font-weight: 600;">
              <i class="fas fa-receipt"></i> #<?= htmlspecialchars($order['orderNumber']) ?>
            </h2>
            <p style="color: #888; margin: 4px 0 0;">📅 <?= htmlspecialchars($order['orderDate']) ?></p>
          </div>
          <div class="no-print">
            <button onclick="printSingleOrder('order-<?= $index ?>')" 
                    style="padding: 8px 14px; background: #000; color: white; border: none; border-radius: 6px; cursor: pointer;">
              <i class="fas fa-print"></i> Print
            </button>
          </div>
        </div>

        <!-- Customer Info -->
        <div style="margin-top: 10px; font-size: 15px; line-height: 1.6;">
          <p><strong><i class="fas fa-user"></i> Name:</strong> <?= htmlspecialchars($order['customerName']) ?></p>
          <p><strong><i class="fas fa-envelope"></i> Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
          <p><strong><i class="fas fa-map-marker-alt"></i> Location:</strong> <?= htmlspecialchars($order['location']) ?></p>
          <p><strong><i class="fas fa-ticket-alt"></i> Voucher:</strong> <?= htmlspecialchars($order['voucher'] ?: 'None') ?></p>
        </div>

            <!-- Items -->
      <div style="margin-top: 14px;">
        <strong style="font-size: 16px;"><i class="fas fa-boxes"></i> Items:</strong>
        <div style="margin-top: 10px;">
          <?php foreach ($order['cart'] as $index => $item): ?>
            <div style="display: flex; align-items: center; margin-bottom: 8px;">
              <span style="margin-right: 10px; font-weight: bold;"><?= $index + 1 ?>.</span>
              <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" 
                  style="width: 50px; height: 50px; object-fit: cover; border-radius: 6px; margin-right: 12px;">
              <div>
                <p style="margin: 0; font-weight: 500;"><?= htmlspecialchars($item['name']) ?></p>
                <small style="color: #666;">Qty: <?= $item['qty'] ?> × Rs.<?= $item['price'] ?></small>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>


            <!-- Summary -->
            <div style="margin-top: 16px; font-weight: bold; font-size: 16px;">
              <p><i class="fas fa-money-bill-wave"></i> Total: Rs.<?= $order['totalAmount'] ?></p>
              <p><i class="fas fa-percent"></i> Discount: Rs.<?= $order['discount'] ?></p>
              <p>
      <i class="fas fa-wallet"></i> Net Total: 
      <span style="color: #00ccaa;">Rs.<?= $order['netAmount'] ?></span>
    </p>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

        <!-- Scroll to Top Button -->
      <div 
        x-data="{ show: false }" 
        x-init="window.addEventListener('scroll', () => show = window.scrollY > 200)" 
        x-show="show"
        x-transition 
        class="scroll-top"
      >

      <button @click="window.scrollTo({ top: 0, behavior: 'smooth' })" class="scroll-btn">
        <i class="fa-solid fa-chevron-up"></i>
      </button>
    </div>


  <!-- Footer -->
  <footer class="footer" x-data>
      <div class="footer-content">
        <p>&copy; <span x-text="new Date().getFullYear()"></span> MobiCart. All rights reserved.</p>
        <p><a href="#" class="link">Privacy Policy</a> | <a href="#" class="link">Terms</a></p>
      </div>
    </footer>

  </div>

  
  <!-- JS -->
  <script>
    function printSingleOrder(id) {
      const content = document.getElementById(id).innerHTML;
      const printWindow = window.open('', '', 'width=800,height=600');
      printWindow.document.write(`
        <html>
          <head><title>Print Order</title></head>
          <body style="font-family: system-ui;">${content}</body>
        </html>
      `);
      printWindow.document.close();
      printWindow.focus();
      setTimeout(() => printWindow.print(), 500);
    }

    function printAllOrders() {
      window.print();
    }
  </script>

</body>
</html>
