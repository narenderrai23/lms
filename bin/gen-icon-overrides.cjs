#!/usr/bin/env node
/**
 * Regenerates public/assets/css/tabler-over-themify.css.
 *
 * DFlip ships themify-icons.min.css, which claims the same `.ti-*` class names
 * as Tabler and loads after it. For every colliding name Themify wins the
 * cascade, so our icons get a Themify codepoint rendered in the Tabler font —
 * a blank box. This emits a `.ti.ti-x` override (compound, so it matches only
 * elements carrying the `ti` base class) restoring Tabler's own codepoint.
 *
 * Run after upgrading either icon font. `.cjs` because package.json is ESM.
 */
const fs = require('fs');
const path = require('path');

const root = path.resolve(__dirname, '..');
const THEMIFY = 'public/dflip/css/themify-icons.min.css';
const TABLER = 'public/assets/css/tabler-icons.min.css';
const OUT = 'public/assets/css/tabler-over-themify.css';

const parse = (rel) => {
    const css = fs.readFileSync(path.join(root, rel), 'utf8');
    const map = {};
    for (const m of css.matchAll(/\.(ti-[\w-]+):{1,2}before\{content:"([^"]+)"\}/g)) {
        map[m[1]] = m[2];
    }
    if (!Object.keys(map).length) {
        throw new Error(`No .ti-* content rules found in ${rel} — has the file format changed?`);
    }
    return map;
};

const themify = parse(THEMIFY);
const tabler = parse(TABLER);
const collisions = Object.keys(themify).filter((c) => tabler[c]).sort();

// Pad the whole selector, never between the class and `::before` — a space
// there is a descendant combinator and would target children instead.
const selector = (c) => `.ti.${c}::before`;
const pad = Math.max(...collisions.map((c) => selector(c).length));

const css = `/*
 * Tabler-over-Themify icon overrides — GENERATED, do not hand-edit.
 *
 * DFlip ships themify-icons.min.css, which claims the same \`.ti-*\` class
 * names as Tabler and loads after it, so for every colliding name Themify
 * wins the cascade and the glyph renders blank or wrong.
 *
 * Both selectors below are compound (\`.ti.ti-x\`), matching only elements that
 * carry the \`ti\` base class — i.e. our icons. DFlip emits bare \`ti-*\` with no
 * \`ti\`, so its own controls keep Themify and are unaffected.
 *
 * Must load AFTER dflip/css/themify-icons.min.css.
 *
 * Regenerate when either icon font is upgraded:
 *   node bin/gen-icon-overrides.cjs
 *
 * ${collisions.length} colliding names; source of truth is assets/css/tabler-icons.min.css.
 */

i.ti::before,
[class~="ti"]::before { font-family: "tabler-icons" !important; }

${collisions.map((c) => `${selector(c).padEnd(pad)} { content: "${tabler[c]}" !important; }`).join('\n')}
`;

fs.writeFileSync(path.join(root, OUT), css);
console.log(`${OUT}: ${collisions.length} overrides, ${css.length} bytes`);
