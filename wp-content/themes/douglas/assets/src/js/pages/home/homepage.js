function initPage() {
  (() => {
    // === GSAP REGISTER ===
    gsap.registerPlugin(ScrollTrigger);

    // === NAV scroll state ===
    const navbar = document.getElementById('navbar');
    ScrollTrigger.create({
      start: 'top -80',
      onEnter: () => navbar.classList.add('scrolled'),
      onLeaveBack: () => navbar.classList.remove('scrolled'),
    });

    // === HERO entrance ===
    const heroTL = gsap.timeline({defaults: {ease: 'power3.out'}});
    heroTL
      .to('.hero-eyebrow', {opacity: 1, y: 0, duration: 0.8, delay: 0.3})
      .to('.hero-title', {opacity: 1, y: 0, duration: 1.1}, '-=.5')
      .to('.hero-sub', {opacity: 1, y: 0, duration: 0.9}, '-=.7')
      .to('.hero-actions', {opacity: 1, y: 0, duration: 0.8}, '-=.6')
      .to('.hero-scroll', {opacity: 1, duration: 0.6}, '-=.4');

    // === Scroll reveals ===
    gsap.utils.toArray('.reveal').forEach((el) => {
      gsap.fromTo(
        el,
        {opacity: 0, y: 36},
        {
          opacity: 1,
          y: 0,
          duration: 0.9,
          ease: 'power3.out',
          scrollTrigger: {
            trigger: el,
            start: 'top 88%',
          },
        }
      );
    });

    gsap.utils.toArray('.reveal-left').forEach((el) => {
      gsap.fromTo(
        el,
        {opacity: 0, x: -48},
        {
          opacity: 1,
          x: 0,
          duration: 1,
          ease: 'power3.out',
          scrollTrigger: {
            trigger: el,
            start: 'top 85%',
          },
        }
      );
    });

    gsap.utils.toArray('.reveal-scale').forEach((el) => {
      gsap.fromTo(
        el,
        {opacity: 0, scale: 0.94},
        {
          opacity: 1,
          scale: 1,
          duration: 0.9,
          ease: 'power3.out',
          scrollTrigger: {
            trigger: el,
            start: 'top 85%',
          },
        }
      );
    });

    // === Stagger area cards ===
    gsap.utils.toArray('.area-card').forEach((card, i) => {
      ScrollTrigger.create({
        trigger: card,
        start: 'top 85%',
        onEnter: () =>
          gsap.to(card, {
            opacity: 1,
            y: 0,
            duration: 0.8,
            delay: i * 0.1,
            ease: 'power3.out',
          }),
      });
    });

    // === Stagger process steps ===
    const steps = gsap.utils.toArray('.step');
    gsap.fromTo(
      steps,
      {opacity: 0, y: 32},
      {
        opacity: 1,
        y: 0,
        duration: 0.7,
        stagger: 0.15,
        ease: 'power3.out',
        scrollTrigger: {trigger: '.processo-timeline', start: 'top 80%'},
      }
    );

    // === Counter animation ===
    document.querySelectorAll('.cnt[data-target]').forEach((el) => {
      const target = parseFloat(el.dataset.target);
      if (isNaN(target)) return;
      ScrollTrigger.create({
        trigger: el,
        start: 'top 85%',
        once: true,
        onEnter: () => {
          gsap.to(
            {val: 0},
            {
              val: target,
              duration: 1.8,
              ease: 'power2.out',
              onUpdate: function () {
                el.textContent = Math.round(this.targets()[0].val);
              },
            }
          );
        },
      });
    });

    // === FAQ accordion ===
    document.querySelectorAll('.faq-question').forEach((btn) => {
      btn.addEventListener('click', () => {
        const item = btn.closest('.faq-item');
        const isOpen = item.classList.contains('open');

        // close all
        document.querySelectorAll('.faq-item.open').forEach((i) => i.classList.remove('open'));

        if (!isOpen) item.classList.add('open');
      });
    });

    // === Smooth anchor links ===
    document.querySelectorAll('a[href^="#"]').forEach((a) => {
      a.addEventListener('click', (e) => {
        const target = document.querySelector(a.getAttribute('href'));
        if (!target) return;
        e.preventDefault();
        target.scrollIntoView({behavior: 'smooth', block: 'start'});
      });
    });
  })();
}

export {initPage};
