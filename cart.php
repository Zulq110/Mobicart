<?php
session_start();
require 'db.php';
require 'redis.php';

$isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$location = '';

//  Fetch user location if logged in
if ($isLoggedIn) {
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT location FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($location);
    $stmt->fetch();
    $stmt->close();
    
    //  Assign fetched location to session
  $_SESSION['user']['location'] = $location;
}



//  Initialize cart session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Clear Cart AJAX Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_cart') {
  unset($_SESSION['cart']);
  echo json_encode(['success' => true, 'message' => 'Cart cleared']);
  exit;
}

//  Handle AJAX Add to Cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'add') {
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $qty = $_POST['qty'];
    $brand = $_POST['brand'];
    $image = $_POST['image'];

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$id] = [
            'id' => $id,
            'name' => $name,
            'price' => $price,
            'qty' => $qty,
            'brand' => $brand,
            'image' => $image
        ];
    }

    echo json_encode(['success' => true]);
    exit;
}

//  Handle Remove
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove'])) {
    unset($_SESSION['cart'][$_POST['remove']]);
    header('Location: cart.php');
    exit;
}

//  Handle Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    foreach ($_POST['qty'] as $id => $newQty) {
        $_SESSION['cart'][$id]['qty'] = max(1, (int)$newQty);
    }
    header('Location: cart.php');
    exit;
}
?>


<!DOCTYPE html>
<html lang="en" x-data="{ dark: false }" :class="{ 'dark': dark }">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <title> Cart | MobiCart</title>

  <script src="https://unpkg.com/alpinejs" defer></script>
  <script src="https://unpkg.com/htmx.org@1.9.10" defer></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
  <script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>

  <style>
    
    .cart-container { max-width: 100%;   margin-top: 30px;}
    .cart-item { margin-left: 20px; margin-right: 20px; display: flex; gap: 30px; margin-bottom: 20px; border-bottom: 1px solid #ddd; padding-bottom: 10px; }
    .cart-item img { width: 150px; height: auto; border-radius: 8px; }
    input[type=number] { width: 60px; padding: 4px; }
    .cart-actions { margin-top: 20px; display: flex; justify-content: space-between; margin-left: 20px; margin-right: 20px;}

    /* Modal */
    .modal { position: fixed; inset: 0; background: rgba(0,0,0,0.6); display: flex; justify-content: center; align-items: center; z-index: 50; }
    .modal-box { background: white; padding: 20px; border-radius: 10px; width: 90%; max-width: 500px; }
    .text-error { color: red; }
    .text-success { color: green; }
  </style>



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
  


      <div class="cart-container" x-data="checkoutComponent()" x-init="init()">
        <h1 style="text-align:center;">Your Shopping Cart</h1>

        <?php if (empty($_SESSION['cart'])): ?>
          <p>Your cart is empty. <a href="index.php">Shop now →</a></p>
        <?php else: ?>
          <form method="POST">
            <?php foreach ($_SESSION['cart'] as $item): ?>
              <div class="cart-item">
                <img src="<?= htmlspecialchars($item['image']) ?>">
                <div>
                  <strong><?= htmlspecialchars($item['name']) ?></strong><br>
                  Brand: <?= htmlspecialchars($item['brand']) ?><br>
                  Price: PKR <?= number_format($item['price']) ?><br>
                  Qty: <input type="number" name="qty[<?= $item['id'] ?>]" value="<?= $item['qty'] ?>" min="1">
                </div>
                <div style="margin-left:auto;">
                  <button class="btn" type="submit" name="remove" value="<?= $item['id'] ?>">Remove</button>
                </div>
              </div>
            <?php endforeach; ?>
            <div class="cart-actions">
              <button class="btn" type="submit" name="update">Update Quantities</button>
              <button class="btn" type="button" @click="openModal()">Proceed to Checkout</button>
            </div>
          </form>
        <?php endif; ?>







<!-- Alpine Checkout Modal -->
<div x-show="showModal" x-transition
     style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 9999;">

     <div style="
  background: white;
  padding: 24px;
  border-radius: 10px;
  width: 100%;
  max-width: 500px;
  overflow-y: auto;
  max-height: 100vh;
  margin: auto;
  box-shadow: 0 10px 30px rgba(0,0,0,0.2);
  text-align: left;
  box-sizing: border-box;
">

    <h2 style="margin-bottom: 12px; text-align:center">Confirm Your Order</h2>
    <p><strong>Order #:</strong> <span x-text="orderNumber"></span></p>
    <p><strong>Date:</strong> <span x-text="orderDate"></span></p>
    <p><strong>Name:</strong> <span x-text="customerName"></span></p>
    <p><strong>Email:</strong> <span x-text="email"></span></p>
    <p><strong>Location:</strong> <span x-text="location"></span></p>
    

    <hr style="margin: 12px 0;">

    <h3>Cart Summary</h3>
<template x-for="(item, index) in cart" :key="item.id">
  <p>
    <strong x-text="index + 1 + '.'"></strong>
    <span x-text="item.name"></span> x 
    <span x-text="item.qty"></span> = 
    PKR <span x-text="item.price * item.qty"></span>
  </p>
</template>


    <hr>
    <p><strong>Total:</strong> PKR <span x-text="totalAmount"></span></p>

    <div style="margin: 10px 0;">
      <input type="text" placeholder="Voucher Code" x-model="voucher" style="padding: 6px; border: 1px solid #ccc;">
      <button type="button" @click="applyVoucher()" style="padding: 6px 12px; background: #00aa88; color: white; border: none; border-radius: 4px; margin-left: 8px;">Apply</button>
      <p style="color: red;" x-text="error"></p>
      <p x-show="voucherValid" style="color: green;">Voucher applied: <span x-text="voucherPercent + '%'"></span></p>


    </div>

    <p><strong>Net Amount:</strong> <span style="font-weight:600; color: #00ccaa;">PKR </span><span style="font-weight:600; color: #00ccaa;" x-text="netAmount"></span></p>

    <div style="margin-top: 20px; display: flex; justify-content: space-between;">
      <button @click="confirmOrder()" style="padding: 10px 16px; background: #333; color: white; border: none; border-radius: 6px;">Place Order</button>
      <button @click="closeModal()" style="padding: 10px 16px; background: #ccc; color: black; border: none; border-radius: 6px;">Cancel</button>
    </div>
  </div>
</div>

    <!-- Login Required Prompt -->
    <div
      x-show="showLoginPrompt"
      x-transition
      x-cloak
      style="
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.4);
        display: grid;
        place-items: center;
        z-index: 10001;
      "
    >
  <div
    style="
      background: white;
      padding: 24px;
      border-radius: 10px;
      max-width: 400px;
      width: 90%;
      box-shadow: 0 10px 25px rgba(0,0,0,0.2);
      text-align: center;
    "
  >
    <h2 style="font-size: 1.25rem; font-weight: bold; margin-bottom: 0.5rem;">
      Please Sign in
    </h2>
    <p style="margin-bottom: 1rem;">
      You must be signed in to place an order.
    </p>

    <a
      href="signin.php"
      style="
        display: inline-block;
        background: black;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        text-decoration: none;
        margin-bottom: 0.5rem;
      "
    >
      Go to Sign in
    </a>

    <br />

    <button
      @click="showLoginPrompt = false"
      style="
        background: #ccc;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        border: none;
        font-weight: bold;
        cursor: pointer;
      "
    >
      Cancel
    </button>
  </div>
</div>


      <!-- Confirm Dialog -->
      <div x-show="confirmModal"  style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 10001;"
      x-transition>
      <div style="background: white; padding: 24px; border-radius: 10px; max-width: 400px; width: 90%; box-shadow: 0 10px 25px rgba(0,0,0,0.2);  text-align: center; margin:auto;">
          <h3>Confirm Order</h3>
          <p>Are you sure you want to place this order?</p>
          <div style="margin-top: 20px; display: flex; justify-content: flex-end; gap: 12px;">
            <button @click="placeOrder()" style="background: #00aa88; color: white; padding: 10px 16px; border: none; border-radius: 6px;">Yes</button>
            <button @click="cancelConfirm()" style="background: #ccc; color: black; padding: 10px 16px; border: none; border-radius: 6px;">No</button>
          </div>
        </div>
      </div>

    <!-- Centered Order Placed Message -->
    <div x-show="orderPlaced"
    style="position: fixed; inset: 0; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; z-index: 10001;" x-transition>
    <div style="background: white; padding: 24px; border-radius: 10px; max-width: 400px; width: 90%; box-shadow: 0 10px 25px rgba(0,0,0,0.2);  text-align: center; margin:auto;">
        <p style="color: green; font-weight: bold; font-size: 1.25rem; margin-bottom: 1rem;">Order placed successfully!</p>
        
        <a href="orderhistory.php"
          style="display: inline-block; background: #333; color: white; padding: 10px 16px; border-radius: 6px; text-decoration: none; margin-bottom: 10px;">
          View Orders
        </a>
        
    <br>
    
    <button @click="window.location.href='index.php'"
            style="margin-top: 10px; background: #ccc; padding: 8px 14px; border-radius: 6px; border: none; font-weight: bold; cursor: pointer;">
      Cancel
    </button>
  </div>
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


<script>
function checkoutComponent() {
  return {
    showModal: false,
    confirmModal: false,
    showLoginPrompt: false,
    orderPlaced: false,

    orderNumber: '',
    orderDate: '',
    customerName: '<?= $_SESSION['user']['name'] ?? '' ?>',
    email: '<?= $_SESSION['user']['email'] ?? '' ?>',
    location: '<?= $_SESSION['user']['location'] ?? 'N/A' ?>',

    voucher: '',
    voucherValid: false,
    discountAmount: 0,
    cart: <?= json_encode(array_values($_SESSION['cart'] ?? [])) ?>,
    totalAmount: 0,
    netAmount: 0,
    error: '',

    init() {
      this.orderNumber = 'ORD-' + Math.floor(Math.random() * 90000 + 10000);
      this.orderDate = new Date().toLocaleString();
      this.calculateTotal();
    },

    calculateTotal() {
      this.totalAmount = this.cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
      this.netAmount = this.totalAmount - this.discountAmount;
    },

    applyVoucher() {
  fetch('voucher.php?code=' + encodeURIComponent(this.voucher))
    .then(res => res.json())
    .then(data => {
      if (data.valid) {
        this.voucherPercent = data.discount; // 👈 just percentage
        this.discountAmount = (this.totalAmount * data.discount) / 100; // 👈 internally apply amount
        this.voucherValid = true;
        this.error = '';
      } else {
        this.voucherPercent = 0;
        this.discountAmount = 0;
        this.voucherValid = false;
        this.error = data.message || 'Invalid or expired voucher.';
      }
      this.calculateTotal();
    })
    .catch(() => {
      this.voucherPercent = 0;
      this.discountAmount = 0;
      this.voucherValid = false;
      this.error = 'Error validating voucher.';
      this.calculateTotal();
    });
},



    openModal() {
      // 👇 User not logged in?
      if (!this.email) {
        this.showLoginPrompt = true;
        return;
      }
      this.showModal = true;
    },

    closeModal() {
      this.showModal = false;
    },

    confirmOrder() {
      this.confirmModal = true;
    },

    cancelConfirm() {
      this.confirmModal = false;
    },

    placeOrder() {
      fetch('checkout.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          orderNumber: this.orderNumber,
          orderDate: this.orderDate,
          customerName: this.customerName,
          email: this.email,
          location: this.location,
          cart: this.cart,
          totalAmount: this.totalAmount,
          netAmount: this.netAmount,
          voucher: this.voucher,
          discount: this.discountAmount
        })
      }).then(res => res.json())
      .then(data => {
        if (data.success) {
  // 🧹 Clear cart from session via same file FIRST
  fetch('cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'action=clear_cart'
  })
  .then(res => res.json())
  .then(clearData => {
    if (clearData.success) {
      //  Now update UI after backend session is cleared
      this.cart = clearData.cart;
      this.totalAmount = clearData.total;
      this.netAmount = clearData.net;
      this.showModal = false;
      this.confirmModal = false;
      this.orderPlaced = true;
    } else {
      this.error = 'Cart could not be cleared.';
    }
  })
  .catch(() => {
    this.error = 'Error clearing cart.';
  });
} else {
  this.error = 'Order failed. Try again.';
}

});

    }
  }
}
</script>



</body>
</html>
