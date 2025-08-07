<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    require 'db.php';
    session_start();

    $name     = $_POST['name'] ?? '';
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $location = $_POST['location'] ?? '';

    if (!$name || !$email || !$password) {
        echo json_encode(['status' => 'error', 'message' => 'Missing fields']);
        exit;
    }

    // Check if email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Email already registered']);
        exit;
    }

    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, location) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $hashed, $location);

    if ($stmt->execute()) {
        //  Auto-login: store user ID in session
        $_SESSION['user_id'] = $stmt->insert_id;

        echo json_encode([
            'status' => 'success',
            'message' => 'Signup successful!',
            'user_id' => $stmt->insert_id
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Signup failed. Try again.']);
    }

    exit;
}
?>


<!DOCTYPE html>
<html lang="en" x-data="signupForm()" x-init="initMap()">
<head>
  <meta charset="UTF-8">
  <title>Signup | MobiCART</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <style>
    body {
      font-family: sans-serif;
      background: #f5f5f5;
      padding: 20px;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }

    form {
      background: #fff;
      padding: 25px;
      border-radius: 12px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.1);
      max-width: 500px;
      width: 100%;
    }

    input, textarea{
      width: 95%;
      padding: 10px;
      margin-top: 12px;
      border-radius: 6px;
      border: 1px solid #ccc;
      font-size: 16px;
    }

    input:focus {
      border-color: #00aa88;
      box-shadow: 0 0 0 3px rgba(79,70,229,0.2);
      outline: none;
    }

    textarea { resize: vertical; }

    textarea:focus {
      border-color: #00aa88;
      box-shadow: 0 0 0 3px rgba(79,70,229,0.2);
      outline: none;
    }

    button {
      width: 100%;
      padding: 14px;
      margin-top: 20px;
      border-radius: 8px;
      font-size: 16px;
      background: #333;
      color: white;
      border: none;
      cursor: pointer;
     
    }
    
    .detect-btn {
      background: #ccc;
      color: black;
    }

    

    .msg {
      margin-top: 15px;
      padding: 12px;
      border-radius: 8px;
      text-align: center;
    }

    .success { background: #d1fae5; color: #065f46; }
    .error { background: #fee2e2; color: #991b1b; }

    .spinner {
      border: 4px solid #f3f3f3;
      border-top: 4px solid #00aa88;
      border-radius: 50%;
      width: 30px;
      height: 30px;
      animation: spin 1s linear infinite;
      margin: 20px auto;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    #map {
      height: 250px;
      width: 100%;
      border-radius: 10px;
      margin-top: 12px;
      display: none;
    }

    #map.show {
      display: block;
    }
  </style>
</head>
<body>

<form @submit.prevent="submitSignup">
  <h2 style="text-align:center;">Sign Up</h2>

  <input type="text" x-model="name" placeholder="Full Name" required />
  <input type="email" x-model="email" placeholder="Email" required/>
  <input type="password" x-model="password" placeholder="Password" required />
  <textarea x-model="location" placeholder="Address" rows="3" required></textarea>

  <!-- Map is embedded inside form -->
  <div id="map" :class="{ 'show': showMap }"></div>

  <button type="button" class="detect-btn" @click="detectLocation"> Detect My Location</button>
  <button type="submit" x-bind:disabled="loading">
    <span x-show="!loading">Sign up</span>
    <span x-show="loading">Processing...</span>
  </button>

  <div x-show="loading" class="spinner"></div>
  <div x-show="message" :class="`msg ${status}`" x-text="message"></div>

  <!-- Register Link -->
  <p style="margin-top: 20px; font-size: 14px;">
    Already registered ?
    <a href="signin.php" style="color: #007bff; text-decoration: underline;">Sign in here</a>
  </p>
</form>

<script>
function signupForm() {
  return {
    name: '',
    email: '',
    password: '',
    location: '',  // Changed from address to location
    message: '',
    status: '',
    loading: false,
    showMap: false,
    lat: null,
    lon: null,
    map: null,
    marker: null,

    initMap() {
      this.map = L.map('map').setView([30, 70], 5);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap'
      }).addTo(this.map);
    },

    async detectLocation() {
      this.message = '';
      this.status = '';
      this.loading = true;

      if (!navigator.geolocation) {
        this.loading = false;
        this.message = "Geolocation not supported.";
        this.status = "error";
        return;
      }

      navigator.geolocation.getCurrentPosition(
        async (pos) => {
          this.lat = pos.coords.latitude;
          this.lon = pos.coords.longitude;

          try {
            const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${this.lat}&lon=${this.lon}`);
            const data = await res.json();
            this.location = data.display_name || ''; // Save full address to "location"
            this.loading = false;
            this.message = "Location detected.";
            this.status = "success";
            this.showMap = true;

            // Show marker on map
            this.map.setView([this.lat, this.lon], 15);
            if (this.marker) this.map.removeLayer(this.marker);
            this.marker = L.marker([this.lat, this.lon]).addTo(this.map)
              .bindPopup("You are here").openPopup();
          } catch (err) {
            this.loading = false;
            this.message = "Could not fetch address.";
            this.status = "error";
          }
        },
        (err) => {
          this.loading = false;
          this.message = "Permission denied or error getting location.";
          this.status = "error";
        }
      );
    },

    async submitSignup() {
      this.loading = true;
      this.message = '';
      this.status = '';

      const formData = new FormData();
      formData.append('name', this.name);
      formData.append('email', this.email);
      formData.append('password', this.password);
      formData.append('location', this.location); // Send location

      try {
        const res = await fetch('signup.php', {
          method: 'POST',
          body: formData
        });
        const data = await res.json();
        this.loading = false;
        this.message = data.message;
        this.status = data.status;

        if (data.status === 'success') {
          setTimeout(() => {
            window.location.href = 'signin.php';
          }, 2000);
        }

      } catch (err) {
        this.loading = false;
        this.message = 'Signup failed.';
        this.status = 'error';
      }
    }
  }
}
</script>


</body>
</html>
