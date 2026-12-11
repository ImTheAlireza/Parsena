/**
 * Offline SVG Barcode (Code 128B) & QR Code (ISO/IEC 18004, ECC-M) generator.
 * Zero external dependencies — crisp vector output for thermal & A4 printers.
 */
(function (global) {
  'use strict';

  /* ==================== Persian Digit Normalization ==================== */
  function toAsciiDigits(str) {
    return String(str == null ? '' : str)
      .replace(/[۰-۹]/g, ch => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(ch)))
      .replace(/[٠-٩]/g, ch => String('٠١٢٣٤٥٦٧٨٩'.indexOf(ch)));
  }

  function escAttr(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/"/g, '&quot;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
  }

  /* ==================== Code 128B Barcode ==================== */
  // Standard Code 128 bar/space module widths (indices 0..106)
  const CODE128_PATTERNS = [
    '212222','222122','222221','121223','121322','131222','122213','122312','132212','221213',
    '221312','231212','112232','122132','122231','113222','123122','123221','223211','221132',
    '221231','213212','223112','312131','311222','321122','321221','312212','322112','322211',
    '212123','212321','232121','111323','131123','131321','112313','132113','132311','211313',
    '231113','231311','112133','112331','132131','113123','113321','133121','313121','211331',
    '231131','213113','213311','213131','311123','311321','331121','312113','312311','332111',
    '314111','221411','431111','111224','111422','121124','121421','141122','141221','112214',
    '112412','122114','122411','142112','142211','241211','221114','413111','241112','134111',
    '111242','121142','121241','114212','124112','124211','411212','421112','421211','212141',
    '214121','412121','111143','111341','131141','114113','114311','411113','411311','113141',
    '114131','311141','411131','211412','211214','211232','2331112'
  ];

  function encodeCode128B(rawText) {
    const clean = toAsciiDigits(rawText).replace(/[^\x20-\x7E]/g, '').trim();
    if (!clean) return null;

    const codes = [104]; // Start Code B
    let checksum = 104;
    for (let i = 0; i < clean.length; i++) {
      const code = clean.charCodeAt(i) - 32;
      codes.push(code);
      checksum += code * (i + 1);
    }
    codes.push(checksum % 103);
    codes.push(106); // Stop

    const modules = [];
    for (let c = 0; c < codes.length; c++) {
      const pat = CODE128_PATTERNS[codes[c]];
      for (let j = 0; j < pat.length; j++) {
        modules.push(parseInt(pat[j], 10));
      }
    }
    return { clean, modules };
  }

  function renderBarcodeSVG(text, opts) {
    const o = Object.assign({
      height: 42,
      barWidth: 1.6,
      quietZone: 8,
      color: '#000000',
      showText: true,
      displayText: null,
      fontSize: 11,
      className: 'rh-barcode-svg'
    }, opts || {});

    const encoded = encodeCode128B(text);
    if (!encoded) return '';

    const totalModules = encoded.modules.reduce((acc, v) => acc + v, 0);
    const qz = o.quietZone;
    const w = Math.ceil((totalModules + qz * 2) * o.barWidth);
    const textH = o.showText ? (o.fontSize + 5) : 0;
    const h = o.height + textH;

    let x = qz * o.barWidth;
    const rects = [];
    for (let i = 0; i < encoded.modules.length; i++) {
      const mw = encoded.modules[i] * o.barWidth;
      if (i % 2 === 0) {
        rects.push(`<rect x="${x.toFixed(2)}" y="0" width="${mw.toFixed(2)}" height="${o.height}" />`);
      }
      x += mw;
    }

    const label = o.displayText != null ? String(o.displayText) : encoded.clean;
    const textEl = o.showText
      ? `<text x="${(w / 2).toFixed(2)}" y="${(o.height + o.fontSize + 2).toFixed(2)}" text-anchor="middle" font-family="Vazirmatn,Tahoma,monospace" font-size="${o.fontSize}" font-weight="700" fill="${escAttr(o.color)}" direction="ltr">${escAttr(label)}</text>`
      : '';

    return `<svg class="${escAttr(o.className)}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${w} ${h}" width="100%" height="${h}" preserveAspectRatio="xMidYMid meet" role="img" aria-label="${escAttr(label)}"><g fill="${escAttr(o.color)}">${rects.join('')}</g>${textEl}</svg>`;
  }

  /* ==================== QR Code (ISO/IEC 18004, Byte Mode, ECC-M) ==================== */
  // GF(256) with primitive polynomial 0x11d
  const GF_EXP = new Uint8Array(512);
  const GF_LOG = new Uint8Array(256);
  (function initGF() {
    let x = 1;
    for (let i = 0; i < 255; i++) {
      GF_EXP[i] = x;
      GF_LOG[x] = i;
      x <<= 1;
      if (x & 0x100) x ^= 0x11d;
    }
    for (let i = 255; i < 512; i++) {
      GF_EXP[i] = GF_EXP[i - 255];
    }
  })();

  function gfMul(a, b) {
    if (a === 0 || b === 0) return 0;
    return GF_EXP[GF_LOG[a] + GF_LOG[b]];
  }

  function rsGeneratorPoly(degree) {
    let poly = [1];
    for (let i = 0; i < degree; i++) {
      const next = new Array(poly.length + 1).fill(0);
      const factor = GF_EXP[i];
      for (let j = 0; j < poly.length; j++) {
        next[j] ^= poly[j];
        next[j + 1] ^= gfMul(poly[j], factor);
      }
      poly = next;
    }
    return poly;
  }

  function rsEncode(data, ecLen) {
    const gen = rsGeneratorPoly(ecLen);
    const msg = new Uint8Array(data.length + ecLen);
    msg.set(data);
    for (let i = 0; i < data.length; i++) {
      const coef = msg[i];
      if (coef !== 0) {
        for (let j = 0; j < gen.length; j++) {
          msg[i + j] ^= gfMul(gen[j], coef);
        }
      }
    }
    return msg.slice(data.length);
  }

  // Versions 1..10 at ECC Level M:
  // [totalCodewords, ecPerBlock, [[numBlocks, dataCodewordsPerBlock], ...], alignmentCoords]
  const QR_VERSIONS_M = [
    null,
    [26,  10, [[1, 16]], []],
    [44,  16, [[1, 28]], [6, 18]],
    [70,  26, [[1, 44]], [6, 22]],
    [100, 18, [[2, 32]], [6, 26]],
    [134, 24, [[2, 43]], [6, 30]],
    [172, 16, [[4, 27]], [6, 34]],
    [196, 18, [[4, 31]], [6, 22, 38]],
    [242, 22, [[2, 38], [2, 39]], [6, 24, 42]],
    [292, 22, [[3, 36], [2, 37]], [6, 26, 46]],
    [346, 26, [[4, 43], [1, 44]], [6, 28, 50]],
  ];

  // Format info strings for ECC Level M (indicator 00) and masks 0..7 (15 bits, MSB first)
  const FORMAT_BITS_M = [
    0x5412, 0x5125, 0x5e7c, 0x5b4b, 0x45f9, 0x40ce, 0x4f97, 0x4aa0
  ];

  // Version info strings (18 bits) for versions 7..10
  const VERSION_BITS = {
    7: 0x07c94,
    8: 0x085bc,
    9: 0x09a99,
    10: 0x0a4d3
  };

  function utf8Bytes(str) {
    if (typeof TextEncoder !== 'undefined') {
      return Array.from(new TextEncoder().encode(str));
    }
    const out = [];
    const s = unescape(encodeURIComponent(str));
    for (let i = 0; i < s.length; i++) out.push(s.charCodeAt(i));
    return out;
  }

  function buildQrMatrix(text) {
    const raw = String(text == null ? '' : text).trim();
    if (!raw) return null;

    let bytes = utf8Bytes(raw);
    if (bytes.length > 210) {
      bytes = bytes.slice(0, 210);
    }

    // Select smallest version V1..V10 that fits Byte mode payload
    let version = 0;
    let totalDataBytes = 0;
    for (let v = 1; v <= 10; v++) {
      const spec = QR_VERSIONS_M[v];
      const cap = spec[2].reduce((acc, grp) => acc + grp[0] * grp[1], 0);
      const countBits = v < 10 ? 8 : 16;
      const neededBits = 4 + countBits + bytes.length * 8;
      if (neededBits <= cap * 8) {
        version = v;
        totalDataBytes = cap;
        break;
      }
    }
    if (!version) return null;

    const spec = QR_VERSIONS_M[version];
    const ecPerBlock = spec[1];
    const groups = spec[2];
    const alignCoords = spec[3];

    // Bit buffer
    const bits = [];
    const pushBits = (val, len) => {
      for (let i = len - 1; i >= 0; i--) bits.push((val >>> i) & 1);
    };

    pushBits(0b0100, 4); // Byte mode
    pushBits(bytes.length, version < 10 ? 8 : 16);
    for (let i = 0; i < bytes.length; i++) pushBits(bytes[i], 8);

    const totalDataBits = totalDataBytes * 8;
    const termLen = Math.min(4, totalDataBits - bits.length);
    for (let i = 0; i < termLen; i++) bits.push(0);
    while (bits.length % 8 !== 0) bits.push(0);

    const dataCodewords = [];
    for (let i = 0; i < bits.length; i += 8) {
      let b = 0;
      for (let j = 0; j < 8; j++) b = (b << 1) | bits[i + j];
      dataCodewords.push(b);
    }
    const padBytes = [0xec, 0x11];
    let padIdx = 0;
    while (dataCodewords.length < totalDataBytes) {
      dataCodewords.push(padBytes[padIdx++ % 2]);
    }

    // Split into blocks & compute Reed-Solomon EC codewords
    const dataBlocks = [];
    const ecBlocks = [];
    let offset = 0;
    for (let g = 0; g < groups.length; g++) {
      const [numBlocks, blockDataLen] = groups[g];
      for (let b = 0; b < numBlocks; b++) {
        const blk = dataCodewords.slice(offset, offset + blockDataLen);
        offset += blockDataLen;
        dataBlocks.push(blk);
        ecBlocks.push(rsEncode(blk, ecPerBlock));
      }
    }

    // Interleave data codewords, then EC codewords
    const finalBytes = [];
    const maxDataLen = Math.max.apply(null, dataBlocks.map(b => b.length));
    for (let i = 0; i < maxDataLen; i++) {
      for (let b = 0; b < dataBlocks.length; b++) {
        if (i < dataBlocks[b].length) finalBytes.push(dataBlocks[b][i]);
      }
    }
    for (let i = 0; i < ecPerBlock; i++) {
      for (let b = 0; b < ecBlocks.length; b++) {
        finalBytes.push(ecBlocks[b][i]);
      }
    }

    // Initialize matrix
    const size = version * 4 + 17;
    const mat = Array.from({ length: size }, () => new Int8Array(size));
    const isFunc = Array.from({ length: size }, () => new Uint8Array(size));

    const setFunc = (r, c, dark) => {
      if (r < 0 || r >= size || c < 0 || c >= size) return;
      mat[r][c] = dark ? 1 : 0;
      isFunc[r][c] = 1;
    };

    // Finder patterns + separators
    const drawFinder = (r0, c0) => {
      for (let dr = -1; dr <= 7; dr++) {
        for (let dc = -1; dc <= 7; dc++) {
          const r = r0 + dr, c = c0 + dc;
          if (r < 0 || r >= size || c < 0 || c >= size) continue;
          const inOuter = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
          const isBorder = dr === 0 || dr === 6 || dc === 0 || dc === 6;
          const isCenter = dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4;
          setFunc(r, c, inOuter && (isBorder || isCenter));
        }
      }
    };
    drawFinder(0, 0);
    drawFinder(0, size - 7);
    drawFinder(size - 7, 0);

    // Alignment patterns
    for (let i = 0; i < alignCoords.length; i++) {
      for (let j = 0; j < alignCoords.length; j++) {
        const r0 = alignCoords[i], c0 = alignCoords[j];
        if (isFunc[r0][c0]) continue;
        for (let dr = -2; dr <= 2; dr++) {
          for (let dc = -2; dc <= 2; dc++) {
            const dist = Math.max(Math.abs(dr), Math.abs(dc));
            setFunc(r0 + dr, c0 + dc, dist === 2 || dist === 0);
          }
        }
      }
    }

    // Timing patterns
    for (let i = 8; i < size - 8; i++) {
      if (!isFunc[6][i]) setFunc(6, i, i % 2 === 0);
      if (!isFunc[i][6]) setFunc(i, 6, i % 2 === 0);
    }

    // Dark module + reserve format info areas
    setFunc(size - 8, 8, true);
    for (let i = 0; i < 9; i++) {
      if (i !== 6) {
        isFunc[8][i] = 1;
        isFunc[i][8] = 1;
      }
    }
    for (let i = 0; i < 8; i++) {
      isFunc[8][size - 1 - i] = 1;
      isFunc[size - 1 - i][8] = 1;
    }

    // Version info (V7+)
    if (version >= 7 && VERSION_BITS[version]) {
      const vBits = VERSION_BITS[version];
      for (let i = 0; i < 18; i++) {
        const bit = ((vBits >>> i) & 1) === 1;
        const r = Math.floor(i / 3);
        const c = size - 11 + (i % 3);
        setFunc(r, c, bit);
        setFunc(c, r, bit);
      }
    }

    // Place data + EC bits in zigzag columns
    const finalBits = [];
    for (let i = 0; i < finalBytes.length; i++) {
      for (let b = 7; b >= 0; b--) finalBits.push((finalBytes[i] >>> b) & 1);
    }
    let bitIdx = 0;
    let upward = true;
    for (let col = size - 1; col >= 1; col -= 2) {
      if (col === 6) col--;
      for (let step = 0; step < size; step++) {
        const row = upward ? (size - 1 - step) : step;
        for (let dc = 0; dc <= 1; dc++) {
          const c = col - dc;
          if (!isFunc[row][c]) {
            mat[row][c] = bitIdx < finalBits.length ? finalBits[bitIdx++] : 0;
          }
        }
      }
      upward = !upward;
    }

    // Evaluate masks 0..7 and choose lowest penalty
    const maskFn = [
      (r, c) => (r + c) % 2 === 0,
      (r)    => r % 2 === 0,
      (_, c) => c % 3 === 0,
      (r, c) => (r + c) % 3 === 0,
      (r, c) => (Math.floor(r / 2) + Math.floor(c / 3)) % 2 === 0,
      (r, c) => ((r * c) % 2) + ((r * c) % 3) === 0,
      (r, c) => (((r * c) % 2) + ((r * c) % 3)) % 2 === 0,
      (r, c) => (((r + c) % 2) + ((r * c) % 3)) % 2 === 0,
    ];

    const writeFormat = (grid, m) => {
      const f = FORMAT_BITS_M[m];
      for (let i = 0; i < 6; i++) grid[8][i] = (f >>> (14 - i)) & 1;
      grid[8][7] = (f >>> 8) & 1;
      grid[8][8] = (f >>> 7) & 1;
      grid[7][8] = (f >>> 6) & 1;
      for (let i = 0; i < 6; i++) grid[5 - i][8] = (f >>> (5 - i)) & 1;

      for (let i = 0; i < 8; i++) grid[8][size - 1 - i] = (f >>> i) & 1;
      for (let i = 0; i < 7; i++) grid[size - 7 + i][8] = (f >>> (14 - i)) & 1;
    };

    const scoreGrid = (grid) => {
      let pen = 0;
      let dark = 0;
      // Rule 1: adjacent runs
      for (let r = 0; r < size; r++) {
        let runH = 1, runV = 1;
        for (let c = 0; c < size; c++) {
          if (grid[r][c]) dark++;
          if (c > 0) {
            if (grid[r][c] === grid[r][c - 1]) runH++;
            else { if (runH >= 5) pen += 3 + (runH - 5); runH = 1; }
            if (grid[c][r] === grid[c - 1][r]) runV++;
            else { if (runV >= 5) pen += 3 + (runV - 5); runV = 1; }
          }
        }
        if (runH >= 5) pen += 3 + (runH - 5);
        if (runV >= 5) pen += 3 + (runV - 5);
      }
      // Rule 2: 2x2 blocks
      for (let r = 0; r < size - 1; r++) {
        for (let c = 0; c < size - 1; c++) {
          const v = grid[r][c];
          if (v === grid[r][c + 1] && v === grid[r + 1][c] && v === grid[r + 1][c + 1]) pen += 3;
        }
      }
      // Rule 4: balance
      const pct = Math.abs((dark * 100) / (size * size) - 50);
      pen += Math.floor(pct / 5) * 10;
      return pen;
    };

    let bestGrid = null;
    let bestScore = Infinity;
    for (let m = 0; m < 8; m++) {
      const grid = mat.map((row, r) => {
        const copy = new Int8Array(row);
        for (let c = 0; c < size; c++) {
          if (!isFunc[r][c] && maskFn[m](r, c)) copy[c] ^= 1;
        }
        return copy;
      });
      writeFormat(grid, m);
      const sc = scoreGrid(grid);
      if (sc < bestScore) {
        bestScore = sc;
        bestGrid = grid;
      }
    }
    return bestGrid;
  }

  function renderQrSVG(text, opts) {
    const o = Object.assign({
      size: 96,
      margin: 2,
      color: '#000000',
      background: '#ffffff',
      className: 'rh-qr-svg'
    }, opts || {});

    const grid = buildQrMatrix(text);
    if (!grid) return '';

    const n = grid.length;
    const dim = n + o.margin * 2;
    const paths = [];
    for (let r = 0; r < n; r++) {
      let c = 0;
      while (c < n) {
        if (grid[r][c]) {
          const start = c;
          while (c < n && grid[r][c]) c++;
          paths.push(`M${start + o.margin},${r + o.margin}h${c - start}v1h-${c - start}z`);
        } else {
          c++;
        }
      }
    }

    return `<svg class="${escAttr(o.className)}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${dim} ${dim}" width="${o.size}" height="${o.size}" shape-rendering="crispEdges" role="img" aria-label="QR Code"><rect width="${dim}" height="${dim}" fill="${escAttr(o.background)}"/><path d="${paths.join('')}" fill="${escAttr(o.color)}"/></svg>`;
  }

  global.RasadkhanehPrintCodes = {
    toAsciiDigits,
    renderBarcodeSVG,
    renderQrSVG,
  };
})(window);
