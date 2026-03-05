// script.js - mobile menu toggle, year, and active link highlight
document.addEventListener('DOMContentLoaded',function(){
  // menu toggle
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.nav-links');
  if(toggle && nav){
    toggle.addEventListener('click',()=>{
      nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', nav.classList.contains('open'))
    })
  }

  // set year
  const y = document.getElementById('year');
  if(y) y.textContent = new Date().getFullYear();

  // highlight active nav link (match filename)
  const links = document.querySelectorAll('.nav-links a');
  if(links.length){
    const path = window.location.pathname.split('/').pop();
    links.forEach(a=>{
      const hrefName = a.getAttribute('href').split('/').pop();
      if((hrefName && path && hrefName === path) || (hrefName === 'MainPage.html' && (path === '' || path === 'index.html' || path === 'MainPage.html'))){
        a.classList.add('active');
      }
    })
  }
})
document.addEventListener('DOMContentLoaded', function () {
  // Toggle mobile menu
  const btn = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.nav-links');
  if (btn && nav) {
    btn.addEventListener('click', function () {
      nav.classList.toggle('open');
      btn.classList.toggle('open');
    });
  
  // reveal split choices after short delay for entrance animation
  const split = document.querySelector('.split-choices');
  if(split){
    // small timeout to allow CSS transitions
    setTimeout(()=> split.classList.add('reveal'), 120);
  }

  // preload hero images
  const preload = url => { const i = new Image(); i.src = url };
  preload('https://images.unsplash.com/photo-1616596876554-6b6a7b3d6b6d?auto=format&fit=crop&w=1400&q=60');
  preload('https://images.unsplash.com/photo-1581092580493-0b8e6e0a15d6?auto=format&fit=crop&w=1400&q=60');

  // handle review form submission
  const reviewForm = document.getElementById('review-form');
  if(reviewForm){
    reviewForm.addEventListener('submit', e => {
      e.preventDefault();
      const name = document.getElementById('reviewer-name').value.trim();
      const title = document.getElementById('review-title').value.trim();
      const ratingSelect = document.getElementById('review-rating');
      const rating = ratingSelect ? ratingSelect.value : document.querySelector('input[name="rating"]:checked')?.value;
      const text = document.getElementById('review-text').value.trim();
      
      if(!name || !title || !rating || !text) {
        alert('Please fill in all fields');
        return;
      }

      // convert rating to stars
      const stars = '★'.repeat(parseInt(rating)) + '☆'.repeat(5-parseInt(rating));
      const ratingDisplay = `${stars} ${rating}.0`;

      // create new review card with delete menu
      const newReview = document.createElement('article');
      newReview.className = 'review-card user-review';
      newReview.innerHTML = `
        <div class="review-header">
          <div class="review-info">
            <h4>${title}</h4>
            <p class="review-author">${name} - Just now</p>
          </div>
          <div class="review-actions">
            <div class="review-stars">${ratingDisplay}</div>
            <button class="review-menu" aria-label="Review options" title="More options">
              <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg>
            </button>
            <div class="review-menu-dropdown">
              <button class="delete-review" aria-label="Delete this review">Delete Review</button>
            </div>
          </div>
        </div>
        <p class="review-text">${text}</p>
      `;

      // add menu toggle and delete functionality
      const menuBtn = newReview.querySelector('.review-menu');
      const menuDropdown = newReview.querySelector('.review-menu-dropdown');
      const deleteBtn = newReview.querySelector('.delete-review');

      menuBtn.addEventListener('click', e => {
        e.stopPropagation();
        menuDropdown.classList.toggle('open');
      });

      deleteBtn.addEventListener('click', e => {
        e.preventDefault();
        if(confirm('Are you sure you want to delete this review?')) {
          newReview.style.opacity = '0';
          newReview.style.transition = 'opacity .3s ease';
          setTimeout(() => newReview.remove(), 300);
        }
        menuDropdown.classList.remove('open');
      });

      // close menu when clicking elsewhere
      document.addEventListener('click', () => {
        menuDropdown.classList.remove('open');
      });

      // insert at top of reviews list
      const reviewsList = document.querySelector('.reviews-list');
      if(reviewsList){
        reviewsList.insertBefore(newReview, reviewsList.firstChild);
      }

      // reset form
      reviewForm.reset();
      alert('Thank you! Your review has been added.');
    });
  }

  }

  // Highlight active link
  const links = document.querySelectorAll('.nav-links a');
  const current = (location.pathname.split('/').pop() || 'MainPage.html').toLowerCase();
  links.forEach(function (a) {
    const href = (a.getAttribute('href') || '').split('/').pop().toLowerCase();
    if (href === current || (current === '' && href === 'mainpage.html')) {
      a.classList.add('active');
    }
  });

  // Set current year in footer
  const yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();
});
