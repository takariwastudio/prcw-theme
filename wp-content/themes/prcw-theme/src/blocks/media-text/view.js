const initPrcwMediaTextVideos = () => {
  const wraps = document.querySelectorAll(
    '.prcw-media-text__video-wrap--youtube[data-youtube-id]'
  );

  wraps.forEach((wrap) => {
    const youtubeId = wrap.getAttribute('data-youtube-id');
    if (!youtubeId || wrap.dataset.prcwVideoBound === '1') {
      return;
    }
    wrap.dataset.prcwVideoBound = '1';

    // Upgrade thumbnail to maxresdefault if available (naturalWidth > 120 avoids YouTube's 120x90 placeholder).
    const poster = wrap.querySelector('.prcw-media-text__video-poster');
    if (poster) {
      const hdUrl = `https://i.ytimg.com/vi/${encodeURIComponent(youtubeId)}/maxresdefault.jpg`;
      const probe = new Image();
      probe.onload = () => {
        if (probe.naturalWidth > 120) {
          poster.src = hdUrl;
        }
      };
      probe.src = hdUrl;
    }

    const trigger = wrap.querySelector('.prcw-media-text__video-trigger');
    if (!trigger) {
      return;
    }

    trigger.addEventListener('click', () => {
      const title =
        wrap.getAttribute('data-video-title') || 'Puerto Rico Cocktail Week';
      const iframe = document.createElement('iframe');
      iframe.src = `https://www.youtube.com/embed/${encodeURIComponent(youtubeId)}?autoplay=1&rel=0&playsinline=1`;
      iframe.title = title;
      iframe.allow =
        'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
      iframe.referrerPolicy = 'strict-origin-when-cross-origin';
      iframe.allowFullscreen = true;
      iframe.setAttribute('frameborder', '0');

      wrap.innerHTML = '';
      wrap.appendChild(iframe);
      wrap.classList.add('prcw-media-text__video-wrap--playing');
    });
  });
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initPrcwMediaTextVideos);
} else {
  initPrcwMediaTextVideos();
}
