<?php
session_start(); 
require 'db.php';

$result = $conn->query("SELECT * FROM products ORDER BY id DESC");
$products = [];

while ($row = $result->fetch_assoc()) {
  $products[] = $row;
}
?>



<!DOCTYPE html>
<html lang="en" x-data="{ dark: false }" :class="{ 'dark': dark }">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  
  <title>MobiCart</title>

  <script src="https://unpkg.com/alpinejs" defer></script>
  <script src="https://unpkg.com/htmx.org@1.9.10" defer></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
 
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

    .btn:hover {
      background-color: #555;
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

  .pagination {
    margin: 30px 0;
    text-align: center;
  }

  .pagination .btn {
    padding: 8px 14px;
    margin: 2px;
    border: 1px solid #ccc;
    background-color: #333;
    color: #fff; /* updated font color */
    border-radius: 5px;
    cursor: pointer;
    transition: 0.2s ease;
    font-weight: 500;
  }

  .pagination .btn:hover:not(:disabled) {
    background-color: #444;
  }

  .pagination .btn:disabled {
    color: #fff; /* keep same font color */
    opacity: 0.4;
    cursor: not-allowed;
  }

  .pagination .btn.active {
    background-color: #00ccaa; 
    color: #fff;
    border-color: #00ccaa;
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
  <a href="cart.php">
    <button class="btn"
      @mouseenter="showTip = true" 
      @mouseleave="showTip = false"
    >
    <i class="fa-solid fa-cart-shopping"></i>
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
      View Cart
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

  <div x-data="carousel()" x-init="start()" style="position: relative; width: 100%; max-width: 100%; overflow: hidden; height: 100vh;">

  
<!-- Slides -->
<template x-for="(slide, index) in slides" :key="index">
  <div x-show="current === index" 
       x-transition:enter="transition-opacity ease-in-out duration-700"
       x-transition:enter-start="opacity-0"
       x-transition:enter-end="opacity-100"
       style="position: absolute; width: 100%; height: 100%; background-size: cover; background-position: center;"
       x-bind:style="{
  backgroundImage: `url(${slide})`,
  position: 'absolute',
  width: '100%',
  height: '100%',
  backgroundSize: 'cover',
  backgroundPosition: 'center'
}"
>
  </div>
</template>

<!-- Overlay content -->
<div style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.4); text-align: center; padding: 2rem;">
  <div style="color: white; max-width: 600px;">
    <h1 style="font-size: 3rem; font-weight: bold; margin-bottom: 1rem;">Welcome to MobiCART</h1>
    <p style="font-size: 1.2rem; margin-bottom: 1.5rem;">Your one-stop shop for mobile phones and accessories at unbeatable prices.</p>
    <a href="#main" style="padding: 0.75rem 1.5rem; background: white; color: black; font-weight: bold; border-radius: 0.5rem; text-decoration: none;">Shop Now</a>
  </div>
</div>

<!-- Dots -->
<div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); display: flex; gap: 10px;">
  <template x-for="(slide, index) in slides" :key="index">
    <div 
      @click="goTo(index)"
      :style="`width: 12px; height: 12px; border-radius: 50%; background: ${current === index ? 'white' : 'rgba(255,255,255,0.5)'}`"
      style="cursor: pointer;">
    </div>
  </template>
</div>
</div>


  <section 
  x-data 
  x-init="
    $nextTick(() => {
      const track = document.getElementById('marquee-track');
      let offset = 0;
      function startMarquee() {
        offset -= 1;
        track.style.transform = `translateX(${offset}px)`;
        if (Math.abs(offset) >= track.scrollWidth / 2) {
          offset = 0;
        }
        requestAnimationFrame(startMarquee);
      }
      startMarquee();
    })
  " 
  style="
    overflow: hidden;
    white-space: nowrap;
    width: 100%;
    background: linear-gradient(to right, #ffffff, #f4f4f4);
    padding: 30px 0;
    box-shadow: inset 0 -1px 0 rgba(0,0,0,0.05);
  "
>
  <div 
    id="marquee-track" 
    style="
      display: inline-block;
      white-space: nowrap;
      will-change: transform;
      transition: transform 0.1s linear;
    "
  >
    <!-- Logos (larger with spacing) -->
    <img src="images/brand1.jpg" alt="Brand 1" style="height: 80px; margin: 0 40px;">
    <img src="images/brand2.png" alt="Brand 2" style="height: 80px; margin: 0 40px;">
    <img src="images/brand3.png" alt="Brand 3" style="height: 80px; margin: 0 40px;">
    <img src="images/brand4.png" alt="Brand 4" style="height: 80px; margin: 0 40px;">
    <img src="images/brand5.png" alt="Brand 5" style="height: 80px; margin: 0 40px;">
    <img src="images/brand6.png" alt="Brand 6" style="height: 80px; margin: 0 40px;">
    <img src="images/brand7.png" alt="Brand 7" style="height: 80px; margin: 0 40px;">
    <img src="images/brand8.png" alt="Brand 8" style="height: 80px; margin: 0 40px;">
    <img src="images/brand9.jpg" alt="Brand 9" style="height: 80px; margin: 0 40px;">
    <img src="images/brand10.png" alt="Brand 10" style="height: 80px; margin: 0 40px;">
    <!-- Duplicate for seamless loop -->
    <img src="images/brand1.jpg" alt="Brand 1" style="height: 80px; margin: 0 40px;">
    <img src="images/brand2.png" alt="Brand 2" style="height: 80px; margin: 0 40px;">
    <img src="images/brand3.png" alt="Brand 3" style="height: 80px; margin: 0 40px;">
    <img src="images/brand4.png" alt="Brand 4" style="height: 80px; margin: 0 40px;">
    <img src="images/brand5.png" alt="Brand 5" style="height: 80px; margin: 0 40px;">
    <img src="images/brand6.png" alt="Brand 6" style="height: 80px; margin: 0 40px;">
    <img src="images/brand7.png" alt="Brand 7" style="height: 80px; margin: 0 40px;">
    <img src="images/brand8.png" alt="Brand 8" style="height: 80px; margin: 0 40px;">
    <img src="images/brand9.jpg" alt="Brand 9" style="height: 80px; margin: 0 40px;">
    <img src="images/brand10.png" alt="Brand 10" style="height: 80px; margin: 0 40px;">
  </div>
</section>

  
  <!-- Login Modal Target -->
  <div id="modal"></div>

 <!-- Main Content Placeholder (flex-grow) -->
 <main id="main" class="main"></main>

  
 <h1 style="text-align: center; font-size: 28px; font-weight: bold; margin-bottom: 30px;">All Brand Products</h1>  

<?php
require 'db.php';
$result = $conn->query("SELECT * FROM products ORDER BY id ASC");
$products = $result->fetch_all(MYSQLI_ASSOC);
?>


<div x-data="productPagination()">
  <!-- Search field -->
<div style="position: relative; max-width: 400px; margin: 20px auto;">
    <i class="fas fa-search"
       style="position: absolute; top: 50%; left: 12px; transform: translateY(-50%); color: #aaa; font-size: 16px; pointer-events: none;">
    </i>
    <input
      type="text"
      x-model="query"
      @input="currentPage = 1"
      placeholder="Search..."
      style="width: 100%; padding: 10px 12px 10px 38px; border: 1px solid #ccc; border-radius: 8px; font-size: 15px;"
      @focus="$el.style.borderColor = '#00ccaa'; $el.style.boxShadow = '0 0 0 2px rgba(0,204,170,0.2)'"
      @blur="$el.style.borderColor = '#333'; $el.style.boxShadow = 'none'"
    />
  </div>
   

  <!-- No products found -->
  <div x-show="paginatedProducts.length === 0" class="text-center mt-4 text-gray-500">
    No products found.
  </div>


  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px; padding: 30px;">
    <template x-for="product in paginatedProducts" :key="product.id">
      <div style="
        background: #fff; 
        border-radius: 16px; 
        box-shadow: 0 8px 20px rgba(0,0,0,0.1); 
        padding: 20px; 
        display: flex; 
        flex-direction: column; 
        transition: transform 0.2s ease; 
        border: 1px solid #eee;
        overflow: hidden;
      " @mouseover="$el.style.transform='scale(1.02)'" @mouseleave="$el.style.transform='scale(1)'">

        <img :src="product.image" alt="" style="width: 100%; height: 180px; object-fit: contain; margin-bottom: 12px; border-radius: 10px;">
        
        <h2 x-text="product.name" style="font-size: 18px; margin-bottom: 6px; color: #111;"></h2>
        <p x-text="'Brand: ' + product.brand" style="font-size: 14px; color: #666; margin-bottom: 6px;"></p>
        <p x-text="'PKR ' + product.price.toLocaleString()" style="font-size: 16px; font-weight: bold; color: #00ccaa;"></p>
        
        <!-- Qty Controls -->
        <div style="display: flex; align-items: center; justify-content: space-between; margin: 15px 0;">
          <span style="font-size: 14px; color: #555;">Qty:</span>
          <div style="display: flex; align-items: center;">
            <button @click="product.qty = Math.max(1, (product.qty || 1) - 1)" 
              style="padding: 4px 10px; background: #ddd; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">−</button>
            <input type="number" :value="product.qty" @input="product.qty = parseInt($event.target.value) || 1"
              min="1"
              style="width: 50px; text-align: center; margin: 0 8px; padding: 6px; border: 1px solid #ccc; border-radius: 6px;" />
            <button @click="product.qty = (product.qty || 1) + 1" 
              style="padding: 4px 10px; background: #ddd; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">+</button>
          </div>
        </div>

        <!-- Add to Cart -->
        <button @click="addToCart(product)" 
          style="background: black; color: white; border: none; padding: 10px 0; border-radius: 10px; font-size: 15px; cursor: pointer; margin-top: 40px; margin-bottom: 20px;">
          Add to Cart
        </button>
      </div>
    </template>
  </div>




<!-- Pagination -->

<div class="pagination" x-show="totalPages > 1">
  <button class="btn" :disabled="currentPage === 1" @click="currentPage--">◀ Prev</button>

  <template x-for="page in pageNumbers" :key="page">
    <button 
      class="btn" 
      :class="{ 'active': page === currentPage }" 
      @click="currentPage = page" 
      x-text="page"
    ></button>
  </template>

  <button class="btn" :disabled="currentPage === totalPages" @click="currentPage++">Next ▶</button>
</div>

</div>

<!-- Popup Overlay and Modal -->
<div id="cart-overlay" style="display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.4); backdrop-filter: blur(4px); z-index: 9998;"></div>

<div id="cart-popup" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.2);
z-index: 9999; text-align: center; width: 300px; font-family: sans-serif;">

  <p id="popup-message" style="margin-bottom: 20px; font-weight: bold; color:#00ccaa;"></p>

  <div style="display: flex; justify-content: center; gap: 10px;">
    <a href="cart.php" style="padding: 8px 12px; background-color: black; color: white; border-radius: 6px; text-decoration: none; font-size: 14px;">View Cart</a>
    <button onclick="closePopup()" style="padding: 8px 12px; background-color: #eee; border: none; border-radius: 6px; font-size: 14px;">Continue Shopping</button>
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
function productPagination() {
  return {
    allProducts: <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>,
    perPage: 8,
    currentPage: 1,
    query: "",

    get filteredProducts() {
      if (!this.query.trim()) return this.allProducts;
      const q = this.query.toLowerCase().trim();
      return this.allProducts.filter(p =>
        p.name.toLowerCase().includes(q) || p.brand.toLowerCase().includes(q)
      );
    },

    get totalPages() {
      return Math.ceil(this.filteredProducts.length / this.perPage) || 1;
    },

    get paginatedProducts() {
      const start = (this.currentPage - 1) * this.perPage;
      return this.filteredProducts.slice(start, start + this.perPage);
    },

    get pageNumbers() {
      return Array.from({ length: this.totalPages }, (_, i) => i + 1);
    },

    formatPrice(price) {
      return new Intl.NumberFormat().format(price);
    },

    addToCart(product) {
      if (!product.qty || product.qty < 1) product.qty = 1;
      fetch('cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          action: 'add',
          id: product.id,
          name: product.name,
          price: product.price,
          qty: product.qty,
          brand: product.brand,
          image: product.image
        })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          showCartPopup(product.name, product.qty);
        } else {
          alert('Failed to add to cart.');
        }
      });
    }
  }
}
</script>

<script>
function carousel() {
  return {
    slides: [
      'images/slide1.jpg',
      'images/slide2.jpg',
      'images/slide3.jpg',
    ],
    current: 0,
    timer: null,
    start() {
      this.timer = setInterval(() => this.next(), 5000);
    },
    next() {
      this.current = (this.current + 1) % this.slides.length;
    },
    goTo(index) {
      this.current = index;
      clearInterval(this.timer);
      this.start();
    }
  }
}
</script>

  

<script>
  function showCartPopup(productName, qty) {
    document.getElementById('popup-message').innerText = `${productName} (x${qty}) added to cart successfully!`;
    document.getElementById('cart-popup').style.display = 'block';
    document.getElementById('cart-overlay').style.display = 'block';
    document.body.style.overflow = 'hidden'; // prevent scrolling
  }

  function closePopup() {
    document.getElementById('cart-popup').style.display = 'none';
    document.getElementById('cart-overlay').style.display = 'none';
    document.body.style.overflow = ''; // restore scrolling
  }
</script>
  
</body>
</html>
