office-open-xml-viewer 0.91.0 (npm package @silurus/ooxml), MIT licence.
Source code: https://github.com/yukiyokotani/office-open-xml-viewer

Only the files needed to draw Word (.docx) documents are copied here,
unchanged, from the dist/ folder of the npm package. They are used to
print letters sent as Word documents.

To update: npm install @silurus/ooxml@<version> and copy docx.mjs (renamed to docx.js, as some servers do not serve .mjs as JavaScript), the files
it imports and docx_parser_bg.wasm from node_modules/@silurus/ooxml/dist/.
