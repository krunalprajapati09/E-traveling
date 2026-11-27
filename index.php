<?php
session_start();
include("db.php");

$featured = $conn->query("
    SELECT p.*, COALESCE(ROUND(AVG(r.rating),1), 0) as avg_rating,
           COUNT(DISTINCT r.id) as review_count,
           COUNT(DISTINCT b.id) as booked_count
    FROM packages p
    LEFT JOIN reviews r ON r.package_id = p.id
    LEFT JOIN bookings b ON b.package_id = p.id AND b.status IN ('confirmed','booked')
    GROUP BY p.id ORDER BY avg_rating DESC, booked_count DESC LIMIT 6
");

$total_packages = $conn->query("SELECT COUNT(*) as c FROM packages")->fetch_assoc()['c'] ?? 0;
$total_users    = $conn->query("SELECT COUNT(*) as c FROM registration")->fetch_assoc()['c'] ?? 0;
$total_bookings = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status IN ('confirmed','booked','completed')")->fetch_assoc()['c'] ?? 0;
$total_reviews  = $conn->query("SELECT COUNT(*) as c FROM reviews")->fetch_assoc()['c'] ?? 0;

$testimonials = $conn->query("
    SELECT r.rating, r.comment, r.created_at, u.fullname, u.profile_photo, p.title as pkg_title
    FROM reviews r JOIN registration u ON r.user_id = u.id JOIN packages p ON r.package_id = p.id
    WHERE r.rating >= 4 ORDER BY r.created_at DESC LIMIT 6
");

$cat_list_q = $conn->query("SELECT DISTINCT category FROM packages WHERE category IS NOT NULL AND category != '' ORDER BY category");

$cat_icons = ['Beach' => 'fa-umbrella-beach', 'Adventure' => 'fa-person-hiking', 'Heritage' => 'fa-landmark', 'Nature' => 'fa-tree', 'Spiritual' => 'fa-place-of-worship', 'Desert' => 'fa-sun', 'Hill' => 'fa-mountain', 'Wildlife' => 'fa-paw'];
$cat_colors = ['Beach' => '#00eaff', 'Adventure' => '#ff6b35', 'Heritage' => '#f59e0b', 'Nature' => '#00ff88', 'Spiritual' => '#a78bfa', 'Desert' => '#fbbf24', 'Hill' => '#6ee7b7', 'Wildlife' => '#fb923c'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>TravelCore — Discover Your Next Journey</title>
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
	<style>
		/* ── Reset ── */
		*,
		*::before,
		*::after {
			box-sizing: border-box;
			margin: 0;
			padding: 0;
		}

		:root {
			--c: #00eaff;
			--g: #00ff88;
			--p: #8b5cf6;
			--y: #fbbf24;
			--glass: rgba(255, 255, 255, 0.06);
			--bdr: rgba(255, 255, 255, 0.12);
			--txt: #e2e8f0;
			--dim: rgba(255, 255, 255, 0.5);
		}

		html {
			scroll-behavior: smooth;
		}

		body {
			font-family: 'Poppins', sans-serif;
			background: #060b14;
			color: var(--txt);
			overflow-x: hidden;
			line-height: 1.6;
		}

		::-webkit-scrollbar {
			width: 5px;
		}

		::-webkit-scrollbar-thumb {
			background: rgba(0, 234, 255, 0.45);
			border-radius: 10px;
		}

		.container {
			max-width: 1180px;
			margin: 0 auto;
			padding: 0 24px;
		}

		/* ── Gradient text — with fallback ── */
		.gc {
			background: linear-gradient(135deg, #00eaff, #00ff88);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
			color: #00eaff;
		}

		.gg {
			background: linear-gradient(135deg, #fbbf24, #f97316);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
			color: #fbbf24;
		}

		.gp {
			background: linear-gradient(135deg, #8b5cf6, #ec4899);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
			color: #8b5cf6;
		}

		/* ── Section title ── */
		.st {
			text-align: center;
			margin-bottom: 56px;
		}

		.tag {
			display: inline-flex;
			align-items: center;
			gap: 7px;
			background: rgba(0, 234, 255, 0.1);
			border: 1px solid rgba(0, 234, 255, 0.25);
			border-radius: 50px;
			padding: 5px 16px;
			font-size: 11px;
			font-weight: 700;
			letter-spacing: 2px;
			text-transform: uppercase;
			color: var(--c);
			margin-bottom: 14px;
		}

		.st h2 {
			font-size: clamp(28px, 5vw, 46px);
			font-weight: 900;
			line-height: 1.1;
			color: #fff;
			margin-bottom: 13px;
		}

		.st p {
			color: var(--dim);
			font-size: 15px;
			max-width: 520px;
			margin: 0 auto;
		}

		/* Shimmer divider */
		.sdiv {
			height: 2px;
			border-radius: 2px;
			max-width: 100px;
			margin: 0 auto 54px;
			background: linear-gradient(90deg, transparent, var(--c), transparent);
			background-size: 300px;
			animation: shim 2.5s linear infinite;
		}

		@keyframes shim {
			0% {
				background-position: -300px
			}

			100% {
				background-position: 300px
			}
		}

		/* ── Buttons ── */
		.bg {
			display: inline-flex;
			align-items: center;
			gap: 9px;
			background: linear-gradient(135deg, #00eaff, #00c3ff);
			color: #000;
			font-weight: 800;
			font-size: 14px;
			padding: 14px 30px;
			border-radius: 14px;
			text-decoration: none;
			border: none;
			cursor: pointer;
			transition: all .3s;
			position: relative;
			overflow: hidden;
		}

		.bg::after {
			content: '';
			position: absolute;
			inset: 0;
			background: linear-gradient(135deg, #00ff88, #00eaff);
			opacity: 0;
			transition: opacity .3s;
		}

		.bg>* {
			position: relative;
			z-index: 1;
		}

		.bg:hover::after {
			opacity: 1;
		}

		.bg:hover {
			transform: translateY(-3px);
			box-shadow: 0 14px 36px rgba(0, 234, 255, 0.4);
			color: #000;
		}

		.bgo {
			display: inline-flex;
			align-items: center;
			gap: 9px;
			background: transparent;
			color: #fff;
			font-weight: 700;
			font-size: 14px;
			padding: 13px 28px;
			border-radius: 14px;
			text-decoration: none;
			border: 1.5px solid rgba(255, 255, 255, 0.25);
			transition: all .3s;
		}

		.bgo:hover {
			border-color: var(--c);
			color: var(--c);
			background: rgba(0, 234, 255, 0.07);
			transform: translateY(-2px);
		}

		/* ── Reveal animation ── */
		.rv {
			opacity: 0;
			transform: translateY(34px);
			transition: opacity .75s ease, transform .75s ease;
		}

		.rv.vi {
			opacity: 1;
			transform: none;
		}

		.rv.zoom {
			transform: scale(0.88);
		}

		.rv.zoom.vi {
			transform: scale(1);
		}

		/* Float */
		@keyframes float {

			0%,
			100% {
				transform: translateY(0)
			}

			50% {
				transform: translateY(-13px)
			}
		}

		/* Pulse ring */
		@keyframes pr {
			0% {
				box-shadow: 0 0 0 0 rgba(0, 234, 255, 0.5)
			}

			70% {
				box-shadow: 0 0 0 14px rgba(0, 234, 255, 0)
			}

			100% {
				box-shadow: 0 0 0 0 rgba(0, 234, 255, 0)
			}
		}

		/* Slide in */
		@keyframes sld {
			from {
				opacity: 0;
				transform: translateY(-16px)
			}

			to {
				opacity: 1;
				transform: translateY(0)
			}
		}

		@keyframes slu {
			from {
				opacity: 0;
				transform: translateY(22px)
			}

			to {
				opacity: 1;
				transform: translateY(0)
			}
		}

		/* ══ 1. HERO ══ */
		.hero {
			position: relative;
			min-height: 100vh;
			display: flex;
			align-items: center;
			background: url('img/hero-bg.jpg') center center no-repeat;
			background-size: cover;
			overflow: hidden;
		}

		.hero::before {
			content: '';
			position: absolute;
			inset: 0;
			background: linear-gradient(135deg, rgba(0, 0, 0, 0.84) 0%, rgba(6, 11, 20, 0.62) 55%, rgba(0, 0, 0, 0.82) 100%);
			z-index: 1;
		}

		.hero::after {
			content: '';
			position: absolute;
			bottom: 0;
			left: 0;
			right: 0;
			height: 160px;
			background: linear-gradient(transparent, #060b14);
			z-index: 2;
		}

		#ptc {
			position: absolute;
			inset: 0;
			z-index: 1;
			pointer-events: none;
		}

		.orb {
			position: absolute;
			border-radius: 50%;
			filter: blur(80px);
			pointer-events: none;
			z-index: 1;
		}

		.o1 {
			width: 420px;
			height: 420px;
			background: rgba(0, 234, 255, 0.12);
			top: -100px;
			right: -80px;
			animation: float 7s ease-in-out infinite;
		}

		.o2 {
			width: 300px;
			height: 300px;
			background: rgba(139, 92, 246, 0.1);
			bottom: 80px;
			left: -60px;
			animation: float 9s ease-in-out infinite reverse;
		}

		.o3 {
			width: 220px;
			height: 220px;
			background: rgba(0, 255, 136, 0.07);
			top: 40%;
			left: 50%;
			animation: float 6s ease-in-out infinite 1.5s;
		}

		.hc {
			position: relative;
			z-index: 3;
			max-width: 730px;
			padding-top: 80px;
		}

		.hbrow {
			display: inline-flex;
			align-items: center;
			gap: 10px;
			background: rgba(0, 234, 255, 0.1);
			border: 1px solid rgba(0, 234, 255, 0.3);
			border-radius: 50px;
			padding: 7px 18px;
			font-size: 12px;
			font-weight: 700;
			color: var(--c);
			letter-spacing: 1.5px;
			text-transform: uppercase;
			margin-bottom: 26px;
			animation: sld .8s ease both;
		}

		.hbrow .dot {
			width: 7px;
			height: 7px;
			border-radius: 50%;
			background: var(--c);
			animation: pr 2s infinite;
		}

		.hero h1 {
			font-size: clamp(42px, 7vw, 78px);
			font-weight: 900;
			line-height: 1.06;
			color: #ffffff;
			margin-bottom: 22px;
			animation: slu .9s .15s ease both;
		}

		.hero h1 .l2 {
			display: block;
			background: linear-gradient(135deg, #00eaff 0%, #00ff88 60%, #a78bfa 100%);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
			color: #00eaff;
		}

		.hdesc {
			font-size: 17px;
			color: rgba(255, 255, 255, 0.72);
			line-height: 1.8;
			max-width: 560px;
			margin-bottom: 36px;
			animation: slu .9s .3s ease both;
		}

		.hbtns {
			display: flex;
			gap: 14px;
			flex-wrap: wrap;
			margin-bottom: 50px;
			animation: slu .9s .45s ease both;
		}

		.hsrch {
			background: rgba(255, 255, 255, 0.08);
			backdrop-filter: blur(22px);
			border: 1px solid rgba(255, 255, 255, 0.16);
			border-radius: 20px;
			padding: 20px 22px;
			display: flex;
			flex-wrap: wrap;
			gap: 14px;
			align-items: flex-end;
			max-width: 690px;
			animation: slu .9s .6s ease both;
		}

		.sf {
			flex: 1;
			min-width: 150px;
			display: flex;
			flex-direction: column;
			gap: 6px;
		}

		.sf label {
			font-size: 10px;
			font-weight: 700;
			color: var(--c);
			text-transform: uppercase;
			letter-spacing: 1.5px;
			display: flex;
			align-items: center;
			gap: 5px;
		}

		.sf input,
		.sf select {
			background: rgba(0, 0, 0, 0.35);
			border: 1.5px solid rgba(255, 255, 255, 0.14);
			color: #fff;
			padding: 11px 14px;
			border-radius: 11px;
			font-family: 'Poppins', sans-serif;
			font-size: 13px;
			outline: none;
			transition: border-color .3s, background .3s;
			width: 100%;
		}

		.sf input::placeholder {
			color: rgba(255, 255, 255, 0.3);
		}

		.sf input:focus,
		.sf select:focus {
			border-color: var(--c);
			background: rgba(0, 234, 255, 0.06);
		}

		.sf select option {
			color: #111;
			background: #fff;
		}

		.scue {
			position: absolute;
			bottom: 38px;
			left: 50%;
			transform: translateX(-50%);
			z-index: 3;
			display: flex;
			flex-direction: column;
			align-items: center;
			gap: 7px;
			color: rgba(255, 255, 255, 0.3);
			font-size: 10px;
			font-weight: 700;
			letter-spacing: 2.5px;
			text-transform: uppercase;
			animation: slu 1s 1.2s ease both;
		}

		.mouse {
			width: 22px;
			height: 36px;
			border: 2px solid rgba(255, 255, 255, 0.22);
			border-radius: 12px;
			display: flex;
			justify-content: center;
			padding-top: 5px;
		}

		.mdot {
			width: 4px;
			height: 8px;
			background: var(--c);
			border-radius: 2px;
			animation: mdot 2s ease-in-out infinite;
		}

		@keyframes mdot {

			0%,
			100% {
				opacity: 1;
				transform: translateY(0)
			}

			60% {
				opacity: 0;
				transform: translateY(9px)
			}
		}

		/* ══ 2. STATS ══ */
		.sbar {
			background: rgba(0, 0, 0, 0.72);
			backdrop-filter: blur(24px);
			border-top: 1px solid rgba(255, 255, 255, 0.06);
			border-bottom: 1px solid rgba(255, 255, 255, 0.06);
			padding: 36px 0;
		}

		.sgrid {
			display: grid;
			grid-template-columns: repeat(4, 1fr);
		}

		.si {
			text-align: center;
			padding: 10px 20px;
			border-right: 1px solid rgba(255, 255, 255, 0.07);
		}

		.si:last-child {
			border-right: none;
		}

		/* FIX: gradient text needs explicit color fallback + display:block so clip works */
		.snum {
			display: block;
			font-size: 40px;
			font-weight: 900;
			line-height: 1;
			margin-bottom: 7px;
			/* Gradient text - proper cross-browser */
			background: linear-gradient(135deg, #00eaff 0%, #00ff88 100%);
			-webkit-background-clip: text;
			-webkit-text-fill-color: transparent;
			background-clip: text;
			/* Fallback for browsers that don't support gradient text */
			color: #00eaff;
		}

		/* Extra safety: force gradient text rendering */
		@supports not (background-clip: text) {
			.snum {
				color: #00eaff;
				background: none;
				-webkit-text-fill-color: #00eaff;
			}
		}

		.slbl {
			font-size: 11px;
			font-weight: 700;
			color: rgba(255, 255, 255, 0.55);
			text-transform: uppercase;
			letter-spacing: 1.5px;
		}

		.sico {
			font-size: 16px;
			color: rgba(0, 234, 255, 0.6);
			margin-bottom: 8px;
		}

		/* ══ 3. CATEGORIES ══ */
		.csec {
			padding: 100px 0;
			background: linear-gradient(180deg, #060b14 0%, #0a1020 100%);
		}

		.cgrid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(158px, 1fr));
			gap: 16px;
		}

		.ccard {
			background: var(--glass);
			border: 1px solid var(--bdr);
			border-radius: 20px;
			padding: 30px 16px 24px;
			text-align: center;
			text-decoration: none;
			color: var(--txt);
			transition: all .35s cubic-bezier(.25, .8, .25, 1);
			position: relative;
			overflow: hidden;
		}

		.ccard::before {
			content: '';
			position: absolute;
			inset: 0;
			border-radius: 20px;
			background: var(--cglow, rgba(0, 234, 255, 0.09));
			opacity: 0;
			transition: opacity .35s;
		}

		.ccard:hover::before {
			opacity: 1;
		}

		.ccard:hover {
			transform: translateY(-8px);
			border-color: var(--cbdr, rgba(0, 234, 255, 0.4));
			box-shadow: 0 18px 44px rgba(0, 0, 0, 0.5);
			color: var(--txt);
		}

		.ciw {
			width: 58px;
			height: 58px;
			border-radius: 18px;
			display: flex;
			align-items: center;
			justify-content: center;
			margin: 0 auto 15px;
			font-size: 24px;
			border: 1px solid rgba(255, 255, 255, 0.1);
			transition: all .35s;
			background: var(--cibg, rgba(0, 234, 255, 0.1));
			color: var(--cc, var(--c));
		}

		.ccard:hover .ciw {
			background: var(--cc, var(--c));
			color: #000;
			transform: scale(1.1) rotate(5deg);
		}

		.ccard h4 {
			font-size: 14px;
			font-weight: 700;
			color: #fff;
			margin-bottom: 4px;
		}

		.ccard span {
			font-size: 11px;
			color: var(--dim);
			font-weight: 500;
		}

		/* ══ 4. PACKAGES ══ */
		.psec {
			padding: 100px 0;
			position: relative;
			/* FIX: background-attachment:fixed crashes on Safari/mobile — use scroll instead */
			background: url('img/hero-bg.jpg') center center / cover no-repeat scroll;
		}

		.psec::before {
			content: '';
			position: absolute;
			inset: 0;
			background: rgba(4, 8, 16, 0.88);
			z-index: 0;
		}

		.psec .container {
			position: relative;
			z-index: 1;
		}

		.pgrid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
			gap: 26px;
			align-items: start;
			/* FIX: prevent stretching */
		}

		.pcard {
			background: rgba(255, 255, 255, 0.055);
			backdrop-filter: blur(16px);
			-webkit-backdrop-filter: blur(16px);
			border: 1px solid rgba(255, 255, 255, 0.09);
			border-radius: 22px;
			overflow: hidden;
			transition: transform .4s cubic-bezier(.25, .8, .25, 1), border-color .4s, box-shadow .4s;
			display: flex;
			/* FIX: flex column so footer sticks to bottom */
			flex-direction: column;
			height: 100%;
			/* FIX: equal height cards in grid row */
		}

		.pcard:hover {
			transform: translateY(-10px);
			border-color: rgba(0, 234, 255, 0.35);
			box-shadow: 0 26px 60px rgba(0, 0, 0, 0.55);
		}

		.pimg {
			position: relative;
			width: 100%;
			height: 200px;
			/* FIX: explicit height so broken images don't collapse */
			overflow: hidden;
			flex-shrink: 0;
			background: #0d1420;
			/* FIX: dark bg while image loads */
		}

		.pimg img {
			width: 100%;
			height: 100%;
			object-fit: cover;
			display: block;
			/* FIX: remove inline-block gap */
			transition: transform .5s;
		}

		.pcard:hover .pimg img {
			transform: scale(1.08);
		}

		.pov {
			position: absolute;
			inset: 0;
			background: linear-gradient(to bottom, transparent 50%, rgba(0, 0, 0, 0.65));
		}

		.pbdg {
			position: absolute;
			top: 12px;
			left: 12px;
			right: 12px;
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
		}

		.bcat {
			background: rgba(0, 0, 0, 0.65);
			color: #00eaff;
			border: 1px solid rgba(0, 234, 255, 0.3);
			backdrop-filter: blur(8px);
			padding: 4px 11px;
			border-radius: 20px;
			font-size: 10px;
			font-weight: 700;
			text-transform: uppercase;
			letter-spacing: .5px;
		}

		.brat {
			background: rgba(0, 0, 0, 0.65);
			color: #fbbf24;
			border: 1px solid rgba(251, 191, 36, 0.3);
			backdrop-filter: blur(8px);
			padding: 4px 11px;
			border-radius: 20px;
			font-size: 10px;
			font-weight: 700;
		}

		.bok {
			background: rgba(0, 255, 136, 0.2);
			color: #00ff88;
			border: 1px solid rgba(0, 255, 136, 0.35);
			padding: 4px 11px;
			border-radius: 20px;
			font-size: 10px;
			font-weight: 700;
		}

		.blow {
			background: rgba(251, 191, 36, 0.2);
			color: #fbbf24;
			border: 1px solid rgba(251, 191, 36, 0.35);
			padding: 4px 11px;
			border-radius: 20px;
			font-size: 10px;
			font-weight: 700;
		}

		.bfull {
			background: rgba(239, 68, 68, 0.2);
			color: #ef4444;
			border: 1px solid rgba(239, 68, 68, 0.35);
			padding: 4px 11px;
			border-radius: 20px;
			font-size: 10px;
			font-weight: 700;
		}

		.bfull-tag {
			font-size: 11px;
			color: #ef4444;
			font-weight: 700;
			background: rgba(239, 68, 68, 0.1);
			padding: 8px 14px;
			border-radius: 10px;
			border: 1px solid rgba(239, 68, 68, 0.25);
		}

		.pbody {
			padding: 18px 20px 22px;
			flex: 1;
			/* FIX: take remaining space */
			display: flex;
			flex-direction: column;
		}

		.ptitle {
			font-size: 17px;
			font-weight: 700;
			color: #ffffff;
			margin-bottom: 7px;
			line-height: 1.3;
		}

		.ploc {
			font-size: 12px;
			color: rgba(255, 255, 255, 0.55);
			display: flex;
			align-items: center;
			gap: 5px;
			margin-bottom: 13px;
			flex-wrap: wrap;
		}

		.ploc i {
			color: #00eaff;
			flex-shrink: 0;
		}

		.pmeta {
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 7px;
			padding: 12px 0;
			border-top: 1px solid rgba(255, 255, 255, 0.06);
			margin-bottom: 14px;
		}

		.pm {
			font-size: 12px;
			color: rgba(255, 255, 255, 0.65);
			display: flex;
			align-items: center;
			gap: 5px;
		}

		.pm i {
			color: #00eaff;
			width: 13px;
			font-size: 11px;
			flex-shrink: 0;
		}

		.pfooter {
			display: flex;
			justify-content: space-between;
			align-items: center;
			border-top: 1px solid rgba(255, 255, 255, 0.06);
			padding-top: 14px;
			margin-top: auto;
			/* FIX: push footer to bottom */
		}

		.pprice {
			color: #00ff88;
			font-size: 22px;
			font-weight: 800;
			line-height: 1;
		}

		.ppsub {
			font-size: 10px;
			color: rgba(255, 255, 255, 0.4);
			margin-top: 2px;
		}

		.bdet {
			background: linear-gradient(135deg, #00eaff, #00c3ff);
			color: #000;
			padding: 9px 18px;
			border-radius: 11px;
			font-weight: 800;
			font-size: 12px;
			text-decoration: none;
			display: inline-flex;
			align-items: center;
			gap: 6px;
			transition: all .3s;
			white-space: nowrap;
		}

		.bdet:hover {
			background: linear-gradient(135deg, #00ff88, #00eaff);
			transform: translateY(-2px);
			box-shadow: 0 8px 22px rgba(0, 234, 255, 0.35);
			color: #000;
		}

		/* ══ 5. WHY US ══ */
		.wsec {
			padding: 100px 0;
			background: #070c18;
		}

		.fgrid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
			gap: 22px;
		}

		.fcard {
			background: var(--glass);
			border: 1px solid var(--bdr);
			border-radius: 22px;
			padding: 34px 26px;
			transition: all .35s;
			position: relative;
			overflow: hidden;
		}

		.fcard::before {
			content: '';
			position: absolute;
			bottom: 0;
			left: 0;
			right: 0;
			height: 3px;
			background: var(--fg, linear-gradient(90deg, var(--c), var(--g)));
			opacity: 0;
			transition: opacity .35s;
		}

		.fcard:hover::before {
			opacity: 1;
		}

		.fcard:hover {
			transform: translateY(-6px);
			border-color: rgba(255, 255, 255, 0.2);
		}

		.fiw {
			width: 56px;
			height: 56px;
			border-radius: 16px;
			display: flex;
			align-items: center;
			justify-content: center;
			font-size: 22px;
			margin-bottom: 20px;
			background: var(--fibg, rgba(0, 234, 255, 0.1));
			color: var(--fic, var(--c));
			border: 1px solid rgba(255, 255, 255, 0.08);
			transition: all .3s;
		}

		.fcard:hover .fiw {
			transform: scale(1.1) rotate(-5deg);
		}

		.fcard h4 {
			font-size: 16px;
			font-weight: 700;
			color: #fff;
			margin-bottom: 10px;
		}

		.fcard p {
			font-size: 13px;
			color: var(--dim);
			line-height: 1.75;
		}

		/* ══ 6. HOW ══ */
		.hwsec {
			padding: 100px 0;
			position: relative;
			background: url('img/hero-bg.jpg') center center / cover no-repeat scroll;
		}

		.hwsec::before {
			content: '';
			position: absolute;
			inset: 0;
			background: rgba(3, 7, 15, 0.89);
		}

		.hwsec .container {
			position: relative;
			z-index: 1;
		}

		.stepg {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
			gap: 24px;
		}

		.stepc {
			text-align: center;
			padding: 38px 24px;
			background: var(--glass);
			border: 1px solid var(--bdr);
			border-radius: 24px;
			transition: all .35s;
		}

		.stepc:hover {
			border-color: rgba(0, 234, 255, 0.3);
			transform: translateY(-7px);
			background: rgba(0, 234, 255, 0.04);
		}

		.stepc:hover .snum {
			transform: scale(1.12);
		}

		.sicon {
			font-size: 30px;
			color: var(--c);
			margin-bottom: 16px;
			display: block;
			transition: transform .3s;
		}

		.stepc:hover .sicon {
			transform: scale(1.15) rotate(-5deg);
		}

		.stepc h4 {
			font-size: 16px;
			font-weight: 700;
			color: #fff;
			margin-bottom: 10px;
		}

		.stepc p {
			font-size: 13px;
			color: var(--dim);
			line-height: 1.75;
		}

		/* ══ 7. REVIEWS ══ */
		.rsec {
			padding: 100px 0;
			background: #070c18;
		}

		.rgrid {
			display: grid;
			grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
			gap: 22px;
		}

		.rcard {
			background: var(--glass);
			border: 1px solid var(--bdr);
			border-radius: 22px;
			padding: 28px;
			transition: all .35s;
		}

		.rcard:hover {
			border-color: rgba(251, 191, 36, 0.3);
			transform: translateY(-5px);
			background: rgba(251, 191, 36, 0.03);
		}

		.rstars {
			color: #fbbf24;
			font-size: 17px;
			letter-spacing: 2px;
			margin-bottom: 14px;
		}

		.rtxt {
			font-size: 14px;
			color: rgba(255, 255, 255, 0.78);
			line-height: 1.75;
			font-style: italic;
			margin-bottom: 14px;
		}

		.rpkg {
			font-size: 11px;
			color: var(--c);
			margin-bottom: 16px;
			display: flex;
			align-items: center;
			gap: 5px;
			font-weight: 600;
		}

		.rfooter {
			display: flex;
			align-items: center;
			gap: 12px;
			padding-top: 14px;
			border-top: 1px solid rgba(255, 255, 255, 0.07);
		}

		.ravt {
			width: 42px;
			height: 42px;
			border-radius: 50%;
			border: 2px solid rgba(0, 234, 255, 0.35);
			overflow: hidden;
			background: rgba(0, 234, 255, 0.1);
			display: flex;
			align-items: center;
			justify-content: center;
			color: var(--c);
			font-size: 18px;
			flex-shrink: 0;
		}

		.ravt img {
			width: 100%;
			height: 100%;
			object-fit: cover;
		}

		.rname {
			font-size: 14px;
			font-weight: 700;
			color: #fff;
		}

		.rdate {
			font-size: 11px;
			color: var(--dim);
			margin-top: 2px;
		}

		/* ══ 8. CTA ══ */
		.ctasec {
			padding: 110px 0;
			position: relative;
			background: url('img/hero-bg.jpg') center center / cover no-repeat scroll;
			text-align: center;
		}

		.ctasec::before {
			content: '';
			position: absolute;
			inset: 0;
			background: rgba(3, 7, 15, 0.91);
		}

		.ctasec .container {
			position: relative;
			z-index: 1;
		}

		.ctabox {
			max-width: 660px;
			margin: 0 auto;
			background: rgba(255, 255, 255, 0.05);
			backdrop-filter: blur(20px);
			border: 1px solid rgba(255, 255, 255, 0.12);
			border-radius: 30px;
			padding: 60px 44px;
		}

		.ctabox h2 {
			font-size: clamp(28px, 4.5vw, 44px);
			font-weight: 900;
			color: #fff;
			line-height: 1.18;
			margin-bottom: 16px;
		}

		.ctabox p {
			color: var(--dim);
			font-size: 15px;
			margin-bottom: 36px;
			line-height: 1.75;
		}

		.ctabtns {
			display: flex;
			gap: 14px;
			justify-content: center;
			flex-wrap: wrap;
		}

		/* ── Responsive ── */
		@media(max-width:768px) {
			.sgrid {
				grid-template-columns: repeat(2, 1fr);
			}

			.si:nth-child(2) {
				border-right: none;
			}

			.pgrid {
				grid-template-columns: 1fr;
			}

			.cgrid {
				grid-template-columns: repeat(3, 1fr);
			}

			.hsrch {
				flex-direction: column;
			}

			.ctabox {
				padding: 40px 24px;
			}
		}

		@media(max-width:480px) {
			.cgrid {
				grid-template-columns: repeat(2, 1fr);
			}

			.hero h1 {
				font-size: 36px;
			}
		}
	</style>
</head>

<body>

	<?php include('includes/header.php'); ?>

	<!-- PARTICLES -->
	<canvas id="ptc" style="position:fixed;inset:0;z-index:0;pointer-events:none;"></canvas>

	<!-- ══ 1. HERO ══ -->
	<section class="hero">
		<div class="orb o1"></div>
		<div class="orb o2"></div>
		<div class="orb o3"></div>
		<div class="container">
			<div class="hc">
				<div class="hbrow">
					<div class="dot"></div> India's #1 Travel Booking Platform
				</div>
				<h1>Explore the World<span class="l2">Your Way</span></h1>
				<p class="hdesc">Discover handpicked travel packages across India and beyond. Adventure, culture, nature — your perfect journey starts here.</p>
				<div class="hbtns">
					<a href="packages.php" class="bg"><i class="fa-solid fa-compass"></i><span>Explore Packages</span></a>
					<a href="#how-it-works" class="bgo"><i class="fa-solid fa-circle-play"></i> How It Works</a>
				</div>
				<form action="packages.php" method="GET" class="hsrch">
					<div class="sf" style="flex:2;min-width:170px;">
						<label><i class="fa-solid fa-magnifying-glass"></i> Search</label>
						<input type="text" name="search" placeholder="Destination, package name...">
					</div>
					<div class="sf">
						<label><i class="fa-solid fa-tag"></i> Category</label>
						<select name="category">
							<option value="All">All Types</option>
							<?php if ($cat_list_q) while ($c = $cat_list_q->fetch_assoc()): ?>
								<option value="<?php echo htmlspecialchars($c['category']); ?>"><?php echo htmlspecialchars($c['category']); ?></option>
							<?php endwhile; ?>
						</select>
					</div>
					<div class="sf" style="flex:0;min-width:auto;">
						<label style="opacity:0;user-select:none;">.</label>
						<button type="submit" class="bg" style="padding:11px 20px;width:100%;white-space:nowrap;">
							<i class="fa-solid fa-search"></i><span>Search</span>
						</button>
					</div>
				</form>
			</div>
		</div>
		<div class="scue">
			<div class="mouse">
				<div class="mdot"></div>
			</div>Scroll
		</div>
	</section>

	<!-- ══ 2. STATS ══ -->
	<div class="sbar">
		<div class="container">
			<div class="sgrid">
				<div class="si rv">
					<div class="sico"><i class="fa-solid fa-map-location-dot"></i></div>
					<div class="snum counter" data-t="<?php echo $total_packages; ?>">0+</div>
					<div class="slbl">Tour Packages</div>
				</div>
				<div class="si rv" style="transition-delay:.08s">
					<div class="sico"><i class="fa-solid fa-users"></i></div>
					<div class="snum counter" data-t="<?php echo $total_users; ?>">0+</div>
					<div class="slbl">Happy Travelers</div>
				</div>
				<div class="si rv" style="transition-delay:.16s">
					<div class="sico"><i class="fa-solid fa-ticket"></i></div>
					<div class="snum counter" data-t="<?php echo $total_bookings; ?>">0+</div>
					<div class="slbl">Trips Booked</div>
				</div>
				<div class="si rv" style="transition-delay:.24s">
					<div class="sico"><i class="fa-solid fa-star"></i></div>
					<div class="snum counter" data-t="<?php echo $total_reviews; ?>">0+</div>
					<div class="slbl">Reviews</div>
				</div>
			</div>
		</div>
	</div>

	<!-- ══ 3. CATEGORIES ══ -->
	<section class="csec">
		<div class="container">
			<div class="st rv">
				<div class="tag"><i class="fa-solid fa-shapes"></i> Browse by Type</div>
				<h2>Explore by <span class="gc">Category</span></h2>
				<p>From beach getaways to mountain treks — find the perfect travel style that matches your vibe.</p>
			</div>
			<div class="sdiv"></div>
			<div class="cgrid">
				<?php
				$cq = $conn->query("SELECT category, COUNT(*) as cnt FROM packages WHERE category IS NOT NULL AND category!='' GROUP BY category ORDER BY cnt DESC LIMIT 6");
				$ci = 0;
				while ($cat = $cq->fetch_assoc()):
					$ic = $cat_icons[$cat['category']] ?? 'fa-map-location-dot';
					$co = $cat_colors[$cat['category']] ?? '#00eaff';
					$ci++;
				?>
					<a href="packages.php?category=<?php echo urlencode($cat['category']); ?>"
						class="ccard rv" style="transition-delay:<?php echo $ci * .07; ?>s;--cc:<?php echo $co; ?>;--cibg:<?php echo $co; ?>18;--cbdr:<?php echo $co; ?>66;--cglow:<?php echo $co; ?>12;">
						<div class="ciw"><i class="fa-solid <?php echo $ic; ?>"></i></div>
						<h4><?php echo htmlspecialchars($cat['category']); ?></h4>
						<span><?php echo $cat['cnt']; ?> Package<?php echo $cat['cnt'] > 1 ? 's' : ''; ?></span>
					</a>
				<?php endwhile; ?>
				<a href="packages.php" class="ccard rv" style="transition-delay:<?php echo ($ci + 1) * .07; ?>s;border-style:dashed;--cc:#818cf8;--cibg:rgba(129,140,248,0.1);--cbdr:rgba(129,140,248,0.5);--cglow:rgba(129,140,248,0.1);">
					<div class="ciw"><i class="fa-solid fa-grid-2-plus"></i></div>
					<h4>View All</h4>
					<span>All packages</span>
				</a>
			</div>
		</div>
	</section>

	<!-- ══ 4. PACKAGES ══ -->
	<section class="psec">
		<div class="container">
			<div class="st rv">
				<div class="tag"><i class="fa-solid fa-fire"></i> Top Rated</div>
				<h2>Featured <span class="gg">Packages</span></h2>
				<p>Our most loved travel experiences, rated and reviewed by thousands of happy travelers.</p>
			</div>
			<div class="sdiv"></div>

			<?php if (!$featured || $featured->num_rows == 0): ?>
				<div style="text-align:center;padding:60px 20px;background:rgba(255,255,255,0.04);border-radius:20px;border:1px dashed rgba(255,255,255,0.1);">
					<i class="fa-solid fa-box-open" style="font-size:40px;color:rgba(0,234,255,0.4);display:block;margin-bottom:14px;"></i>
					<p style="color:rgba(255,255,255,0.5);font-size:15px;">No packages available yet. <a href="packages.php" style="color:#00eaff;">Browse all</a></p>
				</div>
			<?php else: ?>

				<div class="pgrid">
					<?php
					$di = 0;
					while ($pkg = $featured->fetch_assoc()):
						$seats = intval($pkg['seats'] ?? 20);
						$bkd   = intval($pkg['booked_count'] ?? 0);
						$av    = max(0, $seats - $bkd);
						$rat   = round(floatval($pkg['avg_rating'] ?? 0), 1);
						$rcnt  = intval($pkg['review_count'] ?? 0);

						// Duration
						$dur = 0;
						if (!empty($pkg['start_date']) && !empty($pkg['end_date'])) {
							$dur = intval((strtotime($pkg['end_date']) - strtotime($pkg['start_date'])) / 86400);
						}
						$dl = $dur > 0 ? $dur . 'N ' . ($dur + 1) . 'D' : 'Flexible';

						// Seat badge
						if ($av == 0) {
							$sc = 'bfull';
							$sl = 'Fully Booked';
						} elseif ($av <= 5) {
							$sc = 'blow';
							$sl = $av . ' Left';
						} else {
							$sc = 'bok';
							$sl = $av . ' Seats';
						}

						// Image path — safe resolution
						$img_raw  = $pkg['image'] ?? '';
						if (function_exists('fix_image_path')) {
							$img_src = fix_image_path($img_raw);
						} else {
							// Manual fallback: handle uploads/ and img/ paths
							if (empty($img_raw)) {
								$img_src = 'https://placehold.co/400x200/0a0f1a/334155?text=No+Image';
							} elseif (strpos($img_raw, 'http') === 0) {
								$img_src = $img_raw;
							} elseif (strpos($img_raw, 'uploads/') === 0) {
								$img_src = $img_raw;
							} else {
								$img_src = 'img/' . basename($img_raw);
							}
						}
					?>
						<div class="pcard rv" style="transition-delay:<?php echo $di * 0.08; ?>s">

							<!-- Image -->
							<div class="pimg">
								<img src="<?php echo htmlspecialchars($img_src); ?>"
									alt="<?php echo htmlspecialchars($pkg['title']); ?>"
									loading="lazy" decoding="async"
									onerror="this.onerror=null;this.src='img/default.jpg'">
								<div class="pov"></div>
								<div class="pbdg">
									<?php if (!empty($pkg['category'])): ?>
										<span class="bcat"><?php echo htmlspecialchars($pkg['category']); ?></span>
									<?php else: ?><span></span><?php endif; ?>
									<div style="display:flex;flex-direction:column;gap:5px;align-items:flex-end;">
										<?php if ($rat > 0): ?>
											<span class="brat"><i class="fa-solid fa-star"></i> <?php echo $rat; ?></span>
										<?php endif; ?>
										<span class="<?php echo $sc; ?>"><?php echo $sl; ?></span>
									</div>
								</div>
							</div>

							<!-- Body -->
							<div class="pbody">
								<h3 class="ptitle"><?php echo htmlspecialchars($pkg['title']); ?></h3>

								<p class="ploc">
									<i class="fa-solid fa-location-dot"></i>
									<?php echo htmlspecialchars($pkg['destination']); ?>
									<?php if (!empty($pkg['location'])): ?>
										<span style="opacity:.5;">&nbsp;·&nbsp;</span><?php echo htmlspecialchars($pkg['location']); ?>
									<?php endif; ?>
								</p>

								<div class="pmeta">
									<span class="pm"><i class="fa-regular fa-clock"></i><?php echo $dl; ?></span>
									<span class="pm"><i class="fa-solid fa-users"></i><?php echo $av > 0 ? $av . ' left' : 'Full'; ?></span>
									<span class="pm">
										<i class="fa-regular fa-calendar"></i>
										<?php echo !empty($pkg['start_date']) ? date('d M', strtotime($pkg['start_date'])) : 'Flexible'; ?>
									</span>
									<span class="pm">
										<i class="fa-solid fa-star" style="color:#fbbf24;"></i>
										<?php echo $rat > 0 ? $rat . ' (' . $rcnt . ')' : 'New'; ?>
									</span>
								</div>

								<div class="pfooter">
									<div>
										<div class="pprice">₹<?php echo number_format($pkg['price']); ?></div>
										<div class="ppsub">per adult</div>
									</div>
									<?php if ($av > 0): ?>
										<a href="package-details.php?id=<?php echo intval($pkg['id']); ?>" class="bdet">
											Details <i class="fa-solid fa-arrow-right"></i>
										</a>
									<?php else: ?>
										<span class="bfull-tag">Fully Booked</span>
									<?php endif; ?>
								</div>
							</div>

						</div>
					<?php $di++;
					endwhile; ?>
				</div>

			<?php endif; ?>

			<div style="text-align:center;margin-top:50px;" class="rv">
				<a href="packages.php" class="bgo" style="padding:14px 36px;font-size:15px;">
					<i class="fa-solid fa-compass"></i> View All Packages
				</a>
			</div>
		</div>
	</section>

	<!-- ══ 5. WHY US ══ -->
	<section class="wsec">
		<div class="container">
			<div class="st rv">
				<div class="tag"><i class="fa-solid fa-shield-halved"></i> Why TravelCore</div>
				<h2>Travel with <span class="gp">Confidence</span></h2>
				<p>We handle everything so you can focus on making memories that last a lifetime.</p>
			</div>
			<div class="sdiv"></div>
			<?php
			$fts = [
				['fa-shield-check', 'Safe Booking', 'Secure UPI & online payment with instant confirmation. Your money is always fully protected.', 'rgba(0,234,255,0.1)', '#00eaff', 'linear-gradient(90deg,#00eaff,#00ff88)'],
				['fa-tags', 'Best Price', 'We match the best prices. Plus exclusive promo codes for extra savings on every booking.', 'rgba(0,255,136,0.1)', '#00ff88', 'linear-gradient(90deg,#00ff88,#00eaff)'],
				['fa-headset', '24/7 Support', 'Our travel experts are always available — before, during, and after your trip.', 'rgba(251,191,36,0.1)', '#fbbf24', 'linear-gradient(90deg,#fbbf24,#f97316)'],
				['fa-map-marked-alt', 'Expert Itineraries', 'Every package is crafted day-by-day by experienced travel professionals.', 'rgba(139,92,246,0.1)', '#a78bfa', 'linear-gradient(90deg,#8b5cf6,#ec4899)'],
				['fa-hotel', 'Premium Stays', 'Handpicked hotels, resorts and homestays — comfort guaranteed every night.', 'rgba(249,115,22,0.1)', '#fb923c', 'linear-gradient(90deg,#f97316,#fbbf24)'],
				['fa-rotate-left', 'Easy Cancellation', 'Cancel anytime. Transparent refund policy with absolutely no hidden charges.', 'rgba(236,72,153,0.1)', '#f472b6', 'linear-gradient(90deg,#ec4899,#8b5cf6)'],
			];
			?>
			<div class="fgrid">
				<?php foreach ($fts as $fi => $f): ?>
					<div class="fcard rv" style="transition-delay:<?php echo $fi * .08; ?>s;--fibg:<?php echo $f[3]; ?>;--fic:<?php echo $f[4]; ?>;--fg:<?php echo $f[5]; ?>;">
						<div class="fiw"><i class="fa-solid <?php echo $f[0]; ?>"></i></div>
						<h4><?php echo $f[1]; ?></h4>
						<p><?php echo $f[2]; ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- ══ 6. HOW IT WORKS ══ -->
	<section class="hwsec" id="how-it-works">
		<div class="container">
			<div class="st rv">
				<div class="tag"><i class="fa-solid fa-list-ol"></i> Simple Steps</div>
				<h2>Book in <span class="gc">4 Easy Steps</span></h2>
				<p>Fast, simple, and completely hassle-free — your dream trip is just minutes away.</p>
			</div>
			<div class="sdiv"></div>
			<?php $stps = [['fa-magnifying-glass', 'Browse Packages', 'Explore hundreds of curated packages. Filter by destination, budget or category.'], ['fa-calendar-check', 'Pick Your Dates', 'Choose travel dates, guests count, and apply promo codes for exclusive discounts.'], ['fa-credit-card', 'Secure Payment', 'Pay via UPI, card or choose Pay on Arrival — 100% secure and instant confirmation.'], ['fa-plane-departure', 'Enjoy Your Trip', 'Get your e-ticket, pack your bags and go! Our team ensures a smooth experience.']]; ?>
			<div class="stepg">
				<?php foreach ($stps as $si => $st): ?>
					<div class="stepc rv" style="transition-delay:<?php echo $si * .1; ?>s">
						<div class="snum"><?php echo $si + 1; ?></div>
						<i class="fa-solid <?php echo $st[0]; ?> sicon"></i>
						<h4><?php echo $st[1]; ?></h4>
						<p><?php echo $st[2]; ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- ══ 7. REVIEWS ══ -->
	<?php if ($testimonials && $testimonials->num_rows > 0): ?>
		<section class="rsec">
			<div class="container">
				<div class="st rv">
					<div class="tag"><i class="fa-solid fa-star"></i> Real Reviews</div>
					<h2>What <span class="gg">Travelers</span> Say</h2>
					<p>Real stories from real travelers — see why thousands choose TravelCore.</p>
				</div>
				<div class="sdiv"></div>
				<div class="rgrid">
					<?php $ri = 0;
					while ($r = $testimonials->fetch_assoc()):
						$stars = str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']);
						$ap = 'uploads/' . $r['profile_photo'];
						$hav = !empty($r['profile_photo']) && $r['profile_photo'] != 'default.png' && file_exists($ap);
					?>
						<div class="rcard rv" style="transition-delay:<?php echo $ri * .08; ?>s">
							<div class="rstars"><?php echo $stars; ?></div>
							<p class="rtxt">"<?php echo htmlspecialchars(mb_substr($r['comment'], 0, 135)) . (mb_strlen($r['comment']) > 135 ? '...' : ''); ?>"</p>
							<div class="rpkg"><i class="fa-solid fa-suitcase"></i><?php echo htmlspecialchars($r['pkg_title']); ?></div>
							<div class="rfooter">
								<div class="ravt"><?php if ($hav): ?><img src="<?php echo $ap; ?>" alt=""><?php else: ?><i class="fa-solid fa-user"></i><?php endif; ?></div>
								<div>
									<div class="rname"><?php echo htmlspecialchars($r['fullname']); ?></div>
									<div class="rdate"><?php echo date('d M Y', strtotime($r['created_at'])); ?></div>
								</div>
							</div>
						</div>
					<?php $ri++;
					endwhile; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- ══ 8. CTA ══ -->
	<section class="ctasec">
		<div class="container">
			<div class="ctabox rv zoom">
				<div class="tag" style="margin-bottom:20px;"><i class="fa-solid fa-rocket"></i> Start Your Journey</div>
				<h2>Ready for Your Next<br><span class="gc">Adventure?</span></h2>
				<p>Join <strong style="color:#fff;"><?php echo $total_users; ?>+</strong> travelers who have already booked their dream trips with TravelCore.</p>
				<div class="ctabtns">
					<a href="packages.php" class="bg"><i class="fa-solid fa-compass"></i><span>Explore Packages</span></a>
					<?php if (!isset($_SESSION['user_id'])): ?><a href="registeason.php" class="bgo"><i class="fa-solid fa-user-plus"></i> Join Free</a><?php endif; ?>
				</div>
			</div>
		</div>
	</section>

	<?php include('includes/footer.php'); ?>

	<script>
		/* ── Particles ── */
		(function() {
			const c = document.getElementById('ptc');
			if (!c || window.matchMedia('(prefers-reduced-motion: reduce)').matches || window.innerWidth < 768) {
				if (c) c.style.display = 'none';
				return;
			}
			const x = c.getContext('2d');
			let W = c.width = window.innerWidth,
				H = c.height = window.innerHeight;
			window.addEventListener('resize', () => {
				W = c.width = window.innerWidth;
				H = c.height = window.innerHeight;
				init();
			});
			let pts = [];

			function init() {
				pts = [];
				for (let i = 0; i < 26; i++) pts.push({
					x: Math.random() * W,
					y: Math.random() * H,
					r: Math.random() * 1.6 + .4,
					vx: (Math.random() - .5) * .35,
					vy: (Math.random() - .5) * .35,
					a: Math.random() * .6 + .15
				});
			}
			init();

			function draw() {
				if (document.hidden) {
					requestAnimationFrame(draw);
					return;
				}
				x.clearRect(0, 0, W, H);
				pts.forEach(p => {
					x.beginPath();
					x.arc(p.x, p.y, p.r, 0, Math.PI * 2);
					x.fillStyle = `rgba(0,234,255,${p.a})`;
					x.fill();
				});
				for (let i = 0; i < pts.length; i++)
					for (let j = i + 1; j < pts.length; j++) {
						const dx = pts[i].x - pts[j].x,
							dy = pts[i].y - pts[j].y,
							d = Math.sqrt(dx * dx + dy * dy);
						if (d < 130) {
							x.beginPath();
							x.moveTo(pts[i].x, pts[i].y);
							x.lineTo(pts[j].x, pts[j].y);
							x.strokeStyle = `rgba(0,234,255,${.14*(1-d/130)})`;
							x.lineWidth = .6;
							x.stroke();
						}
					}
				pts.forEach(p => {
					p.x += p.vx;
					p.y += p.vy;
					if (p.x < 0 || p.x > W) p.vx *= -1;
					if (p.y < 0 || p.y > H) p.vy *= -1;
				});
				requestAnimationFrame(draw);
			}
			draw();
		})();

		/* ── Scroll Reveal ── */
		(function() {
			const obs = new IntersectionObserver(es => es.forEach(e => {
				if (e.isIntersecting) {
					e.target.classList.add('vi');
					obs.unobserve(e.target);
				}
			}), {
				threshold: .12
			});
			document.querySelectorAll('.rv').forEach(el => obs.observe(el));
		})();

		/* ── Counter ── */
		(function() {
			// Run counter for each element immediately when visible
			function startCounter(el) {
				const tgt = parseInt(el.getAttribute('data-t')) || 0;
				if (tgt === 0) {
					el.textContent = '0+';
					return;
				}
				const dur = 2000,
					s = performance.now();

				function tick(n) {
					const p = Math.min((n - s) / dur, 1);
					const ease = 1 - Math.pow(1 - p, 4); // easeOutQuart
					el.textContent = Math.round(ease * tgt) + '+';
					if (p < 1) requestAnimationFrame(tick);
					else el.textContent = tgt + '+';
				}
				requestAnimationFrame(tick);
			}

			const obs = new IntersectionObserver(entries => {
				entries.forEach(e => {
					if (!e.isIntersecting) return;
					// Small delay so reveal animation finishes first
					setTimeout(() => startCounter(e.target), 200);
					obs.unobserve(e.target);
				});
			}, {
				threshold: 0.2
			}); // lower threshold = fires sooner

			document.querySelectorAll('.counter').forEach(c => obs.observe(c));
		})();

		/* ── Card tilt ── */
		document.querySelectorAll('.pcard,.fcard,.stepc,.rcard').forEach(card => {
			card.addEventListener('mousemove', e => {
				const r = card.getBoundingClientRect(),
					x = (e.clientX - r.left) / r.width - .5,
					y = (e.clientY - r.top) / r.height - .5;
				card.style.transform = `translateY(-8px) rotateX(${(-y*5).toFixed(2)}deg) rotateY(${(x*5).toFixed(2)}deg)`;
			});
			card.addEventListener('mouseleave', () => {
				card.style.transform = '';
			});
		});
	</script>
</body>

</html>