// Mobile burger menu
const burger = document.getElementById('burger');
const nav    = document.getElementById('nav');

burger.addEventListener('click', () => {
  nav.classList.toggle('open');
});

// Close nav on link click
nav.querySelectorAll('a').forEach(link => {
  link.addEventListener('click', () => nav.classList.remove('open'));
});

// Scroll-to-top button
const scrollBtn = document.getElementById('scrollTop');

window.addEventListener('scroll', () => {
  scrollBtn.classList.toggle('visible', window.scrollY > 400);
});

// Contact form — demo submit (replace with real backend/email service)
const form = document.getElementById('contactForm');

form.addEventListener('submit', (e) => {
  e.preventDefault();
  const name    = form.name.value.trim();
  const phone   = form.phone.value.trim();

  if (!name || !phone) {
    alert('Пожалуйста, введите имя и телефон.');
    return;
  }

  // TODO: отправить данные на сервер или через email-сервис (Formspree, EmailJS и т.д.)
  // Пример для Formspree: заменить action формы на https://formspree.io/f/YOUR_ID

  form.reset();
  document.getElementById('formSuccess').style.display = 'block';
  setTimeout(() => {
    document.getElementById('formSuccess').style.display = 'none';
  }, 5000);
});
