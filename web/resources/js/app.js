import Alpine from 'alpinejs';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

window.Alpine = Alpine;
Alpine.start();

gsap.registerPlugin(ScrollTrigger);

const mm = gsap.matchMedia();

function runHeroEntrance() {
    const seq = [
        '.js-hero-badge',
        '.js-hero-line',
        '.js-hero-copy',
        '.js-hero-cta',
    ];
    const tl = gsap.timeline({ defaults: { ease: 'power2.out', clearProps: 'transform,opacity' } });

    seq.forEach((selector, idx) => {
        const els = document.querySelectorAll(selector);
        if (els.length) {
            tl.fromTo(
                els,
                { y: 16, opacity: 0 },
                { y: 0, opacity: 1, duration: 0.45, stagger: 0.08 },
                idx === 0 ? 0 : '-=0.25',
            );
        }
    });

    const logoWrap = document.getElementById('hero-logo-wrap');
    if (logoWrap) {
        tl.fromTo(
            logoWrap,
            { scale: 0.88, rotation: -12, opacity: 0 },
            { scale: 1, rotation: 0, opacity: 1, duration: 0.6, ease: 'back.out(1.4)', clearProps: 'transform,opacity' },
            0.1,
        );
    }
}

function startAmbientHero() {
    const heroSection = document.getElementById('hero-section');
    if (!heroSection) return;

    const waves = document.querySelectorAll('.js-hero-wave');
    const order = [0, 1, 2, 1];
    let step = 0;
    let waveTimer = null;

    const tickWave = () => {
        const active = order[step % order.length];
        waves.forEach((img, idx) => {
            img.style.opacity = idx === active ? '1' : '0';
        });
        step++;
    };

    const startWave = () => {
        if (!waveTimer && waves.length === 3) {
            waveTimer = setInterval(tickWave, 320);
        }
    };
    const stopWave = () => {
        if (waveTimer) {
            clearInterval(waveTimer);
            waveTimer = null;
        }
    };

    const floatTweens = Array.from(document.querySelectorAll('.js-float')).map((el, i) =>
        gsap.to(el, {
            y: i % 2 === 0 ? -8 : 8,
            duration: 2.6 + i * 0.4,
            repeat: -1,
            yoyo: true,
            ease: 'sine.inOut',
        }),
    );

    startWave();

    ScrollTrigger.create({
        trigger: heroSection,
        start: 'top bottom',
        end: 'bottom top',
        onLeave: () => {
            stopWave();
            floatTweens.forEach((t) => t.pause());
        },
        onEnterBack: () => {
            startWave();
            floatTweens.forEach((t) => t.play());
        },
    });

    // Subtle cursor parallax on desktop fine pointer only.
    const logoWrap = document.getElementById('hero-logo-wrap');
    if (logoWrap && window.matchMedia('(pointer: fine)').matches) {
        const xTo = gsap.quickTo(logoWrap, 'x', { duration: 0.4, ease: 'power2.out' });
        const yTo = gsap.quickTo(logoWrap, 'y', { duration: 0.4, ease: 'power2.out' });
        heroSection.addEventListener('pointermove', (e) => {
            const rect = heroSection.getBoundingClientRect();
            const nx = (e.clientX - rect.left) / rect.width - 0.5;
            const ny = (e.clientY - rect.top) / rect.height - 0.5;
            xTo(nx * 16);
            yTo(ny * 12);
        });
        heroSection.addEventListener('pointerleave', () => {
            xTo(0);
            yTo(0);
        });
    }
}

function initScrollAnimations() {
    const progressLine = document.getElementById('steps-progress-line');
    if (progressLine) {
        gsap.fromTo(
            progressLine,
            { scaleX: 0 },
            {
                scaleX: 1,
                ease: 'none',
                scrollTrigger: {
                    trigger: '#cara-kerja',
                    start: 'top 75%',
                    end: 'center 50%',
                    scrub: true,
                },
            },
        );
    }

    const stepCards = document.querySelectorAll('.js-step-card');
    if (stepCards.length) {
        gsap.fromTo(
            stepCards,
            { y: 18, opacity: 0.85 },
            {
                y: 0,
                opacity: 1,
                duration: 0.45,
                stagger: 0.1,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: '#cara-kerja',
                    start: 'top 85%',
                    once: true,
                },
            },
        );
    }

    const eventCards = document.querySelectorAll('.js-event-card');
    if (eventCards.length) {
        gsap.fromTo(
            eventCards,
            { y: 14, opacity: 0.85 },
            {
                y: 0,
                opacity: 1,
                duration: 0.4,
                stagger: 0.06,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                scrollTrigger: {
                    trigger: eventCards[0],
                    start: 'top 92%',
                    once: true,
                },
            },
        );
    }

    window.addEventListener('load', () => ScrollTrigger.refresh());
}

function initPreloaderThen(onDone) {
    const preloader = document.getElementById('mdm-preloader');
    if (!preloader || !document.documentElement.classList.contains('mdm-show-preloader')) {
        onDone();
        return;
    }

    clearTimeout(window.__mdmPreloaderTimer);
    try {
        sessionStorage.setItem('mdm_preloader_seen', '1');
    } catch {}

    const frames = Array.from(preloader.querySelectorAll('.js-pl-frame'));
    const order = [0, 1, 2, 1];
    let step = 0;

    const frameTimer = setInterval(() => {
        const active = order[step % order.length];
        frames.forEach((f, idx) => {
            f.style.opacity = idx === active ? '1' : '0';
            if (idx === active) {
                gsap.fromTo(f, { scale: 0.96 }, { scale: 1.03, duration: 0.16, ease: 'power1.out' });
            }
        });
        step++;
    }, 180);

    const imgsLoaded = Promise.all(
        frames.map((img) =>
            img.complete
                ? Promise.resolve()
                : new Promise((res) => {
                      img.addEventListener('load', res, { once: true });
                      img.addEventListener('error', res, { once: true });
                  }),
        ),
    );
    const minWait = new Promise((res) => setTimeout(res, 1200));
    const maxWait = new Promise((res) => setTimeout(res, 2500));

    Promise.race([Promise.all([imgsLoaded, minWait]), maxWait]).then(() => {
        clearInterval(frameTimer);
        const tl = gsap.timeline({
            onComplete: () => {
                document.documentElement.classList.remove('mdm-show-preloader');
                preloader.remove();
                onDone();
            },
        });
        tl.to(frames, { scale: 1.08, opacity: 0, duration: 0.25, ease: 'power2.in' }).to(
            preloader,
            { yPercent: -100, duration: 0.45, ease: 'power3.inOut' },
            '-=0.1',
        );
    });
}

mm.add('(prefers-reduced-motion: no-preference)', () => {
    initPreloaderThen(() => {
        runHeroEntrance();
        startAmbientHero();
        initScrollAnimations();
    });
});
