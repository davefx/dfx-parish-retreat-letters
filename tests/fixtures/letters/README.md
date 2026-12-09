# Letter fixtures for the browser print tests

- `carta-dos-paginas.docx`: two-page letter written for these tests (Spanish accents, bold, italics, manual page break).
- `formas-con-texto.docx`: shapes and text boxes. Copied from the Apache POI test data
  (`test-data/document/shapes-with-text.docx`, https://github.com/apache/poi), Apache License 2.0.
- `roto.docx`: the first 3000 bytes of `carta-dos-paginas.docx`, a broken file.
- `carta-dos-paginas.pdf`: `carta-dos-paginas.docx` converted to PDF with LibreOffice.
- `foto-vertical.jpg`, `dibujo-horizontal.png`: portrait and landscape pictures drawn for these tests (with Pillow).
- `foto-girada.jpg`: a 1200×900 picture with EXIF Orientation 6 ("rotate 90° clockwise"), as phones save
  photos taken upright; it must be printed portrait.
- `rota.jpg`: a JPEG header followed by text, a broken picture.
