/* Observe YouTube playback failures without altering the player or its UI. */
(function () {
  'use strict';

  var iframe = document.querySelector('.hero__video--youtube iframe');
  if (!iframe) return;

  var attached = false;
  function attachPlayer() {
    if (attached || !window.YT || typeof window.YT.Player !== 'function') return;
    attached = true;
    try {
      new window.YT.Player(iframe, {
        events: {
          onAutoplayBlocked: function () {
            console.warn('Homepage YouTube video autoplay was blocked by the browser.');
          },
          onError: function (event) {
            console.warn('Homepage YouTube video could not play. YouTube error code:', event.data);
          },
        },
      });
    } catch (error) {
      console.warn('Homepage YouTube playback diagnostics could not be started.');
    }
  }

  if (window.YT && typeof window.YT.Player === 'function') {
    attachPlayer();
    return;
  }

  var previousReady = window.onYouTubeIframeAPIReady;
  window.onYouTubeIframeAPIReady = function () {
    try {
      if (typeof previousReady === 'function') previousReady();
    } finally {
      attachPlayer();
    }
  };

  var apiUrl = 'https://www.youtube.com/iframe_api';
  if (!document.querySelector('script[src="' + apiUrl + '"]')) {
    var script = document.createElement('script');
    script.src = apiUrl;
    script.async = true;
    script.onerror = function () {
      console.warn('Homepage YouTube playback diagnostics could not load.');
    };
    document.head.appendChild(script);
  }
})();
