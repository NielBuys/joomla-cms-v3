// Builds the CodeMirror 6 browser bundle for plugins/editors/codemirror6.
// Run from build/codemirror6: npm ci && npm run build
import { build, transform } from 'esbuild';
import { readFileSync, writeFileSync, existsSync, readdirSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const out = process.env.CM6_OUT || join(here, '..', '..', 'media', 'editors', 'codemirror6');
const banner = '/* CodeMirror 6 for Joomla, built from build/codemirror6. MIT licensed packages: see ../LICENSES.txt */';

const common = {
	entryPoints: [join(here, 'src', 'index.js')],
	bundle: true,
	format: 'iife',
	target: ['es2020'],
	banner: { js: banner },
	legalComments: 'none',
	// @replit/codemirror-emacs registers its key bindings with calls marked /*@__PURE__*/ and declares
	// "sideEffects": false, so honouring the annotations drops every emacs key binding.
	ignoreAnnotations: true,
	metafile: true,
	logLevel: 'info'
};

const result = await build({ ...common, outfile: join(out, 'js', 'codemirror.js'), minify: false });
await build({ ...common, outfile: join(out, 'js', 'codemirror.min.js'), minify: true, metafile: false });

// The Joomla wrapper is written by hand in media/editors/codemirror6/js/codemirror6.js; only its
// minified copy is built.
const wrapper = readFileSync(join(here, '..', '..', 'media', 'editors', 'codemirror6', 'js', 'codemirror6.js'), 'utf8');
const minified = await transform(wrapper, { minify: true, target: 'es2020', legalComments: 'inline' });
writeFileSync(join(out, 'js', 'codemirror6.min.js'), minified.code);

// LICENSES.txt: every package that has code in the bundle, with its licence text.
const packages = new Map();
for (const input of Object.keys(result.metafile.inputs)) {
	const m = input.match(/node_modules\/((?:@[^/]+\/)?[^/]+)\//);
	if (m) packages.set(m[1], true);
}
const licenceText = (dir) => {
	const name = readdirSync(dir).find((f) => /^licen[sc]e(\.md|\.txt)?$/i.test(f));
	return name ? readFileSync(join(dir, name), 'utf8').trim() : null;
};
let text = 'Third-party code in media/editors/codemirror6/js/codemirror.js and codemirror.min.js\n'
	+ '(built from build/codemirror6; versions are pinned in build/codemirror6/package-lock.json)\n';
for (const name of [...packages.keys()].sort()) {
	const dir = join(here, 'node_modules', ...name.split('/'));
	const pkg = JSON.parse(readFileSync(join(dir, 'package.json'), 'utf8'));
	const licence = licenceText(dir);
	if (!licence) throw new Error('No licence file in ' + name);
	text += '\n' + '='.repeat(78) + '\n' + name + ' ' + pkg.version + ' (' + pkg.license + ')\n' + '='.repeat(78) + '\n\n' + licence + '\n';
}
writeFileSync(join(out, 'LICENSES.txt'), text);
console.log('Bundled packages:', packages.size);
