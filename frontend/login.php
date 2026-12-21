<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="style.css">
	<script src="index.js" defer></script>
	<title>Gold Store</title>
</head>
<body>
	<header class="logo">Gold Store</header>
	<main>
		<section>
			<div class="container">
				<img src="assets/gold.jpg" alt="Gold Store Logo" style="width: 500px;">
				<div class="form-box active" id="login-form">
					<form id="loginForm">
						<h2>Welcome Back!</h2>
						<input type="email" id="email" placeholder="you@example.com" autocomplete="email">
						<div class="pw-wrap">
							<input type="password" id="password" placeholder="Password" required>
							<button type="button" class="pw-toggle" onclick="togglePassword('password', this)" aria-label="Show password"></button>
						</div>
						<p>Don't have an account? <a href="#" onclick="showForm('register-form')">Register</a></p>
						<button type="submit">Login</button>
						<p class="message" id="message"></p>
					</form>
				</div>

				<div class="form-box" id="register-form">
					<form id="registerForm">
						<h2>Welcome!</h2>
						<input type="text" id="full-name" placeholder="Full Name" required>
						<input type="tel" id="phone-number" placeholder="Phone Number" pattern="[0-9]{10,11}" required>
						<input type="email" id="regEmail" placeholder="you@example.com" autocomplete="email" required>
						<div class="pw-wrap">
							<input type="password" id="regPassword" placeholder="Password" minlength="8" required>
							<button type="button" class="pw-toggle" onclick="togglePassword('regPassword', this)" aria-label="Show password"></button>
						</div>
						<p>Already have an account? <a href="#" onclick="showForm('login-form')">Login</a></p>
						<button type="submit">Register</button>
						<p class="message" id="regMessage"></p>
						<p id="resendBox" hidden>No activation email? <a href="#" id="resendLink">Send it again</a></p>
					</form>
				</div>
			</div>
		</section>
	</main>
	<a href="shop.html" class="back-link"><span aria-hidden="true">&larr;</span> Continue shopping</a>
</body>
</html>
