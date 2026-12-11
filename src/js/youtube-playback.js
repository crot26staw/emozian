let apiReady;

function loadPlayerAPI() {
  if (window.YT?.Player) return Promise.resolve(window.YT);
  if (!apiReady) {
    apiReady = new Promise((resolve, reject) => {
      const previous = window.onYouTubeIframeAPIReady;
      window.onYouTubeIframeAPIReady = () => {
        resolve(window.YT);
        previous?.();
      };
      const script = document.createElement('script');
      script.src = 'https://www.youtube.com/iframe_api';
      script.onerror = reject;
      document.head.append(script);
    });
  }
  return apiReady;
}

export function initYouTubePlayback(frame) {
  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  let visible = false;
  let connecting = false;
  let player;

  function sync() {
    if (!player) return;
    if (visible && !document.hidden && !reduced.matches) {
      player.mute();
      player.playVideo();
    } else {
      player.pauseVideo();
    }
  }

  new IntersectionObserver(([entry]) => {
    visible = entry.intersectionRatio >= 0.5;
    if (visible && !connecting) {
      connecting = true;
      loadPlayerAPI().then(YT => {
        new YT.Player(frame, {
          events: {
            onReady(event) {
              player = event.target;
              sync();
            },
          },
        });
      }).catch(() => {
        // The embedded player still supports manual playback if the API is unavailable.
      });
    }
    sync();
  }, { threshold: 0.5 }).observe(frame);
  reduced.addEventListener('change', sync);
  document.addEventListener('visibilitychange', sync);
}
