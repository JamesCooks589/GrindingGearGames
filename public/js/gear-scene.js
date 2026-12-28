define(['gear-train', 'gear-shader'], function (gearTrain, shaders) {
  'use strict';

  var PARTS = [
    { teeth: 34, x: 0, y: 0 },
    { teeth: 13, meshes: 0, at: 2.62 },
    { teeth: 22, meshes: 1, at: 1.35 },
    { teeth: 16, meshes: 0, at: 0.62 },
    { teeth: 18, meshes: 0, at: -2.35 },
    { teeth: 52, axle: 1 },
    { teeth: 46, axle: 3 }
  ];

  var IDLE_SPEED = 0.05;      // radians a second for the driver
  var TURN_PER_PIXEL = 0.0011; // extra turn from scrolling
  var MAX_PIXEL_RATIO = 1.5;

  function compile(gl, type, source) {
    var shader = gl.createShader(type);
    gl.shaderSource(shader, source);
    gl.compileShader(shader);
    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
      throw new Error(gl.getShaderInfoLog(shader));
    }
    return shader;
  }

  function createProgram(gl, gearCount) {
    var program = gl.createProgram();
    gl.attachShader(program, compile(gl, gl.VERTEX_SHADER, shaders.vertex));
    gl.attachShader(program, compile(gl, gl.FRAGMENT_SHADER, shaders.fragment(gearCount)));
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
      throw new Error(gl.getProgramInfoLog(program));
    }
    return program;
  }

  function start(canvas) {
    // Without WebGL the CSS background behind the canvas is what shows.
    var gl = canvas.getContext('webgl', { alpha: false, antialias: false });
    if (!gl) {
      return;
    }

    var gears = gearTrain.build(PARTS);
    var program = createProgram(gl, gears.length);
    var uniforms = {};
    ['uResolution', 'uOrigin', 'uScale', 'uPointer', 'uGears', 'uTurns'].forEach(function (name) {
      uniforms[name] = gl.getUniformLocation(program, name);
    });

    gl.useProgram(program);
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    // One triangle big enough to cover the screen.
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    var position = gl.getAttribLocation(program, 'position');
    gl.enableVertexAttribArray(position);
    gl.vertexAttribPointer(position, 2, gl.FLOAT, false, 0, 0);

    gl.uniform4fv(uniforms.uGears, gears.reduce(function (all, gear) {
      return all.concat(gear.x, gear.y, gear.radius, gear.teeth);
    }, []));

    var stillness = window.matchMedia('(prefers-reduced-motion: reduce)');
    var view = { x: 0.72, y: 0.44, scale: 1.75 };
    var pointer = { x: 9, y: 9 };
    var target = { x: 9, y: 9 };
    var idleTurn = 0;
    var scrollTurn = window.scrollY * TURN_PER_PIXEL;
    var lastTime = null;
    var visible = true;
    var frame = null;

    function resize() {
      var ratio = Math.min(window.devicePixelRatio || 1, MAX_PIXEL_RATIO);
      canvas.width = Math.round(canvas.clientWidth * ratio);
      canvas.height = Math.round(canvas.clientHeight * ratio);
      // On tall screens the text sits low, so the gears move up out of its way.
      view = canvas.clientWidth < canvas.clientHeight
        ? { x: 0.7, y: 0.7, scale: 2.5 }
        : { x: 0.72, y: 0.44, scale: 1.75 };
      gl.viewport(0, 0, canvas.width, canvas.height);
      gl.uniform2f(uniforms.uResolution, canvas.width, canvas.height);
      gl.uniform2f(uniforms.uOrigin, view.x, view.y);
      gl.uniform1f(uniforms.uScale, view.scale);
      request();
    }

    function draw(time) {
      frame = null;
      var elapsed = lastTime === null ? 0 : Math.min((time - lastTime) / 1000, 0.1);
      lastTime = time;

      if (!stillness.matches) {
        var ease = 1 - Math.exp(-elapsed * 6);
        idleTurn += elapsed * IDLE_SPEED;
        scrollTurn += (window.scrollY * TURN_PER_PIXEL - scrollTurn) * ease;
        pointer.x += (target.x - pointer.x) * ease;
        pointer.y += (target.y - pointer.y) * ease;
      }

      var turns = gearTrain.angles(gears, idleTurn + scrollTurn);
      gl.uniform2fv(uniforms.uTurns, gears.reduce(function (all, gear, i) {
        return all.concat(turns[i], gear.layer);
      }, []));
      gl.uniform2f(uniforms.uPointer, pointer.x, pointer.y);
      gl.drawArrays(gl.TRIANGLES, 0, 3);

      if (!stillness.matches) {
        request();
      }
    }

    function request() {
      if (frame === null && visible) {
        frame = window.requestAnimationFrame(draw);
      }
    }

    canvas.parentElement.addEventListener('pointermove', function (event) {
      var box = canvas.getBoundingClientRect();
      target.x = ((event.clientX - box.left) / box.width - view.x) * (box.width / box.height) * view.scale;
      target.y = (1 - (event.clientY - box.top) / box.height - view.y) * view.scale;
    });

    // Don't spend battery on gears nobody can see.
    new IntersectionObserver(function (entries) {
      visible = entries[entries.length - 1].isIntersecting;
      lastTime = null;
      request();
    }).observe(canvas);

    canvas.addEventListener('webglcontextlost', function () {
      visible = false;
      canvas.hidden = true;
    });

    stillness.addEventListener('change', request);
    new ResizeObserver(resize).observe(canvas);
    resize();
  }

  return { start: start };
});
