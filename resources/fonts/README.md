# PDF fonts

`DroidSansFallbackFull.ttf` is embedded in generated PDFs (see
`resources/views/admin/reports/monthly-pdf.blade.php`) so Chinese text renders.
dompdf only supports TrueType outlines, and only the glyphs actually used are
embedded (font subsetting), so reports stay small.

- Source: Droid Sans Fallback, from the Android Open Source Project (Ubuntu package `fonts-droid-fallback`)
- License: Apache License 2.0
