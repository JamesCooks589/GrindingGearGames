require.config({ baseUrl: '/js' });

require(['gear-scene'], function (gearScene) {
  'use strict';

  var canvas = document.querySelector('[data-gears]');
  if (canvas) {
    gearScene.start(canvas);
  }
});
