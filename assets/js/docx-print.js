/**
 * Print a Word (.docx) letter in the browser.
 *
 * Reads window.DFXPRL_PRINT_DATA (set by the print page), draws every page of
 * the document with office-open-xml-viewer, puts the pages in a PDF with
 * pdf-lib and prints it the same way as PDF letters: with the From/To header
 * on page 1 (when enabled) and the page reduced inside a frame.
 *
 * The letter never leaves the browser and nothing is saved: the PDF only
 * lives in memory. If the document cannot be drawn, a message offers to
 * download the original instead.
 *
 * Loaded as an ES module after pdf-lib.min.js and pdf-header.js.
 *
 * @package DFXPRL
 * @since   26.12.3
 */

/** Resolution used to draw each page, in dots per inch. */
const PRINT_DPI = 200;

function base64ToBytes( b64 ) {
	const bin = atob( b64 );
	const bytes = new Uint8Array( bin.length );
	for ( let i = 0; i < bin.length; i++ ) {
		bytes[ i ] = bin.charCodeAt( i );
	}
	return bytes;
}

function setStatus( text ) {
	const status = document.getElementById( 'dfxprl-docx-status' );
	if ( status ) {
		status.textContent = text;
	}
}

export function showError( message ) {
	const status = document.getElementById( 'dfxprl-docx-status' );
	if ( status ) {
		status.hidden = true;
	}
	const box = document.getElementById( 'dfxprl-docx-error' );
	if ( box ) {
		const text = box.querySelector( '.dfxprl-docx-error-text' );
		if ( text ) {
			text.textContent = message;
		}
		box.hidden = false;
	}
}

/** Pages larger than this as PNG are also tried as JPEG, and the smaller one is kept. */
const PNG_SIZE_LIMIT = 400 * 1024;

function canvasToBytes( canvas, type, quality ) {
	return new Promise( ( resolve, reject ) => {
		canvas.toBlob( ( blob ) => {
			if ( ! blob ) {
				reject( new Error( 'Could not turn the page into an image' ) );
				return;
			}
			blob.arrayBuffer().then( ( buffer ) => resolve( new Uint8Array( buffer ) ), reject );
		}, type, quality );
	} );
}

/**
 * Turn a drawn page into an image for the PDF.
 *
 * PNG keeps text sharp and is small for ordinary letters. Pages full of
 * photos or textures are much smaller as JPEG, so those use JPEG.
 *
 * @param {HTMLCanvasElement} canvas Drawn page.
 * @return {Promise<{type: string, bytes: Uint8Array}>}
 */
export async function encodePage( canvas ) {
	const png = await canvasToBytes( canvas, 'image/png' );
	if ( png.length <= PNG_SIZE_LIMIT ) {
		return { type: 'png', bytes: png };
	}
	const jpeg = await canvasToBytes( canvas, 'image/jpeg', 0.9 );
	return jpeg.length < png.length ? { type: 'jpeg', bytes: jpeg } : { type: 'png', bytes: png };
}

/**
 * Draw every page of a Word document and put them in a PDF.
 *
 * @param {Uint8Array} docxBytes Bytes of the .docx file.
 * @param {Object}     data      Print data from the page.
 * @return {Promise<{bytes: Uint8Array, pageCount: number}>}
 */
export async function docxToPdf( docxBytes, data ) {
	const ooxml = await import( data.viewerUrl );
	const fonts = [];
	if ( data.fontFaces && data.fontFaces.length ) {
		fonts.push( ooxml.fontFiles( { faces: data.fontFaces, substitutions: ooxml.officeFontSubstitutions } ) );
	}

	const buffer = docxBytes.buffer.slice( docxBytes.byteOffset, docxBytes.byteOffset + docxBytes.byteLength );
	const doc = await ooxml.DocxDocument.load( buffer, { mode: 'main', fonts: fonts } );
	try {
		await doc.waitUntilLayoutComplete();
		const pageCount = doc.pageCount;
		if ( pageCount < 1 ) {
			throw new Error( 'The document has no pages' );
		}
		if ( data.maxPages && pageCount > data.maxPages ) {
			const tooLong = new Error( 'The document is too long to be printed here' );
			tooLong.dfxprlTooLong = true;
			throw tooLong;
		}

		const PDFLib = window.PDFLib;
		const pdf = await PDFLib.PDFDocument.create();
		const canvas = document.createElement( 'canvas' );

		for ( let i = 0; i < pageCount; i++ ) {
			if ( data.i18n && data.i18n.preparingPage ) {
				setStatus( data.i18n.preparingPage.replace( '%1$d', i + 1 ).replace( '%2$d', pageCount ) );
			}
			const size = doc.pageSize( i );
			const widthPx = Math.round( size.widthPt / 72 * PRINT_DPI );
			await doc.renderPage( canvas, i, { width: widthPx, dpr: 1 } );
			const encoded = await encodePage( canvas );
			const image = 'jpeg' === encoded.type ? await pdf.embedJpg( encoded.bytes ) : await pdf.embedPng( encoded.bytes );
			const page = pdf.addPage( [ size.widthPt, size.heightPt ] );
			page.drawImage( image, { x: 0, y: 0, width: size.widthPt, height: size.heightPt } );
		}

		return { bytes: await pdf.save(), pageCount: pageCount };
	} finally {
		doc.destroy();
	}
}

/**
 * Build the PDF to print: the document pages, with the From/To header when enabled.
 *
 * @param {Object} data Print data from the page.
 * @return {Promise<Blob>}
 */
export async function buildPrintablePdf( data ) {
	const result = await docxToPdf( base64ToBytes( data.docxBase64 ), data );
	if ( data.header && ( data.to || data.from ) ) {
		return window.DFXPRL_PdfPrint.buildAugmentedPdf( result.bytes, data );
	}
	return new Blob( [ result.bytes ], { type: 'application/pdf' } );
}

async function run() {
	const data = window.DFXPRL_PRINT_DATA;
	if ( ! data || ! data.docxBase64 ) {
		return;
	}
	let blob;
	try {
		blob = await buildPrintablePdf( data );
	} catch ( err ) {
		if ( window.console && window.console.warn ) {
			window.console.warn( 'DFXPRL: the Word document could not be prepared for printing.', err );
		}
		window.DFXPRL_DOCX_FAILED = true;
		showError( err && err.dfxprlTooLong ? data.i18n.tooLong : data.i18n.failed );
		return;
	}
	const status = document.getElementById( 'dfxprl-docx-status' );
	if ( status ) {
		status.hidden = true;
	}
	document.body.classList.add( 'dfxprl-ready' );
	window.DFXPRL_PdfPrint.printPdfBlob( blob );
}

run();
