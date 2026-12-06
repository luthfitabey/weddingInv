(function () {
    const navigation = document.querySelector('.public-navbar');
    const video = document.querySelector('.hero-video');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const saveData = navigator.connection && navigator.connection.saveData;
    const smallScreen = window.matchMedia('(max-width: 767px)').matches;

    function updateNavigation() {
        if (navigation) navigation.classList.toggle('is-scrolled', window.scrollY > 24);
    }

    updateNavigation();
    window.addEventListener('scroll', updateNavigation, { passive: true });

    if (video && !reducedMotion && !saveData && !smallScreen && video.dataset.src) {
        video.addEventListener('playing', function () {
            video.classList.add('is-playing');
        }, { once: true });
        video.addEventListener('error', function () {
            video.classList.add('video-unavailable');
        }, { once: true });
        const source = document.createElement('source');
        source.src = video.dataset.src;
        source.type = 'video/mp4';
        video.appendChild(source);
        video.load();
        const playback = video.play();
        if (playback && typeof playback.catch === 'function') {
            playback.catch(function () {
                video.classList.add('video-unavailable');
            });
        }
    }

    if (!reducedMotion && 'IntersectionObserver' in window) {
        document.body.classList.add('reveal-enabled');
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12 });
        document.querySelectorAll('[data-reveal]').forEach(function (element) {
            observer.observe(element);
        });
    }
}());
