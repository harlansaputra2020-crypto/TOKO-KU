/* Generator barcode Code 128 (set B) -> SVG. Tanpa library eksternal. */
(function (global) {
  var P = [
    "212222","222122","222221","121223","121322","131222","122213","122312","132212","221213",
    "221312","231212","112232","122132","122231","113222","123122","123221","223211","221132",
    "221231","213212","223112","312131","311222","321122","321221","312212","322112","322211",
    "212123","212321","232121","111323","131123","131321","112313","132113","132311","211313",
    "231113","231311","112133","112331","132131","113123","113321","133121","313121","211331",
    "231131","213113","213311","213131","311123","311321","331121","312113","312311","332111",
    "314111","221411","431111","111224","111422","121124","121421","141122","141221","112214",
    "112412","122114","122411","142112","142211","241211","221114","413111","241112","134111",
    "111242","121142","121241","114212","124112","124211","411212","421112","421211","212141",
    "214121","412121","111143","111341","131141","114113","114311","411113","411311","113141",
    "114131","311141","411131","211412","211214","211232","2331112"
  ];

  function widths(text) {
    var codes = [104], sum = 104, i, v;
    for (i = 0; i < text.length; i++) {
      v = text.charCodeAt(i) - 32;
      if (v < 0 || v > 94) throw new Error("Karakter tidak didukung: " + text.charAt(i));
      codes.push(v);
      sum += v * (i + 1);
    }
    codes.push(sum % 103);
    codes.push(106);
    return codes.map(function (c) { return P[c]; }).join("");
  }

  function svg(text, opt) {
    opt = opt || {};
    var m = opt.module || 2, h = opt.height || 60, q = (opt.quiet || 10) * m;
    var w = widths(String(text)), x = q, bars = "", i, bw;
    for (i = 0; i < w.length; i++) {
      bw = Number(w.charAt(i)) * m;
      if (i % 2 === 0) bars += '<rect x="' + x + '" y="0" width="' + bw + '" height="' + h + '"/>';
      x += bw;
    }
    var total = x + q;
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + total + ' ' + h +
      '" role="img" aria-label="Barcode ' + String(text).replace(/[<>&"]/g, "") +
      '" style="width:100%;height:' + (opt.cssHeight || "52px") + '">' +
      '<rect width="' + total + '" height="' + h + '" fill="#fff"/><g fill="#000">' + bars + "</g></svg>";
  }

  global.Code128 = { widths: widths, svg: svg, patterns: P };
})(window);