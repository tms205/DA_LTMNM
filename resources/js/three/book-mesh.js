/**
 * Three.js Procedural 3D Book Geometry, Procedural Cover Texturing & Materials
 * Realistic hardback book structure with curved spine, page block, paper textures,
 * and high-fidelity canvas fallbacks matching the HUIT Library cinematic design language.
 */

import * as THREE from 'three';

/**
 * Palette configurations matching resources/sass/_cinematic.scss
 * Tone 1: Teal & Cream / Gold
 * Tone 2: Deep Blue / Navy & Sage
 * Tone 3: Warm Amber / Terracotta & Brass
 */
export const COVER_TONES = Object.freeze({
    1: Object.freeze({
        name: 'Teal & Gold',
        bgDark: '#122521',
        bgMid: '#1b3b36',
        bgLight: '#2e5952',
        accentGold: '#d4af37',
        accentLight: '#f3e9cc',
        textPrimary: '#ffffff',
        textSecondary: '#e0d8c3',
        spineBg: '#18332e',
        frameBorder: 'rgba(212, 175, 55, 0.85)',
        innerBorder: 'rgba(243, 233, 204, 0.45)',
    }),
    2: Object.freeze({
        name: 'Deep Blue & Sage',
        bgDark: '#0d1824',
        bgMid: '#15293d',
        bgLight: '#1f3d5b',
        accentGold: '#9bb2a5',
        accentLight: '#e2ebe0',
        textPrimary: '#ffffff',
        textSecondary: '#c8d6ce',
        spineBg: '#132435',
        frameBorder: 'rgba(179, 193, 177, 0.85)',
        innerBorder: 'rgba(226, 235, 224, 0.45)',
    }),
    3: Object.freeze({
        name: 'Terracotta & Brass',
        bgDark: '#35160d',
        bgMid: '#592617',
        bgLight: '#7c3823',
        accentGold: '#e5a65d',
        accentLight: '#fff1da',
        textPrimary: '#ffffff',
        textSecondary: '#fedcb0',
        spineBg: '#471e12',
        frameBorder: 'rgba(229, 166, 93, 0.85)',
        innerBorder: 'rgba(255, 241, 218, 0.45)',
    }),
});

const PAPER_COVER = Object.freeze({
    bgDark: '#bda575',
    bgMid: '#dfc78f',
    bgLight: '#f8efdb',
    accentGold: '#526258',
    accentLight: '#30453d',
    textPrimary: '#0a2026',
    textSecondary: '#30453d',
    spineBg: '#bda575',
    frameBorder: 'rgba(48, 69, 61, 0.65)',
    innerBorder: 'rgba(48, 69, 61, 0.38)',
});

/**
 * Resolves tone settings safely (defaults to Tone 1).
 *
 * @param {number|string} [toneId=1]
 * @returns {typeof COVER_TONES[1]}
 */
export function getToneConfig(toneId = 1) {
    if (toneId === 'paper') return PAPER_COVER;
    const id = parseInt(toneId, 10);
    return COVER_TONES[id] || COVER_TONES[1];
}

/**
 * Creates a high-fidelity 2D Canvas Texture for the Book Front Cover.
 * Generates rich gradients, double gold foil borders, corner brackets,
 * Vietnamese typography, stylized geometric crest, and spine crease shadow.
 *
 * @param {Object} options
 * @param {string} [options.title] - Book title
 * @param {string} [options.author] - Author or category
 * @param {number|string} [options.tone=1] - Color tone (1, 2, or 3)
 * @returns {THREE.CanvasTexture|THREE.Texture}
 */
export function createFrontCoverCanvasTexture(options = {}) {
    if (typeof document === 'undefined') {
        return new THREE.Texture();
    }

    const tone = getToneConfig(options.tone);
    const title = options.title || 'THƯ VIỆN THÔNG MINH';
    const author = options.author || 'TỦ SÁCH ĐẠI HỌC CÔNG THƯƠNG';

    const canvas = document.createElement('canvas');
    canvas.width = 1024;
    canvas.height = 1460;
    const ctx = canvas.getContext('2d');

    // 1. Rich Background Gradient
    const bgGrad = ctx.createLinearGradient(0, 0, 1024, 1460);
    bgGrad.addColorStop(0, tone.bgLight);
    bgGrad.addColorStop(0.45, tone.bgMid);
    bgGrad.addColorStop(1, tone.bgDark);
    ctx.fillStyle = bgGrad;
    ctx.fillRect(0, 0, 1024, 1460);

    // Subtle radial highlight near upper center
    const radialGrad = ctx.createRadialGradient(512, 480, 50, 512, 480, 600);
    radialGrad.addColorStop(0, 'rgba(255, 255, 255, 0.08)');
    radialGrad.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx.fillStyle = radialGrad;
    ctx.fillRect(0, 0, 1024, 1460);

    // 2. Subtle Geometric Background Lattice
    ctx.save();
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.035)';
    ctx.lineWidth = 1;
    const step = 80;
    for (let x = -1460; x < 2484; x += step) {
        ctx.beginPath();
        ctx.moveTo(x, 0);
        ctx.lineTo(x + 1460, 1460);
        ctx.stroke();

        ctx.beginPath();
        ctx.moveTo(x, 1460);
        ctx.lineTo(x + 1460, 0);
        ctx.stroke();
    }
    ctx.restore();

    // 3. Double Gold Borders
    ctx.save();
    // Outer border
    ctx.strokeStyle = tone.frameBorder;
    ctx.lineWidth = 3.5;
    ctx.strokeRect(48, 48, 928, 1364);

    // Inner border
    ctx.strokeStyle = tone.innerBorder;
    ctx.lineWidth = 1.2;
    ctx.strokeRect(66, 66, 892, 1328);

    // Corner Ornaments (Corner L-ticks)
    ctx.strokeStyle = tone.accentGold;
    ctx.lineWidth = 2.5;
    const cornerSize = 32;
    const corners = [
        [48, 48, 1, 1],
        [976, 48, -1, 1],
        [48, 1412, 1, -1],
        [976, 1412, -1, -1],
    ];
    for (const [cx, cy, dx, dy] of corners) {
        ctx.beginPath();
        ctx.moveTo(cx + dx * cornerSize, cy);
        ctx.lineTo(cx, cy);
        ctx.lineTo(cx, cy + dy * cornerSize);
        ctx.stroke();
    }
    ctx.restore();

    // 4. Header Section
    ctx.save();
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    ctx.fillStyle = tone.accentLight;
    ctx.font = '600 24px "Cinzel", "Times New Roman", "Georgia", serif';
    ctx.fillText('HUIT DIGITAL LIBRARY', 512, 140);

    ctx.fillStyle = tone.accentGold;
    ctx.font = '16px "Cinzel", "Georgia", serif';
    ctx.fillText('— ◆ —', 512, 180);
    ctx.restore();

    // 5. Center Geometric Crest (Medallion with Open Book)
    ctx.save();
    const crestY = 380;
    ctx.translate(512, crestY);

    // Outer decorative rings
    ctx.strokeStyle = tone.accentGold;
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.arc(0, 0, 100, 0, Math.PI * 2);
    ctx.stroke();

    ctx.strokeStyle = tone.innerBorder;
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.arc(0, 0, 88, 0, Math.PI * 2);
    ctx.stroke();

    // Radiating rays
    ctx.strokeStyle = 'rgba(212, 175, 55, 0.25)';
    ctx.lineWidth = 1;
    for (let angle = 0; angle < Math.PI * 2; angle += Math.PI / 12) {
        ctx.beginPath();
        ctx.moveTo(Math.cos(angle) * 75, Math.sin(angle) * 75);
        ctx.lineTo(Math.cos(angle) * 88, Math.sin(angle) * 88);
        ctx.stroke();
    }

    // Stylized Open Book Glyph
    ctx.fillStyle = tone.accentLight;
    ctx.beginPath();
    // Left book page
    ctx.moveTo(0, 15);
    ctx.quadraticCurveTo(-25, 2, -45, 10);
    ctx.lineTo(-45, -28);
    ctx.quadraticCurveTo(-25, -36, 0, -23);
    ctx.closePath();
    ctx.fill();

    // Right book page
    ctx.beginPath();
    ctx.moveTo(0, 15);
    ctx.quadraticCurveTo(25, 2, 45, 10);
    ctx.lineTo(45, -28);
    ctx.quadraticCurveTo(25, -36, 0, -23);
    ctx.closePath();
    ctx.fill();

    // Center bookmark ribbon
    ctx.strokeStyle = tone.accentGold;
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.moveTo(0, -25);
    ctx.lineTo(0, 30);
    ctx.lineTo(4, 25);
    ctx.stroke();

    ctx.restore();

    // 6. Title Section with Automatic Multi-Line Wrapping
    ctx.save();
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    // Title shadow for golden depth
    ctx.shadowColor = 'rgba(0, 0, 0, 0.65)';
    ctx.shadowBlur = 12;
    ctx.shadowOffsetX = 2;
    ctx.shadowOffsetY = 4;

    const words = title.trim().split(/\s+/);
    const lines = [];
    let currentLine = '';
    const maxCharsPerLine = 20;

    for (const word of words) {
        const testLine = currentLine ? `${currentLine} ${word}` : word;
        if (testLine.length <= maxCharsPerLine) {
            currentLine = testLine;
        } else {
            if (currentLine) lines.push(currentLine);
            currentLine = word;
        }
    }
    if (currentLine) lines.push(currentLine);

    // Compute dynamic font size
    let fontSize = 52;
    let lineHeight = 66;
    if (lines.length >= 4) {
        fontSize = 38;
        lineHeight = 50;
    } else if (lines.length === 3) {
        fontSize = 44;
        lineHeight = 58;
    }

    ctx.fillStyle = tone.textPrimary;
    ctx.font = `700 ${fontSize}px "Cinzel", "Playfair Display", "Times New Roman", "Georgia", serif`;

    const titleCenterY = 690;
    const totalTitleHeight = lines.length * lineHeight;
    let startY = titleCenterY - totalTitleHeight / 2 + lineHeight / 2;

    for (const line of lines) {
        ctx.fillText(line.toUpperCase(), 512, startY);
        startY += lineHeight;
    }
    ctx.restore();

    // 7. Divider Rule with Diamond
    ctx.save();
    const dividerY = 880;
    ctx.strokeStyle = tone.accentGold;
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.moveTo(330, dividerY);
    ctx.lineTo(480, dividerY);
    ctx.moveTo(544, dividerY);
    ctx.lineTo(694, dividerY);
    ctx.stroke();

    ctx.fillStyle = tone.accentGold;
    ctx.beginPath();
    ctx.moveTo(512, dividerY - 8);
    ctx.lineTo(520, dividerY);
    ctx.lineTo(512, dividerY + 8);
    ctx.lineTo(504, dividerY);
    ctx.closePath();
    ctx.fill();
    ctx.restore();

    // 8. Author / Subtitle Section
    ctx.save();
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    ctx.fillStyle = tone.accentLight;
    ctx.font = 'italic 28px "Playfair Display", "Georgia", serif';
    ctx.fillText(author, 512, 940);

    ctx.fillStyle = tone.textSecondary;
    ctx.font = '500 18px "Cinzel", "Times New Roman", "Georgia", serif';
    ctx.fillText('SPECIAL COLLECTOR\'S EDITION', 512, 988);
    ctx.restore();

    // 9. Bottom Footer Seal
    ctx.save();
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    ctx.fillStyle = tone.accentGold;
    ctx.font = '600 18px "Cinzel", "Times New Roman", "Georgia", serif';
    ctx.fillText('HUIT LIBRARY · EST. 1982', 512, 1320);
    ctx.restore();

    // 10. Spine Hinge Crease Shadow (Physical depth along left edge)
    const hingeShadow = ctx.createLinearGradient(0, 0, 56, 0);
    hingeShadow.addColorStop(0, 'rgba(0, 0, 0, 0.45)');
    hingeShadow.addColorStop(0.5, 'rgba(0, 0, 0, 0.18)');
    hingeShadow.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx.fillStyle = hingeShadow;
    ctx.fillRect(0, 0, 56, 1460);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

/**
 * Creates a high-fidelity 2D Canvas Texture for the Back Cover.
 * Includes embossed university library crest and ISBN barcode.
 *
 * @param {Object} options
 * @param {number|string} [options.tone=1]
 * @returns {THREE.CanvasTexture|THREE.Texture}
 */
export function createBackCoverCanvasTexture(options = {}) {
    if (typeof document === 'undefined') {
        return new THREE.Texture();
    }

    const tone = getToneConfig(options.tone);
    const canvas = document.createElement('canvas');
    canvas.width = 1024;
    canvas.height = 1460;
    const ctx = canvas.getContext('2d');

    // Background gradient
    const bgGrad = ctx.createLinearGradient(0, 0, 1024, 1460);
    bgGrad.addColorStop(0, tone.bgDark);
    bgGrad.addColorStop(0.5, tone.bgMid);
    bgGrad.addColorStop(1, tone.bgDark);
    ctx.fillStyle = bgGrad;
    ctx.fillRect(0, 0, 1024, 1460);

    // Outer & inner gold borders
    ctx.strokeStyle = tone.frameBorder;
    ctx.lineWidth = 3.5;
    ctx.strokeRect(48, 48, 928, 1364);

    ctx.strokeStyle = tone.innerBorder;
    ctx.lineWidth = 1.2;
    ctx.strokeRect(66, 66, 892, 1328);

    // Center Seal
    ctx.save();
    ctx.translate(512, 600);

    ctx.strokeStyle = tone.accentGold;
    ctx.lineWidth = 2.5;
    ctx.beginPath();
    ctx.arc(0, 0, 120, 0, Math.PI * 2);
    ctx.stroke();

    ctx.strokeStyle = tone.innerBorder;
    ctx.lineWidth = 1.2;
    ctx.beginPath();
    ctx.arc(0, 0, 106, 0, Math.PI * 2);
    ctx.stroke();

    ctx.fillStyle = tone.accentLight;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.font = '600 22px "Cinzel", "Times New Roman", "Georgia", serif';
    ctx.fillText('HUIT LIBRARY', 0, -20);

    ctx.font = 'italic 16px "Georgia", serif';
    ctx.fillStyle = tone.textSecondary;
    ctx.fillText('Tri thức kiến tạo tương lai', 0, 15);
    ctx.fillText('Knowledge Creates The Future', 0, 40);
    ctx.restore();

    // ISBN Barcode Graphic at Bottom Right
    ctx.save();
    const barcodeX = 580;
    const barcodeY = 1240;
    const barcodeW = 340;
    const barcodeH = 100;

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(barcodeX, barcodeY, barcodeW, barcodeH);

    ctx.fillStyle = '#000000';
    let currentX = barcodeX + 16;
    const barWidths = [2, 1, 4, 2, 3, 1, 2, 4, 1, 3, 2, 1, 3, 4, 2, 1, 4, 2, 1, 3, 2, 4, 1, 2, 3, 1, 2, 4, 1, 3];
    for (const w of barWidths) {
        ctx.fillRect(currentX, barcodeY + 12, w * 3, barcodeH - 34);
        currentX += w * 3 + 4;
        if (currentX > barcodeX + barcodeW - 20) break;
    }

    ctx.font = '13px monospace';
    ctx.textAlign = 'center';
    ctx.fillText('ISBN 978-604-0-12345-6', barcodeX + barcodeW / 2, barcodeY + barcodeH - 8);
    ctx.restore();

    // Right edge hinge crease shadow for the back cover
    const hingeShadow = ctx.createLinearGradient(968, 0, 1024, 0);
    hingeShadow.addColorStop(0, 'rgba(0, 0, 0, 0)');
    hingeShadow.addColorStop(0.5, 'rgba(0, 0, 0, 0.18)');
    hingeShadow.addColorStop(1, 'rgba(0, 0, 0, 0.45)');
    ctx.fillStyle = hingeShadow;
    ctx.fillRect(968, 0, 56, 1460);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

/**
 * Creates a high-fidelity 2D Canvas Texture for the Book Spine.
 * Includes cylindrical shading gradients, top/bottom gold bands, and rotated title text.
 *
 * @param {Object} options
 * @param {string} [options.title]
 * @param {number|string} [options.tone=1]
 * @returns {THREE.CanvasTexture|THREE.Texture}
 */
export function createSpineCanvasTexture(options = {}) {
    if (typeof document === 'undefined') {
        return new THREE.Texture();
    }

    const tone = getToneConfig(options.tone);
    const title = options.title || 'THƯ VIỆN THÔNG MINH';

    const canvas = document.createElement('canvas');
    canvas.width = 256;
    canvas.height = 1460;
    const ctx = canvas.getContext('2d');

    // Base background
    ctx.fillStyle = tone.spineBg;
    ctx.fillRect(0, 0, 256, 1460);

    // Cylindrical 3D edge shadows (left and right edges darken naturally)
    const curveShading = ctx.createLinearGradient(0, 0, 256, 0);
    curveShading.addColorStop(0, 'rgba(0, 0, 0, 0.55)');
    curveShading.addColorStop(0.2, 'rgba(0, 0, 0, 0.15)');
    curveShading.addColorStop(0.5, 'rgba(255, 255, 255, 0.08)');
    curveShading.addColorStop(0.8, 'rgba(0, 0, 0, 0.15)');
    curveShading.addColorStop(1, 'rgba(0, 0, 0, 0.55)');
    ctx.fillStyle = curveShading;
    ctx.fillRect(0, 0, 256, 1460);

    // Top gold foil decorative bands
    ctx.fillStyle = tone.accentGold;
    ctx.fillRect(20, 80, 216, 4);
    ctx.fillRect(20, 92, 216, 2);

    // Top monogram
    ctx.save();
    ctx.fillStyle = tone.accentLight;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.font = '700 24px "Cinzel", "Times New Roman", serif';
    ctx.fillText('HUIT', 128, 140);
    ctx.restore();

    // Center vertical / rotated title
    ctx.save();
    ctx.translate(128, 730);
    ctx.rotate(Math.PI / 2);
    ctx.fillStyle = tone.textPrimary;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';

    // Title font size clamped for spine
    let spineFontSize = 32;
    if (title.length > 28) {
        spineFontSize = 24;
    } else if (title.length > 20) {
        spineFontSize = 28;
    }

    ctx.font = `600 ${spineFontSize}px "Cinzel", "Times New Roman", "Georgia", serif`;
    ctx.shadowColor = 'rgba(0, 0, 0, 0.5)';
    ctx.shadowBlur = 6;
    ctx.fillText(title.toUpperCase(), 0, 0);
    ctx.restore();

    // Bottom gold foil bands
    ctx.fillStyle = tone.accentGold;
    ctx.fillRect(20, 1340, 216, 2);
    ctx.fillRect(20, 1352, 216, 4);

    // Bottom emblem
    ctx.save();
    ctx.fillStyle = tone.accentLight;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.font = '600 18px "Cinzel", "Times New Roman", serif';
    ctx.fillText('LIBRARY', 128, 1395);
    ctx.restore();

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

/**
 * Creates a high-fidelity 2D Canvas Texture for the Page Block Edges.
 * Generates hundreds of microscopic paper striation lines and edge shading.
 *
 * @returns {THREE.CanvasTexture|THREE.Texture}
 */
export function createPageEdgeCanvasTexture() {
    if (typeof document === 'undefined') {
        return new THREE.Texture();
    }

    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');

    // Warm ivory page base
    ctx.fillStyle = '#faf7f0';
    ctx.fillRect(0, 0, 512, 512);

    // Microscopic horizontal lines representing individual leaves of paper
    ctx.save();
    const shades = ['#e8dfce', '#ded3be', '#eee6d8', '#d5c9b1', '#f5eee2'];
    for (let y = 0; y < 512; y += 2) {
        const shade = shades[Math.floor(Math.random() * shades.length)];
        const alpha = 0.08 + Math.random() * 0.22;
        ctx.strokeStyle = shade;
        ctx.globalAlpha = alpha;
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(512, y);
        ctx.stroke();
    }
    ctx.restore();

    // Subtle edge gradient for page block binding shadow
    const edgeShadow = ctx.createLinearGradient(0, 0, 40, 0);
    edgeShadow.addColorStop(0, 'rgba(0, 0, 0, 0.25)');
    edgeShadow.addColorStop(1, 'rgba(0, 0, 0, 0)');
    ctx.fillStyle = edgeShadow;
    ctx.fillRect(0, 0, 40, 512);

    const texture = new THREE.CanvasTexture(canvas);
    texture.colorSpace = THREE.SRGBColorSpace;
    return texture;
}

/**
 * Builds realistic procedural 3D Book geometry & materials.
 * Assembles:
 * - Front cover board (box with cover artwork on front face)
 * - Back cover board (box with university seal on back face)
 * - Spine (curved cylinder geometry or bevel wrapping the binding edge)
 * - Page block (recessed box with realistic striated paper textures)
 *
 * @param {Object} [options]
 * @param {string} [options.coverUrl] - Optional URL of the book cover image
 * @param {string} [options.title] - Book title
 * @param {string} [options.author] - Author name or category
 * @param {number|string} [options.tone=1] - Fallback tone ID (1: Teal, 2: Blue/Navy, 3: Terracotta)
 * @param {number} [options.width=1.4] - Book width (X-axis)
 * @param {number} [options.height=2.0] - Book height (Y-axis)
 * @param {number} [options.depth=0.28] - Book depth / thickness (Z-axis)
 * @param {Function} [options.onCoverLoaded] - Callback when external cover texture finishes loading
 * @param {Function} [options.onCoverError] - Callback if external cover fails to load
 * @returns {THREE.Group} Three.js Group ready to add to any scene
 */
export function createBookMesh(options = {}) {
    const width = options.width || 1.4;
    const height = options.height || 2.0;
    const depth = options.depth || 0.28;
    const coverThickness = 0.035;
    const overhang = 0.04;

    const toneConfig = getToneConfig(options.tone);
    const title = options.title || 'THƯ VIỆN THÔNG MINH';
    const author = options.author || 'TỦ SÁCH ĐẠI HỌC CÔNG THƯƠNG';

    // 1. Generate Procedural Textures
    const frontCoverTexture = createFrontCoverCanvasTexture({ title, author, tone: options.tone });
    const backCoverTexture = createBackCoverCanvasTexture({ tone: options.tone });
    const spineTexture = createSpineCanvasTexture({ title, tone: options.tone });
    const pageEdgeTexture = createPageEdgeCanvasTexture();

    const trackedTextures = [frontCoverTexture, backCoverTexture, spineTexture, pageEdgeTexture];

    // 2. Page Block Geometry & Materials
    // Recessed inside the cover boards by `overhang` on top, bottom, and right
    const pagesWidth = width - coverThickness - overhang;
    const pagesHeight = height - overhang * 2;
    const pagesDepth = depth - coverThickness * 2;

    const pagesGeo = new THREE.BoxGeometry(pagesWidth, pagesHeight, pagesDepth);
    const pageEdgeMat = new THREE.MeshStandardMaterial({
        map: pageEdgeTexture,
        roughness: 0.88,
        metalness: 0.0,
    });
    const spineInnerMat = new THREE.MeshStandardMaterial({
        color: 0x1a1a1a,
        roughness: 0.95,
        metalness: 0.0,
    });
    const pageSheetMat = new THREE.MeshStandardMaterial({
        color: 0xfaf7f0,
        roughness: 0.85,
        metalness: 0.0,
    });

    // Box faces: 0: +X (Right edge), 1: -X (Spine/inner), 2: +Y (Top), 3: -Y (Bottom), 4: +Z (Front), 5: -Z (Back)
    const pagesMaterials = [
        pageEdgeMat,   // +X (Page edges)
        spineInnerMat, // -X (Facing spine)
        pageEdgeMat,   // +Y (Top page edges)
        pageEdgeMat,   // -Y (Bottom page edges)
        pageSheetMat,  // +Z (Front flyleaf)
        pageSheetMat,  // -Z (Back flyleaf)
    ];

    const pagesMesh = new THREE.Mesh(pagesGeo, pagesMaterials);
    // Position slightly offset along +X to account for spine on the left
    pagesMesh.position.set((coverThickness - overhang) / 2, 0, 0);
    pagesMesh.castShadow = true;
    pagesMesh.receiveShadow = true;

    // 3. Front Cover Board
    const coverBoardMat = new THREE.MeshStandardMaterial({
        color: toneConfig.bgDark,
        roughness: 0.42,
        metalness: 0.08,
    });
    const flyleafMat = new THREE.MeshStandardMaterial({
        color: 0xf3ede0,
        roughness: 0.85,
        metalness: 0.0,
    });
    const frontArtMat = new THREE.MeshStandardMaterial({
        map: frontCoverTexture,
        roughness: 0.35,
        metalness: 0.1,
    });

    const frontCoverGeo = new THREE.BoxGeometry(width, height, coverThickness);
    const frontCoverMaterials = [
        coverBoardMat, // +X
        coverBoardMat, // -X
        coverBoardMat, // +Y
        coverBoardMat, // -Y
        frontArtMat,   // +Z (Front artwork)
        flyleafMat,    // -Z (Inside front cover)
    ];

    const frontCoverMesh = new THREE.Mesh(frontCoverGeo, frontCoverMaterials);
    frontCoverMesh.position.set(0, 0, depth / 2 - coverThickness / 2);
    frontCoverMesh.castShadow = true;
    frontCoverMesh.receiveShadow = true;

    // 4. Back Cover Board
    const backArtMat = new THREE.MeshStandardMaterial({
        map: backCoverTexture,
        roughness: 0.35,
        metalness: 0.1,
    });

    const backCoverGeo = new THREE.BoxGeometry(width, height, coverThickness);
    const backCoverMaterials = [
        coverBoardMat, // +X
        coverBoardMat, // -X
        coverBoardMat, // +Y
        coverBoardMat, // -Y
        flyleafMat,    // +Z (Inside back cover)
        backArtMat,    // -Z (Back artwork)
    ];

    const backCoverMesh = new THREE.Mesh(backCoverGeo, backCoverMaterials);
    backCoverMesh.position.set(0, 0, -depth / 2 + coverThickness / 2);
    backCoverMesh.castShadow = true;
    backCoverMesh.receiveShadow = true;

    // 5. Curved Spine Geometry
    // Half cylinder forming a smooth curved spine wrapping the binding on the left (-X)
    const spineRadius = depth / 2;
    const spineHeight = height;
    const spineGeo = new THREE.CylinderGeometry(
        spineRadius,
        spineRadius,
        spineHeight,
        18,
        1,
        false,
        Math.PI,
        Math.PI
    );
    // Flatten circle slightly to create a realistic book spine curvature
    spineGeo.scale(0.42, 1, 1);

    const spineMat = new THREE.MeshStandardMaterial({
        map: spineTexture,
        roughness: 0.38,
        metalness: 0.1,
    });

    const spineMesh = new THREE.Mesh(spineGeo, spineMat);
    // Cylinder is oriented along Y axis; position flush with cover boards at the left edge
    spineMesh.position.set(-width / 2, 0, 0);
    spineMesh.castShadow = true;
    spineMesh.receiveShadow = true;

    let disposed = false;

    // 6. External Cover Image Loader (if coverUrl provided)
    if (options.coverUrl && typeof window !== 'undefined') {
        const loader = new THREE.TextureLoader();
        loader.load(
            options.coverUrl,
            (loadedTex) => {
                if (disposed) {
                    loadedTex.dispose();
                    return;
                }
                loadedTex.colorSpace = THREE.SRGBColorSpace;
                frontArtMat.map = loadedTex;
                frontArtMat.needsUpdate = true;
                trackedTextures.push(loadedTex);
                if (typeof options.onCoverLoaded === 'function') {
                    options.onCoverLoaded(loadedTex);
                }
            },
            undefined,
            (err) => {
                // Graceful fallback to procedural canvas texture
                if (typeof options.onCoverError === 'function') {
                    options.onCoverError(err);
                }
            }
        );
    }

    // 7. Group Assembly
    const bookGroup = new THREE.Group();
    bookGroup.add(pagesMesh);
    bookGroup.add(frontCoverMesh);
    bookGroup.add(backCoverMesh);
    bookGroup.add(spineMesh);

    // Track metadata & textures for clean disposal
    bookGroup.userData = {
        options,
        textures: trackedTextures,
        frontArtMat,
        spineMat,
        pagesMesh,
        frontCoverMesh,
        backCoverMesh,
        spineMesh,
    };

    /**
     * Updates cover information dynamically.
     *
     * @param {Object} newOptions
     */
    bookGroup.updateCover = function (newOptions = {}) {
        const merged = { ...options, ...newOptions };
        const newTone = getToneConfig(merged.tone);

        // Dispose previous textures to prevent GPU memory accumulation
        if (frontArtMat.map && typeof frontArtMat.map.dispose === 'function') {
            frontArtMat.map.dispose();
        }
        if (spineMat.map && typeof spineMat.map.dispose === 'function') {
            spineMat.map.dispose();
        }

        // Update front texture
        const newFrontTex = createFrontCoverCanvasTexture({
            title: merged.title,
            author: merged.author,
            tone: merged.tone,
        });
        frontArtMat.map = newFrontTex;
        frontArtMat.needsUpdate = true;
        trackedTextures.push(newFrontTex);

        // Update spine texture
        const newSpineTex = createSpineCanvasTexture({
            title: merged.title,
            tone: merged.tone,
        });
        spineMat.map = newSpineTex;
        spineMat.needsUpdate = true;
        trackedTextures.push(newSpineTex);

        // Update board edges
        coverBoardMat.color.set(newTone.bgDark);
        coverBoardMat.needsUpdate = true;

        if (merged.coverUrl && typeof window !== 'undefined') {
            const loader = new THREE.TextureLoader();
            loader.load(
                merged.coverUrl,
                (loadedTex) => {
                    loadedTex.colorSpace = THREE.SRGBColorSpace;
                    if (frontArtMat.map && typeof frontArtMat.map.dispose === 'function') {
                        frontArtMat.map.dispose();
                    }
                    frontArtMat.map = loadedTex;
                    frontArtMat.needsUpdate = true;
                    trackedTextures.push(loadedTex);
                },
                undefined,
                () => {}
            );
        }
    };

    /**
     * Self-contained disposal helper for the book group.
     */
    bookGroup.dispose = function () {
        if (disposed) return;
        disposed = true;
        pagesGeo.dispose();
        frontCoverGeo.dispose();
        backCoverGeo.dispose();
        spineGeo.dispose();

        for (const mat of pagesMaterials) {
            mat.dispose();
        }
        for (const mat of frontCoverMaterials) {
            mat.dispose();
        }
        for (const mat of backCoverMaterials) {
            mat.dispose();
        }
        spineMat.dispose();

        for (const tex of trackedTextures) {
            if (tex && typeof tex.dispose === 'function') {
                tex.dispose();
            }
        }
    };

    return bookGroup;
}

export default {
    COVER_TONES,
    getToneConfig,
    createFrontCoverCanvasTexture,
    createBackCoverCanvasTexture,
    createSpineCanvasTexture,
    createPageEdgeCanvasTexture,
    createBookMesh,
};
