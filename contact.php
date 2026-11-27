	<!DOCTYPE html>
	<html lang="zxx" class="no-js">
	<head>
		<!-- Mobile Specific Meta -->
		<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
		<!-- Favicon-->
		<link rel="shortcut icon" href="img/fav.png">
		<!-- Author Meta -->
		<meta name="author" content="colorlib">
		<!-- Meta Description -->
		<meta name="description" content="">
		<!-- Meta Keyword -->
		<meta name="keywords" content="">
		<!-- meta character set -->
		<meta charset="UTF-8">
		<!-- Site Title -->
		<title>Travel</title>

		<link href="https://fonts.googleapis.com/css?family=Poppins:100,200,400,300,500,600,700" rel="stylesheet"> 
		<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
			<!--
			CSS
			============================================= -->
			<link rel="stylesheet" href="css/linearicons.css">
			<link rel="stylesheet" href="css/font-awesome.min.css">
			<link rel="stylesheet" href="css/bootstrap.css">
			<link rel="stylesheet" href="css/magnific-popup.css">
			<link rel="stylesheet" href="css/jquery-ui.css">				
			<link rel="stylesheet" href="css/nice-select.css">							
			<link rel="stylesheet" href="css/animate.min.css">
			<link rel="stylesheet" href="css/owl.carousel.css">				
			<link rel="stylesheet" href="css/main.css">
		</head>
		<body>	
			
			<?php include('includes/header.php');?>

            <!-- Sleek Toast Notification Styling -->
            <style>
                #toast-container { position: fixed; bottom: 30px; right: 30px; z-index: 9999; }
                .custom-toast { padding: 15px 25px; border-radius: 12px; color: white; margin-top: 10px; opacity: 0; transform: translateY(20px); animation: toastAnim 0.5s forwards; box-shadow: 0 10px 25px rgba(0,0,0,0.3); font-family: 'Poppins', sans-serif;}
                .toast-success { background: linear-gradient(135deg, #00b09b, #96c93d); font-weight: 500; }
                .toast-error { background: linear-gradient(135deg, #ff416c, #ff4b2b); font-weight: 500; }
                @keyframes toastAnim { to { opacity: 1; transform: translateY(0); } }

                /* --- Glassmorphism Theme Overrides --- */
                body {
                    background: linear-gradient(rgba(0, 0, 0, 0.65), rgba(0, 0, 0, 0.65)), url('img/hero-bg.jpg') no-repeat center center scroll !important;
                    background-size: cover !important;
                }
                .about-banner, .contact-page-area, .faq-area {
                    background: transparent !important;
                }
                .glass-wrapper {
                    background: rgba(255, 255, 255, 0.05);
                    backdrop-filter: blur(15px);
                    -webkit-backdrop-filter: blur(15px);
                    border: 1px solid rgba(0, 234, 255, 0.2);
                    border-radius: 20px;
                    padding: 40px;
                    box-shadow: 0 15px 35px rgba(0,0,0,0.4);
                }
                .contact-details h5 { color: #00eaff !important; font-weight: 600; }
                .contact-details p { color: #ddd !important; }
                .single-contact-address .icon span { color: #00eaff !important; font-size: 24px; }
                
                .form-control { background: rgba(0, 0, 0, 0.3) !important; border: 1px solid rgba(255, 255, 255, 0.15) !important; color: #fff !important; border-radius: 10px !important; }
                .form-control::placeholder { color: #aaa !important; }
                .form-control:focus { background: rgba(0, 0, 0, 0.5) !important; border-color: #00eaff !important; box-shadow: 0 0 15px rgba(0, 234, 255, 0.2) !important; }
                
                .genric-btn.primary { background: linear-gradient(135deg, #00eaff 0%, #00ff88 100%) !important; color: #000 !important; font-weight: 700; border-radius: 30px !important; border: none !important; padding: 10px 30px; transition: 0.3s; }
                .genric-btn.primary:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0, 234, 255, 0.3) !important; }

                .faq-box { background: rgba(0,0,0,0.3) !important; padding: 25px; border-radius: 15px; border: 1px solid rgba(0, 234, 255, 0.15) !important; margin-bottom: 20px; transition: 0.3s; }
                .faq-box:hover { box-shadow: 0 10px 20px rgba(0,234,255,0.15) !important; transform: translateY(-5px); }
                .faq-box h4 { color: #00eaff !important; font-size: 18px; }
                .faq-box p { color: #ccc !important; }
                .title h1 { color: #fff !important; font-weight: 700; }
                .title p { color: #ddd !important; }
            </style>
            <div id="toast-container">
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="custom-toast toast-success"><i class="fa fa-check-circle"></i> <?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
                <?php endif; ?>
                <?php if(isset($_SESSION['error'])): ?>
                    <div class="custom-toast toast-error"><i class="fa fa-exclamation-circle"></i> <?= $_SESSION['error']; unset($_SESSION['error']); ?></div>
                <?php endif; ?>
            </div>
            <script>
                setTimeout(() => {
                    document.querySelectorAll('.custom-toast').forEach(t => {
                        t.style.transition = 'all 0.5s ease'; t.style.opacity = '0'; t.style.transform = 'translateY(20px)';
                        setTimeout(() => t.remove(), 500);
                    });
                }, 5000);
            </script>
  
	  
			<!-- start banner Area -->
			<section class="relative about-banner">	
				<div class="overlay overlay-bg"></div>
				<div class="container">				
					<div class="row d-flex align-items-center justify-content-center">
						<div class="about-content col-lg-12">
							<h1 class="text-white">
								Contact Us				
							</h1>	
							<p class="text-white link-nav"><a href="index.php">Home </a>  <span class="lnr lnr-arrow-right"></span>  <a href="contact.html"> Contact Us</a></p>
						</div>	
					</div>
				</div>
			</section>
			<!-- End banner Area -->				  

			<!-- Start contact-page Area -->
			<section class="contact-page-area section-gap">
				<div class="container glass-wrapper">
					<div class="row">
						<div class="map-wrap" style="width:100%; height: 445px; border-radius: 15px; overflow: hidden; border: 1px solid rgba(0, 234, 255, 0.2);">
                            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d118804.83984852952!2d-75.99849544154942!3d42.11545620959846!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89daeeb2e3a1fcf1%3A0xc3f16ff36e8b4e28!2sBinghamton%2C%20NY!5e0!3m2!1sen!2sus!4v1700000000000!5m2!1sen!2sus" width="100%" height="100%" style="border:0; filter: invert(90%) hue-rotate(180deg) brightness(105%) contrast(105%);" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </div>
					</div>
					<div class="row">
						<div class="col-lg-4 d-flex flex-column address-wrap" style="margin-top: 30px;">
							<div class="single-contact-address d-flex flex-row">
								<div class="icon">
									<span class="lnr lnr-home"></span>
								</div>
								<div class="contact-details">
									<h5>Binghamton, New York</h5>
									<p>
										4343 Hinkle Deegan Lake Road
									</p>
								</div>
							</div>
							<div class="single-contact-address d-flex flex-row">
								<div class="icon">
									<span class="lnr lnr-phone-handset"></span>
								</div>
								<div class="contact-details">
									<h5>00 (958) 9865 562</h5>
									<p>Mon to Fri 9am to 6 pm</p>
								</div>
							</div>
							<div class="single-contact-address d-flex flex-row">
								<div class="icon">
									<span class="lnr lnr-envelope"></span>
								</div>
								<div class="contact-details">
									<h5>support@colorlib.com</h5>
									<p>Send us your query anytime!</p>
								</div>
							</div>														
						</div>
						<div class="col-lg-8" style="margin-top: 30px;">
							<form class="form-area contact-form text-right" action="mail.php" method="post">
								<div class="row">	
									<div class="col-lg-6 form-group">
										<input name="name" placeholder="Enter your name" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Enter your name'" class="common-input mb-20 form-control" required="" type="text">
									
										<input name="email" placeholder="Enter email address" pattern="[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{1,63}$" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Enter email address'" class="common-input mb-20 form-control" required="" type="email">

										<input name="subject" placeholder="Enter subject" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Enter subject'" class="common-input mb-20 form-control" required="" type="text">
									</div>
									<div class="col-lg-6 form-group">
										<textarea class="common-textarea form-control" name="message" placeholder="Enter Messege" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Enter Messege'" required=""></textarea>				
									</div>
									<div class="col-lg-12">
										<div class="alert-msg" style="text-align: left;"></div>
										<button class="genric-btn primary" style="float: right;">Send Message</button>											
									</div>
								</div>
							</form>	
						</div>
					</div>
				</div>	
			</section>
			<!-- End contact-page Area -->

			<!-- Start FAQ Area -->
			<section class="faq-area section-gap">
				<div class="container glass-wrapper">
					<div class="row d-flex justify-content-center">
						<div class="menu-content pb-60 col-lg-8">
							<div class="title text-center">
								<h1 class="mb-10">Frequently Asked Questions</h1>
								<p>Got questions? We've got answers to help you plan your trip smoothly.</p>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-lg-6">
							<div class="faq-box">
								<h4 style="margin-bottom: 10px; color:#222;">How do I cancel my booking?</h4>
								<p style="margin:0;">You can cancel your booking directly from the 'My Bookings' dashboard. Cancellation charges may apply depending on the package policies.</p>
							</div>
							<div class="faq-box">
								<h4 style="margin-bottom: 10px; color:#222;">Is my payment secure?</h4>
								<p style="margin:0;">Yes, all payments are processed through bank-grade secure gateways. We do not store your card details directly on our servers.</p>
							</div>
						</div>
						<div class="col-lg-6">
							<div class="faq-box">
								<h4 style="margin-bottom: 10px; color:#222;">Do you offer custom tour packages?</h4>
								<p style="margin:0;">Absolutely! You can drop us a message using the contact form above, and our travel experts will curate a personalized itinerary.</p>
							</div>
							<div class="faq-box">
								<h4 style="margin-bottom: 10px; color:#222;">What happens if my trip is delayed?</h4>
								<p style="margin:0;">If your trip is delayed due to weather or operational issues, our 24/7 support team will assist you with rescheduling or full refunds.</p>
							</div>
						</div>
					</div>
				</div>	
			</section>
			<!-- End FAQ Area -->

			<?php include('includes/footer.php'); ?>
			<?php include('includes/scripts.php'); ?>
		</body>
	</html>