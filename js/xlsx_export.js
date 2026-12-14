/**
 * Lightweight zero-dependency .xlsx (Office Open XML) exporter for Qais Studio.
 * Builds an uncompressed (STORE) ZIP archive in memory using TextEncoder + CRC32.
 */
(function (global) {
    'use strict';

    const CRC_TABLE = (() => {
        const table = new Uint32Array(256);
        for (let i = 0; i < 256; i++) {
            let c = i;
            for (let k = 0; k < 8; k++) {
                c = (c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1);
            }
            table[i] = c >>> 0;
        }
        return table;
    })();

    function crc32(bytes) {
        let crc = 0xFFFFFFFF;
        for (let i = 0; i < bytes.length; i++) {
            crc = CRC_TABLE[(crc ^ bytes[i]) & 0xFF] ^ (crc >>> 8);
        }
        return (crc ^ 0xFFFFFFFF) >>> 0;
    }

    function escapeXml(value) {
        return String(value ?? '')
            .replace(/[\x00-\x08\x0B\x0C\x0E-\x1F]/g, '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&apos;');
    }

    function colLetter(index) {
        let s = '';
        let n = index + 1;
        while (n > 0) {
            const rem = (n - 1) % 26;
            s = String.fromCharCode(65 + rem) + s;
            n = Math.floor((n - 1) / 26);
        }
        return s;
    }

    function buildZip(entries) {
        const encoder = new TextEncoder();
        const localParts = [];
        const centralParts = [];
        let offset = 0;

        for (const entry of entries) {
            const nameBytes = encoder.encode(entry.name);
            const dataBytes = typeof entry.data === 'string' ? encoder.encode(entry.data) : entry.data;
            const crc = crc32(dataBytes);

            // Local file header (30 bytes + filename)
            const local = new Uint8Array(30 + nameBytes.length);
            const lv = new DataView(local.buffer);
            lv.setUint32(0, 0x04034B50, true);
            lv.setUint16(4, 20, true);          // version needed
            lv.setUint16(6, 0x0800, true);      // UTF-8 flag
            lv.setUint16(8, 0, true);           // STORE (no compression)
            lv.setUint16(10, 0, true);          // mod time
            lv.setUint16(12, 0x5421, true);     // mod date
            lv.setUint32(14, crc, true);
            lv.setUint32(18, dataBytes.length, true);
            lv.setUint32(22, dataBytes.length, true);
            lv.setUint16(26, nameBytes.length, true);
            lv.setUint16(28, 0, true);          // extra length
            local.set(nameBytes, 30);

            localParts.push(local, dataBytes);

            // Central directory header (46 bytes + filename)
            const central = new Uint8Array(46 + nameBytes.length);
            const cv = new DataView(central.buffer);
            cv.setUint32(0, 0x02014B50, true);
            cv.setUint16(4, 20, true);
            cv.setUint16(6, 20, true);
            cv.setUint16(8, 0x0800, true);
            cv.setUint16(10, 0, true);
            cv.setUint16(12, 0, true);
            cv.setUint16(14, 0x5421, true);
            cv.setUint32(16, crc, true);
            cv.setUint32(20, dataBytes.length, true);
            cv.setUint32(24, dataBytes.length, true);
            cv.setUint16(28, nameBytes.length, true);
            cv.setUint16(30, 0, true);
            cv.setUint16(32, 0, true);
            cv.setUint16(34, 0, true);
            cv.setUint16(36, 0, true);
            cv.setUint32(38, 0, true);
            cv.setUint32(42, offset, true);
            central.set(nameBytes, 46);

            centralParts.push(central);
            offset += local.length + dataBytes.length;
        }

        const centralSize = centralParts.reduce((sum, p) => sum + p.length, 0);
        const eocd = new Uint8Array(22);
        const ev = new DataView(eocd.buffer);
        ev.setUint32(0, 0x06054B50, true);
        ev.setUint16(4, 0, true);
        ev.setUint16(6, 0, true);
        ev.setUint16(8, entries.length, true);
        ev.setUint16(10, entries.length, true);
        ev.setUint32(12, centralSize, true);
        ev.setUint32(16, offset, true);
        ev.setUint16(20, 0, true);

        return new Blob([...localParts, ...centralParts, eocd], {
            type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        });
    }

    function inlineCell(ref, value, styleId) {
        return `<c r="${ref}" t="inlineStr" s="${styleId}"><is><t>${escapeXml(value)}</t></is></c>`;
    }

    function numberCell(ref, value, styleId, formula) {
        const num = Number(value) || 0;
        const fTag = formula ? `<f>${escapeXml(formula)}</f>` : '';
        return `<c r="${ref}" s="${styleId}">${fTag}<v>${num}</v></c>`;
    }

    function buildStylesXml() {
        return `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <numFmts count="1">
    <numFmt numFmtId="164" formatCode="#,##0"/>
  </numFmts>
  <fonts count="4">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><sz val="14"/><color rgb="FF0F766E"/><name val="Calibri"/></font>
    <font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
  </fonts>
  <fills count="4">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FF0F766E"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFF0FDFA"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border>
      <left style="thin"><color rgb="FFCBD5E1"/></left>
      <right style="thin"><color rgb="FFCBD5E1"/></right>
      <top style="thin"><color rgb="FFCBD5E1"/></top>
      <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="8">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    <xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
    <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    <xf numFmtId="164" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
  </cellXfs>
</styleSheet>`;
    }

    /**
     * Export booking rows to a formatted .xlsx file and trigger browser download.
     * @param {Array<Object>} bookings
     * @param {string} filename
     */
    function exportBookingsToXlsx(bookings, filename = 'daftar_booking_qais_studio.xlsx') {
        const headers = [
            'ID Booking',
            'Nama Pelanggan',
            'Paket Layanan',
            'Tanggal Booking',
            'Alamat',
            'Status Proses',
            'Status Pembayaran',
            'Jumlah Bayar (Rp)'
        ];
        const colWidths = [14, 22, 22, 16, 34, 18, 22, 20];

        const rows = [];
        const nowStr = new Date().toLocaleString('id-ID');

        // Row 1: Title, Row 2: Timestamp, Row 3: Blank, Row 4: Table Headers
        rows.push(`<row r="1" ht="26" customHeight="1">${inlineCell('A1', 'Laporan Daftar Booking - Qais Photo Studio', 1)}</row>`);
        rows.push(`<row r="2" ht="18" customHeight="1">${inlineCell('A2', `Diekspor pada: ${nowStr}`, 2)}</row>`);

        const headerCells = headers.map((h, i) => inlineCell(`${colLetter(i)}4`, h, 3)).join('');
        rows.push(`<row r="4" ht="24" customHeight="1">${headerCells}</row>`);

        let totalPaid = 0;
        const dataStartRow = 5;

        bookings.forEach((b, idx) => {
            const r = dataStartRow + idx;
            const amount = Number(b.amount_paid) || 0;
            totalPaid += amount;

            const cells = [
                inlineCell(`A${r}`, `#BOOK-${b.id}`, 4),
                inlineCell(`B${r}`, b.username || '-', 4),
                inlineCell(`C${r}`, b.package_name || '-', 4),
                inlineCell(`D${r}`, b.booking_date || '-', 4),
                inlineCell(`E${r}`, b.address || '-', 4),
                inlineCell(`F${r}`, b.status || '-', 4),
                inlineCell(`G${r}`, b.payment_status || '-', 4),
                numberCell(`H${r}`, amount, 5)
            ].join('');
            rows.push(`<row r="${r}" ht="20" customHeight="1">${cells}</row>`);
        });

        const dataEndRow = dataStartRow + bookings.length - 1;
        const totalRow = dataEndRow + 1;
        const totalCells = [
            inlineCell(`A${totalRow}`, '', 6),
            inlineCell(`B${totalRow}`, '', 6),
            inlineCell(`C${totalRow}`, '', 6),
            inlineCell(`D${totalRow}`, '', 6),
            inlineCell(`E${totalRow}`, '', 6),
            inlineCell(`F${totalRow}`, '', 6),
            inlineCell(`G${totalRow}`, 'TOTAL PEMBAYARAN', 6),
            numberCell(`H${totalRow}`, totalPaid, 7, `SUM(H${dataStartRow}:H${dataEndRow})`)
        ].join('');
        rows.push(`<row r="${totalRow}" ht="22" customHeight="1">${totalCells}</row>`);

        const colsXml = colWidths
            .map((w, i) => `<col min="${i + 1}" max="${i + 1}" width="${w}" customWidth="1"/>`)
            .join('');

        const sheetXml = `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <cols>${colsXml}</cols>
  <sheetData>${rows.join('')}</sheetData>
  <mergeCells count="2">
    <mergeCell ref="A1:H1"/>
    <mergeCell ref="A2:H2"/>
  </mergeCells>
</worksheet>`;

        const contentTypesXml = `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package6/relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>`;

        const relsXml = `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>`;

        const workbookXml = `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Daftar Booking" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>`;

        const workbookRelsXml = `<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>`;

        const blob = buildZip([
            { name: '[Content_Types].xml', data: contentTypesXml },
            { name: '_rels/.rels', data: relsXml },
            { name: 'xl/workbook.xml', data: workbookXml },
            { name: 'xl/_rels/workbook.xml.rels', data: workbookRelsXml },
            { name: 'xl/styles.xml', data: buildStylesXml() },
            { name: 'xl/worksheets/sheet1.xml', data: sheetXml }
        ]);

        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    global.exportBookingsToXlsx = exportBookingsToXlsx;
})(window);
