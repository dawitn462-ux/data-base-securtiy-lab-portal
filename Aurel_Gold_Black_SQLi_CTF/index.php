<?php
define('PORTAL_BASE', '../');
require_once __DIR__ . '/../functions.php';
require_login();
require_permission($pdo, 'labs.practice');
require_abac($pdo, 'labs.practice', 'training_lab', '', 1);
if (isset($_SESSION['admin'])) { header("Location: dashboard.php"); exit; }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>AUREL | Digital Trust & Security</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="nav"><a class="brand" href="index.php"><span class="brand-mark">A</span><span>AUREL<small>DIGITAL TRUST</small></span></a><nav><a href="../labs.php">← Lab Room</a><a href="#about">About</a><a href="#services">Services</a><a href="#contact">Contact</a><a class="nav-login" href="login.php">Client Portal ↗</a></nav></header>
<main>
<section class="hero">
  <div class="hero-copy">
    <div class="eyebrow"><span></span> TRUST. INTELLIGENCE. RESILIENCE.</div>
    <h1>Security for a<br><em>more certain</em> future.</h1>
    <p>We help organizations protect what matters through thoughtful security strategy, intelligent technology, and trusted expertise.</p>
    <div class="hero-actions"><a class="gold-btn" href="login.php">Access secure portal <b>↗</b></a><a class="text-link" href="#about">Discover Aurel <span>→</span></a></div>
    <div class="hero-meta"><div><strong>24/7</strong><small>SECURITY OPERATIONS</small></div><i></i><div><strong>360°</strong><small>RISK PERSPECTIVE</small></div></div>
  </div>
  <div class="hero-art"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="core"><div class="core-inner">A<span>✦</span></div></div><div class="art-label top">AUREL / SECURITY SYSTEMS</div><div class="art-label bottom">EST. 2018&nbsp;&nbsp; • &nbsp;&nbsp;GLOBAL</div><div class="gold-line"></div></div>
</section>
<section class="trust-strip"><span>BUILT ON CONFIDENCE</span><b>STRATEGY</b><b>INTELLIGENCE</b><b>PROTECTION</b><b>CONTINUITY</b></section>
<section class="info" id="about"><div class="eyebrow">01 / WHO WE ARE</div><h2>Clarity in a complex<br><em>digital world.</em></h2><p>Aurel combines experienced people and practical technology to help teams understand risk, strengthen their defenses, and move forward with confidence.</p></section>
<section class="services" id="services"><article><span>01</span><h3>Security Strategy</h3><p>Practical guidance that aligns security with your mission.</p></article><article><span>02</span><h3>Risk Intelligence</h3><p>Clear insight into your environment and its evolving risks.</p></article><article><span>03</span><h3>Resilience</h3><p>Preparedness and response for a changing threat landscape.</p></article></section>
</main>
<footer id="contact"><span>© 2026 AUREL DIGITAL TRUST</span><span>BUILT FOR A MORE SECURE TOMORROW.</span></footer>
</body></html>
