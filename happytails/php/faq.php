<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>FAQ - HappyTails</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;800&family=Montserrat:wght@300;400;500;600;700&display=swap"
    rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style type="text/tailwindcss">
    body { font-family: 'Montserrat', sans-serif; }
    h1, h2, h3, h4, h5, h6 { font-family: 'Playfair Display', serif; }

    /* Animated Background */
    .hero-section {
      background: linear-gradient(135deg, #ec4899 0%, #db2777 100%);
      position: relative;
      overflow: hidden;
    }
    .hero-section::before {
      content: '';
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="1"/></pattern></defs><rect width="100%" height="100%" fill="url(%23grid)"/></svg>');
      animation: backgroundScroll 60s linear infinite;
    }
    @keyframes backgroundScroll {
      0% { transform: translate(0, 0); }
      100% { transform: translate(100px, 100px); }
    }

    .floating-shapes .shape { position: absolute; opacity: 0.1; animation: float 20s infinite ease-in-out; font-size: 4rem; color: white; }
    .shape:nth-child(1) { top: 10%; left: 10%; animation-delay: 0s; }
    .shape:nth-child(2) { top: 60%; right: 15%; animation-delay: 5s; }
    .shape:nth-child(3) { bottom: 20%; left: 40%; animation-delay: 10s; }
    @keyframes float {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-30px) rotate(180deg); }
    }

    .luxury-card {
        @apply bg-white rounded-3xl shadow-lg border border-pink-100 overflow-hidden;
    }
    
    .faq-question {
        @apply flex justify-between items-center w-full px-6 py-4 text-left font-bold text-gray-800 bg-white hover:bg-pink-50 transition-colors focus:outline-none border-b border-gray-100;
    }
    .faq-answer {
        @apply hidden px-6 py-4 text-gray-600 bg-gray-50 leading-relaxed border-b border-gray-100;
    }
    .faq-answer.active { @apply block; }
    .faq-icon { @apply transition-transform duration-300 text-pink-400; }
    .faq-icon.rotate { @apply rotate-180; }
  </style>
</head>

<body class="bg-gray-50 min-h-screen">
  <?php include 'nav.php'; ?>

  <!-- Hero Section -->
  <div class="hero-section text-white py-16 px-4 shadow-md relative z-10">
    <div class="floating-shapes">
      <div class="shape">❓</div>
      <div class="shape">💡</div>
      <div class="shape">🔍</div>
    </div>
    <div class="max-w-4xl mx-auto text-center relative z-20">
      <h1 class="text-4xl md:text-5xl font-bold mb-4">Frequently Asked Questions</h1>
      <p class="text-pink-100 text-lg opacity-90">Everything you need to know about our luxury pet services.</p>
    </div>
  </div>

  <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 -mt-8 relative z-30">
    <div class="grid lg:grid-cols-3 gap-8">

      <!-- Main FAQ Content -->
      <div class="lg:col-span-2 space-y-8">

        <!-- Booking & Scheduling -->
        <div class="luxury-card">
          <div class="bg-pink-500 text-white px-6 py-3 font-bold text-lg flex items-center">
            <i class="fas fa-calendar-alt mr-3"></i> Booking & Scheduling
          </div>
          <div>
            <button class="faq-question" onclick="toggleFAQ(this)">
              <span>How do I book an appointment?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
              <p>Simply log in or create an account, click "Book" in the menu, select your preferred date, time, and
                services, then confirm your booking. You'll receive a confirmation reference immediately.</p>
            </div>

            <button class="faq-question" onclick="toggleFAQ(this)">
              <span>Can I reschedule my booking?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
              <p>Yes! You can reschedule your booking at least 24 hours before your appointment. Go to "My Bookings" and
                click the reschedule button. If your appointment is within 24 hours, please contact us directly.</p>
            </div>

            <button class="faq-question" onclick="toggleFAQ(this)">
              <span>What is the cancellation policy?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
              <p>You can cancel your booking free of charge if done at least 24 hours before the appointment.
                Cancellations within 24 hours may incur a cancellation fee.</p>
            </div>

            <button class="faq-question border-none" onclick="toggleFAQ(this)">
              <span>What are your operating hours?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer border-none">
              <p>We operate from 9:00 AM to 7:00 PM daily. Our team takes a lunch break from 12:00 PM to 1:00 PM. We are
                closed on major holidays.</p>
            </div>
          </div>
        </div>

        <!-- Services & Pricing -->
        <div class="luxury-card">
          <div class="bg-pink-500 text-white px-6 py-3 font-bold text-lg flex items-center">
            <i class="fas fa-magic mr-3"></i> Services & Pricing
          </div>
          <div>
            <button class="faq-question" onclick="toggleFAQ(this)">
              <span>What services do you offer?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
              <p>We offer a full range of luxury grooming services including baths, haircuts, nail trimming, ear
                cleaning, and spa treatments. Visit our <a href="pricing.php"
                  class="text-pink-600 font-bold hover:underline">Pricing page</a> for details.</p>
            </div>

            <button class="faq-question" onclick="toggleFAQ(this)">
              <span>Do you offer services for multiple pets?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
              <p>Yes! We love catering to furry families. Each additional pet adds a small fee to the base service cost.
                You can easily specify the number of pets when booking online.</p>
            </div>

            <button class="faq-question" onclick="toggleFAQ(this)">
              <span>What are optional form add-ons?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
              <p>Add-ons are extra luxury treatments you can select, such as specialized shampoos, teeth brushing, or
                perfume. These options appear during the booking process.</p>
            </div>
          </div>
        </div>

        <!-- Pet Care -->
        <div class="luxury-card">
          <div class="bg-pink-500 text-white px-6 py-3 font-bold text-lg flex items-center">
            <i class="fas fa-heart mr-3"></i> Pet Care & Safety
          </div>
          <div>
            <button class="faq-question" onclick="toggleFAQ(this)">
              <span>Can you groom pets with health conditions?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
              <p>We can accommodate most pets. Please inform us of any conditions during booking. For serious health
                issues, we may require veterinary clearance to ensure your pet's safety.</p>
            </div>

            <button class="faq-question" onclick="toggleFAQ(this)">
              <span>What if my pet is anxious?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer">
              <p>Our groomers are trained to handle anxious pets with patience and care. Please note this in your
                booking so we can allocate extra time and use calming techniques.</p>
            </div>

            <button class="faq-question border-none" onclick="toggleFAQ(this)">
              <span>Do you bathe pets before grooming?</span>
              <i class="fas fa-chevron-down faq-icon"></i>
            </button>
            <div class="faq-answer border-none">
              <p>Yes, a bath using premium, pet-safe products is standard with our grooming packages unless otherwise
                requested or necessary for the pet's well-being.</p>
            </div>
          </div>
        </div>

      </div>

      <!-- Sidebar -->
      <div class="space-y-6">
        <div class="luxury-card p-6 border-t-4 border-t-pink-500">
          <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-headset mr-2 text-pink-500"></i> Still Have Questions?
          </h3>
          <p class="text-gray-600 mb-6 text-sm">Can't find what you're looking for? Our support team is here to help.
          </p>

          <div class="space-y-4">
            <div class="flex items-start">
              <div class="bg-pink-100 p-2 rounded-full mr-3 text-pink-600"><i class="fas fa-phone"></i></div>
              <div>
                <div class="font-bold text-gray-800">Phone</div>
                <div class="text-gray-500 text-sm">(555) 123-4567</div>
              </div>
            </div>
            <div class="flex items-start">
              <div class="bg-pink-100 p-2 rounded-full mr-3 text-pink-600"><i class="fas fa-envelope"></i></div>
              <div>
                <div class="font-bold text-gray-800">Email</div>
                <div class="text-gray-500 text-sm">support@happytails.com</div>
              </div>
            </div>
            <div class="flex items-start">
              <div class="bg-pink-100 p-2 rounded-full mr-3 text-pink-600"><i class="fas fa-clock"></i></div>
              <div>
                <div class="font-bold text-gray-800">Hours</div>
                <div class="text-gray-500 text-sm">9:00 AM - 7:00 PM Daily<br>Closed 12-1 PM</div>
              </div>
            </div>
          </div>
        </div>

        <div class="luxury-card p-6 bg-pink-50 border-none">
          <h3 class="text-lg font-bold text-pink-700 mb-3"><i class="fas fa-lightbulb mr-2"></i> Quick Tips</h3>
          <ul class="space-y-2 text-sm text-pink-900 list-disc list-inside">
            <li>Book early for weekends</li>
            <li>Detail your pet's needs in notes</li>
            <li>Check your email for confirmations</li>
            <li>Arrive 5 mins early for check-in</li>
          </ul>
        </div>
      </div>

    </div>
  </main>

  <script>
    function toggleFAQ(button) {
      const answer = button.nextElementSibling;
      const icon = button.querySelector('.faq-icon');
      const isActive = answer.classList.contains('active');

      // Close all others (optional - can remove if multi-open desired)
      /*
      document.querySelectorAll('.faq-answer').forEach(el => el.classList.remove('active'));
      document.querySelectorAll('.faq-icon').forEach(el => el.classList.remove('rotate'));
      */

      if (isActive) {
        answer.classList.remove('active');
        icon.classList.remove('rotate');
      } else {
        answer.classList.add('active');
        icon.classList.add('rotate');
      }
    }
  </script>


  <?php include 'footer.php'; ?>
</body>

</html>