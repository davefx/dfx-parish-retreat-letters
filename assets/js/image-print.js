/**
 * Print a letter that is a single picture (JPEG, PNG or GIF).
 *
 * Reads window.DFXPRL_PRINT_DATA (set by the print page), puts the picture
 * on an A4 page (landscape for landscape pictures) in a PDF made with
 * pdf-lib and prints it the same way as PDF letters: with the From/To header
 * on page 1 (when enabled) and the page reduced inside a frame.
 *
 * The picture is drawn by the browser first, so phone photos come out
 * upright (EXIF orientation) and very large photos are made smaller.
 * Nothing leaves the browser and nothing is saved. If the picture cannot
 * be drawn, a message offers to download the original instead.
 *
 * Loaded as an ES module after pdf-lib.min.js and pdf-header.js.
 *
 * @package DFXPRL
 * @since   26.12.9
 */

// Shared helpers, loaded with the same ?ver= as this file so an old copy is never used from the cache.
const helpers = import( new URL( './docx-print.js' + new URL( import.meta.url ).search, import.meta.url ).href );

/** A4, in points. */
const A4_SHORT = 595.28;
const A4_LONG = 841.89;

/** Resolution of the picture in the PDF, in dots per inch: larger pictures are made smaller. */
const PRINT_DPI = 200;

function base64ToBytes( b64 ) {
	const bin = atob( b64 );
	const bytes = new Uint8Array( bin.length );
	for ( let i = 0; i < bin.length; i++ ) {
		bytes[ i ] = bin.charCodeAt( i );
	}
	return bytes;
}

/**
 * Let the browser decode the picture, honouring its EXIF orientation.
 *
 * @param {Uint8Array} bytes Picture file.
 * @param {string}     type  MIME type.
 * @return {Promise<HTMLImageElement>}
 */
function loadImage( bytes, type ) {
	return new Promise( ( resolve, reject ) => {
		const url = URL.createObjectURL( new Blob( [ bytes ], { type: type } ) );
		const img = new Image();
		img.onload = () => {
			URL.revokeObjectURL( url );
			if ( ! img.naturalWidth || ! img.naturalHeight ) {
				reject( new Error( 'The picture is empty' ) );
				return;
			}
			resolve( img );
		};
		img.onerror = () => {
			URL.revokeObjectURL( url );
			reject( new Error( 'The picture could not be read' ) );
		};
		img.src = url;
	} );
}

/**
 * Put a picture on an A4 page, as large as it fits, and return the PDF.
 *
 * @param {Uint8Array} bytes Picture file.
 * @param {string}     type  MIME type.
 * @return {Promise<Uint8Array>}
 */
export async function imageToPdf( bytes, type ) {
	const img = await loadImage( bytes, type );
	const landscape = img.naturalWidth > img.naturalHeight;
	const pageWidth = landscape ? A4_LONG : A4_SHORT;
	const pageHeight = landscape ? A4_SHORT : A4_LONG;
	const fit = Math.min( pageWidth / img.naturalWidth, pageHeight / img.naturalHeight );
	const drawWidth = img.naturalWidth * fit;
	const drawHeight = img.naturalHeight * fit;

	// Draw it on a white canvas: upright, without transparency, and no larger than needed.
	const pixels = Math.min( 1, ( drawWidth / 72 * PRINT_DPI ) / img.naturalWidth );
	const canvas = document.createElement( 'canvas' );
	canvas.width = Math.max( 1, Math.round( img.naturalWidth * pixels ) );
	canvas.height = Math.max( 1, Math.round( img.naturalHeight * pixels ) );
	const ctx = canvas.getContext( '2d' );
	ctx.fillStyle = '#fff';
	ctx.fillRect( 0, 0, canvas.width, canvas.height );
	ctx.drawImage( img, 0, 0, canvas.width, canvas.height );

	const encoded = await ( await helpers ).encodePage( canvas );
	const PDFLib = window.PDFLib;
	const pdf = await PDFLib.PDFDocument.create();
	const image = 'jpeg' === encoded.type ? await pdf.embedJpg( encoded.bytes ) : await pdf.embedPng( encoded.bytes );
	const page = pdf.addPage( [ pageWidth, pageHeight ] );
	page.drawImage( image, {
		x: ( pageWidth - drawWidth ) / 2,
		y: ( pageHeight - drawHeight ) / 2,
		width: drawWidth,
		height: drawHeight,
	} );
	return pdf.save();
}

/**
 * Build the PDF to print: the picture, with the From/To header when enabled.
 *
 * @param {Object} data Print data from the page.
 * @return {Promise<Blob>}
 */
export async function buildPrintablePdf( data ) {
	const bytes = await imageToPdf( base64ToBytes( data.imageBase64 ), data.imageType );
	if ( data.header && ( data.to || data.from ) ) {
		return window.DFXPRL_PdfPrint.buildAugmentedPdf( bytes, data );
	}
	return new Blob( [ bytes ], { type: 'application/pdf' } );
}

async function run() {
	const data = window.DFXPRL_PRINT_DATA;
	if ( ! data || ! data.imageBase64 ) {
		return;
	}
	let blob;
	try {
		blob = await buildPrintablePdf( data );
	} catch ( err ) {
		if ( window.console && window.console.warn ) {
			window.console.warn( 'DFXPRL: the picture could not be prepared for printing.', err );
		}
		window.DFXPRL_IMAGE_FAILED = true;
		( await helpers ).showError( data.i18n.failed );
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
