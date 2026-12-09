/**
 * Browser tests for the HTML print pages (text letters, .txt files and
 * letters with several pictures).
 *
 * Browsers print the tab title, the address of the page and the date in the
 * page margins: Firefox always, Chrome unless the user unticks "Headers and
 * footers". Those pages therefore have no page margins (@page { margin: 0 }),
 * which leaves the browser no room for them, and make the margins with the
 * body instead, repeated on every sheet.
 *
 * Run with: npm run test:js (the margin checks need `pdftotext`, from poppler-utils,
 * and run in Chromium only, because Firefox cannot save a page as PDF here).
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

const BROWSER = process.env.BROWSER || 'chromium';

const ROOT = path.resolve( path.dirname( fileURLToPath( import.meta.url ) ), '../..' );
const FIXTURES = path.join( ROOT, 'tests/fixtures/letters' );
const TYPES = { '.css': 'text/css', '.png': 'image/png', '.jpg': 'image/jpeg', '.html': 'text/html' };

// A4 in points, and the smallest margin we accept around anything printed (8 mm).
const A4 = { width: 595.28, height: 841.89 };
const MIN_MARGIN = 8 * 72 / 25.4;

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

/** The style block of serve_text_printable(), as the plugin serves it. */
function textPageStyle() {
	const php = fs.readFileSync( path.join( ROOT, 'includes/class-dfx-parish-retreat-letters.php' ), 'utf8' );
	const method = php.slice( php.indexOf( 'private function serve_text_printable(' ) );
	return method.match( /<style>[\s\S]*?<\/style>/ )[ 0 ];
}

const lines = ( n, text ) => Array.from( { length: n }, ( _, i ) => `${ text } ${ i + 1 }` );

/** Like serve_text_printable(): a .txt letter under the From/To header. */
function textFilePage() {
	return `<!DOCTYPE html><html><head><meta charset="utf-8"><title>Print Message</title>
<link rel="stylesheet" href="${ baseUrl }/assets/css/print-sheet.css">
${ textPageStyle() }</head><body>
<div class="dfxprl-letter-header"><span>To:</span><span>Juan Pérez García</span><span>From:</span><span>Tu familia</span></div>
<pre class="dfxprl-letter-text">${ lines( 150, 'Línea de la carta de prueba, con texto para llenar varias hojas.' ).join( '\n' ) }</pre>
</body></html>`;
}

/** Like render_print_page(): a letter written in the form, or several files. */
function messagePage( body ) {
	return `<!DOCTYPE html><html><head><meta charset="utf-8"><title>Print Message</title>
<link rel="stylesheet" href="${ baseUrl }/assets/css/print-page.css">
<link rel="stylesheet" href="${ baseUrl }/assets/css/print-sheet.css">
</head><body>
<div class="message-header" style="margin-bottom: 20px; font-weight: bold; border-bottom: 1px solid #ddd; padding-bottom: 10px;">To: Juan Pérez García<br>From: Tu familia</div>
${ body }
</body></html>`;
}

const textMessagePage = () => messagePage( `<div class="message-content">${ lines( 90, 'Párrafo de una carta escrita en el formulario' ).map( ( l ) => `<p>${ l }</p>` ).join( '' ) }</div>` );

function picturesPage() {
	const img = ( file, type ) => `<div class="file-content multi-image"><h3>${ file }</h3><img src="data:${ type };base64,${ fs.readFileSync( path.join( FIXTURES, file ) ).toString( 'base64' ) }" class="file-image" alt=""></div>`;
	return messagePage( img( 'foto-vertical.jpg', 'image/jpeg' ) + img( 'dibujo-horizontal.png', 'image/png' ) + img( 'foto-vertical.jpg', 'image/jpeg' ) );
}

async function open( html ) {
	const id = String( pages.size );
	pages.set( id, html );
	const page = await browser.newPage();
	await page.addInitScript( () => {
		window.print = () => {};
	} );
	await page.goto( `${ baseUrl }/__print/${ id }`, { waitUntil: 'load' } );
	return page;
}

/** Margins of the @page rules in force, as the browser reads them. */
function pageRuleMargins( page ) {
	return page.evaluate( () => {
		const found = [];
		for ( const sheet of document.styleSheets ) {
			for ( const rule of sheet.cssRules ) {
				if ( rule instanceof CSSPageRule ) {
					found.push( [ 'margin-top', 'margin-right', 'margin-bottom', 'margin-left' ].map( ( p ) => rule.style.getPropertyValue( p ) ) );
				}
			}
		}
		return found;
	} );
}

/** Words on each printed page, with their boxes in points, from Chromium's PDF. */
async function printedWords( page ) {
	const pdf = await page.pdf( { preferCSSPageSize: true, format: 'A4' } );
	const file = path.join( os.tmpdir(), `dfxprl-pages-${ process.pid }-${ Date.now() }.pdf` );
	fs.writeFileSync( file, pdf );
	try {
		const html = execFileSync( 'pdftotext', [ '-bbox', '-enc', 'UTF-8', file, '-' ] ).toString( 'utf8' );
		return html.split( '<page ' ).slice( 1 ).map( ( chunk ) => {
			const size = chunk.match( /width="([\d.]+)" height="([\d.]+)"/ );
			const words = [ ...chunk.matchAll( /<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">/g ) ]
				.map( ( m ) => ( { xMin: +m[ 1 ], yMin: +m[ 2 ], xMax: +m[ 3 ], yMax: +m[ 4 ] } ) );
			return { width: +size[ 1 ], height: +size[ 2 ], words };
		} );
	} finally {
		fs.unlinkSync( file );
	}
}

function assertMarginsOnEveryPage( printed ) {
	assert.ok( printed.length >= 2, `the letter should take several pages, got ${ printed.length }` );
	printed.forEach( ( p, i ) => {
		assert.ok( p.words.length > 0, `page ${ i + 1 } has text` );
		const top = Math.min( ...p.words.map( ( w ) => w.yMin ) );
		const bottom = p.height - Math.max( ...p.words.map( ( w ) => w.yMax ) );
		const left = Math.min( ...p.words.map( ( w ) => w.xMin ) );
		const right = p.width - Math.max( ...p.words.map( ( w ) => w.xMax ) );
		for ( const [ side, gap ] of Object.entries( { top, bottom, left, right } ) ) {
			assert.ok( gap >= MIN_MARGIN, `page ${ i + 1 }: ${ side } margin is ${ gap.toFixed( 1 ) } pt` );
		}
	} );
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

for ( const [ name, build ] of [ [ 'a .txt letter', textFilePage ], [ 'a letter written in the form', textMessagePage ], [ 'a letter with several pictures', picturesPage ] ] ) {
	test( `${ name } leaves the browser no page margin to print the title, address and date in`, async () => {
		const page = await open( build() );
		const rules = await pageRuleMargins( page );
		await page.close();
		assert.ok( rules.length > 0, 'there is an @page rule' );
		const last = rules[ rules.length - 1 ];
		assert.deepEqual( last, [ '0px', '0px', '0px', '0px' ], `the @page rule that wins sets no margins, got ${ last.join( ' ' ) }` );
	} );
}

const chromiumWithPdftotext = BROWSER === 'chromium' && havePdftotext();

test( 'a long .txt letter keeps its margins on every sheet', { skip: ! chromiumWithPdftotext && 'needs Chromium and pdftotext' }, async () => {
	const page = await open( textFilePage() );
	assertMarginsOnEveryPage( await printedWords( page ) );
	await page.close();
} );

test( 'a long letter written in the form keeps its margins on every sheet', { skip: ! chromiumWithPdftotext && 'needs Chromium and pdftotext' }, async () => {
	const page = await open( textMessagePage() );
	assertMarginsOnEveryPage( await printedWords( page ) );
	await page.close();
} );

test( 'each picture of a letter with several pictures fits on its own sheet, inside the margins', { skip: BROWSER !== 'chromium' && 'needs Chromium' }, async () => {
	const page = await open( picturesPage() );
	const pdf = await page.pdf( { preferCSSPageSize: true, format: 'A4' } );
	await page.close();
	const pageCount = ( pdf.toString( 'latin1' ).match( /\/Type\s*\/Page[^s]/g ) || [] ).length;
	assert.equal( pageCount, 3, 'one sheet per picture, none spilling onto a blank sheet' );
} );
