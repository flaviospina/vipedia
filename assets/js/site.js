/* VIPEDia · comportamento da página
   GSAP + ScrollTrigger para o hero, a frase de impacto e a paralaxe.
   Lenis é o único motor de rolagem suave. Revelações usam IntersectionObserver.
   Tudo continua legível se algum script faltar. */
(function () {
    'use strict';

    var root = document.documentElement;
    var clamp = function (v, a, b) { return Math.min(b, Math.max(a, v)); };
    var seg = function (p, a, b) { return clamp((p - a) / (b - a), 0, 1); };
    var $ = function (id) { return document.getElementById(id); };
    var $$ = function (sel, ctx) { return [].slice.call((ctx || document).querySelectorAll(sel)); };

    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var gsap = window.gsap, ScrollTrigger = window.ScrollTrigger;
    var hasGsap = !!(gsap && ScrollTrigger);
    var motion = hasGsap && !reduced;
    var EASE = 'power3.out';
    var lenis = null;

    if (hasGsap) {
        gsap.registerPlugin(ScrollTrigger);
        if (window.CustomEase) {
            gsap.registerPlugin(window.CustomEase);
            window.CustomEase.create('base', '0.22,1,0.36,1');
            EASE = 'base';
        }
    }
    if (!reduced) root.classList.add('motion');

    /* ---------- rolagem suave: Lenis ligado ao ScrollTrigger ---------- */
    var lenisRaf = null;
    if (motion && window.Lenis) {
        lenis = new window.Lenis({ autoRaf: false, lerp: 0.12 });
        lenis.on('scroll', ScrollTrigger.update);
        lenisRaf = function (t) { lenis.raf(t * 1000); };
        gsap.ticker.add(lenisRaf);
        gsap.ticker.lagSmoothing(0);
    }

    function scrollToTarget(el) {
        var top = el.id === 'inicio' ? 0 : el.getBoundingClientRect().top + window.scrollY - 88;
        if (lenis) lenis.scrollTo(top, { duration: 1.1 });
        else window.scrollTo({ top: top, behavior: reduced ? 'auto' : 'smooth' });
        if (el.hasAttribute('tabindex')) el.focus({ preventScroll: true });
    }

    /* ---------- menu ---------- */
    var toggle = $('nav-toggle'), menu = $('menu');
    var mainEl = $('conteudo'), footerEl = document.querySelector('.footer');
    function setMenu(open, restoreFocus) {
        menu.classList.toggle('open', open);
        menu.inert = !open;
        mainEl.inert = open;
        footerEl.inert = open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
        root.style.overflow = open ? 'hidden' : '';
        if (lenis) { if (open) lenis.stop(); else lenis.start(); }
        if (!open && restoreFocus) toggle.focus();
    }
    toggle.addEventListener('click', function () { setMenu(!menu.classList.contains('open'), false); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && menu.classList.contains('open')) setMenu(false, true);
    });
    window.matchMedia('(min-width: 900px)').addEventListener('change', function (e) {
        if (e.matches && menu.classList.contains('open')) setMenu(false, false);
    });

    document.addEventListener('click', function (e) {
        var a = e.target.closest && e.target.closest('a[href^="#"]');
        if (!a) return;
        var el = document.getElementById(a.getAttribute('href').slice(1));
        if (!el) return;
        e.preventDefault();
        if (menu.classList.contains('open')) setMenu(false, false);
        history.pushState(null, '', a.getAttribute('href'));
        scrollToTarget(el);
    });

    /* ---------- item atual da navegação ---------- */
    var navLinks = $$('.nav-links a, .menu ul a');
    if ('IntersectionObserver' in window) {
        var spy = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) return;
                navLinks.forEach(function (a) {
                    if (a.getAttribute('href') === '#' + en.target.id) a.setAttribute('aria-current', 'true');
                    else a.removeAttribute('aria-current');
                });
            });
        }, { rootMargin: '-45% 0px -50% 0px' });
        $$('main section[id]').forEach(function (s) { spy.observe(s); });
    }

    /* ---------- hero: vídeo amarrado à rolagem ---------- */
    var hero = $('inicio'), video = $('hero-video'), veil = $('hero-veil');
    var stages = $$('.stage', hero);
    var num = $('meter-num'), hint = $('scroll-hint');
    var strands = ['m-a', 'm-c', 'm-p', 'm-e'].map(function (id) {
        var el = $(id), len = el.getTotalLength();
        el.style.strokeDasharray = len;
        el.style.strokeDashoffset = len;
        return { el: el, len: len };
    });
    var duration = 0, target = 0, shown = -1, lastPaint = -1;

    function readDuration() { if (video.duration && isFinite(video.duration)) duration = video.duration; }
    if (video.readyState >= 1) readDuration();
    video.addEventListener('loadedmetadata', readDuration);
    video.addEventListener('durationchange', readDuration);

    function progress() {
        var r = hero.getBoundingClientRect();
        var total = r.height - window.innerHeight;
        return total > 0 ? clamp(-r.top / total, 0, 1) : 0;
    }

    function paint(p) {
        if (p === lastPaint) return;
        lastPaint = p;
        for (var i = 0; i < stages.length; i++) {
            var s = stages[i], a = +s.dataset.from, b = +s.dataset.to;
            var o = Math.min(seg(p, a - 0.06, a), 1 - seg(p, b, b + 0.06));
            s.style.opacity = o;
            if (!reduced) s.style.transform = 'translateY(' + ((1 - o) * (p > b ? -24 : 24)) + 'px)';
            s.classList.toggle('on', o > 0.01);
            s.inert = o < 0.5;
        }
        // o véu abre conforme os fios se aproximam
        veil.style.opacity = 1 - 0.45 * seg(p, 0.2, 0.7);
        var join = seg(p, 0, 0.62), green = seg(p, 0.55, 1);
        for (var k = 0; k < 3; k++) strands[k].el.style.strokeDashoffset = strands[k].len * (1 - join);
        strands[3].el.style.strokeDashoffset = strands[3].len * (1 - green);
        num.textContent = Math.round(p * 100);
        hint.classList.toggle('gone', p > 0.04);
    }

    function seek(p, instant) {
        if (!duration) { readDuration(); if (!duration) return false; }
        var t = p * (duration - 0.05);
        if (instant || reduced) shown = t;
        else {
            shown = shown < 0 ? t : shown + (t - shown) * 0.22;
            if (Math.abs(t - shown) < 0.004) shown = t;
        }
        if (Math.abs(video.currentTime - shown) > 0.008) video.currentTime = shown;
        return Math.abs(t - shown) > 0.004;
    }

    var ticking = false;
    function frame() {
        ticking = false;
        paint(target);
        if (seek(target, false)) request();
    }
    function request() {
        if (document.hidden) { paint(target); seek(target, true); return; } // abas ocultas não entregam rAF
        if (!ticking) { ticking = true; requestAnimationFrame(frame); }
    }
    function onScroll() { target = progress(); request(); }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    video.addEventListener('loadeddata', onScroll);
    onScroll();

    /* ---------- entrada do hero ---------- */
    var introItems = $$('[data-intro]', hero);
    if (motion) {
        gsap.fromTo(introItems,
            { opacity: 0, y: 24 },
            { opacity: 1, y: 0, duration: 0.9, ease: EASE, stagger: 0.08, delay: 0.1, clearProps: 'transform' });
    }
    root.classList.add('intro-done');

    /* ---------- títulos palavra por palavra ---------- */
    function split(el) {
        var text = el.textContent.replace(/\s+/g, ' ').trim();
        var sr = document.createElement('span');
        sr.className = 'sr-only';
        sr.textContent = text;
        var vis = document.createElement('span');
        vis.setAttribute('aria-hidden', 'true');
        text.split(' ').forEach(function (word, i) {
            if (i) vis.appendChild(document.createTextNode(' '));
            var w = document.createElement('span');
            w.className = 'w';
            w.textContent = word;
            vis.appendChild(w);
        });
        el.textContent = '';
        el.appendChild(sr);
        el.appendChild(vis);
        el.classList.add('split');
        return $$('.w', vis);
    }

    var splitHeads = $$('[data-split]');
    var headWords = new Map();
    if (motion) {
        splitHeads.forEach(function (h) {
            var words = split(h);
            gsap.set(words, { opacity: 0, y: '0.5em' });
            headWords.set(h, words);
        });
    }

    /* ---------- revelações ---------- */
    var reveals = $$('[data-reveal]');
    if (!('IntersectionObserver' in window)) {
        reveals.forEach(function (el) { el.classList.add('in'); });
        headWords.forEach(function (words) { gsap.set(words, { opacity: 1, y: 0 }); });
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) return;
                io.unobserve(en.target);
                var words = headWords.get(en.target);
                if (words) gsap.to(words, { opacity: 1, y: 0, duration: 0.7, ease: EASE, stagger: 0.04 });
                else en.target.classList.add('in');
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });
        reveals.forEach(function (el) { io.observe(el); });
        headWords.forEach(function (words, h) { io.observe(h); });
    }

    /* ---------- frase de impacto: uma palavra por vez ---------- */
    var tagline = $('tagline');
    var tagWords = split(tagline);
    if (motion) {
        var lit = 0;
        ScrollTrigger.create({
            trigger: tagline, start: 'top 78%', end: 'bottom 48%',
            onUpdate: function (self) {
                var n = Math.round(self.progress * tagWords.length);
                while (lit < n) tagWords[lit++].classList.add('on');
            }
        });
    } else {
        tagWords.forEach(function (w) { w.classList.add('on'); });
    }

    /* ---------- paralaxe das imagens de solução ---------- */
    if (motion) {
        $$('[data-parallax]').forEach(function (img) {
            gsap.fromTo(img, { yPercent: -5 }, {
                yPercent: 5, ease: 'none',
                scrollTrigger: { trigger: img.parentNode, start: 'top bottom', end: 'bottom top', scrub: true }
            });
        });
    }

    /* ---------- medidas e limpeza ---------- */
    if (hasGsap) {
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { ScrollTrigger.refresh(); });
        window.addEventListener('load', function () { ScrollTrigger.refresh(); onScroll(); });
        window.addEventListener('pagehide', function (e) {
            if (e.persisted) return;
            if (lenis) { gsap.ticker.remove(lenisRaf); lenis.destroy(); }
            ScrollTrigger.getAll().forEach(function (t) { t.kill(); });
        });
    }
})();
