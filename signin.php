<?php

require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        echo json_encode(['status' => 'error', 'message' => 'Missing email or password']);
        exit;
    }

    // 🧠 Include `location` in the SELECT query
    $stmt = $conn->prepare("SELECT id, name, email, password, location FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'User not found']);
        exit;
    }

    // 🔄 Bind `location` too
    $stmt->bind_result($user_id, $name, $user_email, $hashed_password, $location);
    $stmt->fetch();

    if (password_verify($password, $hashed_password)) {
        session_start();
        $_SESSION['user'] = [
            'id'       => $user_id,
            'name'     => $name,
            'email'    => $user_email,
            'location' => $location // ✅ Add location to session
        ];

        echo json_encode(['status' => 'success', 'message' => 'Login successful!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid password']);
    }
    exit;
}
?>


<!DOCTYPE html>
<html lang="en" x-data="loginForm()">
<head>
  <meta charset="UTF-8" />
  <title>Signin | MobiCART</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
  <style>
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: linear-gradient(to right, #f0f4f8, #d9e2ec);
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }
    form {
      background: white;
      padding: 40px 30px;
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      max-width: 400px;
      width: 100%;
      transition: transform 0.3s ease;
    }
    
    
    h2 {
      text-align: center;
      margin-bottom: 24px;
      color: #333;
    }
    input {
      width: 92%;
      padding: 14px;
      margin-top: 14px;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 15px;
      
    }
    input:focus {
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
    
    button:disabled {
      background: #a5b4fc;
      cursor: not-allowed;
    }
    .msg {
      margin-top: 20px;
      padding: 12px;
      border-radius: 8px;
      text-align: center;
      font-size: 15px;
    }
    .success {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #34d399;
    }
    .error {
      background: #fef2f2;
      color: #991b1b;
      border: 1px solid #f87171;
    }
    .spinner {
      border: 4px solid #f3f3f3;
      border-top: 4px solid #4f46e5;
      border-radius: 50%;
      width: 36px;
      height: 36px;
      animation: spin 0.9s linear infinite;
      margin: 20px auto;
    }
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
  </style>
</head>
<body>

<form @submit.prevent="submitLogin" x-data="{ email: '', password: '', loading: false, message: '', status: '' }">
  <h2>Sign in to your account</h2>

  <input type="email" x-model="email" placeholder="Email address" required />
  <input type="password" x-model="password" placeholder="Password" required />

  <button type="submit" :disabled="loading" style="margin-top: 10px;">
    <span x-show="!loading">Sign in</span>
    <span x-show="loading">Please wait...</span>
  </button>

  <div x-show="loading" class="spinner" style="margin-top: 10px;"></div>
  <div x-show="message" :class="`msg ${status}`" x-text="message" style="margin-top: 10px;"></div>

  <!-- Register Link -->
  <p style="margin-top: 20px; font-size: 14px;">
    Not registered yet?
    <a href="signup.php" style="color: #007bff; text-decoration: underline;">Sign up here</a>
  </p>
</form>


<script>
function loginForm() {
  return {
    email: '',
    password: '',
    message: '',
    status: '',
    loading: false,
    async submitLogin() {
      this.loading = true;
      this.message = '';
      this.status = '';

      const formData = new FormData();
      formData.append('email', this.email);
      formData.append('password', this.password);

      try {
        const res = await fetch('signin.php', {
          method: 'POST',
          body: formData
        });

        const data = await res.json();
        this.loading = false;
        this.message = data.message;
        this.status = data.status;

        if (data.status === 'success') {
          setTimeout(() => {
            window.location.href = 'index.php';
          }, 2000);
        }

      } catch (err) {
        this.loading = false;
        this.message = 'Something went wrong';
        this.status = 'error';
      }
    }
  }
}
</script>

</body>
</html>

