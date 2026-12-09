/**
 * Browser tests for printing Word (.docx) letters.
 *
 * Builds a page like the one the plugin serves at /print/<token> for a Word
 * letter, opens it in headless Chromium and checks the PDF that would be
 * sent to the printer.
 *
 * Run with: npm run test:js   (needs `npm install` and `npx playwright install chromium`;
 * the From/To header checks also need `pdftotext`, from poppler-utils).
 */
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import * as playwright from 'playwright';

// BROWSER=firefox npm run test:js runs the same tests in Firefox (needs `npx playwright install firefox`).
const BROWSER = process.env.BROWSER || 'chromium';

const ROOT = path.resolve( path.dirname( fileURLToPath( import.meta.url ) ), '../..' );
const FIXTURES = path.join( ROOT, 'tests/fixtures/letters' );

const TYPES = { '.png': 'image/png', '.js': 'text/javascript', '.mjs': 'text/javascript', '.wasm': 'application/wasm', '.woff2': 'font/woff2', '.html': 'text/html' };

let server;
let baseUrl;
let browser;
const pages = new Map();

function havePdftotext() {
	try {
		execFileSync( 'pdftotext', [ '-v' ], { stdio: 'ignore' } );
		return true;
	} catch ( e ) {
		return false;
	}
}

function pdfText( bytes ) {
	const file = path.join( os.tmpdir(), `dfxprl-test-${ process.pid }-${ Date.now() }.pdf` );
	fs.writeFileSync( file, bytes );
	try {
		return execFileSync( 'pdftotext', [ '-enc', 'UTF-8', file, '-' ] ).toString( 'utf8' );
	} finally {
		fs.unlinkSync( file );
	}
}

/**
 * The same page the plugin serves for a Word letter (see serve_docx_printable()),
 * except that printing is replaced by keeping the PDF for the test.
 */
function printPage( fixture, overrides = {} ) {
	const data = Object.assign( {
		docxBase64: fs.readFileSync( path.join( FIXTURES, fixture ) ).toString( 'base64' ),
		viewerUrl: `${ baseUrl }/assets/vendor/ooxml/docx.js`,
		fontFaces: [
			{ family: 'Carlito', url: `${ baseUrl }/assets/fonts/Carlito-Regular.woff2` },
			{ family: 'Carlito', url: `${ baseUrl }/assets/fonts/Carlito-Bold.woff2`, weight: 'bold' },
		],
		header: true,
		to: 'Juan Pérez García',
		from: 'Tu familia',
		toLabel: 'To',
		fromLabel: 'From',
		maxPages: 30,
		i18n: { preparingPage: 'Preparing page %1$d of %2$d...', failed: 'FAILED-MESSAGE', tooLong: 'TOO-LONG-MESSAGE' },
	}, overrides );
	return `<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>
<p id="dfxprl-docx-status">Preparing…</p>
<div id="dfxprl-docx-error" hidden><p class="dfxprl-docx-error-text"></p><a href="#download">Download</a></div>
<iframe id="dfxprl-pdf-frame"></iframe>
<script>window.DFXPRL_PRINT_DATA = ${ JSON.stringify( data ) };</script>
<script src="${ baseUrl }/assets/vendor/pdf-lib.min.js"></script>
<script src="${ baseUrl }/assets/js/pdf-header.js"></script>
<script>
window.DFXPRL_PdfPrint.printPdfBlob = function ( blob ) {
	blob.arrayBuffer().then( function ( b ) { window.PRINTED = Array.from( new Uint8Array( b ) ); } );
};
</script>
<script type="module" src="${ baseUrl }/assets/js/docx-print.js"></script>
</body></html>`;
}

async function openPrintPage( fixture, overrides ) {
	const id = Math.random().toString( 36 ).slice( 2 );
	pages.set( id, printPage( fixture, overrides ) );
	const page = await browser.newPage();
	const requests = [];
	page.on( 'request', ( r ) => requests.push( r.url() ) );
	if ( process.env.DEBUG ) {
		page.on( 'console', ( m ) => console.log( 'console:', m.type(), m.text() ) );
		page.on( 'pageerror', ( e ) => console.log( 'pageerror:', e.message ) );
	}
	await page.goto( `${ baseUrl }/__print/${ id }` );
	await page.waitForFunction( () => window.PRINTED || window.DFXPRL_DOCX_FAILED, null, { timeout: 120000 } );
	const printed = await page.evaluate( () => window.PRINTED || null );
	return { page, requests, pdf: printed ? Buffer.from( printed ) : null };
}

/**
 * The same page the plugin serves for a letter that is a single picture (see serve_image_printable()),
 * except that printing is replaced by keeping the PDF for the test.
 */
function imagePrintPage( fixture, overrides = {} ) {
	const types = { '.jpg': 'image/jpeg', '.png': 'image/png', '.gif': 'image/gif' };
	const data = Object.assign( {
		imageBase64: fs.readFileSync( path.join( FIXTURES, fixture ) ).toString( 'base64' ),
		imageType: types[ path.extname( fixture ) ],
		header: true,
		to: 'Juan Pérez García',
		from: 'Tu familia',
		toLabel: 'To',
		fromLabel: 'From',
		i18n: { failed: 'FAILED-MESSAGE' },
	}, overrides );
	return `<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>
<p id="dfxprl-docx-status">Preparing…</p>
<div id="dfxprl-docx-error" hidden><p class="dfxprl-docx-error-text"></p><a href="#download">Download</a></div>
<iframe id="dfxprl-pdf-frame"></iframe>
<script>window.DFXPRL_PRINT_DATA = ${ JSON.stringify( data ) };</script>
<script src="${ baseUrl }/assets/vendor/pdf-lib.min.js"></script>
<script src="${ baseUrl }/assets/js/pdf-header.js"></script>
<script>
window.DFXPRL_PdfPrint.printPdfBlob = function ( blob ) {
	blob.arrayBuffer().then( function ( b ) { window.PRINTED = Array.from( new Uint8Array( b ) ); } );
};
</script>
<script type="module" src="${ baseUrl }/assets/js/image-print.js"></script>
</body></html>`;
}

async function openImagePrintPage( fixture, overrides ) {
	const id = Math.random().toString( 36 ).slice( 2 );
	pages.set( id, imagePrintPage( fixture, overrides ) );
	const page = await browser.newPage();
	const requests = [];
	page.on( 'request', ( r ) => requests.push( r.url() ) );
	if ( process.env.DEBUG ) {
		page.on( 'console', ( m ) => console.log( 'console:', m.type(), m.text() ) );
		page.on( 'pageerror', ( e ) => console.log( 'pageerror:', e.message ) );
	}
	await page.goto( `${ baseUrl }/__print/${ id }` );
	await page.waitForFunction( () => window.PRINTED || window.DFXPRL_IMAGE_FAILED, null, { timeout: 60000 } );
	const printed = await page.evaluate( () => window.PRINTED || null );
	return { page, requests, pdf: printed ? Buffer.from( printed ) : null };
}

/** Width and height, in points, of every page of a PDF. */
async function pdfPageSizes( page, pdf ) {
	return page.evaluate( async ( bytes ) => {
		const doc = await window.PDFLib.PDFDocument.load( new Uint8Array( bytes ) );
		return doc.getPages().map( ( p ) => [ Math.round( p.getWidth() ), Math.round( p.getHeight() ) ] );
	}, Array.from( pdf ) );
}

async function pdfPageCount( page, pdf ) {
	return page.evaluate( async ( bytes ) => {
		const doc = await window.PDFLib.PDFDocument.load( new Uint8Array( bytes ) );
		return doc.getPageCount();
	}, Array.from( pdf ) );
}

before( async () => {
	server = http.createServer( ( req, res ) => {
		const url = decodeURIComponent( req.url.split( '?' )[ 0 ] );
		if ( url.startsWith( '/__print/' ) ) {
			res.writeHead( 200, { 'Content-Type': 'text/html; charset=utf-8' } );
			res.end( pages.get( url.slice( 9 ) ) || '' );
			return;
		}
		const file = path.join( ROOT, path.normalize( url ) );
		if ( ! file.startsWith( path.join( ROOT, 'assets' ) ) || ! fs.existsSync( file ) || fs.statSync( file ).isDirectory() ) {
			res.writeHead( 404 );
			res.end();
			return;
		}
		res.writeHead( 200, { 'Content-Type': TYPES[ path.extname( file ) ] || 'application/octet-stream' } );
		fs.createReadStream( file ).pipe( res );
	} );
	await new Promise( ( resolve ) => server.listen( 0, '127.0.0.1', resolve ) );
	baseUrl = `http://127.0.0.1:${ server.address().port }`;
	browser = await playwright[ BROWSER ].launch();
} );

after( async () => {
	await browser?.close();
	server?.close();
} );

test( 'a Word letter is printed with all its pages and the From/To header on page 1', async () => {
	const { page, pdf } = await openPrintPage( 'carta-dos-paginas.docx' );
	assert.ok( pdf, 'a PDF should be sent to the printer' );
	assert.equal( await pdfPageCount( page, pdf ), 2 );
	if ( havePdftotext() ) {
		const text = pdfText( pdf );
		assert.match( text, /To:\s+Juan Pérez García/ );
		assert.match( text, /From:\s+Tu familia/ );
	}
	await page.close();
} );

test( 'without the header option the pages are printed as they are', async () => {
	const { page, pdf } = await openPrintPage( 'carta-dos-paginas.docx', { header: false } );
	assert.ok( pdf );
	assert.equal( await pdfPageCount( page, pdf ), 2 );
	if ( havePdftotext() ) {
		assert.doesNotMatch( pdfText( pdf ), /Juan Pérez García/ );
	}
	await page.close();
} );

test( 'a document with shapes and text boxes is printed', async () => {
	const { page, pdf } = await openPrintPage( 'formas-con-texto.docx' );
	assert.ok( pdf );
	assert.equal( await pdfPageCount( page, pdf ), 1 );
	await page.close();
} );

test( 'a broken file shows a message and offers the download instead of printing', async () => {
	const { page, pdf } = await openPrintPage( 'roto.docx' );
	assert.equal( pdf, null, 'nothing should be printed' );
	assert.equal( await page.isVisible( '#dfxprl-docx-error' ), true );
	assert.equal( await page.textContent( '.dfxprl-docx-error-text' ), 'FAILED-MESSAGE' );
	assert.equal( await page.isVisible( '#dfxprl-docx-status' ), false );
	await page.close();
} );

test( 'a document longer than the limit is not drawn', async () => {
	const { page, pdf } = await openPrintPage( 'carta-dos-paginas.docx', { maxPages: 1 } );
	assert.equal( pdf, null );
	assert.equal( await page.textContent( '.dfxprl-docx-error-text' ), 'TOO-LONG-MESSAGE' );
	await page.close();
} );

test( 'the letter never leaves the computer: no request goes to another host', async () => {
	const { page, requests } = await openPrintPage( 'carta-dos-paginas.docx' );
	const outside = requests.filter( ( url ) => ! url.startsWith( baseUrl ) && ! url.startsWith( 'blob:' ) && ! url.startsWith( 'data:' ) );
	assert.deepEqual( outside, [] );
	await page.close();
} );

test( 'PDF letters still get the From/To header and keep all their pages', async () => {
	const id = Math.random().toString( 36 ).slice( 2 );
	const data = {
		pdfBase64: fs.readFileSync( path.join( FIXTURES, 'carta-dos-paginas.pdf' ) ).toString( 'base64' ),
		to: 'Juan Pérez García',
		from: 'Tu familia',
		toLabel: 'To',
		fromLabel: 'From',
	};
	pages.set( id, `<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>
<iframe id="dfxprl-pdf-frame"></iframe>
<script>
window.DFXPRL_PRINT_DATA = ${ JSON.stringify( data ) };
// Do not open the print dialog: in Firefox it is modal and would block the test.
Object.defineProperty( HTMLIFrameElement.prototype, 'contentWindow', { get() { return { print() {}, addEventListener() {} }; } } );
</script>
<script src="${ baseUrl }/assets/vendor/pdf-lib.min.js"></script>
<script src="${ baseUrl }/assets/js/pdf-header.js"></script>
</body></html>` );
	const page = await browser.newPage();
	await page.goto( `${ baseUrl }/__print/${ id }` );
	await page.waitForFunction( () => document.getElementById( 'dfxprl-pdf-frame' ).src.startsWith( 'blob:' ), null, { timeout: 60000 } );
	const pdf = Buffer.from( await page.evaluate( async () => {
		const res = await fetch( document.getElementById( 'dfxprl-pdf-frame' ).src );
		return Array.from( new Uint8Array( await res.arrayBuffer() ) );
	} ) );
	assert.equal( await pdfPageCount( page, pdf ), 2 );
	if ( havePdftotext() ) {
		assert.match( pdfText( pdf ), /To:\s+Juan Pérez García/ );
	}
	await page.close();
} );

test( 'pages full of texture or photos are stored as JPEG so the PDF stays small, and plain pages as PNG', async () => {
	const id = Math.random().toString( 36 ).slice( 2 );
	pages.set( id, `<!DOCTYPE html><html><body><script type="module">
import { encodePage } from '${ baseUrl }/assets/js/docx-print.js';
const noisy = document.createElement( 'canvas' );
noisy.width = 1654; noisy.height = 2339;
const ctx = noisy.getContext( '2d' );
const img = ctx.createImageData( noisy.width, noisy.height );
for ( let i = 0; i < img.data.length; i += 4 ) { const v = 200 + Math.floor( Math.random() * 55 ); img.data[ i ] = v; img.data[ i + 1 ] = v - 10; img.data[ i + 2 ] = v - 40; img.data[ i + 3 ] = 255; }
ctx.putImageData( img, 0, 0 );
const plain = document.createElement( 'canvas' );
plain.width = 1654; plain.height = 2339;
const p = plain.getContext( '2d' );
p.fillStyle = '#fff'; p.fillRect( 0, 0, plain.width, plain.height ); p.fillStyle = '#000'; p.font = '40px sans-serif'; p.fillText( 'Querido Juan:', 200, 300 );
const a = await encodePage( noisy );
const b = await encodePage( plain );
window.RESULT = { noisy: [ a.type, a.bytes.length ], plain: [ b.type, b.bytes.length ] };
</script></body></html>` );
	const page = await browser.newPage();
	await page.goto( `${ baseUrl }/__print/${ id }` );
	await page.waitForFunction( () => window.RESULT, null, { timeout: 60000 } );
	const result = await page.evaluate( () => window.RESULT );
	assert.equal( result.noisy[ 0 ], 'jpeg' );
	// Random noise is the worst case for JPEG; real textured pages are far smaller
	assert.ok( result.noisy[ 1 ] < 3000000, `noisy page is ${ result.noisy[ 1 ] } bytes` );
	assert.equal( result.plain[ 0 ], 'png' );
	await page.close();
} );

/* ---------------------------------------------------------------------------
 * Letters that are a single picture
 * ------------------------------------------------------------------------- */

const A4_PORTRAIT = [ 595, 842 ];
const A4_LANDSCAPE = [ 842, 595 ];

test( 'a picture is printed on one A4 page with the From/To header', async () => {
	const { page, pdf } = await openImagePrintPage( 'foto-vertical.jpg' );
	assert.ok( pdf, 'a PDF should be sent to the printer' );
	assert.deepEqual( await pdfPageSizes( page, pdf ), [ A4_PORTRAIT ] );
	if ( havePdftotext() ) {
		const text = pdfText( pdf );
		assert.match( text, /To:\s+Juan Pérez García/ );
		assert.match( text, /From:\s+Tu familia/ );
	}
	await page.close();
} );

test( 'a landscape picture is printed on a landscape page', async () => {
	const { page, pdf } = await openImagePrintPage( 'dibujo-horizontal.png' );
	assert.ok( pdf );
	assert.deepEqual( await pdfPageSizes( page, pdf ), [ A4_LANDSCAPE ] );
	await page.close();
} );

test( 'a phone photo taken upright is printed upright (EXIF orientation)', async () => {
	const { page, pdf } = await openImagePrintPage( 'foto-girada.jpg' );
	assert.ok( pdf );
	assert.deepEqual( await pdfPageSizes( page, pdf ), [ A4_PORTRAIT ] );
	await page.close();
} );

test( 'without the header option the picture is printed alone', async () => {
	const { page, pdf } = await openImagePrintPage( 'foto-vertical.jpg', { header: false } );
	assert.ok( pdf );
	assert.deepEqual( await pdfPageSizes( page, pdf ), [ A4_PORTRAIT ] );
	if ( havePdftotext() ) {
		assert.doesNotMatch( pdfText( pdf ), /Juan Pérez García/ );
	}
	await page.close();
} );

test( 'a broken picture shows a message and offers the download instead of printing', async () => {
	const { page, pdf } = await openImagePrintPage( 'rota.jpg' );
	assert.equal( pdf, null, 'nothing should be printed' );
	assert.equal( await page.isVisible( '#dfxprl-docx-error' ), true );
	assert.equal( await page.textContent( '.dfxprl-docx-error-text' ), 'FAILED-MESSAGE' );
	await page.close();
} );

test( 'a picture letter never leaves the computer: no request goes to another host', async () => {
	const { page, requests } = await openImagePrintPage( 'foto-vertical.jpg' );
	const outside = requests.filter( ( url ) => ! url.startsWith( baseUrl ) && ! url.startsWith( 'blob:' ) && ! url.startsWith( 'data:' ) );
	assert.deepEqual( outside, [] );
	await page.close();
} );
