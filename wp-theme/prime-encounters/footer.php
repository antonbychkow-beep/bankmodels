</main>

<footer class="site-footer" id="footer">
  <div class="footer-body">
    <div class="container">
      <form class="newsletter" data-form="subscribe" novalidate>
        <h2 class="newsletter__title">GET THE&nbsp;NEWS</h2>
        <p class="newsletter__sub">BE&nbsp;THE&nbsp;FIRST TO&nbsp;RECEIVE THE&nbsp;NEWS</p>
        <input class="pe-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="newsletter__fields">
          <label class="nl-field"><span class="sr">Your&nbsp;Name</span><input type="text" name="name" placeholder="Your Name" autocomplete="name"></label>
          <label class="nl-field"><span class="sr">Your&nbsp;Email</span><input type="email" name="email" placeholder="Your Email" autocomplete="email" required></label>
          <button class="btn btn--gold btn--shine" type="submit"><span>SUBSCRIBE</span><svg class="i-arrow" viewBox="0 0 32 10" aria-hidden="true"><path d="M0 5H31M26.6 9.2L31 5L26.6 0.8" fill="none" stroke="currentColor" stroke-width="1"/></svg></button>
        </div>
      </form>

      <nav class="footer-cols" aria-label="Footer">
        <div class="footer-col"><h3><a href="<?php echo esc_url(home_url('/#travel')); ?>">SERVICES</a></h3></div>
        <div class="footer-col"><h3><a href="<?php echo esc_url(home_url('/#introduction')); ?>">ABOUT US</a></h3></div>
        <div class="footer-col"><h3><a href="<?php echo esc_url(pe_articles_url()); ?>">MEDIA</a></h3><a href="<?php echo esc_url(pe_articles_url()); ?>">ARTICLES</a></div>
      </nav>

      <div class="footer-mid">
        <div class="footer-brand">
          <a class="logo logo--footer" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Home"><img class="logo__mono" src="<?php echo esc_url(PE_URI); ?>/assets/img/logo-mono.svg" alt="Prime Encounters" width="587" height="586" loading="lazy" decoding="async"></a>
          <div class="social">
            <a href="<?php echo esc_url(pe_setting('x')); ?>" target="_blank" rel="noopener me" aria-label="Prime Encounters on X">X</a><a href="<?php echo esc_url(pe_setting('pinterest')); ?>" target="_blank" rel="noopener me" aria-label="Prime Encounters on Pinterest">P</a><a href="mailto:<?php echo esc_attr(pe_setting('email')); ?>" aria-label="Email">@</a>
          </div>
        </div>
        <div class="footer-about">
          <h3>EXCLUSIVE &amp; DISCREET</h3>
          <p>Prime Encounters is&nbsp;a&nbsp;luxury introductions agency offering elite companionship and&nbsp;discreet connections worldwide.</p>
        </div>
        <div class="footer-touch">
          <h3>GET IN&nbsp;TOUCH</h3>
          <a class="btn btn--gold btn--shine" href="<?php echo esc_url(home_url('/#contact')); ?>"><span>PRIVATE ENQUIRY</span><svg class="i-arrow" viewBox="0 0 32 10" aria-hidden="true"><path d="M0 5H31M26.6 9.2L31 5L26.6 0.8" fill="none" stroke="currentColor" stroke-width="1"/></svg></a>
          <a class="footer-mail" href="mailto:<?php echo esc_attr(pe_setting('email')); ?>"><?php echo esc_html(pe_setting('email')); ?></a>
        </div>
      </div>

      <div class="footer-bottom">
        <p>© <?php echo esc_html(max(2027, (int) gmdate('Y'))); ?>&nbsp; Prime Encounters&nbsp;– All&nbsp;Rights Reserved</p>
        <p><a href="<?php echo esc_url(home_url('/terms-of-service/')); ?>">TERMS OF&nbsp;SERVICE</a>&nbsp; | &nbsp;<a href="<?php echo esc_url(home_url('/privacy-policy/')); ?>">PRIVACY POLICY</a>&nbsp; | &nbsp;<a href="<?php echo esc_url(home_url('/cookie-policy/')); ?>">COOKIES</a></p>
      </div>
    </div>
  </div>
</footer>
<div class="cookie" role="dialog" aria-live="polite" aria-label="Cookie notice" data-cookie hidden>
  <p class="cookie__text">We&nbsp;use only the&nbsp;cookies needed to&nbsp;run this&nbsp;website. With&nbsp;your&nbsp;consent we&nbsp;may also use anonymous analytics to&nbsp;improve it. See our <a href="<?php echo esc_url(home_url('/cookie-policy/')); ?>">Cookie Policy</a>.</p>
  <div class="cookie__btns"><button class="cookie__btn cookie__btn--ghost" type="button" data-cookie-no>Decline</button><button class="cookie__btn" type="button" data-cookie-yes>Accept</button></div>
</div>

<button class="to-top" type="button" aria-label="Back to top" data-to-top><svg viewBox="0 0 10 24" aria-hidden="true"><path d="M5 23V1M.8 5.6L5 1l4.2 4.6" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button>
<div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-hidden="true" data-modal>
  <div class="modal__dim" data-modal-close></div>
  <div class="modal__card">
    <button class="modal__x" type="button" aria-label="Close" data-modal-close><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M2 2l16 16M18 2L2 18" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></button>
    <div class="modal__check">
      <svg viewBox="0 0 88 88" aria-hidden="true"><circle class="modal__ring" cx="44" cy="44" r="42"/><path class="modal__tick" d="M27 45.5l11.5 11.5L62 33"/></svg>
      <i class="spark s1"></i><i class="spark s2"></i><i class="spark s3"></i><i class="spark s4"></i><i class="spark s5"></i><i class="spark s6"></i>
    </div>
    <p class="eyebrow" data-modal-eyebrow>PRIVATE ENQUIRY</p>
    <h2 class="modal__title" id="modal-title" data-modal-title>Thank you</h2>
    <p class="modal__text" data-modal-text>Your&nbsp;request has been sent. Our&nbsp;concierge will contact you&nbsp;personally within 24 hours, in&nbsp;complete confidence.</p>
    <button class="btn btn--outline btn--block" type="button" data-modal-close><span>CLOSE</span></button>
  </div>
</div>




<?php wp_footer(); ?>
</body>
</html>
