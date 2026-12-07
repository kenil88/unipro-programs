/**
 * Offline fallback build (no @wordpress/scripts install needed).
 *
 * Compiles src/admin with esbuild, maps @wordpress/* imports to the wp.*
 * globals exactly like @wordpress/dependency-extraction-webpack-plugin, and
 * writes build/admin.asset.php. `npm run build` (wp-scripts) remains the
 * primary build; both produce a working build/ folder.
 *
 * Usage: node bin/build-offline.mjs  (esbuild must be resolvable, or set ESBUILD_PATH)
 */
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const require = createRequire( import.meta.url );
const esbuild = require( process.env.ESBUILD_PATH || 'esbuild' );

const handles = new Set();
const camel = ( s ) => s.replace( /-([a-z])/g, ( _m, c ) => c.toUpperCase() );

const wpGlobals = {
	name: 'wp-globals',
	setup( build ) {
		build.onResolve( { filter: /^@wordpress\// }, ( args ) => ( { path: args.path, namespace: 'wp-global' } ) );
		build.onLoad( { filter: /.*/, namespace: 'wp-global' }, ( args ) => {
			const pkg = args.path.replace( '@wordpress/', '' );
			handles.add( 'wp-' + pkg );
			return { contents: `module.exports = window.wp.${ camel( pkg ) };`, loader: 'js' };
		} );
	},
};

await esbuild.build( {
	entryPoints: { admin: 'src/admin/index.js' },
	bundle: true,
	minify: true,
	outdir: 'build',
	format: 'iife',
	target: [ 'es2019' ],
	jsx: 'transform',
	jsxFactory: 'createElement',
	loader: { '.js': 'jsx' },
	plugins: [ wpGlobals ],
	logLevel: 'info',
} );

const version = createHash( 'md5' ).update( readFileSync( 'build/admin.js' ) ).digest( 'hex' ).slice( 0, 20 );
const deps = [ ...handles ].sort().map( ( h ) => `'${ h }'` ).join( ', ' );
writeFileSync( 'build/admin.asset.php', `<?php return array('dependencies' => array(${ deps }), 'version' => '${ version }');\n` );
console.log( 'build/admin.asset.php written:', deps );
