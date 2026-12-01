<?php require 'functions.php'; page_start('Welcome'); nav(); ?>
<main>
<section class="hero">
<div class="hero-copy"><p class="eyebrow">A TRUSTED DIGITAL CAMPUS</p><h1>Welcome to a<br><span class="gold">safer university.</span></h1>
<p class="lead">A central place to access university services, learn practical application security, and build responsible security skills in a controlled lab environment.</p>
<div class="actions"><a class="btn gold-btn" href="labs.php">Enter Lab Room <span>→</span></a><a class="btn outline-btn" href="<?= logged_in() ? 'dashboard.php' : 'login.php' ?>">Sign in</a></div>
<div class="trust-line"><span class="dot"></span> Authorized learning environment for the university community</div></div>
<div class="hero-photo"><img src="assets/campus.jpg" alt="Students on a university campus"><div class="photo-caption"><strong>One community.</strong><br>One secure campus experience.</div></div>
</section>
<section class="features"><div class="section-heading"><p class="eyebrow">BUILT AROUND TRUST</p><h2>Security that supports learning.</h2></div>
<div class="feature-grid">
<article class="feature"><span>01</span><h3>Protected access</h3><p>Secure sign-in, password hashing, session protection, and controlled access.</p></article>
<article class="feature"><span>02</span><h3>Role accountability</h3><p>Permissions are assigned by role and checked on protected server routes.</p></article>
<article class="feature"><span>03</span><h3>Attribute policies</h3><p>Department, account status, ownership, and clearance can restrict access.</p></article>
<article class="feature"><span>04</span><h3>Practical security labs</h3><p>Separate guided exercises for common application security weaknesses.</p></article>
</div></section>
<section class="features lab-home"><div class="section-heading"><p class="eyebrow">AUTHORIZED PRACTICE ONLY</p><h2>University Security Lab Room</h2><p class="lead">Sign in or create an account to enter the training room. Each exercise has its own page.</p></div>
<div class="feature-grid">
<article class="feature"><span>LAB 01</span><h3>SQL Injection</h3><p>Practice identifying unsafe query construction in a controlled simulation.</p><a href="labs.php">Enter Lab Room →</a></article>
<article class="feature"><span>LAB 02</span><h3>Cryptographic Failures</h3><p>Practice recognizing weak cryptographic choices and unsafe data protection.</p><a href="labs.php">Enter Lab Room →</a></article>
<article class="feature"><span>LAB 03</span><h3>IDOR</h3><p>Practice object-level authorization and ownership verification.</p><a href="labs.php">Enter Lab Room →</a></article>
<article class="feature"><span>LAB ROOM</span><h3>Separate workspaces</h3><p>Access each lab independently and track your own completion.</p><a href="labs.php">Open Lab Room →</a></article>
</div></section>
</main><?php page_end(); ?>
