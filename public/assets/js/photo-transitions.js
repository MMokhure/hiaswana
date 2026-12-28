/**
 * Photo transitions for the slideshows, drawn with WebGL.
 * Shaders are from gl-transitions (https://gl-transitions.com), MIT License,
 * Copyright (c) 2017-present gl-transitions contributors,
 * with our settings, except where marked as ours.
 */
(() => {
  const SHADERS = [
    // reededGlass, by Gaëtan Renaudeau
    { name: 'reededGlass', time: 1900, code: `
const float paneWidth = 0.55;
const float ribs = 20.0;
const float strength = 1.0;
const float shine = 0.4;
const float AA = 0.002;
const float SHADOW = 0.03;
vec2 mirror(vec2 v) {
  return 1.0 - abs(1.0 - mod(v, 2.0));
}
vec4 behind(float x, float y, float cut, float soft) {
  vec2 p = mirror(vec2(x, y));
  return mix(getToColor(p), getFromColor(p), smoothstep(cut - soft, cut + soft, x));
}
vec4 transition(vec2 uv) {
  float pw = clamp(paneWidth, 0.05, 1.0);
  float t = mix(progress, progress * progress * (3.0 - 2.0 * progress), 0.6);
  float margin = SHADOW / ratio + 0.005;
  float left = mix(-pw - margin, 1.0 + margin, t);
  float right = left + pw;
  float cut = left + 0.5 * pw;
  float x = uv.x;
  float rw = pw / max(floor(pw * ribs + 0.5), 1.0);
  float r = (x - left) / rw;
  float u = 2.0 * fract(r) - 1.0;
  float bend = rw * strength * (0.5 * u + 1.6 * u * sqrt(1.0 - 0.6 * u * u));
  float soft = 0.5 * rw;
  float disp = 0.012 * strength;
  vec4 g = behind(x - bend, uv.y, cut, soft);
  vec4 c = vec4(
    behind(x - bend * (1.0 + disp), uv.y, cut, soft).r,
    g.g,
    behind(x - bend * (1.0 - disp), uv.y, cut, soft).b,
    g.a
  );
  float seam = smoothstep(0.82, 1.0, abs(u));
  float hl = (u + 0.45) / 0.16;
  float rim = 1.0 - smoothstep(0.0, 0.006, min(x - left, right - x) * ratio);
  vec3 lit = c.rgb * (1.0 - shine * (0.08 * u + 0.45 * seam + 0.4 * rim));
  lit += shine * (0.22 * exp(-hl * hl) + 0.05) * c.a;
  c.rgb = mix(lit, vec3(0.93, 0.96, 0.97) * c.a, 0.05 * shine);
  float inside = smoothstep(left - AA, left + AA, x) * (1.0 - smoothstep(right - AA, right + AA, x));
  vec4 clear = x < cut ? getToColor(uv) : getFromColor(uv);
  float shadow = 0.2 * shine * smoothstep(right - AA, right + AA, x) * (1.0 - smoothstep(0.0, SHADOW, (x - right) * ratio));
  clear.rgb *= 1.0 - shadow;
  return mix(clear, c, inside);
}
` },
    // lensPush, by Gaëtan Renaudeau
    { name: 'lensPush', time: 1500, code: `
const vec2 direction = vec2(-1.0, 0.0);
const float strength = 0.55;
const float fringe = 0.5;
const float blur = 0.35;
const int SAMPLES = 24;
float hash(vec2 p) {
  vec3 p3 = fract(vec3(p.xyx) * vec3(0.1031, 0.1030, 0.0973));
  p3 += dot(p3, p3.yzx + 33.33);
  return fract((p3.x + p3.y) * p3.z);
}
vec2 mirror(vec2 v) {
  return 1.0 - abs(1.0 - mod(v, 2.0));
}
vec4 strip(vec2 q, vec2 d) {
  if (q.x >= 0.0 && q.x <= 1.0 && q.y >= 0.0 && q.y <= 1.0) {
    return getFromColor(q);
  }
  return getToColor(mirror(q + d));
}
vec4 transition(vec2 uv) {
  vec2 ad = abs(direction);
  vec2 d = sign(direction) * step(0.4142 * max(ad.x, ad.y), ad);
  if (dot(d, d) == 0.0) d = vec2(-1.0, 0.0);
  float p = progress;
  float pos = p * p * p * (p * (p * 6.0 - 15.0) + 10.0);
  float speed = 30.0 * p * p * (1.0 - p) * (1.0 - p) / 1.875;
  float len = clamp(blur, 0.0, 1.0) * 0.25 * speed;
  float h = 1.0 - abs(2.0 * p - 1.0);
  float hs = h * h * (3.0 - 2.0 * h);
  float k = clamp(strength, 0.0, 1.0) * 0.75 * hs;
  float ca = clamp(fringe, 0.0, 1.0) * 0.06 * hs;
  vec2 aspect = vec2(ratio, 1.0);
  float r = length((uv - 0.5) * aspect) / length(0.5 * aspect);
  float r2 = r * r;
  float jitter = hash(uv * aspect * 731.0);
  vec3 col = vec3(0.0);
  vec3 wsum = vec3(0.0);
  float alpha = 0.0;
  for (int i = 0; i < SAMPLES; i++) {
    float t = (float(i) + 0.5) / float(SAMPLES);
    vec3 w = vec3(t, 1.0 - abs(2.0 * t - 1.0), 1.0 - t);
    vec2 q = 0.5 + (uv - 0.5) * (1.0 - k + k * r2) * (1.0 - ca * (1.0 - t) * r2);
    float b = fract((float(i) * 7.0 + jitter) / float(SAMPLES)) - 0.5;
    vec4 c = strip(q - d * clamp(pos + len * b, 0.0, 1.0), d);
    col += w * c.rgb * c.a;
    wsum += w * c.a;
    alpha += c.a;
  }
  col /= max(wsum, vec3(1e-5));
  col *= 1.0 - 0.45 * k * r2;
  return vec4(col, alpha / float(SAMPLES));
}
` },
    // slantReveal, ours: a slanted edge crosses the frame while both photos drift behind it
    { name: 'slantReveal', time: 1500, code: `
vec4 transition(vec2 p) {
  float slant = .22 / ratio;
  float edge = mix(1. + slant, -slant, progress) + slant * (p.y * 2. - 1.) * .5;
  float d = p.x - edge;
  vec2 a = vec2(p.x * .82 + .18 * progress, (p.y - .5) * .82 + .5);
  a = mix(p, a, smoothstep(0., .25, progress));
  vec2 b = (p - .5) * mix(.8, 1., progress) + .5 + vec2(.1 * (1. - progress), 0.);
  vec4 old = getFromColor(a);
  old.rgb *= 1. - .55 * progress - .35 * exp(d * 14.) * step(d, 0.);
  return mix(old, getToColor(b), smoothstep(-.0012, .0012, d));
}
` },
    // crossZoom, by rectalogic
    { name: 'crossZoom', time: 1500, code: `
const float strength = 0.35;
const float PI = 3.141592653589793;
float Linear_ease(in float begin, in float change, in float duration, in float time) {
    return change * time / duration + begin;
}
float Exponential_easeInOut(in float begin, in float change, in float duration, in float time) {
    if (time == 0.0)
        return begin;
    else if (time == duration)
        return begin + change;
    time = time / (duration / 2.0);
    if (time < 1.0)
        return change / 2.0 * pow(2.0, 10.0 * (time - 1.0)) + begin;
    return change / 2.0 * (-pow(2.0, -10.0 * (time - 1.0)) + 2.0) + begin;
}
float Sinusoidal_easeInOut(in float begin, in float change, in float duration, in float time) {
    return -change / 2.0 * (cos(PI * time / duration) - 1.0) + begin;
}
float rand (vec2 co) {
  return fract(sin(dot(co.xy ,vec2(12.9898,78.233))) * 43758.5453);
}
vec4 crossFade(in vec2 uv, in float dissolve) {
    return mix(getFromColor(uv), getToColor(uv), dissolve);
}
vec4 transition(vec2 uv) {
    vec2 texCoord = uv.xy / vec2(1.0).xy;
    vec2 center = vec2(Linear_ease(0.25, 0.5, 1.0, progress), 0.5);
    float dissolve = Exponential_easeInOut(0.0, 1.0, 1.0, progress);
    float strength = Sinusoidal_easeInOut(0.0, strength, 0.5, progress);
    vec4 color = vec4(0.0);
    float total = 0.0;
    vec2 toCenter = center - texCoord;
    /* randomize the lookup values to hide the fixed number of samples */
    float offset = rand(uv);
    for (float t = 0.0; t <= 40.0; t++) {
        float percent = (t + offset) / 40.0;
        float weight = 4.0 * (percent - percent * percent);
        color += crossFade(texCoord + toCenter * percent * strength, dissolve) * weight;
        total += weight;
    }
    return color / total;
}
` },
    // softIris, ours: the next photo opens from the middle right with a soft edge and settles
    { name: 'softIris', time: 1600, code: `
vec4 transition(vec2 p) {
  vec2 c = vec2(.68, .55);
  float r = length((p - c) * vec2(ratio, 1.));
  float reach = length(vec2(.68 * ratio, .55)) + .35;
  float m = 1. - smoothstep(progress * reach - .35, progress * reach, r);
  vec4 a = getFromColor((p - c) * (1. - .12 * progress) + c);
  vec4 b = getToColor((p - c) * mix(.8, 1., progress) + c);
  return mix(a, b, m);
}
` },
  ];

  const VERTEX = 'attribute vec2 p; varying vec2 uv; void main() { uv = p * .5 + .5; gl_Position = vec4(p, 0., 1.); }';
  const HEAD = `precision highp float;
varying vec2 uv; uniform sampler2D from, to; uniform float progress, ratio;
vec4 getFromColor(vec2 p) { return texture2D(from, p); }
vec4 getToColor(vec2 p) { return texture2D(to, p); }
`;
  const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - ((-2 * t + 2) ** 3) / 2);

  /** Draws a photo or video exactly as the page shows it: cropped to cover, zoom included. */
  const snapshot = (media, frame, width, height) => {
    const mediaWidth = media.naturalWidth || media.videoWidth;
    const mediaHeight = media.naturalHeight || media.videoHeight;
    const ready = media.tagName === 'VIDEO' ? media.readyState >= 2 : media.complete;
    if (!ready || !mediaWidth) return null;
    const outer = frame.getBoundingClientRect();
    const box = media.getBoundingClientRect();
    const unit = width / outer.width;
    const [left, top, w, h] = [box.left - outer.left, box.top - outer.top, box.width, box.height].map((v) => v * unit);
    const scale = Math.max(w / mediaWidth, h / mediaHeight);
    const [px, py] = getComputedStyle(media).objectPosition.split(' ').map((v) => parseFloat(v) / 100);
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    canvas.getContext('2d').drawImage(media, left + (w - mediaWidth * scale) * px, top + (h - mediaHeight * scale) * py, mediaWidth * scale, mediaHeight * scale);
    return canvas;
  };

  /**
   * Transitions for one slideshow frame, a different one each time.
   * Returns null where WebGL is missing; the slideshow then simply fades.
   */
  window.photoTransitions = (frame) => {
    const canvas = document.createElement('canvas');
    const gl = canvas.getContext('webgl', { alpha: false, antialias: false });
    if (!gl) return null;
    canvas.className = 'show-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    frame.append(canvas);
    gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    gl.enableVertexAttribArray(0);
    gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
    const textures = [0, 1].map((unit) => {
      gl.activeTexture(gl.TEXTURE0 + unit);
      gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
      [[gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE], [gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR]]
        .forEach(([key, value]) => gl.texParameteri(gl.TEXTURE_2D, key, value));
      return gl.TEXTURE0 + unit;
    });

    const build = (shader) => {
      const program = gl.createProgram();
      [[gl.VERTEX_SHADER, VERTEX], [gl.FRAGMENT_SHADER, `${HEAD}${shader.code}\nvoid main() { gl_FragColor = transition(uv); }`]].forEach(([type, source]) => {
        const part = gl.createShader(type);
        gl.shaderSource(part, source);
        gl.compileShader(part);
        gl.attachShader(program, part);
      });
      gl.bindAttribLocation(program, 0, 'p');
      gl.linkProgram(program);
      if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        console.warn(`Transition ${shader.name} is not available`, gl.getProgramInfoLog(program));
        return null;
      }
      const at = Object.fromEntries(['from', 'to', 'progress', 'ratio'].map((n) => [n, gl.getUniformLocation(program, n)]));
      return { program, at, time: shader.time, name: shader.name };
    };
    const built = [];
    const get = (i) => (built[i] === undefined ? (built[i] = build(SHADERS[i])) : built[i]);
    const idle = window.requestIdleCallback || ((f) => setTimeout(f, 200));
    const prepare = (i) => idle(() => get(i % SHADERS.length));
    let turn = 0;
    let quality = 1; // lowered on slow computers, down to 0: plain fades
    let request = 0;
    let finish = null;
    prepare(0);

    const stop = () => {
      cancelAnimationFrame(request);
      canvas.classList.remove('is-on');
      const done = finish;
      finish = null;
      if (done) done();
    };

    /** Starts the next transition. Returns false when it cannot run, so the caller can fade. */
    const play = (fromMedia, toMedia, done) => {
      stop();
      if (!quality || gl.isContextLost()) return false;
      const shader = get(turn % SHADERS.length);
      turn += 1;
      prepare(turn);
      if (!shader) return false;
      const size = frame.getBoundingClientRect();
      const density = Math.min(window.devicePixelRatio || 1, 1.5, 1920 / size.width) * quality;
      canvas.width = Math.round(size.width * density);
      canvas.height = Math.round(size.height * density);
      try {
        const shots = [fromMedia, toMedia].map((m) => snapshot(m, frame, canvas.width, canvas.height));
        if (!shots[0] || !shots[1]) return false;
        shots.forEach((shot, unit) => {
          gl.activeTexture(textures[unit]);
          gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGB, gl.RGB, gl.UNSIGNED_BYTE, shot);
        });
      } catch (e) {
        return false; // a photo from another website, which browsers do not let us read
      }
      gl.viewport(0, 0, canvas.width, canvas.height);
      gl.useProgram(shader.program);
      gl.uniform1i(shader.at.from, 0);
      gl.uniform1i(shader.at.to, 1);
      gl.uniform1f(shader.at.ratio, canvas.width / canvas.height);
      canvas.dataset.effect = shader.name;
      finish = done;
      let start = 0;
      let last = 0;
      let frames = 0;
      let longest = 0;
      const draw = (now) => {
        start = start || now;
        longest = Math.max(longest, last && now - last);
        last = now;
        frames += 1;
        const t = Math.min((now - start) / shader.time, 1);
        gl.uniform1f(shader.at.progress, ease(t));
        gl.drawArrays(gl.TRIANGLES, 0, 3);
        if (t < 1) request = requestAnimationFrame(draw);
        else {
          // Under 15 frames a second; one long gap only means the tab was hidden
          if (frames < shader.time / 66 && longest < 700) quality = quality === 1 ? 0.5 : 0;
          stop();
        }
      };
      draw(performance.now());
      canvas.classList.add('is-on');
      return true;
    };
    return { play, stop };
  };
})();
